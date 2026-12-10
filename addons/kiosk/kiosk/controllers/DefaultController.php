<?php
require_once Yii::getPathOfAlias('backend_webroot') . DIRECTORY_SEPARATOR . 'protected/vendor/php-jwt/vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class DefaultController extends CController
{


    public function init()
    {
        parent::init();

        // Register scripts ONLY for UI controllers
        $this->registerModuleAssets();
    }


    protected function registerModuleAssets()
    {
        $cs = Yii::app()->clientScript;
        $baseUrl = Yii::app()->baseUrl;
        $moduleName = $this->module->id;
        $backAssetsUrl = $baseUrl . "/" . BACKOFFICE_FOLDER;
        $api_url = "$baseUrl/$moduleName/api/v1";
        $main_url = Yii::app()->createAbsoluteUrl("/");

        $v = YII_DEBUG ? time() : '1.0.1';
        $options = array('type' => 'module', 'defer' => 'defer');

        $assetsPath = Yii::getPathOfAlias('kiosk.assets');
        if (is_dir($assetsPath)) {
            $publishedAssetsUrl = Yii::app()->assetManager->publish($assetsPath, false, -1, YII_DEBUG);
            $cs->registerCssFile($publishedAssetsUrl . "/css/style.css?v=$v");
        }

        // Register Vendors
        $cs->registerScriptFile($backAssetsUrl . "/assets/vendor/lucide.min.js", CClientScript::POS_END);
        $cs->registerScriptFile($backAssetsUrl . "/assets/vendor/vue/vue.global.prod.js", CClientScript::POS_END);
        $cs->registerScriptFile($backAssetsUrl . "/assets/vendor/axios.min.js", CClientScript::POS_END);
        $cs->registerScriptFile($backAssetsUrl . "/assets/vendor/flowbite/flowbite.min.js", CClientScript::POS_END);
        $cs->registerScriptFile($backAssetsUrl . "/assets/vendor/v-money3.umd.js", CClientScript::POS_END);
        $cs->registerScriptFile($backAssetsUrl . "/assets/js/ko-utilities.js?v=$v", CClientScript::POS_END, $options);
        $cs->registerScriptFile($main_url . "/assets/vendor/jwt-decode.js", CClientScript::POS_END);

        ScriptUtility::registerScript(array(
            "var api_url = " . CJavaScript::encode($api_url) . ";",
        ), 'kiosk');
    }

    public function beforeAction($action)
    {
        if (!parent::beforeAction($action)) {
            return false;
        }
        // the payment link carries a secret token: keep it out of caches and Referer headers
        header('Cache-Control: no-store');
        header('Referrer-Policy: no-referrer');
        // the payment pages must not be shown inside another site
        header('X-Frame-Options: SAMEORIGIN');
        header("Content-Security-Policy: frame-ancestors 'self'");
        return true;
    }

    private function enabledPaymentCodes($order_uuid)
    {
        $orders = COrders::fetchOrder($order_uuid);
        $merchant_id = $orders['merchant_id'];
        $currency_code = $orders['base_currency_code'];
        $merchant = CMerchants::fetchMerchant($merchant_id);
        $list_merchant_id = $merchant['restaurant_type'] == "brand" ? $merchant['parent_merchant_id'] : $merchant_id;

        $multicurrency_enabled = Yii::app()->params['settings']['multicurrency_enabled'] ?? false;
        $hide_payment = false;
        if ($multicurrency_enabled == 1) {
            $hide_payment = (Yii::app()->params['settings']['multicurrency_enabled_hide_payment'] ?? false) == 1;
        }

        $codes = [];
        try {
            $payment_list = CPayments::PaymentList($list_merchant_id, false, $hide_payment, $currency_code, true, 1);
            foreach ($payment_list as $item) {
                $codes[] = $item['payment_code'];
            }
        } catch (Exception $e) {
        }
        return $codes;
    }

    public function actionpay()
    {
        try {

            $currency_code = Yii::app()->request->getQuery('currency_code', null);
            $base_currency = Price_Formatter::$number_format['currency_code'];

            $order_uuid =  Yii::app()->request->getQuery('order_uuid', null);
            $token = Yii::app()->request->getQuery('token', '');
            KioskPayment::verifyLink($order_uuid, $token, true);
            $orders = COrders::fetchOrder($order_uuid);

            $currency_code = $orders['base_currency_code'];
            Price_Formatter::init($currency_code);

            $order_id = $orders['order_id'];
            $merchant_id = $orders['merchant_id'];

            $merchant = CMerchants::fetchMerchant($merchant_id);
            $restaurant_name = $merchant['restaurant_name'];
            $restaurant_merchant_id = $merchant_id;
            $restaurant_type = $merchant['restaurant_type'];
            $parent_merchant_id = $merchant['parent_merchant_id'];
            $merchant_uuid = $merchant['merchant_uuid'];
            $restaurant_slug = $merchant['restaurant_slug'];

            if ($restaurant_type == "brand") {
                $restaurant_merchant_id = $parent_merchant_id;
            }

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
                't' => strtolower($token),
            ];

            $payment_list = [];
            try {
                $payment_list = CPayments::PaymentList($restaurant_merchant_id, false, $hide_payment, $currency_code, true, 1);
                foreach ($payment_list as &$items) {
                    $items['initial'] = CommonUtility::getInitials($items['payment_name']);
                    $params['payment_code'] = $items['payment_code'];
                    $items['payment_url'] = Yii::app()->createAbsoluteUrl("/kiosk/createpayment?" . http_build_query($params));
                }
            } catch (Exception $e) {
            }

            ScriptUtility::registerScript(array(
                "var payment_list = " . CJavaScript::encode(json_encode($payment_list)) . ";",
            ), 'pay');
            CommonUtility::registerCodeScript("pay", "/protected/modules/kiosk");

            $this->render('payment-selection', [
                'total' => Price_Formatter::formatNumber($orders['total']),
                'display_order_number' => $orders['display_order_number'],
                'restaurant_name' => $restaurant_name,
                'payment_list' => $payment_list,
            ]);
        } catch (Exception $e) {
            $this->render("error", [
                'title' => t("Something Went Wrong"),
                'message' => KioskPayment::safeMessage($e)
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
            $token = strtolower((string) Yii::app()->request->getQuery('t', ''));
            KioskPayment::verifyLink($order_uuid, $token, true);

            // only a method the merchant really offers for this order
            if (!in_array($payment_code, $this->enabledPaymentCodes($order_uuid), true)) {
                throw new Exception(t("Payment code is invalid"));
            }

            $model = COrders::get($order_uuid);
            $params = [
                'order_uuid' => $order_uuid,
                'request_from' => 'web',
                'return_url' => Yii::app()->createAbsoluteUrl("/kiosk/verify-payment/{$order_uuid}/{$token}"),
                'cancel_url' => Yii::app()->createAbsoluteUrl("/kiosk/pay/{$order_uuid}/{$token}"),
            ];
            $model->payment_code = $payment_code;
            $model->scenario = "update_payment_code";
            if ($model->save()) {
                $redirect_url = Yii::app()->createUrl("/{$payment_code}/api/createcheckout?" . http_build_query($params));
                $this->redirect($redirect_url);
            } else {
                $this->render("error", [
                    'title' => t("Something Went Wrong"),
                    'message' => CommonUtility::parseModelErrorToString($model->getErrors())
                ]);
            }
        } catch (Exception $e) {
            $this->render("error", [
                'title' => t("Something Went Wrong"),
                'message' => KioskPayment::safeMessage($e)
            ]);
        }
    }

    public function actionVerifypayment()
    {
        try {

            $error = Yii::app()->request->getQuery('error', null);
            $order_uuid = Yii::app()->request->getQuery('order_uuid', null);
            $token = strtolower((string) Yii::app()->request->getQuery('token', ''));
            KioskPayment::verifyLink($order_uuid, $token, false);
            $orders = COrders::fetchOrder($order_uuid);
            $payment_code = $orders['payment_code'];
            $params = [
                'order_uuid' => $order_uuid,
                'payment_code' => $payment_code,
                't' => $token
            ];
            $retry_payment_url = Yii::app()->createAbsoluteUrl("kiosk/createpayment?" . http_build_query($params));
            $change_payment_url = Yii::app()->createAbsoluteUrl("kiosk/pay/{$order_uuid}/{$token}");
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
                $this->redirect(Yii::app()->createAbsoluteUrl("/kiosk/payment-success/{$order_uuid}/{$token}"));
            } else {

                $payment_succes_url = Yii::app()->createAbsoluteUrl("/kiosk/payment-success/{$order_uuid}/{$token}");
                $change_payment_url = Yii::app()->createAbsoluteUrl("kiosk/pay/{$order_uuid}/{$token}");

                ScriptUtility::registerScript(array(
                    "var order_uuid = " . CJavaScript::encode($order_uuid) . ";",
                    "var payment_token = " . CJavaScript::encode($token) . ";",
                    "var payment_succes_url = " . CJavaScript::encode($payment_succes_url) . ";",
                ), 'verify-payment');
                CommonUtility::registerCodeScript("verify-payment", "/protected/modules/kiosk");

                $this->render("payment-pending", [
                    'change_payment_url' => $change_payment_url
                ]);
            }
        } catch (Exception $e) {
            $this->render("error", [
                'title' => t("Something Went Wrong"),
                'message' => KioskPayment::safeMessage($e)
            ]);
        }
    }


    public function actionPaymentsuccess($order_uuid = '')
    {
        try {
            $token = strtolower((string) Yii::app()->request->getQuery('token', ''));
            KioskPayment::verifyLink($order_uuid, $token, false);
            $orders = COrders::fetchOrder($order_uuid);
            $currency_code = $orders['base_currency_code'];
            Price_Formatter::init($currency_code);
            $order_id = $orders['order_id'];
            $data = [
                'total' => Price_Formatter::formatNumber($orders['total']),
                'display_order_number' => $orders['display_order_number'],
                'payment_code' => $orders['payment_code'],
                'date_created' => Date_Formatter::dateTime($orders['date_created']),
                'flow_status' => $orders['flow_status'],
                'payment_status' => $orders['payment_status']
            ];

            $attributes = COrders::getAttributesAll($order_id, ['table_display_name']);
            $data['table_display_name'] = $attributes['table_display_name'] ?? '';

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
            } else {
                $payment_code = $data['payment_code'] ?? '';
                if ($payment_code == "digital_wallet") {
                    $data['payment_name'] = t("Digital Wallet");
                } else {
                    $payment = CPayments::fetchPaymentByCode($payment_code);
                    $data['payment_name'] = $payment['payment_name'] ?? $payment_code;
                }
            }

            ScriptUtility::registerScript(array(
                "var order_uuid = " . CJavaScript::encode($order_uuid) . ";",
                "var payment_token = " . CJavaScript::encode($token) . ";",
            ), 'payment-success');

            CommonUtility::registerCodeScript("receipt", "/protected/modules/kiosk");
            CommonUtility::registerCodeScript("bottom-sheet", "/protected/modules/kiosk");
            CommonUtility::registerCodeScript("payment-success", "/protected/modules/kiosk");

            $this->render("payment-success", [
                'data' => $data
            ]);
        } catch (Exception $e) {
            $this->render("error", [
                'title' => t("Something Went Wrong"),
                'message' => KioskPayment::safeMessage($e)
            ]);
        }
    }
}
// end class
