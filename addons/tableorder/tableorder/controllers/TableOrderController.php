<?php
require_once Yii::getPathOfAlias('backend_webroot') . DIRECTORY_SEPARATOR . 'protected/vendor/php-jwt/vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class TableOrderController extends CController
{
    public $merchant;
    public $table;
    public $tableSession;
    public $settings;

    public function __construct($id, $module = null)
    {
        parent::__construct($id, $module);
        // If there is a post-request, redirect the application to the provided url of the selected language 
        if (isset($_POST['language'])) {
            $lang = $_POST['language'];
            $MultilangReturnUrl = $_POST[$lang];
            $this->redirect($MultilangReturnUrl);
        }

        if (isset($_GET['setlang'])) {
            Yii::app()->cache->flush();
        }

        // Set the application language if provided by GET, session or cookie
        if (isset($_GET['language'])) {
            Yii::app()->cache->flush();
            Yii::app()->language = $_GET['language'];
            Yii::app()->user->setState('language', $_GET['language']);
            $cookie = new CHttpCookie('language', $_GET['language']);
            $cookie->expire = time() + (60 * 60 * 24 * 365); // (1 year)
            Yii::app()->request->cookies['language'] = $cookie;
        } else if (Yii::app()->user->hasState('language')) {
            Yii::app()->language = Yii::app()->user->getState('language');
        } else if (isset(Yii::app()->request->cookies['language'])) {
            Yii::app()->language = Yii::app()->request->cookies['language']->value;
            if (!empty(Yii::app()->language) && strlen(Yii::app()->language) >= 10) {
                Yii::app()->language = KMRS_DEFAULT_LANGUAGE;
            }
        } else {
            $options = OptionsTools::find(['default_language']);
            $default_language = isset($options['default_language']) ? $options['default_language'] : '';
            if (!empty($default_language)) {
                Yii::app()->language = $default_language;
            } else Yii::app()->language = KMRS_DEFAULT_LANGUAGE;
        }
    }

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

        //$cs->registerCssFile("//cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/dist/tabler-icons.min.css");

        // Safely publish CSS using AssetManager to avoid 403 errors
        $assetsPath = Yii::getPathOfAlias('tableorder.assets');
        if (is_dir($assetsPath)) {
            $publishedAssetsUrl = Yii::app()->assetManager->publish($assetsPath, false, -1, YII_DEBUG);
            $cs->registerCssFile($publishedAssetsUrl . "/css/table.css?v=$v");
            $cs->registerCssFile($publishedAssetsUrl . "/vendor/swiper-bundle.min.css");
        }

        // Register Vendors        
        $cs->registerScriptFile($backAssetsUrl . "/assets/vendor/lucide.min.js", CClientScript::POS_END);
        $cs->registerScriptFile($backAssetsUrl . "/assets/vendor/vue/vue.global.prod.js", CClientScript::POS_END);
        $cs->registerScriptFile($backAssetsUrl . "/assets/vendor/axios.min.js", CClientScript::POS_END);
        $cs->registerScriptFile($backAssetsUrl . "/assets/vendor/flowbite/flowbite.min.js", CClientScript::POS_END);
        $cs->registerScriptFile($backAssetsUrl . "/assets/vendor/v-money3.umd.js", CClientScript::POS_END);
        $cs->registerScriptFile($backAssetsUrl . "/assets/js/ko-utilities.js?v=$v", CClientScript::POS_END, $options);
        $cs->registerScriptFile($publishedAssetsUrl . "/vendor/swiper-bundle.min.js", CClientScript::POS_END);
        // $cs->registerScriptFile("//cdn.jsdelivr.net/npm/moment@2.29.4/moment.min.js", CClientScript::POS_END);
        $cs->registerScriptFile($publishedAssetsUrl . "/vendor/moment.min.js", CClientScript::POS_END);
        $cs->registerScriptFile($main_url . "/assets/vendor/jwt-decode.js", CClientScript::POS_END);

        // Inject Inline JS Config
        $language_list = AttributesTools::languageList();
        $default_language = Yii::app()->language;

        $pusher_settings = null;
        $realtime_settings = [];
        try {
            $pusher_settings =  CNotificationData::getRealtimeSettings();
            $realtime_settings = [
                'key' => $pusher_settings['key'] ?? null,
                'cluster' => $pusher_settings['cluster'] ?? null,
                'event' => Yii::app()->params->realtime['notification_event']
            ];
        } catch (Exception $e) {
        }

        if ($pusher_settings) {
            $cs->registerScriptFile("https://js.pusher.com/8.4.0/pusher.min.js", CClientScript::POS_END);
        }

        ScriptUtility::registerScript(array(
            "var api_url = " . CJavaScript::encode($api_url) . ";",
            "var main_url = " . CJavaScript::encode($main_url) . ";",
            "var language_list = " . CJavaScript::encode(json_encode($language_list)) . ";",
            "var default_language = " . CJavaScript::encode($default_language) . ";",
            "var realtime_enabled = " . CJavaScript::encode($pusher_settings ? true : false) . ";",
            "var realtime_settings = " . CJavaScript::encode(json_encode($realtime_settings)) . ";",
        ), 'tableorder');
    }

    public function initSettings()
    {

        Yii::app()->params['settings'] = OptionsTools::find(array(
            'website_time_format_new',
            'website_timezone_new',
            'image_resizing',
            'image_driver',
            'enabled_language_bar',
            'default_language',
            'backend_version',
            'map_provider',
            'google_geo_api_key',
            'google_maps_api_key',
            'mapbox_access_token',
            'driver_map_enabled_cluster',
            'driver_task_take_pic',
            'website_title',
            'multicurrency_enabled',
            'multicurrency_allowed_merchant_choose_currency',
            'admin_enabled_continues_alert',
            'admin_continues_alert_interval',
            'site_food_avatar',
            'site_user_avatar',
            'site_merchant_avatar',
            'backend_phone_mask',
            'yandex_javascript_api',
            'yandex_language',
            'yandex_geosuggest_api',
            'yandex_geocoder_api',
            'yandex_static_api',
            'yandex_distance_api',
            'home_search_mode',
            'admin_sounds_chat',
            'admin_sounds_order',
            'merchant_specific_country',
            'chat_enabled',
            'points_enabled',
            'points_use_thresholds',
            'digitalwallet_enabled',
            'digitalwallet_enabled_topup',
            'multicurrency_enabled_hide_payment',
            'google_client_id',
            'google_login_enabled',
            'fb_flag',
            'fb_app_id',
            'web_enabled_apple_login',
            'app_apple_app_id'
        ));

        /*SET TIMEZONE*/
        $timezone = isset(Yii::app()->params['settings']['website_timezone_new']) ? Yii::app()->params['settings']['website_timezone_new'] : '';
        if (is_string($timezone) && strlen($timezone) > 0) {
            Yii::app()->timeZone = $timezone;
        }

        $realtime = AR_admin_meta::getMeta(array(
            'realtime_app_enabled',
            'realtime_provider',
            'pusher_key',
            'pusher_cluster',
        ));
        $realtime_app_enabled = isset($realtime['realtime_app_enabled']) ? $realtime['realtime_app_enabled']['meta_value'] : '';
        $realtime_provider = isset($realtime['realtime_provider']) ? $realtime['realtime_provider']['meta_value'] : '';
        $pusher_key = isset($realtime['pusher_key']) ? $realtime['pusher_key']['meta_value'] : '';
        $pusher_cluster = isset($realtime['pusher_cluster']) ? $realtime['pusher_cluster']['meta_value'] : '';

        Yii::app()->params['realtime_settings'] = array(
            'enabled' => $realtime_app_enabled == 1 ? true : false,
            'provider' => $realtime_provider,
            'key' => $pusher_key,
            'cluster' => $pusher_cluster,
            'channel' => null,
            'event' => Yii::app()->params->realtime['notification_event']
        );

        Price_Formatter::init();
    }

    public function beforeAction($action)
    {
        if (!parent::beforeAction($action)) {
            return false;
        }

        $notInActions = ['invalid_session', 'invite', 'paymentsuccess', 'closed', 'pay', 'createpayment', 'verifypayment'];
        if (in_array(strtolower($action->id), $notInActions)) {
            $this->initSettings();
            return true;
        }

        $merchant_slug = Yii::app()->request->getQuery('merchant_slug', null);
        $table_uuid = Yii::app()->request->getQuery('table_uuid', null);

        // Validate merchant
        // Validate QR token
        // Load table
        // Load/create session


        try {
            $table = CBooking::fetchTable($table_uuid);
            $this->table = $table;
        } catch (Exception $e) {
            $this->render('error', [
                'message' => $e->getMessage()
            ]);
            return false;
        }

        try {
            $merchant = CMerchants::fetchMerchant($this->table['merchant_id'], 'merchant_id');
            $this->merchant = $merchant;
            $this->merchant['cuisines'] = CMerchants::fetchCuisine($this->merchant['merchant_id']);
        } catch (Exception $e) {
            $this->render('error', [
                'message' => $e->getMessage()
            ]);
            return false;
        }

        $merchant_id = $this->merchant['merchant_id'] ?? null;

        $issuedAt = time();
        $expiration = $issuedAt + (60 * 60 * 24);
        $payload = [
            'iss' => Yii::app()->request->getServerName(),
            'sub' => $merchant_id,
            'iat' => $issuedAt,
            'exp' => $expiration,
            'merchant_uuid' => $merchant['merchant_uuid'] ?? '',
        ];
        $jwt_token = JWT::encode($payload, CRON_KEY, 'HS256');

        $this->initSettings();

        $language_data = AttributesTools::languageWidget();

        $realtime = Yii::app()->params['realtime_settings'];
        $realtime['channel'] = "table_ordering-" . $this->table['table_uuid'];

        $settings = Yii::app()->params['settings'];
        $website_title = $settings['website_title'] ?? '';
        $website_info = [
            'title' => $website_title,
            'subtitle' => t("Powered by Karenderia"),
        ];

        $money_config = AttributesTools::MoneyConfig();
        $transaction_type = 'dinein';

        $points_enabled = isset(Yii::app()->params['settings']['points_enabled']) ? Yii::app()->params['settings']['points_enabled'] : false;
        $points_enabled = $points_enabled == 1 ? true : false;

        $points_use_thresholds = isset(Yii::app()->params['settings']['points_use_thresholds']) ? Yii::app()->params['settings']['points_use_thresholds'] : false;
        $points_use_thresholds = $points_use_thresholds == 1 ? true : false;

        if ($points_enabled && ($meta = AR_merchant_meta::getValue($merchant_id, 'loyalty_points'))) {
            $points_enabled = $meta['meta_value'] == 1;
        }

        $wallet_enabled = isset(Yii::app()->params['settings']['digitalwallet_enabled']) ? Yii::app()->params['settings']['digitalwallet_enabled'] : false;
        $wallet_enabled = $wallet_enabled == 1 ? true : false;

        $google_login_enabled = !empty(Yii::app()->params['settings']['google_login_enabled']);
        $google_client_id = Yii::app()->params['settings']['google_client_id'] ?? '';

        $fb_flag = !empty(Yii::app()->params['settings']['fb_flag']);
        $fb_app_id = Yii::app()->params['settings']['fb_app_id'] ?? '';

        $web_enabled_apple_login = !empty(Yii::app()->params['settings']['web_enabled_apple_login']);
        $app_apple_app_id = Yii::app()->params['settings']['app_apple_app_id'] ?? '';

        $has_social_login = false;
        if ($google_login_enabled || $fb_app_id) {
            $has_social_login = true;
        }

        $merchant_options = OptionsTools::find(['merchant_enabled_voucher', 'merchant_enabled_tip', 'enabled_table_request', 'table_request_per_session'], $merchant_id);
        $enabled_voucher = (bool)($merchant_options['merchant_enabled_voucher'] ?? false);
        $enabled_tip = (bool) ($merchant_options['merchant_enabled_tip'] ?? false);
        $enabled_table_request = (bool) ($merchant_options['enabled_table_request'] ?? false);

        $settings = [
            'points_enabled' => $points_enabled,
            'points_use_thresholds' => $points_use_thresholds,
            'wallet_enabled' => $wallet_enabled,
            'enabled_voucher' => $enabled_voucher,
            'enabled_tip' => $enabled_tip,
            'enabled_table_request' => $enabled_table_request,
            'has_social_login' => $has_social_login,
            'social_google_enabled' => (bool)$google_login_enabled,
            'social_google_client_id' => $google_client_id,
            'social_fb_enabled' => (bool)$fb_flag,
            'social_fb_appid' => $fb_app_id,
            'social_apple_enabled' => (bool)$web_enabled_apple_login,
            'app_apple_app_id' => $app_apple_app_id,
            'apple_redirect' => websiteUrl() . "/account/apple_callback"
        ];        
        $this->settings = $settings;

        $qr_url = $this->merchant['restaurant_slug'] . "/qr/" . $this->table['table_uuid'];

        ScriptUtility::registerScript(array(
            "var website_info = " . CJavaScript::encode(json_encode($website_info)) . ";",
            "var auth_token = " . CJavaScript::encode($jwt_token) . ";",
            "var merchant = " . CJavaScript::encode(json_encode($this->merchant)) . ";",
            "var table = " . CJavaScript::encode(json_encode($this->table)) . ";",
            "var language_data = " . CJavaScript::encode(json_encode($language_data)) . ";",
            "var language = " . CJavaScript::encode(Yii::app()->language) . ";",
            "var realtime = " . CJavaScript::encode(json_encode($realtime)) . ";",
            "var money_config = " . CJavaScript::encode($money_config) . ";",
            "var transaction_type = " . CJavaScript::encode($transaction_type) . ";",
            // "var points_enabled = " . CJavaScript::encode($points_enabled) . ";",
            // "var points_use_thresholds = " . CJavaScript::encode($points_use_thresholds) . ";",
            // "var wallet_enabled = " . CJavaScript::encode($wallet_enabled) . ";",
            // "var enabled_voucher = " . CJavaScript::encode($enabled_voucher) . ";",
            // "var enabled_tip = " . CJavaScript::encode($enabled_tip) . ";",
            "var settings = " . CJavaScript::encode(json_encode($settings)) . ";",
            "var qr_url = " . CJavaScript::encode($qr_url) . ";",
        ), 'tableorder_token');

        return parent::beforeAction($action);
    }
}
