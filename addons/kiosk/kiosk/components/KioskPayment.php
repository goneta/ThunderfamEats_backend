<?php
/**
 * Payment-link security for kiosk "Pay by QR".
 *
 * The kiosk API creates a random token per payment session. Only its sha256 hash is stored
 * (ordernew_meta payment_token_hash), the token itself lives only in the QR link.
 */
class KioskPayment
{
    const TOKEN_TTL = 300; // seconds a QR link can start a payment
    const VIEW_GRACE = 1800; // seconds after that the link still shows the result / receipt
    const MAX_BAD_LINKS = 30; // failed link checks per IP in 10 minutes

    const INVALID_LINK = "This payment link is invalid or has expired. Please scan the QR code on the kiosk again.";

    public static function issueToken($order_id)
    {
        $token = bin2hex(random_bytes(16));
        COrders::savedMeta($order_id, 'payment_token_hash', hash('sha256', $token));
        COrders::savedMeta($order_id, 'payment_created_at', gmdate('Y-m-d\TH:i:s\Z'));
        COrders::savedMeta($order_id, 'payment_expires_at', gmdate('Y-m-d\TH:i:s\Z', time() + self::TOKEN_TTL));
        return $token;
    }

    /**
     * A kiosk order of this merchant (and of this device, when given). Anything else is "not found",
     * so a caller cannot tell an order of another merchant from one that does not exist.
     */
    public static function loadOrder($order_uuid, $merchant_id, $device_id = null)
    {
        $order_uuid = is_string($order_uuid) ? trim($order_uuid) : '';
        if ($order_uuid === '' || empty($merchant_id)) {
            throw new Exception("Order not found");
        }
        $command = Yii::app()->db->createCommand("
            SELECT order_id, order_uuid, merchant_id, kiosk_device_id, request_from,
            payment_status, flow_status, status
            FROM {{ordernew}}
            WHERE order_uuid = :order_uuid
            AND merchant_id = :merchant_id
            AND request_from = 'kiosk'
            LIMIT 1
        ");
        $command->bindValue(':order_uuid', $order_uuid, PDO::PARAM_STR);
        $command->bindValue(':merchant_id', (int) $merchant_id, PDO::PARAM_INT);
        $row = $command->queryRow();
        if (!$row || ($device_id !== null && (string) $row['kiosk_device_id'] !== (string) $device_id)) {
            throw new Exception("Order not found");
        }
        return $row;
    }

    /**
     * Phone side: the order uuid + token from the QR link.
     * $start = true for pages that begin a payment (unpaid and not expired),
     * false for pages that only show the result (valid for a while longer).
     */
    public static function verifyLink($order_uuid, $token, $start = true)
    {
        $order_uuid = is_string($order_uuid) ? trim($order_uuid) : '';
        $token = is_string($token) ? trim($token) : '';
        try {
            return self::checkLink($order_uuid, $token, $start);
        } catch (Exception $e) {
            self::countBadLink();
            throw $e;
        }
    }

    private static function checkLink($order_uuid, $token, $start)
    {
        if (self::tooManyBadLinks()) {
            throw new Exception(t(self::INVALID_LINK));
        }
        if ($order_uuid === '' || !preg_match('/^[a-f0-9]{32}$/i', $token)) {
            throw new Exception(t(self::INVALID_LINK));
        }

        $command = Yii::app()->db->createCommand("
            SELECT order_id, order_uuid, merchant_id, kiosk_device_id, request_from,
            payment_status, flow_status, status
            FROM {{ordernew}}
            WHERE order_uuid = :order_uuid
            AND request_from = 'kiosk'
            LIMIT 1
        ");
        $command->bindValue(':order_uuid', $order_uuid, PDO::PARAM_STR);
        $row = $command->queryRow();
        if (!$row) {
            throw new Exception(t(self::INVALID_LINK));
        }

        $meta = COrders::getAttributesAll($row['order_id'], ['payment_token_hash', 'payment_expires_at']);
        $hash = is_array($meta) ? ($meta['payment_token_hash'] ?? '') : '';
        if ($hash === '' || !hash_equals($hash, hash('sha256', strtolower($token)))) {
            throw new Exception(t(self::INVALID_LINK));
        }

        $expires = is_array($meta) ? strtotime($meta['payment_expires_at'] ?? '') : false;
        if (!$expires) {
            throw new Exception(t(self::INVALID_LINK));
        }
        if ($start) {
            if (time() > $expires || $row['payment_status'] !== 'unpaid') {
                throw new Exception(t(self::INVALID_LINK));
            }
        } elseif (time() > $expires + self::VIEW_GRACE) {
            throw new Exception(t(self::INVALID_LINK));
        }
        return $row;
    }

    private static function badLinkKey()
    {
        return 'kiosk_badlink_' . md5(Yii::app()->request->getUserHostAddress());
    }

    private static function tooManyBadLinks()
    {
        return (int) Yii::app()->cache->get(self::badLinkKey()) >= self::MAX_BAD_LINKS;
    }

    private static function countBadLink()
    {
        Yii::app()->cache->set(self::badLinkKey(), (int) Yii::app()->cache->get(self::badLinkKey()) + 1, 600);
    }

    // Message safe to show to a kiosk / customer: our own messages pass, database errors do not
    public static function safeMessage($e)
    {
        if ($e instanceof CDbException || $e instanceof PDOException) {
            Yii::log($e->getMessage(), CLogger::LEVEL_ERROR, "kiosk");
            return t("Something went wrong. Please try again.");
        }
        return t($e->getMessage());
    }
}
