<?php
require_once Yii::getPathOfAlias('backend_webroot') . DIRECTORY_SEPARATOR . 'protected/vendor/php-jwt/vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class DefaultController extends TableOrderController
{

    public function actionStart()
    {

        $table_id = $this->table['table_id'] ?? '';
        $table_uuid = $this->table['table_uuid'] ?? '';
        $table_status = $this->table['status'] ?? '';
        $merchant_id = $this->merchant['merchant_id'] ?? '';

        //$tableStatus = ['occupied', 'cleaning', 'unavailable'];
        $tableStatus = ['cleaning', 'unavailable'];

        if (in_array($table_status, $tableStatus)) {
            // if ($table_status == "occupied") {
            //     //$this->redirect($this->createUrl("/qr/join/$table_uuid"));
            // } else {
            //     $this->redirect($this->createUrl("/qr/unavailable/$table_uuid"));
            // }
            $this->redirect($this->createUrl("/qr/unavailable/{$table_uuid}?status={$table_status}"));
        }

        ScriptUtility::registerScript(array(
            "var table_id = " . CJavaScript::encode($table_id) . ";",
            "var merchant_id = " . CJavaScript::encode($merchant_id) . ";",
        ), 'join-app');

        CommonUtility::registerCodeScript("axios-interceptors", "/protected/modules/tableorder");
        CommonUtility::registerCodeScript("start", "/protected/modules/tableorder");
        $this->render("start", [
            'start_label' => t("Starting session for Table #{table_id}", [
                '{table_id}' => $this->table['table_prefix'] . "-" . $this->table['table_name']
            ])
        ]);
    }

    public function actionJoin($table_uuid = '')
    {
        $table_id = $this->table['table_id'] ?? null;
        $merchant_id = $this->table['merchant_id'] ?? null;
        $redirect = Yii::app()->createUrl("/qr/start/$table_uuid");

        ScriptUtility::registerScript(array(
            "var redirect = " . CJavaScript::encode($redirect) . ";",
        ), 'closed');

        try {
            CTableOrder::getActiveTableSession([
                'table_id' => $table_id,
                'merchant_id' => $merchant_id,
                'status' => "active"
            ]);
        } catch (Exception $e) {
            CommonUtility::registerCodeScript("closed", "/protected/modules/tableorder");
            $this->render("errors", [
                'title' => t("Something Went Wrong"),
                'message' => $e->getMessage()
            ]);
            Yii::app()->end();
        }

        CommonUtility::registerCodeScript("axios-interceptors", "/protected/modules/tableorder");
        CommonUtility::registerCodeScript("join", "/protected/modules/tableorder");

        try {
            $tables = CBooking::fetchTable($table_id, 'table_id');
        } catch (Exception $e) {
            CommonUtility::registerCodeScript("closed", "/protected/modules/tableorder");
            $this->render("errors", [
                'title' => t("Something Went Wrong"),
                'message' => $e->getMessage()
            ]);
            Yii::app()->end();
        }

        $this->render("join", [
            'join_label' => t("Join Table #{table_id}", [
                '{table_id}' => $tables['table_prefix'] . "-" . $tables['table_name']
            ])
        ]);
    }

    public function actionInvite()
    {
        $invite_token = Yii::app()->request->getQuery('table_uuid', null);

        if (empty($invite_token)) {
            $this->render("error", [
                'title' => t("Invalid or Expired Link"),
                'message' => t("This invite link is invalid or has expired. Please ask your host for a new link or scan the table QR code directly.")
            ]);
            Yii::app()->end();
        }

        $invite_resp = CTableOrder::fetchSessionInvite($invite_token, 'active', 'invite_token');
        if (!$invite_resp) {
            $this->render("error", [
                'title' => t("Invalid or Expired Link"),
                'message' => t("This invite link is invalid or has expired. Please ask your host for a new link or scan the table QR code directly.")
            ]);
            Yii::app()->end();
        }

        $invite_id = $invite_resp['invite_id'];
        $expires_at = $invite_resp['expires_at'];
        $invite_status = $invite_resp['status'];
        $session_id = $invite_resp['session_id'];

        if ($invite_status != "active") {
            $this->render("error", [
                'title' => t("Invalid or Expired Link"),
                'message' => t("This invite link is invalid or has expired. Please ask your host for a new link or scan the table QR code directly.")
            ]);
            Yii::app()->end();
        }

        if ($expires_at !== null && strtotime($expires_at) <= time()) {
            Yii::app()->db->createCommand("
                UPDATE {{table_session_invite}} SET status=:status WHERE invite_id=:invite_id
                ")->execute([
                ':status' => 'expired',
                ':invite_id' => (int)$invite_id
            ]);
            $this->render("error", [
                'title' => t("Invalid or Expired Link"),
                'message' => t("This invite link is invalid or has expired. Please ask your host for a new link or scan the table QR code directly.")
            ]);
            Yii::app()->end();
        }

        try {
            $table_session = CTableOrder::fetchSession($session_id);
            if ($table_session['status'] != 'active') {
                $this->render("error", [
                    'title' => t("Table Session Closed"),
                    'message' => t("This dining session has already ended. Please scan the table QR code to start a new session.")
                ]);
                Yii::app()->end();
            }

            $merchant_id = $table_session['merchant_id'];
            $table_id = $table_session['table_id'];
            $merchant = CMerchants::fetchMerchant($merchant_id);
            $table = CBooking::fetchTable($table_id, 'table_id');
            $restaurant_slug = $merchant['restaurant_slug'] ?? '';
            $table_uuid = $table['table_uuid'] ?? '';

            $qr_url = $restaurant_slug . "/qr/" . $table_uuid;

            ScriptUtility::registerScript(array(
                "var invite_token = " . CJavaScript::encode($invite_token) . ";",
                "var qr_url = " . CJavaScript::encode($qr_url) . ";",
            ), 'invite-app');

            $join = qt("Join Table {table_name}", [
                '{table_name}' => $table['table_prefix'] . "-" . $table['table_name']
            ]);
            CommonUtility::registerCodeScript("invite", "/protected/modules/tableorder");

            $this->render("invite", [
                'join' => $join
            ]);
        } catch (Exception $e) {
            $this->render("error", [
                'title' => t("Something Went Wrong"),
                'message' => $e->getMessage()
            ]);
            Yii::app()->end();
        }
    }

    public function actionindex()
    {
        
        CommonUtility::registerCodeScript("axios-interceptors", "/protected/modules/tableorder");
        CommonUtility::registerCodeScript("tableOrderApi", "/protected/modules/tableorder");
        //CommonUtility::registerCodeScript("header", "/protected/modules/tableorder");
        
        $social_google_enabled = $this->settings['social_google_enabled'] ?? false;
        $fb_flag = !empty(Yii::app()->params['settings']['fb_flag']);
        $enabled_apple_login = !empty(Yii::app()->params['settings']['web_enabled_apple_login']);
        if($social_google_enabled){
            CommonUtility::registerExternalScript("https://accounts.google.com/gsi/client");
            CommonUtility::registerCodeScript("social-google", "/protected/modules/tableorder");
        }        
        if($fb_flag){
            CommonUtility::registerExternalScript("https://connect.facebook.net/en_US/sdk.js");
            CommonUtility::registerCodeScript("social-facebook", "/protected/modules/tableorder");
        }        
        if($enabled_apple_login){
            CommonUtility::registerExternalScript("https://appleid.cdn-apple.com/appleauth/static/jsapi/appleid/1/en_US/appleid.auth.js");
            CommonUtility::registerCodeScript("social-apple", "/protected/modules/tableorder");
        }        

        CommonUtility::registerCodeScript("receipt", "/protected/modules/tableorder");
        CommonUtility::registerCodeScript("relative-time", "/protected/modules/tableorder");
        CommonUtility::registerCodeScript("call-request", "/protected/modules/tableorder");
        CommonUtility::registerCodeScript("call-special-request", "/protected/modules/tableorder");
        CommonUtility::registerCodeScript("bottom-sheet", "/protected/modules/tableorder");
        CommonUtility::registerCodeScript("category-tabs", "/protected/modules/tableorder");
        CommonUtility::registerCodeScript("promo-banner", "/protected/modules/tableorder");
        CommonUtility::registerCodeScript("recommended-items", "/protected/modules/tableorder");
        CommonUtility::registerCodeScript("item-details", "/protected/modules/tableorder");
        CommonUtility::registerCodeScript("menu-items", "/protected/modules/tableorder");
        CommonUtility::registerCodeScript("cart", "/protected/modules/tableorder");
        CommonUtility::registerCodeScript("cart-details", "/protected/modules/tableorder");
        CommonUtility::registerCodeScript("active-order", "/protected/modules/tableorder");
        CommonUtility::registerCodeScript("order-details", "/protected/modules/tableorder");
        CommonUtility::registerCodeScript("login-modal", "/protected/modules/tableorder");
        CommonUtility::registerCodeScript("profile", "/protected/modules/tableorder");
        CommonUtility::registerCodeScript("user-orders", "/protected/modules/tableorder");
        CommonUtility::registerCodeScript("user-wallet", "/protected/modules/tableorder");
        CommonUtility::registerCodeScript("user-points", "/protected/modules/tableorder");
        CommonUtility::registerCodeScript("user-coupons", "/protected/modules/tableorder");
        CommonUtility::registerCodeScript("user-favorites", "/protected/modules/tableorder");
        CommonUtility::registerCodeScript("user-notifications", "/protected/modules/tableorder");
        CommonUtility::registerCodeScript("group-order", "/protected/modules/tableorder");
        CommonUtility::registerCodeScript("search-food", "/protected/modules/tableorder");
        CommonUtility::registerCodeScript("app", "/protected/modules/tableorder");

        $hour = (int)date('G');
        if ($hour >= 5 && $hour < 12) {
            $greeting = t('Good morning');
        } elseif ($hour >= 12 && $hour < 17) {
            $greeting = t('Good afternoon');
        } else {
            $greeting = t('Good evening');
        }

        $this->render('menu', [
            'greeting' => $greeting
        ]);
    }

    public function actionInvalid_session()
    {
        CommonUtility::registerCodeScript("closed", "/protected/modules/tableorder");
        $error = Yii::app()->request->getQuery('error', null);
        $this->render("errors", [
            'title' => t("Invalid Session"),
            'message' => $error ? CHtml::encode($error) : t("Your table session is invalid or has expired. Please re-scan the QR code on your table to continue.")
        ]);
    }

    public function actionPaymentsuccess($order_uuid = '')
    {
        try {
            $orders = COrders::fetchOrder($order_uuid);
            $order_id = $orders['order_id'];
            $data = [
                'total' => Price_Formatter::formatNumber($orders['total']),
                'display_order_number' => $orders['display_order_number'],
                'payment_code' => $orders['payment_code'],
                'date_created' => Date_Formatter::dateTime($orders['date_created']),
                'flow_status' => $orders['flow_status'],
                'payment_status' => $orders['payment_status']
            ];

            $attributes = COrders::getAttributesAll($order_id, ['table_display_name', 'table_uuid', 'qr_universal']);
            $table_uuid = $attributes['table_uuid'] ?? '';
            $data['table_display_name'] = $attributes['table_display_name'] ?? '';

            // Universal QR order (no table): the customer needs the queue number and a way back to the menu
            $universal_url = '';
            if (!empty($attributes['qr_universal'])) {
                $merchant_row = CMerchants::fetchMerchant($orders['merchant_id']);
                $universal_url = Yii::app()->createAbsoluteUrl("/qr/order/{$merchant_row['merchant_uuid']}");
                $data['universal'] = true;
                $tracking_token = (string) Yii::app()->db->createCommand("
                SELECT c.customer_token FROM {{table_session_customer}} c
                INNER JOIN {{ordernew}} o ON o.table_session_id = c.session_id
                WHERE o.order_id=:order_id LIMIT 1
                ")->queryScalar([':order_id' => (int) $order_id]);
                $data['tracking_url'] = $tracking_token !== '' ? Yii::app()->createAbsoluteUrl("/qr/order-status/{$tracking_token}") : '';
                $data['queue_number'] = (int) Yii::app()->db->createCommand("
                SELECT queue_number FROM {{ordernew}} WHERE order_id=:order_id
                ")->queryScalar([':order_id' => (int) $order_id]);
            }

            $payment_history = COrders::paymentHistory($order_id);
            if ($payment_history) {
                $payment_code = $payment_history[0]['payment_code'] ?? '';
                if ($payment_code == "digital_wallet") {
                    $data['payment_name'] = t("Digital Wallet");
                } else {
                    $payment = CPayments::fetchPaymentByCode($payment_code);
                    $data['payment_name'] = $payment['payment_name'] ?? $payment_code;
                }
                $data['payment_code'] = $payment_code;
                $data['payment_reference'] = $payment_history[0]['payment_reference'] ?? '';
            }

            ScriptUtility::registerScript(array(
                "var order_uuid = " . CJavaScript::encode($order_uuid) . ";",
            ), 'payment-success');

            CommonUtility::registerCodeScript("receipt", "/protected/modules/tableorder");
            CommonUtility::registerCodeScript("bottom-sheet", "/protected/modules/tableorder");
            CommonUtility::registerCodeScript("payment-success", "/protected/modules/tableorder");


            $start_session_url = $universal_url !== '' ? $universal_url : Yii::app()->createAbsoluteUrl("/qr/start/{$table_uuid}");

            $this->render("payment-success", [
                'data' => $data,
                'start_session_url' => $start_session_url
            ]);
        } catch (Exception $e) {
            $this->render("error", [
                'title' => t("Something Went Wrong"),
                'message' => $e->getMessage()
            ]);
        }
    }

    public function actionOrderpaid($table_uuid = '')
    {
        $this->render("payment-paid", [
            'redirect' => Yii::app()->createUrl("/qr/start/$table_uuid")
        ]);
    }

    public function actionUnavailable($table_uuid = '')
    {
        $status =  Yii::app()->request->getQuery('status', null);
        if ($status == "cleaning") {
            $this->render("table-cleaning", [
                'redirect' => Yii::app()->createUrl("/qr/start/$table_uuid")
            ]);
        } else {
            $this->render("error", [
                'title' => t("Table is Unavailable"),
                'message' => t("")
            ]);
        }
    }

    public function actionclosed($table_uuid = '')
    {
        $redirect = Yii::app()->createUrl("/qr/start/$table_uuid");
        ScriptUtility::registerScript(array(
            "var redirect = " . CJavaScript::encode($redirect) . ";",
        ), 'closed');

        CommonUtility::registerCodeScript("closed", "/protected/modules/tableorder");
        $this->render('table-session-closed');
    }

    // A Universal QR order that was cancelled (the customer placed the cart again, so this older unpaid
    // order was replaced) must not take a payment
    private function isClosedUniversalOrder($order_id)
    {
        $meta = COrders::getAttributesAll($order_id, ['qr_universal']);
        if (empty($meta['qr_universal'])) {
            return false;
        }
        $flow_status = (string) Yii::app()->db->createCommand("
        SELECT flow_status FROM {{ordernew}} WHERE order_id=:order_id
        ")->queryScalar([':order_id' => (int) $order_id]);
        $configured = AR_admin_meta::getValue('status_cancel_order');
        return in_array($flow_status, ['cancelled', (string) ($configured['meta_value'] ?? 'cancelled')], true);
    }

    private function renderClosedOrder()
    {
        $this->render("error", [
            'title' => t("This order can no longer be paid"),
            'message' => t("This order was replaced by a newer one. Please go back to the menu and place your order again.")
        ]);
    }

    public function actionPay($order_uuid = '')
    {
        try {

            $currency_code = Yii::app()->request->getQuery('currency_code', null);
            $base_currency = Price_Formatter::$number_format['currency_code'];

            $orders = COrders::fetchOrder($order_uuid);
            $order_id = $orders['order_id'];
            $merchant_id = $orders['merchant_id'];

            if ($this->isClosedUniversalOrder($order_id)) {
                $this->renderClosedOrder();
                return;
            }

            $merchant = CMerchants::fetchMerchant($merchant_id);
            $restaurant_merchant_id = $merchant_id;
            $restaurant_type = $merchant['restaurant_type'];
            $parent_merchant_id = $merchant['parent_merchant_id'];
            $merchant_uuid = $merchant['merchant_uuid'];
            $restaurant_slug = $merchant['restaurant_slug'];

            if ($restaurant_type == "brand") {
                $restaurant_merchant_id = $parent_merchant_id;
                //$merchant = CMerchants::fetchMerchant($restaurant_merchant_id);
            }

            $meta = COrders::getAttributesAll($order_id, ['table_display_name', 'table_uuid']);
            $table_uuid = $meta['table_uuid'] ?? '';
            $table_display_name = $meta['table_display_name'] ?? '';

            $multicurrency_enabled = isset(Yii::app()->params['settings']['multicurrency_enabled']) ? Yii::app()->params['settings']['multicurrency_enabled'] : false;
            $multicurrency_enabled = $multicurrency_enabled == 1 ? true : false;
            $enabled_hide_payment = isset(Yii::app()->params['settings']['multicurrency_enabled_hide_payment']) ? Yii::app()->params['settings']['multicurrency_enabled_hide_payment'] : false;

            $hide_payment = $multicurrency_enabled == true ? ($enabled_hide_payment == 1 ? true : false) : false;

            if ($multicurrency_enabled) {
                $options_merchant = OptionsTools::find(['merchant_default_currency'], $merchant_id);
                $merchant_default_currency = isset($options_merchant['merchant_default_currency']) ? $options_merchant['merchant_default_currency'] : '';
                $merchant_default_currency = !empty($merchant_default_currency) ? $merchant_default_currency : $base_currency;
                $currency_code = !empty($currency_code) ? $currency_code : (empty($merchant_default_currency) ? $base_currency : $merchant_default_currency);
            }

            $params = [
                'order_uuid' => $orders['order_uuid'],
            ];

            $payment_list = [];
            try {
                $payment_list = CPayments::PaymentList($restaurant_merchant_id, false, $hide_payment, $currency_code, true, 1);
                foreach ($payment_list as &$items) {
                    $items['initial'] = CommonUtility::getInitials($items['payment_name']);
                    $params['payment_code'] = $items['payment_code'];
                    $items['payment_url'] = Yii::app()->createAbsoluteUrl("/qr/createpayment?" . http_build_query($params));
                }
            } catch (Exception $e) {
            }

            $back_url = Yii::app()->createAbsoluteUrl("/{$restaurant_slug}/qr/{$table_uuid}");
            // Universal QR order: no table to go back to, back is the restaurant's QR entry
            if ($table_uuid === '' && !empty(COrders::getAttributesAll($order_id, ['qr_universal'])['qr_universal'])) {
                $back_url = Yii::app()->createAbsoluteUrl("/qr/order/{$merchant_uuid}");
            }

            ScriptUtility::registerScript(array(
                "var payment_list = " . CJavaScript::encode(json_encode($payment_list)) . ";",
            ), 'pay');
            CommonUtility::registerCodeScript("pay", "/protected/modules/tableorder");

            $this->render('payment-selection', [
                'total' => Price_Formatter::formatNumber($orders['total']),
                'display_order_number' => $orders['display_order_number'],
                'table_display_name' => $table_display_name,
                'payment_list' => $payment_list,
                'back_url' => $back_url
            ]);
        } catch (Exception $e) {
            $this->render("error", [
                'title' => t("Something Went Wrong"),
                'message' => $e->getMessage()
            ]);
        }
    }

    public function actionCreatepayment()
    {
        try {

            $order_uuid = Yii::app()->request->getQuery('order_uuid', null);
            $payment_code = Yii::app()->request->getQuery('payment_code', null);
            if (!$payment_code) {
                $this->render("error", [
                    'title' => t("Something Went Wrong"),
                    'message' => t("Payment code is invalid")
                ]);
                Yii::app()->end();
            }
            $model = COrders::get($order_uuid);
            if ($this->isClosedUniversalOrder($model->order_id)) {
                $this->renderClosedOrder();
                return;
            }
            $params = [
                'order_uuid' => $order_uuid,
                'request_from' => 'web',
                'return_url' => Yii::app()->createAbsoluteUrl("/qr/verify-payment/{$order_uuid}"),
                'cancel_url' => Yii::app()->createAbsoluteUrl("/qr/pay/{$order_uuid}"),
            ];
            $model->payment_code = $payment_code;
            $model->scenario = "update_payment_code";
            if ($model->save()) {
                $redirect_url = Yii::app()->createUrl("/{$payment_code}/api/createcheckout?" . http_build_query($params));
                $this->redirect($redirect_url);
            } else {
                $this->render("error", [
                    'title' => t("Something Went Wrong"),
                    'message' => $e->getMessage()
                ]);
            }
        } catch (Exception $e) {
            $this->render("error", [
                'title' => t("Something Went Wrong"),
                'message' => $e->getMessage()
            ]);
        }
    }

    public function actionverifypayment($order_uuid = '')
    {
        try {

            $error = Yii::app()->request->getQuery('error', null);
            $orders = COrders::fetchOrder($order_uuid);
            $payment_code = $orders['payment_code'];
            $params = [
                'order_uuid' => $order_uuid,
                'payment_code' => $payment_code
            ];
            $retry_payment_url = Yii::app()->createAbsoluteUrl("qr/createpayment?" . http_build_query($params));
            $change_payment_url = Yii::app()->createAbsoluteUrl("qr/pay/{$order_uuid}");
            if ($error) {
                $this->render("payment-failed", [
                    'error_message' => $error,
                    'retry_payment_url' => $retry_payment_url,
                    'change_payment_url' => $change_payment_url
                ]);
                Yii::app()->end();
            }

            $payment_status = $orders['payment_status'];
            if ($payment_status == "paid") {
                $this->redirect(Yii::app()->createAbsoluteUrl("/qr/payment-success/{$order_uuid}"));
            } else {

                $payment_succes_url = Yii::app()->createAbsoluteUrl("/qr/payment-success/{$order_uuid}");
                $change_payment_url = Yii::app()->createAbsoluteUrl("qr/pay/{$order_uuid}");

                ScriptUtility::registerScript(array(
                    "var order_uuid = " . CJavaScript::encode($order_uuid) . ";",
                    "var payment_succes_url = " . CJavaScript::encode($payment_succes_url) . ";",
                ), 'verify-payment');
                CommonUtility::registerCodeScript("verify-payment", "/protected/modules/tableorder");

                $this->render("payment-pending", [
                    'change_payment_url' => $change_payment_url
                ]);
            }
        } catch (Exception $e) {
            $this->render("error", [
                'title' => t("Something Went Wrong"),
                'message' => $e->getMessage()
            ]);
        }
    }
}
// end class
