<?php
require_once Yii::getPathOfAlias('backend_webroot') . DIRECTORY_SEPARATOR . 'protected/vendor/php-jwt/vendor/autoload.php';

use Firebase\JWT\JWT;

/**
 * Universal QR Ordering entry (qr/order/<merchant_uuid>): no table, no table session.
 * Phase 1 only resolves the merchant, the services and the availability, then lets the
 * customer pick a service and browse the menu. See docs/qr-ordering/UNIVERSAL-QR.md.
 */
class OrderController extends TableOrderController
{
    // the base beforeAction loads a table from the URL; Universal QR has none
    public function beforeAction($action)
    {
        return CController::beforeAction($action);
    }

    public function actionIndex($order_uuid = '')
    {
        $this->initSettings();

        try {
            $merchant = CMerchants::fetchMerchant($order_uuid, 'merchant_uuid');
        } catch (Exception $e) {
            $this->renderState(qt("Invalid QR Code"), qt("This QR code is not valid. Please ask a staff member for help."));
            return;
        }
        if ($merchant['status_raw'] !== 'active') {
            $this->renderState(qt("Currently Unavailable"), qt("This restaurant is not taking orders right now."));
            return;
        }

        $merchant_id = (int) $merchant['merchant_id'];
        $settings = CUniversalQr::get($merchant_id, []);
        if (!$settings['enabled']) {
            $this->renderState(qt("Currently Unavailable"), qt("Ordering with this QR code is not available right now."));
            return;
        }

        $availability = CUniversalQr::availability($merchant_id, $settings['availability']);
        if (!$availability['open']) {
            $this->renderClosed($availability);
            return;
        }

        $services = CUniversalQr::eligibleServices($merchant_id, Yii::app()->language);
        // payment choices per service (timing and method) from the saved Universal QR settings
        $full_settings = CUniversalQr::get($merchant_id, CUniversalQr::serviceList()[0]);
        foreach ($services as &$service) {
            $service += $this->serviceCopy($service['code'], $service['profile']);
            $service['payment'] = CUniversalQr::paymentOptions($full_settings, $service['code']);
            // the same with the wallet method, used by the page for a logged in customer when the website's wallet is on
            $service['payment_wallet'] = CUniversalQr::paymentOptions($full_settings, $service['code'], true);
            // the restaurant's message for this service, shown after the order is placed
            $service['instruction'] = (string) ($full_settings['instructions'][$service['code']] ?? '');
        }
        unset($service);
        if (!$services) {
            $this->renderState(qt("Currently Unavailable"), qt("No ordering options are available right now. Please ask a staff member for help."));
            return;
        }

        $this->pageTitle = $merchant['restaurant_name'];
        $account_settings = $this->accountSettings($merchant_id);
        $this->registerAppScripts($account_settings);

        // only what the customer page needs, the merchant row also holds private contact data
        $merchant_public = [
            'merchant_id' => $merchant_id,
            'merchant_uuid' => $merchant['merchant_uuid'],
            'restaurant_slug' => $merchant['restaurant_slug'],
            'restaurant_name' => $merchant['restaurant_name'],
            'initials' => $merchant['initials'],
            'logo_url' => $merchant['logo_url'],
            'banner_url' => $merchant['banner_url'],
            'cuisines' => CMerchants::fetchCuisine($merchant_id),
        ];

        $issuedAt = time();
        $jwt_token = JWT::encode([
            'iss' => Yii::app()->request->getServerName(),
            'sub' => $merchant_id,
            'iat' => $issuedAt,
            'exp' => $issuedAt + (60 * 60 * 24),
            'merchant_uuid' => $merchant['merchant_uuid'],
        ], CRON_KEY, 'HS256');

        // country codes for the mobile number, as the website's own phone input offers them
        $phone = ['prefixes' => [], 'default_prefix' => ''];
        try {
            $phone_settings = ClocationCountry::getPhoneSettings();
            foreach ($phone_settings['prefixes'] as $prefix) {
                $phone['prefixes'][] = ['label' => $prefix['label'], 'value' => (string) $prefix['value']];
            }
            $phone['default_prefix'] = (string) ($phone_settings['default_prefix']['phonecode'] ?? '');
        } catch (Exception $e) {
            // no list: the mobile field stays usable only when hidden
        }

        $website_title = Yii::app()->params['settings']['website_title'] ?? '';
        $universal_config = [
            'qr_source' => 'universal',
            'token' => $merchant['merchant_uuid'],
            'table_id' => null,
            // hidden | optional | required for name / mobile / email, from the Universal QR settings
            'customer_info' => $settings['customer_info'],
            'phone' => $phone,
            // the country-code list of the account's Profile panel (it reads name / value, as the table page gets it)
            'account_prefix' => AttributesTools::countryMobilePrefix() ?: [],
            'labels' => [
                'saved' => qt("Your details are saved."),
                'payment_saved' => qt("Payment option saved."),
                'session_expired' => qt("Your session expired. Please log in again or place the order as a guest."),
                'voucher_required' => qt("Voucher is required"),
                'tip_required' => qt("Tips must be greater than zero"),
                'points_required' => qt("Please choose the points to use"),
            ],
            'services' => $services,
            'entry_url' => Yii::app()->createAbsoluteUrl("/qr/order/{$merchant['merchant_uuid']}"),
            'status_url' => Yii::app()->createAbsoluteUrl("/qr/order-status") . '/',
            'orders_url' => Yii::app()->createAbsoluteUrl("/qr/my-orders/{$merchant['merchant_uuid']}"),
        ];

        ScriptUtility::registerScript(array(
            "var website_info = " . CJavaScript::encode(json_encode(['title' => $website_title, 'subtitle' => t("Powered by Karenderia")])) . ";",
            "var auth_token = " . CJavaScript::encode($jwt_token) . ";",
            "var merchant = " . CJavaScript::encode(json_encode($merchant_public)) . ";",
            "var language_data = " . CJavaScript::encode(json_encode(AttributesTools::languageWidget())) . ";",
            "var language = " . CJavaScript::encode(Yii::app()->language) . ";",
            "var money_config = " . CJavaScript::encode(AttributesTools::MoneyConfig()) . ";",
            "var universal_config = " . CJavaScript::encode(json_encode($universal_config)) . ";",
            // what the account panels (login, wallet, points ...) look at, the same shape the table page gives them
            "var settings = " . CJavaScript::encode(json_encode($account_settings)) . ";",
        ), 'universal_order');

        $this->render('index', [
            'merchant' => $merchant_public,
        ]);
    }

    // where an order is: unpaid and cancelled come from the order, the rest from its kitchen tickets
    private function orderState($order, $kots)
    {
        // the restaurant can also void or reject the order (kitchen "Cancel KOT", POS): the customer sees it as cancelled
        $stopped = ['cancelled', 'voided', 'rejected'];
        if (in_array($order['flow_status'], $stopped, true) || in_array($order['status'], $stopped, true)) {
            return 'cancelled';
        }
        if (in_array($order['flow_status'], ['awaiting_payment', 'payment_due'], true) && $order['payment_status'] !== 'paid') {
            return 'waiting_payment';
        }
        // every ticket voided (all items voided one by one): nothing is left to prepare
        $dead = ['voided', 'cancelled', 'wasted'];
        if ($kots && !array_diff($kots, $dead)) {
            return 'cancelled';
        }
        $kots = array_values(array_diff($kots, $dead));
        if ($kots) {
            $open = array_diff($kots, ['served', 'completed']);
            if (!$open) {
                return 'completed';
            }
            if (!array_diff($open, ['ready'])) {
                return 'ready';
            }
            if (array_intersect($open, ['preparing', 'ready']) || count($open) < count($kots)) {
                return 'preparing';
            }
        }
        return 'received';
    }

    private function stateLabels()
    {
        return [
            'waiting_payment' => qt("Waiting for payment"),
            'received' => qt("Order received"),
            'preparing' => qt("Preparing your order"),
            'ready' => qt("Ready"),
            'completed' => qt("Completed"),
            'cancelled' => qt("Cancelled"),
        ];
    }

    // My Orders (qr/my-orders/<merchant_uuid>): the orders this browser placed, active ones first. The browser
    // sends the tracking tokens it remembers (?tokens=a,b,c, at most 10) and the server answers only for the
    // Universal QR orders of this restaurant. ?format=json is what the page and the menu header ask.
    public function actionOrders($merchant_uuid = '')
    {
        $this->initSettings();
        try {
            $merchant = CMerchants::fetchMerchant($merchant_uuid, 'merchant_uuid');
        } catch (Exception $e) {
            $this->renderState(qt("Invalid QR Code"), qt("This QR code is not valid. Please ask a staff member for help."));
            return;
        }

        if (Yii::app()->request->getQuery('format') === 'json') {
            $tokens = array_slice(array_filter(array_unique(explode(',', (string) Yii::app()->request->getQuery('tokens', ''))), function ($token) {
                return preg_match('/^[A-Za-z0-9]{16,64}$/', $token) === 1;
            }), 0, 10);
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store');
            echo CJSON::encode(['code' => 1, 'details' => $this->ordersData((int) $merchant['merchant_id'], $tokens, $this->loggedInClientId())]);
            Yii::app()->end();
        }

        $this->pageTitle = $merchant['restaurant_name'];
        $this->render('orders', [
            'merchant_name' => $merchant['restaurant_name'],
            'initials' => $merchant['initials'],
            'logo_url' => $merchant['logo_url'],
            // null when the restaurant has not uploaded a banner: the page then uses the plain header
            'banner_url' => $merchant['banner_url'],
            'subtitle' => t("Powered by Karenderia"),
            'menu_url' => Yii::app()->createAbsoluteUrl("/qr/order/{$merchant['merchant_uuid']}"),
            'status_url' => Yii::app()->createAbsoluteUrl("/qr/order-status") . '/',
        ]);
    }

    // one short row per remembered order, in 3 queries whatever the number of orders
    // the account of the customer when the request carries a valid user token (the same X-Customer-Token the
    // table page's panels send), 0 for a guest
    private function loggedInClientId()
    {
        $token = trim((string) ($_SERVER['HTTP_X_CUSTOMER_TOKEN'] ?? ''));
        if ($token === '') {
            return 0;
        }
        try {
            $profile = CTableOrder::validateUserToken($token);
            return $profile ? (int) $profile->client_id : 0;
        } catch (Exception $e) {
            return 0;
        }
    }

    private function ordersData($merchant_id, $tokens, $client_id = 0)
    {
        $result = ['active' => [], 'recent' => []];
        if (!$tokens && $client_id <= 0) {
            return $result;
        }
        $db = Yii::app()->db;
        $marks = [];
        $params = [':merchant_id' => $merchant_id];
        // a logged in customer sees the account's orders only; the tokens a browser remembers are for guests
        if ($client_id > 0) {
            $tokens = [];
        }
        foreach (array_values($tokens) as $i => $token) {
            $marks[] = ":t{$i}";
            $params[":t{$i}"] = $token;
        }
        // a guest: this browser's orders (by token); a logged in customer: the account's orders of the last 24 hours
        $match = [];
        if ($marks) {
            $match[] = "c.customer_token IN (" . implode(',', $marks) . ")";
        }
        if ($client_id > 0) {
            $match[] = "(o.client_id = :client_id AND o.date_created >= DATE_SUB(NOW(), INTERVAL 24 HOUR))";
            $params[':client_id'] = $client_id;
        }
        $orders = $db->createCommand("
        SELECT c.customer_token, o.order_id, o.merchant_id, o.status, o.flow_status, o.payment_status, o.service_code,
        o.queue_number, o.display_order_code, o.total
        FROM {{table_session_customer}} c
        INNER JOIN {{ordernew}} o ON o.table_session_id = c.session_id
        INNER JOIN {{ordernew_meta}} m ON m.order_id = o.order_id AND m.meta_name = 'qr_universal'
        WHERE (" . implode(' OR ', $match) . ") AND o.merchant_id = :merchant_id
        ORDER BY o.order_id DESC LIMIT 30
        ")->queryAll(true, $params);
        if (!$orders) {
            return $result;
        }

        // payments that waited too long are cancelled first (then the list is read again)
        $due = [];
        foreach ($orders as $row) {
            if (in_array($row['flow_status'], ['awaiting_payment', 'payment_due'], true) && $row['payment_status'] !== 'paid') {
                $due[] = (int) $row['order_id'];
            }
        }
        if ($due && CUniversalQr::expireUnpaid($due)) {
            $orders = $db->createCommand("
            SELECT c.customer_token, o.order_id, o.merchant_id, o.status, o.flow_status, o.payment_status, o.service_code,
            o.queue_number, o.display_order_code, o.total
            FROM {{table_session_customer}} c
            INNER JOIN {{ordernew}} o ON o.table_session_id = c.session_id
            INNER JOIN {{ordernew_meta}} m ON m.order_id = o.order_id AND m.meta_name = 'qr_universal'
            WHERE (" . implode(' OR ', $match) . ") AND o.merchant_id = :merchant_id
            ORDER BY o.order_id DESC LIMIT 30
            ")->queryAll(true, $params);
        }

        $ids = array_map('intval', array_column($orders, 'order_id'));
        $kots = [];
        $rows = $db->createCommand("
        SELECT order_id, kot_status FROM {{kot_tickets}}
        WHERE order_id IN (" . implode(',', $ids) . ")
        ")->queryAll();
        foreach ($rows as $row) {
            $kots[(int) $row['order_id']][] = $row['kot_status'];
        }

        // the photo of the first item of each order, and how the waiting ones are to be paid
        $photos = [];
        $rows = $db->createCommand("
        SELECT i.order_id, t.photo, t.path FROM {{ordernew_item}} i
        INNER JOIN {{item}} t ON t.item_id = i.item_id
        WHERE i.order_id IN (" . implode(',', $ids) . ") AND i.is_active = 1
        ORDER BY i.id
        ")->queryAll();
        foreach ($rows as $row) {
            if (!isset($photos[(int) $row['order_id']])) {
                $photos[(int) $row['order_id']] = CMedia::getImage($row['photo'], $row['path'], '@thumbnail', CommonUtility::getPlaceholderPhoto('item'));
            }
        }
        // the items of each order, a voided one stays (crossed out on the card, with its reason)
        $lines = [];
        $rows = $db->createCommand("
        SELECT i.order_id, i.qty, i.kot_status, i.void_reason, (SELECT item_name FROM {{item_translation}} WHERE item_id=i.item_id
            ORDER BY (language=:lang) DESC LIMIT 1) AS item_name
        FROM {{ordernew_item}} i
        WHERE i.order_id IN (" . implode(',', $ids) . ") AND (i.is_active = 1 OR i.kot_status IN ('voided','cancelled','wasted'))
        ORDER BY i.id
        ")->queryAll(true, [':lang' => Yii::app()->language]);
        foreach ($rows as $row) {
            $voided = in_array($row['kot_status'], CommonUtility::VoidStatus(), true);
            $lines[(int) $row['order_id']][] = [
                'qty' => (int) $row['qty'],
                'name' => (string) CommonUtility::safeDecode($row['item_name'] ?? ''),
                'voided' => $voided,
                'void_reason' => $voided ? (string) ($row['void_reason'] ?? '') : '',
            ];
        }
        $counter = $db->createCommand("
        SELECT order_id FROM {{ordernew_meta}}
        WHERE order_id IN (" . implode(',', $ids) . ") AND meta_name = 'qr_payment_method' AND meta_value = 'counter'
        ")->queryColumn();

        $refunds = $this->refundLinesOf($ids);
        $service_names = CUniversalQr::serviceList()[0];
        $labels = $this->stateLabels();
        foreach ($orders as $order) {
            $state = $this->orderState($order, $kots[(int) $order['order_id']] ?? []);
            $note = '';
            if ($state === 'waiting_payment') {
                $note = in_array($order['order_id'], $counter) ? qt("Please complete the payment at the counter using your queue number.")
                    : qt("Please complete your payment online so your order can be prepared.");
            } elseif ($state === 'ready') {
                $note = qt("Your order is ready. Please collect it at the counter.");
            }
            $queue = (int) $order['queue_number'];
            $row = [
                'token' => $order['customer_token'],
                'display_order' => "{$order['display_order_code']}-{$order['order_id']}",
                'queue_number' => $queue > 0 ? str_pad((string) $queue, 3, "0", STR_PAD_LEFT) : '',
                'service_name' => $service_names[$order['service_code']] ?? ucfirst((string) $order['service_code']),
                'state' => $state,
                'state_label' => $labels[$state],
                'note' => $note,
                'image' => $photos[(int) $order['order_id']] ?? CommonUtility::getPlaceholderPhoto('item'),
                'total' => Price_Formatter::formatNumber($order['total']),
                'items' => $lines[(int) $order['order_id']] ?? [],
                'refunds' => $refunds[(int) $order['order_id']] ?? [],
            ];
            $result[in_array($state, ['completed', 'cancelled'], true) ? 'recent' : 'active'][] = $row;
        }
        return $result;
    }

    // Order status page (qr/order-status/<tracking_token>): shows where the order is. The token is the random
    // customer token of the order's own session, so the link cannot be guessed from the order number.
    // The page asks the same address with ?format=json to refresh itself.
    public function actionStatus($token = '')
    {
        $this->initSettings();
        $data = $this->statusData((string) $token);

        if (Yii::app()->request->getQuery('format') === 'json') {
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store');
            // "View order details": the full order, asked only when the customer opens it (the page refreshes every
            // 10 seconds, this is too much to send each time)
            if (Yii::app()->request->getQuery('details')) {
                $details = $data ? $this->orderDetails((string) $token) : null;
                echo CJSON::encode(['code' => $details ? 1 : 2, 'details' => $details]);
                Yii::app()->end();
            }
            echo CJSON::encode(['code' => $data ? 1 : 2, 'details' => $data]);
            Yii::app()->end();
        }
        if (!$data) {
            $this->renderState(qt("Order not found"), qt("We could not find this order. Please ask a staff member for help."));
            return;
        }
        $this->pageTitle = $data['merchant_name'];
        $this->render('status', ['data' => $data]);
    }

    // The whole order for the status page's "View order details": items with size, add-ons and notes, the price lines
    // (voucher, points, fees, tax, tip, total), who it is for, how it is paid. Same data the table page's order screen
    // and receipt are made from.
    private function orderDetails($token)
    {
        $db = Yii::app()->db;
        $order = $db->createCommand("
        SELECT o.order_id, o.order_uuid, o.date_created FROM {{table_session_customer}} c
        INNER JOIN {{ordernew}} o ON o.table_session_id = c.session_id
        WHERE c.customer_token = :token ORDER BY o.order_id DESC LIMIT 1
        ")->queryRow(true, [':token' => $token]);
        if (!$order) {
            return null;
        }
        $meta = COrders::getAttributesAll((int) $order['order_id'], ['qr_universal', 'qr_payment_method', 'qr_payment_timing']);
        if (empty($meta['qr_universal'])) {
            return null;
        }
        try {
            $model = COrders::get($order['order_uuid']);
            if (!empty($model->base_currency_code)) {
                Price_Formatter::init($model->base_currency_code);
            }
            COrders::getContent($order['order_uuid'], Yii::app()->language);
            $items = COrders::getItems();
            $summary = COrders::getSummary();
            $order_info = COrders::orderInfo(Yii::app()->language, date("Y-m-d"));
            $info = $order_info['order_info'] ?? [];
        } catch (Exception $e) {
            return null;
        }

        $rows = [];
        foreach ((array) $items as $item) {
            $addons = [];
            foreach ((array) ($item['addons'] ?? []) as $group) {
                foreach ((array) ($group['addon_items'] ?? []) as $addon) {
                    $addons[] = ['name' => (string) CommonUtility::safeDecode($addon['sub_item_name'] ?? ''), 'qty' => (int) ($addon['qty'] ?? 1)];
                }
            }
            $rows[] = [
                'name' => (string) CommonUtility::safeDecode($item['item_name'] ?? ''),
                'size' => (string) ($item['price']['size_name'] ?? ''),
                'qty' => (int) ($item['qty'] ?? 1),
                'price' => (string) ($item['price']['pretty_total_after_discount'] ?? ''),
                'addons' => $addons,
                'notes' => (string) ($item['special_instructions'] ?? ''),
                'image' => (string) ($item['url_image'] ?? ''),
                'voided' => !empty($item['is_crossed_out']),
                'void_reason' => !empty($item['is_crossed_out']) ? (string) ($item['void_reason'] ?? '') : '',
            ];
        }

        $lines = [];
        foreach ((array) $summary as $line) {
            $lines[] = ['name' => (string) ($line['name'] ?? ''), 'value' => (string) ($line['value'] ?? ''), 'type' => (string) ($line['type'] ?? '')];
        }

        $method = $meta['qr_payment_method'] ?? '';
        if ($method === 'wallet') {
            $payment = qt("Wallet");
        } elseif ($method === 'online') {
            $payment = !empty($info['payment_name1']) ? (string) $info['payment_name1'] : qt("Online payment");
        } elseif ($method === 'counter') {
            $payment = ($meta['qr_payment_timing'] ?? '') === 'later' ? qt("Pay later at the counter") : qt("Pay at the counter");
        } else {
            $payment = (string) ($info['payment_name1'] ?? '');
        }

        return [
            'placed_on' => !empty($order['date_created']) ? Date_Formatter::dateTime($order['date_created'], "dd MMM yyyy h:mm a", true) : '',
            'customer_name' => (string) ($info['customer_name'] ?? ''),
            'contact_number' => (string) ($info['contact_number'] ?? ''),
            'contact_email' => (string) ($info['contact_email'] ?? ''),
            'payment' => $payment,
            'refunds' => $this->refundLines((int) $order['order_id']),
            'items' => $rows,
            'summary' => $lines,
            'notes' => (string) ($info['order_notes'] ?? ''),
        ];
    }

    // money given back for a paid order (wallet or gateway), one line per kind: [{kind: wallet|original|pending, amount}];
    // a counter / cash refund is staff handing money over, not shown
    private function refundLines($order_id)
    {
        return $this->refundLinesOf([(int) $order_id])[(int) $order_id] ?? [];
    }

    // the same for several orders at once (My Orders): [order_id => lines]
    private function refundLinesOf(array $order_ids)
    {
        $order_ids = array_values(array_filter(array_map('intval', $order_ids)));
        $result = [];
        if (!$order_ids) {
            return $result;
        }
        $rows = Yii::app()->db->createCommand("
        SELECT order_id, payment_code, status, SUM(trans_amount) AS amount FROM {{ordernew_transaction}}
        WHERE order_id IN (" . implode(',', $order_ids) . ") AND transaction_name IN ('full_refund','partial_refund','refund') AND status IN ('paid','unpaid')
        GROUP BY order_id, payment_code, status
        ")->queryAll();
        $offline = (array) CPayments::getPaymentTypeOnline(0);
        foreach ($rows as $row) {
            if (array_key_exists($row['payment_code'], $offline) || (float) $row['amount'] <= 0) {
                continue;
            }
            $kind = $row['status'] === 'unpaid' ? 'pending' : ($row['payment_code'] === CDigitalWallet::transactionName() ? 'wallet' : 'original');
            $result[(int) $row['order_id']][] = ['kind' => $kind, 'amount' => Price_Formatter::formatNumber($row['amount'])];
        }
        return $result;
    }

    // everything the status page shows, or null when the token is not a Universal QR order
    private function statusData($token)
    {
        if (!preg_match('/^[A-Za-z0-9]{16,64}$/', $token)) {
            return null;
        }
        $db = Yii::app()->db;
        $session_id = (int) $db->createCommand("
        SELECT session_id FROM {{table_session_customer}} WHERE customer_token=:token LIMIT 1
        ")->queryScalar([':token' => $token]);
        if ($session_id <= 0) {
            return null;
        }
        $order = $db->createCommand("
        SELECT order_id, order_uuid, merchant_id, status, flow_status, payment_status, service_code, queue_number,
        display_order_code, total
        FROM {{ordernew}} WHERE table_session_id=:session_id ORDER BY order_id DESC LIMIT 1
        ")->queryRow(true, [':session_id' => $session_id]);
        if (!$order) {
            return null;
        }
        $order_id = (int) $order['order_id'];
        // a payment that waited too long is cancelled now, so this page never shows it as still waiting
        if (in_array($order['flow_status'], ['awaiting_payment', 'payment_due'], true) && $order['payment_status'] !== 'paid' && CUniversalQr::expireUnpaid([$order_id])) {
            $order = $db->createCommand("
            SELECT order_id, order_uuid, merchant_id, status, flow_status, payment_status, service_code, queue_number,
            display_order_code, total FROM {{ordernew}} WHERE order_id=:order_id
            ")->queryRow(true, [':order_id' => $order_id]);
        }
        $meta = COrders::getAttributesAll($order_id, ['qr_universal', 'qr_payment_method', 'qr_expired']);
        if (empty($meta['qr_universal'])) {
            return null;
        }

        $merchant_id = (int) $order['merchant_id'];
        $merchant = CMerchants::fetchMerchant($merchant_id);

        $kots = $db->createCommand("
        SELECT kot_status FROM {{kot_tickets}}
        WHERE order_id=:order_id
        ")->queryColumn([':order_id' => $order_id]);
        $state = $this->orderState($order, $kots);
        $labels = $this->stateLabels();
        $steps = [];
        if (!in_array($state, ['cancelled', 'waiting_payment'], true)) {
            $position = ['received' => 1, 'preparing' => 2, 'ready' => 3, 'completed' => 4];
            $step_labels = [
                'received' => qt("Received"), 'preparing' => qt("Preparing"), 'ready' => qt("Ready"), 'completed' => qt("Completed"),
            ];
            foreach ($step_labels as $key => $label) {
                $steps[] = ['label' => $label, 'done' => $position[$key] <= $position[$state]];
            }
        }

        $service_list = CUniversalQr::serviceList();
        $service_name = $service_list[0][$order['service_code']] ?? ucfirst((string) $order['service_code']);
        $settings = CUniversalQr::get($merchant_id, $service_list[0]);

        $items = $db->createCommand("
        SELECT i.qty, i.kot_status, i.void_reason, (SELECT item_name FROM {{item_translation}} WHERE item_id=i.item_id
            ORDER BY (language=:lang) DESC LIMIT 1) AS item_name, t.photo, t.path
        FROM {{ordernew_item}} i LEFT JOIN {{item}} t ON t.item_id = i.item_id
        WHERE i.order_id=:order_id AND (i.is_active=1 OR i.kot_status IN ('voided','cancelled','wasted')) ORDER BY i.id
        ")->queryAll(true, [':order_id' => $order_id, ':lang' => Yii::app()->language]);

        $queue = (int) $order['queue_number'];
        return [
            'merchant_name' => $merchant['restaurant_name'],
            'initials' => $merchant['initials'],
            'logo_url' => $merchant['logo_url'],
            'subtitle' => t("Powered by Karenderia"),
            'display_order' => "{$order['display_order_code']}-{$order_id}",
            'queue_number' => $queue > 0 ? str_pad((string) $queue, 3, "0", STR_PAD_LEFT) : '',
            'service_name' => $service_name,
            'state' => $state,
            'state_label' => $labels[$state],
            'steps' => $steps,
            'paid' => $order['payment_status'] === 'paid',
            'total' => Price_Formatter::formatNumber($order['total']),
            'items' => array_map(function ($row) {
                return [
                    'qty' => (int) $row['qty'],
                    'name' => (string) CommonUtility::safeDecode(($row['item_name'] ?? '')),
                    'image' => CMedia::getImage($row['photo'], $row['path'], '@thumbnail', CommonUtility::getPlaceholderPhoto('item')),
                    'voided' => in_array($row['kot_status'], CommonUtility::VoidStatus(), true),
                    'void_reason' => in_array($row['kot_status'], CommonUtility::VoidStatus(), true) ? (string) ($row['void_reason'] ?? '') : '',
                ];
            }, $items),
            // not while the order waits for its payment (nothing is being prepared yet), nor when cancelled
            'instruction' => in_array($state, ['cancelled', 'waiting_payment'], true) ? '' : (string) ($settings['instructions'][$order['service_code']] ?? ''),
            // Order Status settings: the page refreshes itself (live) and tells the customer when the order is ready
            'notify_ready' => !empty($settings['order_status']['notify_ready']),
            'live' => !empty($settings['order_status']['show_live_status']) || !empty($settings['order_status']['notify_ready']),
            'expired' => $state === 'cancelled' && !empty($meta['qr_expired']),
            'refunds' => $this->refundLines($order_id),
            'pay_at_counter' => $state === 'waiting_payment' && ($meta['qr_payment_method'] ?? '') === 'counter',
            'pay_url' => $state === 'waiting_payment' && ($meta['qr_payment_method'] ?? '') !== 'counter'
                ? Yii::app()->createAbsoluteUrl("/qr/pay/{$order['order_uuid']}") : '',
            'menu_url' => Yii::app()->createAbsoluteUrl("/qr/order/{$merchant['merchant_uuid']}"),
        ];
    }

    // Customer wording for the service cards. Cosmetic only: which services are offered never
    // depends on this list. A service without an entry (for example one the admin adds later)
    // gets the generic text of its flow profile.
    private function serviceCopy($code, $profile)
    {
        $copy = [
            'dinein' => [
                'description' => qt("Order and enjoy your meal at our restaurant."),
                'features' => [
                    ['icon' => 'utensils', 'text' => qt("Full menu")],
                    ['icon' => 'users', 'text' => qt("Great for groups")],
                ],
            ],
            'takeout' => [
                'description' => qt("Order for pickup and enjoy it on the go."),
                'features' => [
                    ['icon' => 'shopping-bag', 'text' => qt("Quick pickup")],
                    ['icon' => 'car', 'text' => qt("Perfect for busy days")],
                ],
            ],
            'pickup' => [
                'description' => qt("Order ahead and pick it up when it's ready."),
                'features' => [
                    ['icon' => 'shopping-bag', 'text' => qt("Quick pickup")],
                    ['icon' => 'clock', 'text' => qt("Skip the wait")],
                ],
            ],
            'delivery' => [
                'description' => qt("Get your order delivered to your door."),
                'features' => [
                    ['icon' => 'truck', 'text' => qt("To your door")],
                    ['icon' => 'map-pin', 'text' => qt("Choose your address")],
                ],
            ],
        ];
        if (isset($copy[$code])) {
            return $copy[$code];
        }
        return [
            'description' => $profile === 'address'
                ? qt("Get your order delivered to your door.")
                : qt("Place your order and we'll have it ready for you."),
            'features' => [],
        ];
    }

    // optional customer account (login / sign up): the options the table page's panels read, built the way the table
    // controller builds them
    private function accountSettings($merchant_id)
    {
        $p = Yii::app()->params['settings'] ?? [];

        $points_enabled = !empty($p['points_enabled']) && $p['points_enabled'] == 1;
        $points_use_thresholds = !empty($p['points_use_thresholds']) && $p['points_use_thresholds'] == 1;
        if ($points_enabled && ($meta = AR_merchant_meta::getValue($merchant_id, 'loyalty_points'))) {
            $points_enabled = $meta['meta_value'] == 1;
        }
        $wallet_enabled = !empty($p['digitalwallet_enabled']) && $p['digitalwallet_enabled'] == 1;

        $google_enabled = !empty($p['google_login_enabled']);
        $fb_flag = !empty($p['fb_flag']);
        $fb_app_id = $p['fb_app_id'] ?? '';
        $apple_enabled = !empty($p['web_enabled_apple_login']);

        $merchant_options = OptionsTools::find(['merchant_enabled_voucher'], $merchant_id);

        return [
            'points_enabled' => $points_enabled,
            'points_use_thresholds' => $points_use_thresholds,
            'wallet_enabled' => $wallet_enabled,
            'enabled_voucher' => (bool) ($merchant_options['merchant_enabled_voucher'] ?? false),
            'has_social_login' => $google_enabled || (bool) $fb_app_id,
            'social_google_enabled' => $google_enabled,
            'social_google_client_id' => $p['google_client_id'] ?? '',
            'social_fb_enabled' => $fb_flag,
            'social_fb_appid' => $fb_app_id,
            'social_apple_enabled' => $apple_enabled,
            'app_apple_app_id' => $p['app_apple_app_id'] ?? '',
            'apple_redirect' => websiteUrl() . "/account/apple_callback",
        ];
    }

    private function registerAppScripts($account)
    {
        $module = "/protected/modules/tableorder";

        // the social login scripts define what the login panel uses, so they come first
        if ($account['social_google_enabled']) {
            CommonUtility::registerExternalScript("https://accounts.google.com/gsi/client");
            CommonUtility::registerCodeScript("social-google", $module);
        }
        if ($account['social_fb_enabled']) {
            CommonUtility::registerExternalScript("https://connect.facebook.net/en_US/sdk.js");
            CommonUtility::registerCodeScript("social-facebook", $module);
        }
        if ($account['social_apple_enabled']) {
            CommonUtility::registerExternalScript("https://appleid.cdn-apple.com/appleauth/static/jsapi/appleid/1/en_US/appleid.auth.js");
            CommonUtility::registerCodeScript("social-apple", $module);
        }

        foreach ([
            "axios-interceptors", "tableOrderApi", "bottom-sheet", "category-tabs", "recommended-items",
            "item-details", "menu-items", "search-food", "cart", "cart-details", "universal-customer-info",
            "universal-payment", "universal-adjustments", "universal-place-order",
            "receipt", "login-modal", "profile", "user-orders", "user-wallet", "user-points", "user-coupons",
            "user-favorites", "user-notifications",
            "universal-app",
        ] as $script) {
            CommonUtility::registerCodeScript($script, $module);
        }
    }

    private function renderState($title, $message)
    {
        $this->render('/default/error', ['title' => $title, 'message' => $message]);
    }

    private function renderClosed($availability)
    {
        $detail = $availability['detail'];
        switch ($availability['reason']) {
            case 'holiday':
                $message = $detail !== '' ? t("Were on holidays") . " : " . $detail : qt("This restaurant is closed today.");
                break;
            case 'paused':
                $message = $detail !== '' ? $detail : qt("This restaurant is not taking orders right now.");
                break;
            default:
                $message = $detail !== '' ? $detail : qt("This restaurant is closed right now.");
        }
        $this->renderState(qt("We're Closed"), $message);
    }
}
