<?php
require_once Yii::getPathOfAlias('backend_webroot') . DIRECTORY_SEPARATOR . 'protected/vendor/php-jwt/vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class ApiBaseController extends CController
{

    public $layout = false;
    public $code = 2, $msg, $details, $data;

    public $currentMerchant, $currentKiosk;

    public function init()
    {
        parent::init();
        $settings = OptionsTools::find(array(
            'website_date_format_new',
            'website_time_format_new',
            'home_search_unit_type',
            'website_timezone_new',
            'captcha_customer_signup',
            'image_resizing',
            'merchant_specific_country',
            'map_provider',
            'site_user_avatar',
            'site_merchant_avatar',
            'site_food_avatar',
            'default_location_lat',
            'default_location_lng',
            'digitalwallet_topup_minimum',
            'digitalwallet_topup_maximum',
            'multicurrency_enabled',
            'multicurrency_enabled_checkout_currency',
            'points_enabled',
            'points_use_thresholds',
            'points_earning_rule',
            'points_earning_points',
            'points_minimum_purchase',
            'points_maximum_purchase',
            'digitalwallet_transaction_limit',
            'enabled_include_utensils',
            'digitalwallet_enabled',
            'chat_enabled',
            'signup_enabled_terms',
            'signup_terms',
            'digitalwallet_enabled_topup',
            'address_format_use',
            'show_prices_commission',
            'enabled_website_ordering',
            'home_search_mode',
            'location_searchtype',
            'strict_to_wallet',
            'digitalwallet_enabled',
            'cancel_order_enabled',
            'webpush_certificates',
            'location_default_country',
            'location_searchtype',
            'location_enabled_map_selection',
            'points_redemption_policy',
            'home_search_unit_type',
            'enabled_language_kiosk',
            'default_language'
        ));

        Yii::app()->params['settings'] = $settings;

        $timezone = $settings['website_timezone_new'] ?? '';

        if (is_string($timezone) && strlen($timezone) > 0) {
            Yii::app()->timeZone = $timezone;
        }
    }

    public function responseJson()
    {
        header("Access-Control-Allow-Origin: *");
        header("Access-Control-Allow-Methods: OPTIONS,GET,POST,PUT,DELETE");
        header("Access-Control-Max-Age: 3600");
        header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");
        header('Content-type: application/json');
        $resp = array('code' => $this->code, 'msg' => $this->msg, 'details' => $this->details);
        echo CJSON::encode($resp);
        Yii::app()->end();
    }

    public function __construct($id, $module = null)
    {
        parent::__construct($id, $module);
        // Set the application language if provided by GET, session or cookie
        if (isset($_GET['language'])) {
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
        }
    }

    public static function getAuthorizationHeader()
    {
        $headers = null;
        if (isset($_SERVER['Authorization'])) {
            $headers = trim($_SERVER["Authorization"]);
        } else if (isset($_SERVER['HTTP_AUTHORIZATION'])) { //Nginx or fast CGI
            $headers = trim($_SERVER["HTTP_AUTHORIZATION"]);
        } else if (isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
            $headers = trim($_SERVER["REDIRECT_HTTP_AUTHORIZATION"]);
        } elseif (function_exists('apache_request_headers')) {
            $requestHeaders = apache_request_headers();
            // Server-side fix for bug in old Android versions (a nice side-effect of this fix means we don't care about capitalization for Authorization)
            $requestHeaders = array_combine(array_map('ucwords', array_keys($requestHeaders)), array_values($requestHeaders));
            if (isset($requestHeaders['Authorization'])) {
                $headers = trim($requestHeaders['Authorization']);
            }
        }
        return $headers;
    }

    public static function getCustomerToken()
    {
        $headers = null;
        if (isset($_SERVER['HTTP_X_CUSTOMER_TOKEN'])) {
            $headers = trim($_SERVER['HTTP_X_CUSTOMER_TOKEN']);
        } elseif (function_exists('apache_request_headers')) {
            $requestHeaders = apache_request_headers();
            $requestHeaders = array_combine(
                array_map('ucwords', array_keys($requestHeaders)),
                array_values($requestHeaders)
            );
            if (isset($requestHeaders['X-Customer-Token'])) {
                $headers = trim($requestHeaders['X-Customer-Token']);
            }
        }
        return !empty($headers) ? $headers : null;
    }

    public static function getToken()
    {
        $headers = self::getAuthorizationHeader();
        if (!empty($headers)) {
            if (preg_match('/Bearer\s(\S+)/', $headers, $matches)) {
                return $matches[1];
            }
        }
        return null;
    }

    // A cart that already has items must belong to this kiosk's merchant. A cart nobody used yet is fine.
    protected function assertOwnCart($cart_uuid)
    {
        $row = Yii::app()->db->createCommand("
            SELECT merchant_id FROM {{cart}}
            WHERE cart_uuid=:cart_uuid
            LIMIT 1
        ")->queryRow(true, [":cart_uuid" => (string) $cart_uuid]);
        if ($row && (int) $row["merchant_id"] !== (int) ($this->currentMerchant["merchant_id"] ?? 0)) {
            throw new Exception("Invalid cart id");
        }
    }

    public function beforeAction($action)
    {
        // phoneorder has no kiosk token: the customer's phone proves itself with the payment link token
        $allowed_actions = ['getsettings', 'savedevice', 'phoneorder'];
        if (in_array(strtolower($action->id), $allowed_actions)) {
            return parent::beforeAction($action);
        }

        $method = strtoupper(Yii::app()->request->getRequestType());
        switch ($method) {
            case 'GET':
                $this->data = Yii::app()->input->xssClean($_GET);
                break;
            case 'POST':
            case 'PUT':
            case 'PATCH':
            case 'DELETE':
                $body = json_decode(file_get_contents('php://input'), true);
                $this->data = Yii::app()->input->xssClean(is_array($body) ? $body : []);
                break;
            case 'OPTIONS':
                $this->msg = t("options");
                $this->responseJson();
                Yii::app()->end();
            default:
                $this->data = Yii::app()->input->xssClean($_POST);
        }

        $rawJwt = self::getToken();
        if (!$rawJwt) {
            $this->msg = t("Token is empty.");
            $this->responseJson();
        }

        $decoded = null;
        $jwt_key = new Key(CRON_KEY, 'HS256');
        try {
            $decoded = (array) JWT::decode($rawJwt, $jwt_key);
        } catch (Exception $e) {
            $this->msg = t("Token decoded invalid.");
            $this->responseJson();
        }

        $device_id = $decoded['device_id'] ?? null;
        $merchant_id = $decoded['merchant_id'] ?? null;
        $token = $decoded['token'] ?? null;

        if (empty($token) || !$token) {
            $this->msg = t("Token decoded invalid.");
            $this->responseJson();
        }

        $deviceData = null;
        $current_merchant = null;
        $cacheKey = CKioskDevice::sessionCacheKey($token);
        $kiosk_device = Yii::app()->cache->get($cacheKey);
        if ($kiosk_device === false) {
            $deviceData = Yii::app()->db->createCommand("
            SELECT device_id,merchant_id,kiosk_name,status
            FROM {{kiosk_devices}}
            WHERE token_hash=:token_hash
            AND device_id=:device_id
            AND merchant_id=:merchant_id
            AND status=:status
            LIMIT 1
            ")
                ->bindValues([
                    ':token_hash' => hash('sha256', (string) $token),
                    ':device_id' => (string) $device_id,
                    ':merchant_id' => (int) $merchant_id,
                    ':status' => 'active'
                ])
                ->queryRow();
            if ($deviceData) {
                $kiosk_device = $deviceData;
                Yii::app()->cache->set($cacheKey, $deviceData, 60);
            }
        }

        $merchanData = null;
        $cacheKey = 'merchant_session_' . $merchant_id;
        $current_merchant = Yii::app()->cache->get($cacheKey);
        if ($current_merchant === false) {
            $merchanData = Yii::app()->db->createCommand("
            SELECT merchant_id,merchant_uuid,restaurant_name
            FROM {{merchant}}
            WHERE merchant_id = :merchant_id
              AND status = :status
            LIMIT 1
            ")
                ->bindValues([
                    ':merchant_id' => $merchant_id,
                    ':status' => 'active'
                ])
                ->queryRow();
            if ($merchanData) {
                $current_merchant = $merchanData;
                Yii::app()->cache->set($cacheKey, $merchanData, 60);
            }
        }

        // the device row and the merchant in the token must agree
        if ($current_merchant && $kiosk_device && (int) $kiosk_device['merchant_id'] === (int) $current_merchant['merchant_id']) {
            $this->currentMerchant = $current_merchant;
            $this->currentKiosk = $kiosk_device;

            $merchant_id = $this->currentMerchant['merchant_id'];
            $options = OptionsTools::find([
                'merchant_default_currency',
                'merchant_timezone'
            ], $merchant_id);

            $merchant_default_currency = $options['merchant_default_currency'] ?? null;
            $merchant_timezone = $options['merchant_timezone'] ?? null;
            if (!empty($merchant_timezone)) {
                Yii::app()->timeZone = $merchant_timezone;
            }

            $currency_code =  Yii::app()->request->getQuery('currency_code', null);
            if (!empty($currency_code)) {
                Price_Formatter::init($currency_code);
            } else if (!empty($merchant_default_currency)) {
                Price_Formatter::init($merchant_default_currency);
            } else Price_Formatter::init();

            return parent::beforeAction($action);
        }
        $this->msg = t("Unauthorized access.");
        $this->responseJson();
    }
}
// end class
