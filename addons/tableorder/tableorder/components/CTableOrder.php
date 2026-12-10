<?php
require 'php-jwt/vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class CTableOrder
{
    public static function resolveTableSession($params = [])
    {
        $merchant_id = $params['merchant_id'] ?? null;
        $table_id = $params['table_id'] ?? null;

        if (!$merchant_id) {
            throw new Exception("Invalid merchant ID", 1);
        }
        if (!$table_id) {
            throw new Exception("Invalid Table ID", 1);
        }

        $stmt = "
        SELECT session_id,order_id,status,join_code
        FROM {{table_session}}
        WHERE merchant_id=:merchant_id
        AND table_id=:table_id        
        AND status=:status
        ORDER BY session_id DESC
        LIMIT 1
        ";
        $res = Yii::app()->db->createCommand($stmt)->bindValues([
            ':merchant_id' => (int)$merchant_id,
            ':table_id' => (int)$table_id,
            ':status' => 'active'
        ])->queryRow();

        if (!$res) {
            $model = new AR_table_session();
            $model->merchant_id = $merchant_id;
            $model->table_id = $table_id;
            $model->started_at = CommonUtility::dateNow();
            $model->last_activity_at = CommonUtility::dateNow();
            $model->join_code = CommonUtility::generateNumber(4, true);
            if (!$model->save()) {
                throw new Exception(CommonUtility::parseError2($model->getErrors()), 1);
            }
            return [
                'session_id' => $model->session_id,
                'order_id' => $model->order_id,
                'status' => $model->status,
                'join_code' => $model->join_code
            ];
        }
        return $res;
    }

    public static function resolveCustomer($params = [])
    {
        $customer_token = null;
        $session_id = $params['session_id'] ?? null;
        $customer_token = $params['customer_token'] ?? null;
        $customer_id = $params['customer_id'] ?? null;
        $name = $params['name'] ?? null;

        $stmt = "
        SELECT 
        customer_token,is_host
        FROM {{table_session_customer}}
        WHERE session_id=:session_id
        AND customer_token=:customer_token
        ";
        $res = Yii::app()->db->createCommand($stmt)->bindValues([
            ':session_id' => (int)$session_id,
            ':customer_token' => CommonUtility::safeTrim($customer_token),
        ])->queryRow();
        if (!$res) {
            $count_host = self::countTableHost($session_id);
            $customer_token = CommonUtility::createUniqueTransaction("{{table_session_customer}}", "customer_token", "");
            $model = new AR_table_session_customer();
            $model->session_id = $session_id;
            $model->customer_token = $customer_token;
            $model->customer_id = $customer_id;
            $model->name = $name;
            $model->is_host = $count_host > 0 ? false : true;
            $model->joined_at = CommonUtility::dateNow();
            $model->last_activity_at = CommonUtility::dateNow();
            if (!$model->save()) {
                throw new Exception(CommonUtility::parseError2($model->getErrors()), 1);
            }
            return [
                'customer_token' => $customer_token,
                'is_host' => $model->is_host,
            ];
        }
        return $res;
    }

    public static function countTableHost($session_id = '', $is_host = 1)
    {
        $stmt = "
        SELECT count(*) FROM {{table_session_customer}}
        WHERE session_id=:session_id
        AND is_host=:is_host
        ";
        $count = Yii::app()->db->createCommand($stmt)
            ->bindValues([
                ':session_id' => $session_id,
                ':is_host' => $is_host
            ])
            ->queryScalar();
        return (int) $count;
    }

    public static function updateSessionOrder($session_id = '', $order_id = null)
    {
        Yii::app()->db->createCommand("
        UPDATE {{table_session}} SET order_id=:order_id WHERE session_id=:session_id")->execute([
            ':session_id' => $session_id,
            ':order_id' => $order_id
        ]);
    }

    public static function requestBill($order_uuid = '')
    {
        if (!$order_uuid) {
            throw new Exception("Invalid order id", 1);
        }
        $model = COrders::get($order_uuid);
        $model->scenario = "request_bill";
        $model->flow_status = 'bill_requested';
        $model->bill_requested = 1;
        $model->bill_requested_at = CommonUtility::dateNow();
        if (!$model->save()) {
            throw new Exception(CommonUtility::parseModelErrorToString($model->getErrors()), 1);
        }
        return true;
    }

    public static function requestBillCancel($order_uuid = '')
    {
        if (!$order_uuid) {
            throw new Exception("Invalid order id", 1);
        }
        $model = COrders::get($order_uuid);
        $model->scenario = "cancel_request_bill";
        $model->flow_status = 'kot';
        $model->bill_requested = 0;
        $model->bill_requested_at = null;
        if (!$model->save()) {
            throw new Exception(CommonUtility::parseModelErrorToString($model->getErrors()), 1);
        }
        return true;
    }

    public static function metaList($meta_name = 'call_staff_menu', $language = KMRS_DEFAULT_LANGUAGE)
    {
        $stmt = "
        SELECT 
            a.meta_value as meta_value_original,        
            b.meta_value,
            a.meta_value1 as icon
        FROM {{admin_meta}} a
        LEFT JOIN (
            SELECT meta_id, meta_value FROM {{admin_meta_translation}} WHERE language = :language
        ) b 
        ON a.meta_id = b.meta_id
        WHERE a.meta_name = :meta_name
        ORDER BY a.meta_id ASC
        ";
        $res = Yii::app()->db->createCommand($stmt)->bindValues([
            ':language' => $language,
            ':meta_name' => trim($meta_name),
        ])->queryAll();
        if (!$res) {
            throw new Exception('no results');
        }
        $data = [];
        foreach ($res as $items) {
            $value = (isset($items['meta_value']) && $items['meta_value'] !== '')
                ? $items['meta_value']
                : $items['meta_value_original'];
            $data[] = [
                'value' => CommonUtility::safeDecode($value),
                'icon'  => $items['icon']
            ];
        }
        return $data;
    }

    public static function fetchSession($session_id = '', $include_customer = false, $return_paid = false, $table_id = null)
    {
        $whereSql = '';
        $params = [
            ':session_id' => (int)$session_id
        ];
        if ($table_id) {
            $params[':table_id'] = (int)$table_id;
        }
        if ($include_customer) {
            $whereSql = 'WHERE ts.session_id=:session_id';
            if ($table_id) {
                $whereSql .= "
                AND ts.table_id=:table_id";
            }
            $stmt = "
            SELECT 
            ts.session_id,
            ts.merchant_id,
            ts.table_id,
            ts.order_id,
            ts.status,
            ts.started_at,
            ts.last_activity_at,
            ts.bill_requested_at,
            ts.closed_at,
            ts.closed_by,
            customer.customer_session_id,
            customer.customer_token,
            customer.customer_id,
            customer.name,
            customer.is_host

            FROM {{table_session}} ts
            LEFT JOIN {{table_session_customer}} customer
            ON ts.session_id = customer.session_id     
            $whereSql       
            ";
        } else {
            $whereSql = 'WHERE session_id=:session_id ';
            if ($table_id) {
                $whereSql .= "
                AND ts.table_id=:table_id";
            }
            $stmt = "
            SELECT 
            ts.session_id,
            ts.merchant_id,
            ts.table_id,
            ts.order_id,
            ts.join_code,
            ts.status,
            ts.started_at,
            ts.last_activity_at,
            ts.bill_requested_at,
            ts.closed_at,
            ts.closed_by
            FROM {{table_session}} ts            
            $whereSql       
            ";
        }
        $res = Yii::app()->db->createCommand($stmt)->bindValues($params)->queryRow();
        if (!$res) {
            throw new Exception("Session ID not found", 1);
        }

        // if($return_paid && $res['status']=='paid'){
        //     return $res;
        // }

        if (!$return_paid) {
            if ($res['status'] != 'active') {
                if ($res['status'] == 'reset') {
                    throw new Exception(t("This table session has ended. Please scan the table QR code again to start a new session."), 1);
                } else if ($res['status'] == 'paid') {
                    throw new Exception(t("The order has been paid. Please wait while the restaurant finalizes your table session."), 1);
                } else {
                    throw new Exception(t("Table session is already {status}", [
                        '{status}' => $res['status']
                    ]), 1);
                }
            }
        }
        return $res;
    }

    public static function getActiveTableSession($params = [])
    {
        $table_id = $params['table_id'] ?? null;
        $merchant_id = $params['merchant_id'] ?? null;
        $status = $params['status'] ?? null;

        if (!$table_id) {
            throw new Exception("Table session not found", 1);
        }

        $whereSql = "WHERE table_id=:table_id ";
        $sqlParams[':table_id'] = (int)$table_id;
        if ($merchant_id) {
            $whereSql .= "
            AND merchant_id=:merchant_id";
            $sqlParams[':merchant_id'] = (int)$merchant_id;
        }
        if ($status) {
            $whereSql .= "
            AND status=:status";
            $sqlParams[':status'] = $status;
        }

        $stmt = "
            SELECT 
            ts.session_id,
            ts.merchant_id,
            ts.table_id,
            ts.order_id,
            ts.join_code,
            ts.status,
            ts.started_at,
            ts.last_activity_at,
            ts.bill_requested_at,
            ts.closed_at,
            ts.closed_by
            FROM {{table_session}} ts            
            $whereSql
        ";
        $res = Yii::app()->db->createCommand($stmt)->bindValues($sqlParams)->queryRow();
        if (!$res) {
            throw new Exception("Session ID not found", 1);
        }
        return $res;
    }

    public static function callRequestedList($params = [])
    {
        //$table_session_id = '', $customer_session_id = ''
        $whereSql = "WHERE 1";
        $sqlParams = [];
        $table_session_id = $params['table_session_id'] ?? null;
        $customer_session_id = $params['customer_session_id'] ?? null;
        $id = $params['id'] ?? null;

        if ($table_session_id) {
            $whereSql .= "
            AND table_session_id=:table_session_id ";
            $sqlParams[':table_session_id'] = (int)$table_session_id;
        }
        if ($customer_session_id) {
            $whereSql .= "
            AND customer_session_id=:customer_session_id ";
            $sqlParams[':customer_session_id'] = (int)$customer_session_id;
        }
        if ($id) {
            $whereSql .= "
            AND id=:id ";
            $sqlParams[':id'] = (int)$id;
        }

        $stmt = "
        SELECT request_type,
        message,status, status as status_raw,
        created_at
        FROM {{table_special_requests}}
        $whereSql
        ORDER BY id DESC 
        LIMIT 0,100
        ";
        $res = Yii::app()->db->createCommand($stmt)->bindValues($sqlParams)->queryAll();
        if (!$res) {
            throw new Exception(HELPER_NO_RESULTS, 1);
        }
        foreach ($res as &$items) {
            $items['status'] = t($items['status']);
            $items['request_type'] = CommonUtility::safeDecode($items['request_type']);
            $items['message'] = CommonUtility::safeDecode($items['message']);
            $items['created_at'] = Date_Formatter::Time($items['created_at']);
        }
        return $res;
    }

    public static function getCountRequest($customer_session_id = '', $status = ['pending', 'acknowledged'])
    {
        if (empty($customer_session_id)) {
            return 0;
        }
        $sql = "
            SELECT COUNT(*) FROM {{table_special_requests}}
            WHERE customer_session_id = :customer_session_id
            AND status IN (" . CommonUtility::arrayToQueryParameters($status) . ")
        ";
        $params = [
            ':customer_session_id' => $customer_session_id,
        ];
        $count = Yii::app()->db->createCommand($sql)
            ->bindValues($params)
            ->queryScalar();
        return (int)$count;
    }

    public static function validateUserToken($token = '')
    {
        $jwt_key = new Key(CRON_KEY, 'HS256');
        $decoded = (array) JWT::decode($token, $jwt_key);
        if (is_array($decoded) && count($decoded)) {
            $owner = isset($decoded['iss']) ? $decoded['iss'] : '';
            $merchant_id = isset($decoded['sub']) ? $decoded['sub'] : 0;
            $date_issued = isset($decoded['iat']) ? $decoded['iat'] : '';
            $token = isset($decoded['token']) ? $decoded['token'] : '';
            $username = isset($decoded['username']) ? $decoded['username'] : '';
            $hash = isset($decoded['hash']) ? $decoded['hash'] : '';

            $dependency = CCacheData::dependency();
            $user = AR_client::model()->cache(Yii::app()->params->cache, $dependency)->find("token=:token AND status=:status  AND email_address=:email_address AND password=:password", array(
                ':token' => $token,
                ':status' => "active",
                ':email_address' => $username,
                ':password' => $hash,
            ));
            if ($user) {
                return $user;
            }
        }
        return false;
    }

    public static function updateTableCustomer($params = [])
    {
        $customer_token = $params['customer_token'] ?? null;
        $customer_id = $params['customer_id'] ?? null;
        $name = $params['name'] ?? null;

        $sql = "
        UPDATE {{table_session_customer}} 
        SET customer_id=:customer_id,name=:name
        WHERE customer_token=:customer_token";
        Yii::app()->db->createCommand($sql)->execute([
            ':customer_id' => $customer_id,
            ':customer_token' => $customer_token,
            ':name' => $name
        ]);
    }

    public static function fetchCustomer($customer_token = '')
    {
        $stmt = "
        SELECT 
        customer_session_id,session_id,customer_token,customer_id,name,is_host
        FROM {{table_session_customer}}
        WHERE customer_token=:customer_token
        LIMIT 0,1
        ";
        $res = Yii::app()->db->createCommand($stmt)->bindValues([
            ':customer_token' => CommonUtility::safeTrim($customer_token)
        ])->queryRow();
        if (!$res) {
            return false;
        }
        return $res;
    }

    public static function updateCartWithCustomer($customer_token = '', $cart_uuid = '')
    {
        if (!$cart_uuid) {
            return;
        }
        $res = self::fetchCustomer($customer_token);
        if (!$res) {
            CCart::savedAttributes($cart_uuid, 'customer_name', 'Walk-in Customer');
            CCacheData::add();
            return;
        }
        $customer_id = $res['customer_id'];
        $customer_name = !empty($res['name']) ? $res['name'] : 'Walk-in Customer';
        $is_host = $res['is_host'];
        if ($is_host != 1) {
            return;
        }
        CCart::savedAttributes($cart_uuid, 'client_id', $customer_id);
        CCart::savedAttributes($cart_uuid, 'customer_name', $customer_name);
        CCacheData::add();
    }

    public static function updateCartCustomer($session_id = '', $cart_uuid = '')
    {
        $res = self::fetchOrderHost($session_id);
        if (!$res) {
            CCart::savedAttributes($cart_uuid, 'customer_name', 'Walk-in Customer');
            CCacheData::add();
            return;
        }
        $customer_id = $res['customer_id'];
        $customer_name = !empty($res['name']) ? $res['name'] : 'Walk-in Customer';
        $is_host = $res['is_host'];
        if ($is_host != 1) {
            return;
        }
        CCart::savedAttributes($cart_uuid, 'client_id', $customer_id);
        CCart::savedAttributes($cart_uuid, 'customer_name', $customer_name);
        CCacheData::add();
    }

    public static function fetchOrderHost($session_id = '')
    {
        $stmt = "
        SELECT 
        customer_session_id,session_id,customer_token,customer_id,name,is_host
        FROM {{table_session_customer}}
        WHERE session_id=:session_id
        AND is_host=:is_host
        LIMIT 0,1
        ";
        $res = Yii::app()->db->createCommand($stmt)->bindValues([
            ':session_id' => $session_id,
            ':is_host' => 1
        ])->queryRow();
        if (!$res) {
            return false;
        }
        return $res;
    }

    public static function updateOrderWithCusctomer($customer_token = '')
    {
        if (!$customer_token) {
            return;
        }
        $res = self::fetchCustomer($customer_token);
        if (!$res) {
            return;
        }
        $session_id = $res['session_id'];
        $customer_id = $res['customer_id'];
        $customer_name = $res['name'];
        $is_host = $res['is_host'];
        if ($is_host != 1) {
            return;
        }
        Yii::app()->db->createCommand("
        UPDATE {{ordernew}} SET client_id=:client_id WHERE table_session_id=:table_session_id")->execute([
            ':client_id' => (int)$customer_id,
            'table_session_id' => $session_id
        ]);

        $table_session = CTableOrder::fetchSession($session_id);
        $order_id = $table_session['order_id'] ?? null;
        if ($order_id && !empty($customer_name)) {
            COrders::savedAttributes($order_id, 'customer_name', $customer_name);
        }

        CCacheData::add();
    }

    public static function fetchSessionInvite($session_id = '', $status = '', $field_name = 'session_id')
    {
        $whereSql = "WHERE $field_name=:session_id";
        $sqlParams[':session_id'] = $session_id;
        if ($status) {
            $whereSql .= "
            AND status=:status";
            $sqlParams[':status'] = $status;
        }

        $stmt = "
        SELECT invite_id,session_id,invite_token,status,expires_at
        FROM {{table_session_invite}}        
        $whereSql
        ";
        $res = Yii::app()->db->createCommand($stmt)->bindValues($sqlParams)->queryRow();
        if (!$res) {
            return false;
        }
        return $res;
    }

    public static function CreateInvite($session_id = null, $customer_token = null)
    {
        if (!$session_id) {
            throw new Exception("Invalid Table session ID", 1);
        }
        if (!$customer_token) {
            throw new Exception("Invalid Customer session", 1);
        }

        //$customer_session = CTableOrder::fetchCustomer($customer_token);
        $customer_session = CTableOrder::fetchSession($session_id, true);
        if (!$customer_session) {
            throw new Exception("Invalid Customer session", 1);
        }
        $customer_session_id = $customer_session['customer_session_id'];
        $is_host = (bool)($customer_session['is_host'] ?? false);
        if (!$is_host) {
            throw new Exception("Your not a valid host, unable to create invite url", 1);
        }

        $active_invite = self::fetchSessionInvite($session_id, 'active');
        if ($active_invite) {
            $invite_id = $active_invite['invite_id'];
            $invite_token = $active_invite['invite_token'];
            $expires_at = $active_invite['expires_at'];
            if ($expires_at !== null && strtotime($expires_at) <= time()) {
                Yii::app()->db->createCommand("
                UPDATE {{table_session_invite}} SET status=:status WHERE invite_id=:invite_id
                ")->execute([
                    ':status' => 'expired',
                    ':invite_id' => (int)$invite_id
                ]);
            } else {
                return [
                    'invite_token' => $invite_token,
                    'invite_url' => Yii::app()->createAbsoluteUrl("/qr/invite/$invite_token")
                ];
            }
        }

        $invite_token = CommonUtility::createUniqueTransaction("{{table_session_invite}}", 'invite_token', "", 6, true);

        $model = new AR_table_session_invite();
        $model->session_id = $session_id;
        $model->created_by_customer_session_id = $customer_session_id;
        $model->invite_token = $invite_token;
        $model->expires_at = date("Y-m-d H:i:s", strtotime("+30 minutes"));
        if (!$model->save()) {
            throw new Exception(CommonUtility::parseModelErrorToString($model->getErrors()), 1);
        }
        return [
            'invite_token' => $invite_token,
            'invite_url' => Yii::app()->createAbsoluteUrl("/qr/invite/$invite_token")
        ];
    }

    public static function TableSessionParticipants($session_id = '')
    {
        $stmt = "
        SELECT customer_session_id,customer_token,name,is_host
        FROM {{table_session_customer}}
        WHERE session_id=:session_id
        ORDER BY customer_session_id ASC
        ";
        $res = Yii::app()->db->createCommand($stmt)->bindValues([
            ':session_id' => (int)$session_id
        ])->queryAll();
        if ($res) {
            return $res;
        }
        return false;
    }

    public static function fetchSessionByOrder($order_id = '')
    {
        $stmt = "
        SELECT session_id
        FROM {{table_session}}
        WHERE order_id=:order_id        
        ";
        $res = Yii::app()->db->createCommand($stmt)->bindValues([
            ':order_id' => (int)$order_id
        ])->queryRow();
        if ($res) {
            return $res;
        }
        return false;
    }

    public static function getOverallOrderStatus($order_id = '')
    {
        if (empty($order_id)) {
            return false;
        }
        $stmt = "
        SELECT             
            CASE 
                -- Rule 1: All active KOTs served or completed
                WHEN COUNT(CASE WHEN kot_status IN ('served', 'completed') THEN 1 END) = 
                    COUNT(CASE WHEN kot_status NOT IN ('voided', 'cancelled', 'wasted') THEN 1 END) 
                THEN 'Served'

                -- Rule 2: Any KOT in preparing/ready OR partially served while another is pending
                WHEN COUNT(CASE WHEN kot_status IN ('preparing', 'ready') THEN 1 END) > 0 
                OR (COUNT(CASE WHEN kot_status IN ('served', 'completed') THEN 1 END) > 0 
                    AND COUNT(CASE WHEN kot_status IN ('pending') THEN 1 END) > 0)
                THEN 'Preparing'

                -- Rule 3: All active KOTs pending
                ELSE 'Received'
            END AS overall_status
        FROM {{kot_tickets}}
        WHERE order_id = :order_id
        GROUP BY order_id;
        ";
        $res = Yii::app()->db->createCommand($stmt)->bindValues([
            ':order_id' => (int)$order_id
        ])->queryRow();
        if ($res) {
            return $res['overall_status'];
        }
        return false;
    }

    public static function getOrderProgressTracker($currentStatus = '')
    {
        $steps = [
            'received'  => 'Received',
            'preparing' => 'Preparing',
            'served'    => 'Served'
        ];

        $stepPriority = [
            'Received'  => 1,
            'Preparing' => 2,
            'Served'    => 3
        ];

        $currentPriority = $stepPriority[$currentStatus] ?? 1;

        $progress = [];
        $index = 1;

        foreach ($steps as $key => $label) {
            $progress[] = [
                'key'          => $key,
                'label'        => t($label),
                'is_completed' => $index <= $currentPriority,
                'is_current'   => $index === $currentPriority
            ];
            $index++;
        }

        return $progress;
    }

    public static function TableSessionCustomer($field1 = '', $field_value = '')
    {
        if (empty($field1)) {
            return false;
        }
        $stmt = "
        SELECT *
        FROM {{table_session_customer}}
        WHERE {$field1} = :field_value
        ";
        $res = Yii::app()->db->createCommand($stmt)->bindValues([
            ':field_value' => $field_value,
        ])->queryRow();
        if ($res) {
            return $res;
        }
        return false;
    }

    public static function updateTableActivity($session_id = '')
    {
        try {
            if (empty($session_id)) {
                return;
            }
            $stmt = "
            UPDATE {{table_session}}
            SET last_activity_at = :last_activity
            WHERE session_id = :session_id
            ";
            Yii::app()->db->createCommand($stmt)->execute([
                ':last_activity' => CommonUtility::dateNow(),
                ':session_id' => $session_id,
            ]);
        } catch (Exception $e) {
        }
    }
}
// end class