<?php
require_once Yii::getPathOfAlias('backend_webroot') . DIRECTORY_SEPARATOR . 'protected/vendor/php-jwt/vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class ApiBaseController extends CController
{
    public $layout = false;
    public $code = 2, $msg, $details, $data;

    public $currentMerchant;
    public $currentUser;

    public function init()
    {
        parent::init();
        Yii::app()->params['settings'] = OptionsTools::find(array(
            'website_date_format_new',
            'website_time_format',
            'website_timezone_new',
            'image_resizing',
            'image_driver',
            'website_time_format_new',
            'multicurrency_enabled',
            'driver_on_demand_availability',
            'points_enabled',
            'points_earning_rule',
            'points_earning_points',
            'map_provider',
            'mapbox_access_token',
            'default_location_lat',
            'default_location_lng',
            'google_geo_api_key',
            'mapbox_access_token',
            'merchant_specific_country',
            'home_search_unit_type',
            'address_format_use',
            'use_local_distance',
            'points_use_thresholds',
            'points_redemption_policy',
            'digitalwallet_enabled',
            'digitalwallet_enabled_topup',
            'digitalwallet_topup_minimum',
            'digitalwallet_topup_maximum',
            'digitalwallet_transaction_limit',
            'enabled_table_request',
            'table_request_per_session',
            'google_client_id',
            'fb_app_id',
            'app_apple_app_id'
        ));

        $timezone = Yii::app()->params['settings']['website_timezone_new'] ?? '';
        if (is_string($timezone) && strlen($timezone) > 0) {
            Yii::app()->timeZone = $timezone;
        }

        Price_Formatter::init();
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

    public function beforeAction($action)
    {
        $allowed_actions = ['join', 'fetchorder'];
        if (in_array(strtolower($action->id), $allowed_actions)) {
            return parent::beforeAction($action);
        }

        $token = self::getToken();
        if (!$token) {
            $this->msg = t("Token is empty.");
            $this->responseJson();
        }

        $customerToken = self::getCustomerToken();
        if ($customerToken) {
            $userProfile = CTableOrder::validateUserToken($customerToken);
            if (!$userProfile) {
                $this->msg = t("Invalid user token");
                $this->responseJson();
            }
            $this->currentUser = $userProfile;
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
                $this->responseJson();
                Yii::app()->end();
            default:
                $this->data = Yii::app()->input->xssClean($_POST);
        }

        $jwt_key = new Key(CRON_KEY, 'HS256');
        try {
            $decoded = (array) JWT::decode($token, $jwt_key);
        } catch (Exception $e) {
            $this->msg = t("Token decoded invalid.");
            $this->responseJson();
        }

        $owner = isset($decoded['iss']) ? $decoded['iss'] : '';
        $sub = isset($decoded['sub']) ? $decoded['sub'] : 0;
        $date_issued = isset($decoded['iat']) ? $decoded['iat'] : '';
        $exp = isset($decoded['exp']) ? $decoded['exp'] : '';
        $merchant_uuid = isset($decoded['merchant_uuid']) ? $decoded['merchant_uuid'] : '';


        $cacheKey = 'table_session_' . md5($merchant_uuid);
        $user = Yii::app()->cache->get($cacheKey);
        if ($user === false) {
            $userData = Yii::app()->db->createCommand("
            SELECT merchant_id,merchant_uuid,restaurant_name
            FROM {{merchant}} 
            WHERE merchant_uuid = :merchant_uuid
              AND status = :status
            LIMIT 1
            ")
                ->bindValues([
                    ':merchant_uuid' => $merchant_uuid,
                    ':status' => 'active'
                ])
                ->queryRow();
            if ($userData) {
                $user = $userData;
                Yii::app()->cache->set($cacheKey, $userData, 600);
            }
        }

        if ($user) {
            $this->currentMerchant = $user;
            return parent::beforeAction($action);
        }
        $this->msg = t("Unauthorized access.");
        $this->responseJson();
        return false;
    }
}
// end class
