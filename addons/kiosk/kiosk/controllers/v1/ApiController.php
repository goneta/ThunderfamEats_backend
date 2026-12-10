<?php
require_once Yii::getPathOfAlias('backend_webroot') . DIRECTORY_SEPARATOR . 'protected/vendor/php-jwt/vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class ApiController extends ApiBaseController
{

    // lifetime of the device JWT; a paired kiosk needs its pairing reset after that
    const JWT_TTL = 31536000;

    // same answer for an unknown device and a device that is already paired (no device ID guessing)
    const PAIRING_FAILED = "This device cannot be paired. Check the device ID, or ask the restaurant to reset the pairing.";

    public function actiongetSettings()
    {
        try {

            $settings = Yii::app()->params['settings'];
            $enabled_language = $settings['enabled_language_kiosk'] ?? false;
            $default_language = $settings['default_language'] ?? KMRS_DEFAULT_LANGUAGE;
            $default_language = !empty($default_language) ? $default_language : KMRS_DEFAULT_LANGUAGE;

            $money_config = array();
            $format = Price_Formatter::$number_format;
            $money_config = [
                'precision' => $format['decimals'],
                'minimumFractionDigits' => $format['decimals'],
                'decimal' => $format['decimal_separator'],
                'thousands' => $format['thousand_separator'],
                'separator' => $format['thousand_separator'],
                'prefix' => $format['position'] == 'left' ? $format['currency_symbol'] : '',
                'suffix' => $format['position'] == 'right' ? $format['currency_symbol'] : '',
                'prefill' => true
            ];

            $language_list = AttributesTools::getLanguageList();

            $data = [
                'enabled_language' => $enabled_language,
                'default_language' => $default_language,
                'language_list' => $language_list,
                'money_config' => $money_config
            ];

            $this->code = 1;
            $this->msg = "OK";
            $this->details = $data;
        } catch (Exception $e) {
            $this->msg = KioskPayment::safeMessage($e);
        }
        $this->responseJson();
    }

    // Pairs a kiosk: only a device that has no token yet can be paired, so knowing a device_id is not
    // enough to take over (or knock offline) a paired kiosk. The merchant resets the pairing in the
    // backoffice (Kiosk > Devices > Reset pairing).
    public function actionSavedevice()
    {
        try {

            if ($this->tooManyPairingAttempts('ip')) {
                $this->msg = t("Too many attempts. Please try again later.");
                $this->responseJson();
            }

            $device_id =  Yii::app()->request->getPost('device_id', null);
            if ($this->tooManyPairingAttempts('device' . (string) $device_id)) {
                $this->msg = t("Too many attempts. Please try again later.");
                $this->responseJson();
            }
            $model = AR_kiosk_devices::model()->find("device_id=:device_id", [
                ':device_id' => CommonUtility::safeTrim($device_id)
            ]);
            if (!$model) {
                $this->msg = t(self::PAIRING_FAILED);
                $this->responseJson();
            }

            $token = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $token);

            // Store only a hash and pair atomically, so copied database rows cannot authenticate a kiosk.
            $paired = Yii::app()->db->createCommand()->update(
                "{{kiosk_devices}}",
                ['token_hash' => $tokenHash, 'date_modified' => CommonUtility::dateNow()],
                "id=:id AND status='active' AND (token_hash IS NULL OR token_hash='')",
                [':id' => (int) $model->id]
            );
            if (!$paired) {
                $this->msg = t(self::PAIRING_FAILED);
                $this->responseJson();
            }

            $payload = [
                'device_id' => $model->device_id,
                'merchant_id' => $model->merchant_id,
                'token' => $token,
                'iat' => time(),
                'exp' => time() + self::JWT_TTL
            ];
            $jwt_token = JWT::encode($payload, CRON_KEY, 'HS256');

            $this->code = 1;
            $this->msg = t("Succesful");
            $this->details = [
                'jwt_token' => $jwt_token
            ];
        } catch (Exception $e) {
            $this->msg = KioskPayment::safeMessage($e);
        }
        $this->responseJson();
    }

    // 20 pairing calls per IP, and 10 per device ID, in 10 minutes
    private function tooManyPairingAttempts($scope)
    {
        $limit = $scope === 'ip' ? 20 : 10;
        $who = $scope === 'ip' ? Yii::app()->request->getUserHostAddress() : $scope;
        $key = 'kiosk_pair_' . md5($who);
        $count = (int) Yii::app()->cache->get($key);
        Yii::app()->cache->set($key, $count + 1, 600);
        return $count >= $limit;
    }

    public function actiongetSetupdata()
    {
        try {

            $merchant_id = $this->currentMerchant['merchant_id'] ?? null;
            $currency_code = Price_Formatter::$currency_code;
            $exchange_rate = 1;

            $services_list = [];
            $category  = [];
            $cat_id = null;
            try {
                $services_list = CServices::getMerchantServices($merchant_id, Yii::app()->language, '', 'kiosk_services');
            } catch (Exception $e) {
                try {
                    $services_list = CServices::getMerchantServices($merchant_id, Yii::app()->language, '', 'services');
                } catch (Exception $e) {
                }
            }

            $kiosk_settings = CKioskSettings::forKiosk($merchant_id, $services_list);
            $services_list = CKioskSettings::filterServices(
                $services_list,
                $kiosk_settings['ordering']['order_types'] ?? array()
            );
            // A merchant's Kiosk order image replaces the service image without changing service records.
            $services_list = CKioskSettings::withOrderImages(
                $services_list,
                $kiosk_settings['ordering']['order_images'] ?? array()
            );

            try {
                $category = CMerchantMenu::getCategory($merchant_id, Yii::app()->language);
                $cat_id = $category[0]['cat_id'] ?? null;
            } catch (Exception $e) {
            }

            // BANNER: the active promotional banners of backoffice/kiosk/promo, in display order.
            // Each one has image, title, subtitle and what a tap does: action none | food | category
            // with item_id (food) or cat_id (category).
            $banner = [];
            try {
                $banner = CKioskBanner::forKiosk($merchant_id);
            } catch (Exception $e) {
            }


            $money_config = array();
            $format = Price_Formatter::$number_format;
            $money_config = [
                'precision' => $format['decimals'],
                'minimumFractionDigits' => $format['decimals'],
                'decimal' => $format['decimal_separator'],
                'thousands' => $format['thousand_separator'],
                'separator' => $format['thousand_separator'],
                'prefix' => $format['position'] == 'left' ? $format['currency_symbol'] : '',
                'suffix' => $format['position'] == 'right' ? $format['currency_symbol'] : '',
                'prefill' => true
            ];

            // best_seller and recommended are fetched further down, only when enabled in the kiosk settings
            $best_seller = [];
            $recommended = [];


            $multicurrency_enabled = isset(Yii::app()->params['settings']['multicurrency_enabled']) ? Yii::app()->params['settings']['multicurrency_enabled'] : false;
            $multicurrency_enabled = $multicurrency_enabled == 1 ? true : false;
            $enabled_hide_payment = isset(Yii::app()->params['settings']['multicurrency_enabled_hide_payment']) ? Yii::app()->params['settings']['multicurrency_enabled_hide_payment'] : false;
            $hide_payment = $multicurrency_enabled == true ? ($enabled_hide_payment == 1 ? true : false) : false;

            $payment_list = CPayments::PaymentList($merchant_id, false, $hide_payment, $currency_code, true, 1);

            $settings = [
                'menu_style' => 2
            ];

            $settings = array_merge($settings, $kiosk_settings);

            // Menu & Display settings: best sellers and recommended items are only fetched when they are enabled.
            // best_seller is always in the response (empty when disabled), recommended only when enabled.
            // When the settings cannot be read, best sellers are fetched as before and recommended is left out.
            $menu_settings = $settings['menu'] ?? [];
            $show_best_sellers = $menu_settings['show_best_sellers'] ?? true;
            $show_recommended = $menu_settings['show_recommended_items'] ?? false;

            if ($show_best_sellers) {
                try {
                    $best_seller = CMerchantMenu::getItemFeaturedV3(
                        $merchant_id,
                        'best_seller',
                        $currency_code,
                        $exchange_rate,
                        null,
                        null,
                        null,
                        Yii::app()->language
                    );
                } catch (Exception $e) {
                }
            }

            if ($show_recommended) {
                try {
                    $recommended = CMerchantMenu::getItemFeaturedV3(
                        $merchant_id,
                        'recommended',
                        $currency_code,
                        $exchange_rate,
                        null,
                        null,
                        null,
                        Yii::app()->language
                    );
                } catch (Exception $e) {
                }
            }

            $data = [
                'services_list' => $services_list,
                'cat_id' => $cat_id,
                'category' => $category,
                'banner' => $banner,
                'best_seller' => $best_seller,
                'money_config' => $money_config,
                'payment_list' => $payment_list,
                'settings' => $settings
            ];
            if ($show_recommended) {
                $data['recommended'] = $recommended;
            }

            $this->code = 1;
            $this->msg = "Ok";
            $this->details = $data;
        } catch (Exception $e) {
            $this->msg = KioskPayment::safeMessage($e);
        }
        $this->responseJson();
    }

    public function actiongetcategoryitem()
    {
        try {

            $merchant_id = $this->currentMerchant['merchant_id'] ?? null;
            $cat_id = Yii::app()->request->getQuery('cat_id', null);

            $items = CMerchantMenu::getCategoryItems($cat_id, $merchant_id, Yii::app()->language);
            $promoItems = CMerchantMenu::getPromoItems($merchant_id);
            $items_not_available = CMerchantMenu::getItemAvailability($merchant_id, date("w"), date("H:i:s"));
            $dish = CMerchantMenu::getDishByMerchant($merchant_id, Yii::app()->language);

            if (is_array($promoItems) && count($promoItems) >= 1) {
                foreach ($items as &$itemss) {
                    $itemss['promo_data'] = $promoItems[$itemss['item_id']] ?? [];
                }
            }

            foreach ($items as &$itemss) {
                $itemss['available'] = true;
                $itemss['is_favorite'] = false;
                if (in_array($itemss['item_id'], (array)$items_not_available)) {
                    $itemss['available'] = false;
                }
                if (isset($itemss['dish']) && is_array($itemss['dish'])) {
                    foreach ($itemss['dish'] as $dish_id) {
                        if (isset($dish[$dish_id])) {
                            $itemss['dish_list'][] = $dish[$dish_id];
                        }
                    }
                }
            }

            $this->code = 1;
            $this->msg = "Ok";
            $this->details = [
                'data' => $items
            ];
        } catch (Exception $e) {
            $this->msg = KioskPayment::safeMessage($e);
        }
        $this->responseJson();
    }

    public function actionPromoCheck()
    {
        try {

            $merchant_id = $this->currentMerchant['merchant_id'] ?? null;
            $cart_uuid =  Yii::app()->request->getQuery('cart_uuid', null);

            if (!$cart_uuid) {
                $this->msg = t("Invalid cart uuid");
                $this->responseJson();
            }
            $this->assertOwnCart($cart_uuid);

            $promos = CMerchantMenu::getItemActivePromo($merchant_id);
            if (!is_array($promos) || empty($promos)) {
                $this->msg = t("No promos");
                $this->responseJson();
            }

            $subtotal = CCart::getCartSubtotal($cart_uuid, $promos);

            $data = CMerchantMenu::PromoItemsCheck($merchant_id, $subtotal);
            $this->code = 1;
            $this->msg = "Ok";
            $this->details = [
                'subtotal' => $subtotal,
                'data' => $data
            ];
        } catch (Exception $e) {
            $this->msg = KioskPayment::safeMessage($e);
        }
        $this->responseJson();
    }

    public function actionItemDetails()
    {
        try {

            $merchant_id = $this->currentMerchant['merchant_id'] ?? null;
            $item_uuid =  Yii::app()->request->getQuery('item_uuid', null);
            $cat_id =  Yii::app()->request->getQuery('cat_id', null);
            $cart_row =  Yii::app()->request->getQuery('cart_row', '');
            // a cart row of another merchant is ignored
            if (!empty($cart_row)) {
                $row_owner = Yii::app()->db->createCommand("SELECT merchant_id FROM {{cart}} WHERE cart_row=:cart_row LIMIT 1")->queryRow(true, [':cart_row' => (string) $cart_row]);
                if ($row_owner && (int) $row_owner['merchant_id'] !== (int) $merchant_id) {
                    $cart_row = '';
                }
            }

            $exchange_rate = 1;
            CMerchantMenu::setExchangeRate($exchange_rate);
            CMerchantMenu::setAdminExchangeRate($exchange_rate);

            $items = CMerchantMenu::getMenuItem($merchant_id, $cat_id, $item_uuid, Yii::app()->language);
            $addons = CMerchantMenu::getItemAddonCategory($merchant_id, $item_uuid, Yii::app()->language);
            $addon_items = CMerchantMenu::getAddonItems($merchant_id, $item_uuid, Yii::app()->language);
            $meta = CMerchantMenu::getItemMeta2($merchant_id, isset($items['item_id']) ? $items['item_id'] : 0);
            $meta_details = CMerchantMenu::getMeta($merchant_id, $item_uuid, Yii::app()->language);

            $items_not_available = CMerchantMenu::getItemAvailability($merchant_id, date("w"), date("H:i:s"));
            $category_not_available = CMerchantMenu::getCategoryAvailability($merchant_id, date("w"), date("H:i:s"));

            $data = array(
                'items' => $items,
                'addons' => $addons,
                'addon_items' => $addon_items,
                'meta' => $meta,
                'meta_details' => $meta_details,
                'items_not_available' => $items_not_available,
                'category_not_available' => $category_not_available,
                'dish' => CMerchantMenu::getDish(Yii::app()->language)
            );

            $cart_details = !empty($cart_row) ? (CCart::getCartDetails($cart_row) ?: null) : null;

            $this->code = 1;
            $this->msg = "ok";
            $this->details = array(
                'sold_out_options' => AttributesTools::soldOutOptions(),
                'default_sold_out_options' => [
                    'label' => t("Go with merchant recommendation"),
                    'value' => "substitute"
                ],
                'data' => $data,
                'cart_details' => $cart_details
            );
        } catch (Exception $e) {
            $this->msg = KioskPayment::safeMessage($e);
        }
        $this->responseJson();
    }

    public function actionaddCartItems()
    {
        try {

            $this->data = Yii::app()->input->xssClean(json_decode(file_get_contents('php://input'), true));
            $merchant_id = $this->currentMerchant['merchant_id'] ?? null;
            $uuid = CommonUtility::createUUID("{{cart}}", 'cart_uuid');
            $cart_row = CommonUtility::generateUIID();
            $cart_uuid = isset($this->data['cart_uuid']) ? $this->data['cart_uuid'] : '';
            $transaction_type = isset($this->data['transaction_type']) ? $this->data['transaction_type'] : '';
            $cartRow = $this->data['cart_row'] ?? null;
            $cart_uuid = !empty($cart_uuid) ? $cart_uuid : $uuid;
            $this->assertOwnCart($cart_uuid);
            $cat_id = isset($this->data['cat_id']) ? (int)$this->data['cat_id'] : '';
            $item_token = isset($this->data['item_token']) ? $this->data['item_token'] : '';
            $item_size_id = isset($this->data['item_size_id']) ? (int)$this->data['item_size_id'] : 0;
            $item_qty = isset($this->data['item_qty']) ? (int)$this->data['item_qty'] : 0;
            $special_instructions = isset($this->data['special_instructions']) ? $this->data['special_instructions'] : '';
            $if_sold_out = isset($this->data['if_sold_out']) ? $this->data['if_sold_out'] : '';
            $inline_qty = isset($this->data['inline_qty']) ? (int)$this->data['inline_qty'] : 0;

            // the item must belong to this kiosk's merchant
            $item_found = Yii::app()->db->createCommand("SELECT item_id FROM {{item}} WHERE item_token=:item_token AND merchant_id=:merchant_id LIMIT 1")
                ->queryScalar([':item_token' => (string) $item_token, ':merchant_id' => (int) $merchant_id]);
            if (!$item_found) {
                throw new Exception("Item not found");
            }

            $cart_id = null;
            if ($cartRow) {
                if ($cart_row_data = CCart::getRow($cartRow)) {
                    $cart_id = $cart_row_data->id;
                }
                CCart::remove($cart_uuid, $cartRow);
            }

            $addons = array();
            $item_addons = isset($this->data['item_addons']) ? $this->data['item_addons'] : '';
            if (is_array($item_addons) && count($item_addons) >= 1) {
                foreach ($item_addons as $val) {
                    $multi_option = isset($val['multi_option']) ? $val['multi_option'] : '';
                    $subcat_id = isset($val['subcat_id']) ? (int)$val['subcat_id'] : 0;
                    $sub_items = isset($val['sub_items']) ? $val['sub_items'] : '';
                    $sub_items_checked = isset($val['sub_items_checked']) ? (int)$val['sub_items_checked'] : 0;
                    if ($multi_option == "one" && $sub_items_checked > 0) {
                        $addons[] = array(
                            'cart_row' => $cart_row,
                            'cart_uuid' => $cart_uuid,
                            'subcat_id' => $subcat_id,
                            'sub_item_id' => $sub_items_checked,
                            'qty' => 1,
                            'multi_option' => $multi_option,
                        );
                    } else {
                        foreach ($sub_items as $sub_items_val) {
                            if ($sub_items_val['checked'] == 1) {
                                $addons[] = array(
                                    'cart_row' => $cart_row,
                                    'cart_uuid' => $cart_uuid,
                                    'subcat_id' => $subcat_id,
                                    'sub_item_id' => isset($sub_items_val['sub_item_id']) ? (int)$sub_items_val['sub_item_id'] : 0,
                                    'qty' => isset($sub_items_val['qty']) ? (int)$sub_items_val['qty'] : 0,
                                    'multi_option' => $multi_option,
                                );
                            }
                        }
                    }
                }
            }

            $attributes = array();
            $meta = isset($this->data['meta']) ? $this->data['meta'] : '';
            if (is_array($meta) && count($meta) >= 1) {
                foreach ($meta as $meta_name => $metaval) {
                    if ($meta_name != "dish") {
                        foreach ($metaval as $val) {
                            if ($val['checked'] > 0) {
                                $attributes[] = array(
                                    'cart_row' => $cart_row,
                                    'cart_uuid' => $cart_uuid,
                                    'meta_name' => $meta_name,
                                    'meta_id' => $val['meta_id']
                                );
                            }
                        }
                    }
                }
            }

            $items = array(
                'cart_id' => $cart_id,
                'merchant_id' => $merchant_id,
                'cart_row' => $cart_row,
                'cart_uuid' => $cart_uuid,
                'cat_id' => $cat_id,
                'item_token' => $item_token,
                'item_size_id' => $item_size_id,
                'qty' => $item_qty,
                'special_instructions' => $special_instructions,
                'if_sold_out' => $if_sold_out,
                'addons' => $addons,
                'attributes' => $attributes,
                'inline_qty' => $inline_qty
            );

            CCart::validateItemPromo($item_token, $cart_uuid);
            CCart::add($items);
            CCart::applyAutoAddPromo($cart_uuid, $merchant_id);

            CCart::savedAttributes($cart_uuid, Yii::app()->params->local_transtype, $transaction_type);

            $this->code = 1;
            $this->msg = "OK";
            $this->details = array(
                'cart_uuid' => $cart_uuid
            );
        } catch (Exception $e) {
            $this->msg = KioskPayment::safeMessage($e);
            $this->details = array(
                'data' => array()
            );
        }
        $this->responseJson();
    }

    public function actiongetCart()
    {
        try {

            $this->data = Yii::app()->input->xssClean(json_decode(file_get_contents('php://input'), true));

            $cart_uuid = $this->data['cart_uuid'] ?? null;
            if ($cart_uuid) {
                $this->assertOwnCart($cart_uuid);
            }
            $payload = $this->data['payload'] ?? null;
            $currency_code = $this->data['currency_code'] ?? '';
            $base_currency = Price_Formatter::$number_format['currency_code'];

            $distance = 0;
            $unit = isset(Yii::app()->params['settings']['home_search_unit_type']) ? Yii::app()->params['settings']['home_search_unit_type'] : 'mi';
            $error = array();
            $minimum_order = 0;
            $maximum_order = 0;
            $merchant_info = array();
            $delivery_fee = 0;
            $distance_covered = 0;
            $merchant_lat = '';
            $merchant_lng = '';
            $out_of_range = false;
            $address_component = array();
            $items_count = 0;
            $resp_opening = array();
            $transaction_info = array();
            $data_transaction = array();
            $tips_data  = array();
            $enabled_tip = false;
            $enabled_voucher = false;
            $exchange_rate = 1;
            $admin_exchange_rate = 1;
            $points_to_earn = 0;
            $points_label = '';
            $free_delivery_on_first_order = false;
            $merchant_id = null;
            $checkout_data = [];
            $data = [];
            $estimation_time = '';
            $client_id = '';

            if (in_array('distance', (array)$payload)) {
                CMaps::config();
            }

            $merchant_id = $this->currentMerchant['merchant_id'] ?? null;
            $merchant = CMerchantListingV1::getMerchant($merchant_id);

            if ($merchant->is_ready <= 0) {
                $this->msg = t("Merchant is not ready");
                $this->responseJson();
            }

            $services = [];
            $delivery_option = [];
            $delivery_option2 = [];
            $delivery_option_list = [];
            $delivery_type = '';
            $servicesList = [];

            $points_enabled = isset(Yii::app()->params['settings']['points_enabled']) ? Yii::app()->params['settings']['points_enabled'] : false;
            $points_enabled = $points_enabled == 1 ? true : false;

            if ($points_enabled && ($meta = AR_merchant_meta::getValue($merchant_id, 'loyalty_points'))) {
                $points_enabled = $meta['meta_value'] == 1;
            }

            $points_earning_rule = isset(Yii::app()->params['settings']['points_earning_rule']) ? Yii::app()->params['settings']['points_earning_rule'] : 'sub_total';
            $points_earning_points = isset(Yii::app()->params['settings']['points_earning_points']) ? Yii::app()->params['settings']['points_earning_points'] : 0;
            $points_minimum_purchase = isset(Yii::app()->params['settings']['points_minimum_purchase']) ? Yii::app()->params['settings']['points_minimum_purchase'] : 0;
            $points_maximum_purchase = isset(Yii::app()->params['settings']['points_maximum_purchase']) ? Yii::app()->params['settings']['points_maximum_purchase'] : 0;

            CCart::setExchangeRate($exchange_rate);
            CCart::setAdminExchangeRate($admin_exchange_rate);
            CCart::setPointsRate($points_enabled, $points_earning_rule, $points_earning_points, $points_minimum_purchase, $points_maximum_purchase);

            $cart = AR_cart::model()->find("merchant_id=:merchant_id AND cart_uuid=:cart_uuid", [
                ':merchant_id' => $merchant_id,
                ':cart_uuid' => $cart_uuid
            ]);
            if ($cart) {
                $cart_uuid = $cart_uuid ?: $cart->cart_uuid;

                $customer_atts = CCart::getAttributesAll($cart_uuid, [
                    'transaction_type',
                    'room_uuid',
                    'table_uuid',
                    'guest_number',
                    'customer_name',
                    'last_name',
                    'first_name',
                    'client_id',
                    'pos_address',
                    'transaction_type',
                    'driver_data'
                ]);
                $transaction_type = $customer_atts['transaction_type'] ?? 'delivery';

                require_once 'get-cart.php';
                try {
                    AR_cart::model()->updateAll(array(
                        'subtotal' => isset($sub_total) ? floatval($sub_total) : 0,
                        'total' => isset($total) ? floatval($total) : 0,
                        'currency_code' => $currency_code
                    ), "cart_uuid=:cart_uuid", [
                        ":cart_uuid" => $cart_uuid,
                    ]);

                    $total_estimate_time = $preparation_time_estimation + $delivery_time_estimation;
                    if ($total_estimate_time > 0  && $delivery_option2) {
                        $estimation_time = CommonUtility::addTimeBuffer($total_estimate_time);
                        $schedule_delivery_date_time = '';
                        $delivery_type = $transaction_info['whento_deliver'] ?? 'now';

                        if (in_array('checkout', (array)$payload)  && $delivery_type == "schedule") {
                            $deliveryDate = $transaction_info['delivery_date'] ?? null;
                            $deliveryTime = $transaction_info['delivery_time'] ?? null;
                            if ($deliveryDate && $deliveryTime) {
                                $schedule_delivery_date_time = t("{date}, {time}", [
                                    '{date}' => CommonUtility::DateToPretty($deliveryDate),
                                    '{time}' => $deliveryTime['pretty_time'] ?? '',
                                ]);
                            }
                        }

                        foreach ($delivery_option2 as &$item) {
                            if ($item["value"] === "now") {
                                $item["estimation"] = $estimation_time;
                            } else if ($item["value"] === "schedule") {
                                $item["estimation"] = $schedule_delivery_date_time;
                            }
                        }
                    }
                } catch (Exception $e) {
                }
            } else {
                CCart::ClearCart($cart_uuid);
                CCacheData::add();
            }


            $options_merchant = OptionsTools::find(
                [
                    'merchant_time_selection',
                    'merchant_timezone',
                    'merchant_default_currency',
                    'free_delivery_on_first_order',
                    'merchant_close_store',
                    'merchant_tip_type',
                    'merchant_default_tip',
                    'merchant_delivery_charges_type',
                    'booking_enabled'
                ],
                $merchant_id
            );

            $time_selection = $options_merchant['merchant_time_selection'] ?? 1;
            $merchant_default_currency = isset($options_merchant['merchant_default_currency']) ? $options_merchant['merchant_default_currency'] : '';
            $merchant_default_currency = !empty($merchant_default_currency) ? $merchant_default_currency : $base_currency;
            $merchant_timezone = isset($options_merchant['merchant_timezone']) ? $options_merchant['merchant_timezone'] : '';
            $merchant_close_store = $options_merchant['merchant_close_store'] ?? false;
            $merchant_close_store = $merchant_close_store == 1 ? true : false;
            if (!empty($merchant_timezone)) {
                Yii::app()->timezone = $merchant_timezone;
            }

            $store_open = true;
            $store_open_message = '';
            $show_schedule = true;
            $time_already_passed = false;

            if (in_array('check_opening', (array)$payload)) {
                if ($merchant_close_store) {
                    $store_open = false;
                    $show_schedule = false;
                    $store_open_message = t('This store is close and not accepting orders.');
                    $error[] = $store_open_message;
                }

                $enabled_website_ordering = Yii::app()->params['settings']['enabled_website_ordering'] ?? false;
                $enabled_website_ordering = $enabled_website_ordering == 1 ? true : false;
                if (!$enabled_website_ordering) {
                    $store_open = false;
                    $show_schedule = false;
                    $store_open_message = t('Currently unavailable.');
                    $error[] = $store_open_message;
                }

                if ($store_open) {
                    $date = date("Y-m-d");
                    $time_now = date("H:i");
                    if ($delivery_type == "schedule") {
                        $date = $transaction_info['delivery_date'] ?? $date;
                        $time_now = $transaction_info['delivery_time']['start_time'] ?? ($time ?? null);
                    }

                    try {
                        $datetime_to = date("Y-m-d g:i:s a", strtotime("$date $time_now"));
                        CMerchantListingV1::checkCurrentTime(date("Y-m-d g:i:s a"), $datetime_to);
                        $time_already_passed = false;
                    } catch (Exception $e) {
                        $time_already_passed = true;
                        $enabled_select_time = true;
                    }

                    try {
                        $respOpening = CMerchantListingV1::checkStoreOpen($merchant_id, $date, $time_now);
                        $merchant_open_status = $respOpening['merchant_open_status'] ?? false;
                        $holiday_id = $respOpening['holiday_id'] ?? false;
                        if (!$merchant_open_status) {
                            $store_open = false;
                            if ($time_selection == 3) {
                                $show_schedule = false;
                                $store_open_message = t('This store is close right now.');
                            } else $store_open_message = t('This store is close right now.');
                            $error[] = $store_open_message;
                        }
                        if ($holiday_id) {
                            $store_open = false;
                            $store_open_message = $respOpening['holiday_reason'] ?? t("Restaurant is close");
                            $error[] = $store_open_message;
                        }
                    } catch (Exception $e) {
                    }
                }
            }

            $this->code = 1;
            $this->msg = "ok";
            $this->details = [
                'cart_uuid' => $cart_uuid,
                'error' => $error,
                'items_count' => $items_count,
                'data' => $data,
                'store_open' => $store_open,
                'show_schedule' => $show_schedule,
                'store_open_message' => $store_open_message,
                'time_already_passed' => $time_already_passed,
            ];
        } catch (Exception $e) {
            $this->msg = KioskPayment::safeMessage($e);
        }
        $this->responseJson();
    }

    public function actionupdateCartItems()
    {
        try {

            $merchant_id = $this->currentMerchant['merchant_id'] ?? null;
            $cart_uuid =  Yii::app()->request->getPost('cart_uuid', null);
            $cart_row =  Yii::app()->request->getPost('cart_row', null);
            $item_qty =  Yii::app()->request->getPost('item_qty', null);

            if (!$cart_uuid) {
                $this->msg = t("Invalid cart please start over");
                $this->responseJson();
            }
            if (!$cart_row) {
                $this->msg = t("Invalid cart row please start over");
                $this->responseJson();
            }
            if (!$item_qty) {
                $this->msg = t("Invalid qty please start over");
                $this->responseJson();
            }

            $this->assertOwnCart($cart_uuid);
            CCart::update($cart_uuid, $cart_row, $item_qty);
            CCart::applyAutoAddPromo($cart_uuid, $merchant_id);

            $this->code = 1;
            $this->msg = "Ok";
            $this->details = [];
        } catch (Exception $e) {
            $this->msg = KioskPayment::safeMessage($e);
        }
        $this->responseJson();
    }

    public function actionremoveCartItem()
    {
        try {

            $cart_uuid =  Yii::app()->request->getPost('cart_uuid', null);
            $row =  Yii::app()->request->getPost('row', null);

            if (!$cart_uuid) {
                $this->msg = t("Invalid cart please start over");
                $this->responseJson();
            }
            if (!$row) {
                $this->msg = t("Invalid cart row please start over");
                $this->responseJson();
            }

            $this->assertOwnCart($cart_uuid);
            CCart::remove($cart_uuid, $row);
            $this->code = 1;
            $this->msg = "Ok";
            $this->details = [];
        } catch (Exception $e) {
            $this->msg = KioskPayment::safeMessage($e);
        }
        $this->responseJson();
    }

    public function actionclearCart()
    {
        try {

            $cart_uuid =  Yii::app()->request->getQuery('cart_uuid', null);
            if (!$cart_uuid) {
                $this->msg = t("Invalid cart uuid");
                $this->responseJson();
            }

            $this->assertOwnCart($cart_uuid);
            CCart::clear($cart_uuid);
            $this->code = 1;
            $this->msg = "Ok";
            $this->details = array(
                'data' => array()
            );
        } catch (Exception $e) {
            $this->msg = KioskPayment::safeMessage($e);
        }
        $this->responseJson();
    }

    public function actionPlaceOrder()
    {
        try {

            $merchant_id = $this->currentMerchant['merchant_id'] ?? null;
            $cart_uuid =  Yii::app()->request->getPost('cart_uuid', null);
            $payment_code =  Yii::app()->request->getPost('payment_code', null);
            $served_type =  Yii::app()->request->getPost('served_type', '');
            $table_number =  Yii::app()->request->getPost('table_number', '');
            $served_type = mb_substr(trim(strip_tags((string) $served_type)), 0, 50);
            $table_number = mb_substr(trim(strip_tags((string) $table_number)), 0, 20);

            if (!$cart_uuid) {
                $this->msg = t("Invalid cart id");
                $this->responseJson();
            }

            if (!$payment_code) {
                $this->msg = t("Invalid payment code");
                $this->responseJson();
            }

            // 'none' = pay online later, otherwise a pay-at-counter method the merchant has enabled
            if ($payment_code !== 'none') {
                $counter_codes = [];
                try {
                    foreach (CPayments::PaymentList($merchant_id, false, false, '', true, 0) as $payment_item) {
                        $counter_codes[] = $payment_item['payment_code'];
                    }
                } catch (Exception $e) {
                }
                if (!in_array($payment_code, $counter_codes, true)) {
                    $this->msg = t("Invalid payment code");
                    $this->responseJson();
                }
            }

            $distance = 0;
            $error = array();
            $minimum_order = 0;
            $maximum_order = 0;
            $merchant_info = array();
            $distance_covered = 0;
            $merchant_lat = '';
            $merchant_lng = '';
            $out_of_range = false;
            $address_component = array();
            $commission = 0;
            $commission_based = '';
            $merchant_id = 0;
            $merchant_earning = 0;
            $total_discount = 0;
            $service_fee = 0;
            $delivery_fee = 0;
            $packagin_fee = 0;
            $tip = 0;
            $total_tax = 0;
            $tax = 0;
            $promo_details = array();
            $summary = array();
            $offer_total = 0;
            $tax_type = '';
            $tax_condition = '';
            $small_order_fee = 0;
            $self_delivery = false;
            $exchange_rate = 1;
            $exchange_rate_use_currency_to_admin = 1;
            $exchange_rate_merchant_to_admin = 1;
            $exchange_rate_base_customer = 1;
            $exchange_rate_admin_to_merchant = 1;
            $payment_exchange_rate = 1;
            $card_fee = 0;
            $points_to_earn = 0;
            $points_label = '';
            $points_earned = 0;
            $sub_total_without_cnd = 0;
            $booking_enabled = false;

            $transaction_type = '';
            $amount_due = 0;
            $wallet_use_amount = 0;
            $room_uuid = '';
            $table_uuid = '';
            $guest_number = 0;

            $currency_code = $this->data['$currency_code'] ?? '';
            $base_currency = Price_Formatter::$number_format['currency_code'];

            $options_merchant = OptionsTools::find(['merchant_timezone', 'merchant_default_currency', 'booking_enabled'], $merchant_id);
            $merchant_default_currency = isset($options_merchant['merchant_default_currency']) ? $options_merchant['merchant_default_currency'] : '';
            $merchant_default_currency = !empty($merchant_default_currency) ? $merchant_default_currency : $base_currency;
            $currency_code = !empty($currency_code) ? $currency_code : (empty($merchant_default_currency) ? $base_currency : $merchant_default_currency);

            // $payload = array(
            //     'items','merchant_info','service_fee',
            //     'delivery_fee','packaging','tax','tips','checkout','discount',
            //     'summary','total','card_fee','points','points_discount'
            // );
            $payload = array(
                'items',
                'merchant_info',
                'service_fee',
                'delivery_fee',
                'packaging',
                'tax',
                //'tips',
                'checkout',
                'discount',
                'distance_new',
                'summary',
                'total',
                'card_fee',
                'points',
                'points_discount'
            );

            $unit = Yii::app()->params['settings']['home_search_unit_type'] ?? 'mi';
            $is_pos = true;

            $atts = CCart::getAttributesAll($cart_uuid, array(
                'whento_deliver',
                'promo',
                'promo_type',
                'promo_id',
                'tips',
                'delivery_date',
                'delivery_time',
                'transaction_type',
                'room_uuid',
                'table_uuid',
                'guest_number',
                'customer_name',
                'address_uuid',
                'client_id',
                'pos_address',
                'driver_id'
            ));
            $transaction_type = $atts['transaction_type'] ?? '';
            $whento_deliver = $atts['whento_deliver'] ?? 'now';
            $room_uuid = $atts['room_uuid'] ?? '';
            $table_uuid = $atts['table_uuid'] ?? '';
            $guest_number = $atts['guest_number'] ?? 0;
            $customer_name = $atts['customer_name'] ?? '';
            $address_uuid = $atts['address_uuid'] ?? null;
            $client_id = $atts['client_id'] ?? null;
            $pos_address = $atts['pos_address'] ?? null;
            $driver_id = $atts['driver_id'] ?? 0;

            require_once 'get-cart.php';

            if (is_array($error) && count($error) >= 1) {
                $this->msg = $error;
                $this->responseJson();
            }

            // the cart must belong to this kiosk's merchant
            if ((int) $merchant_id !== (int) ($this->currentMerchant['merchant_id'] ?? 0)) {
                $this->msg = t("Invalid cart id");
                $this->responseJson();
            }


            $merchant_type = $data['merchant']['merchant_type'];
            $commision_type = $data['merchant']['commision_type'];
            $merchant_commission = $data['merchant']['commission'];

            $sub_total_based  = CCart::getSubTotal_TobeCommission();
            $tax_total =  CCart::getTotalTax();

            $resp_comm = CCommission::getCommissionValueNew([
                'merchant_id' => $merchant_id,
                'transaction_type' => $transaction_type,
                'merchant_type' => $merchant_type,
                'commision_type' => $commision_type,
                'merchant_commission' => $merchant_commission,
                'sub_total' => $sub_total_based,
                'sub_total_without_cnd' => $sub_total_without_cnd,
                'total' => $total,
                'service_fee' => $service_fee,
                'delivery_fee' => $delivery_fee,
                'tax_settings' => $tax_settings,
                'tax_total' => $tax_total,
                'self_delivery' => $self_delivery,
            ]);
            if ($resp_comm) {
                $commission_based = $resp_comm['commission_based'];
                $commission = $resp_comm['commission'];
                $merchant_earning = $resp_comm['merchant_earning'];
                $merchant_commission = $resp_comm['commission_value'];
                $commision_type = $resp_comm['commission_type'];
            }

            $sub_total_less_discount  = CCart::getSubTotal_lessDiscount();

            if (is_array($summary) && count($summary) >= 1) {
                foreach ($summary as $summary_item) {
                    switch ($summary_item['type']) {
                        case "voucher":
                            $total_discount = CCart::cleanNumber($summary_item['raw']);
                            break;
                        case "offers":
                            $total_discount += CCart::cleanNumber($summary_item['raw']);
                            $offer_total = CCart::cleanNumber($summary_item['raw']);
                            break;
                        case "service_fee":
                            $service_fee = CCart::cleanNumber($summary_item['raw']);
                            break;
                        case "delivery_fee":
                            $delivery_fee = CCart::cleanNumber($summary_item['raw']);
                            break;
                        case "packaging_fee":
                            $packagin_fee = CCart::cleanNumber($summary_item['raw']);
                            break;
                        case "tip":
                            $tip = CCart::cleanNumber($summary_item['raw']);
                            break;
                        case "tax":
                            $total_tax += CCart::cleanNumber($summary_item['raw']);
                            break;
                        case "points_discount":
                            $total_discount += CCart::cleanNumber($summary_item['raw']);
                            $points_earned = CCart::cleanNumber($summary_item['raw']);
                            break;
                        case "manual_discount":
                            $mdd_offer_discount = 0;
                            $manual_discount_data = isset($atts['promo']) ? json_decode($atts['promo'], true) : null;
                            if (is_array($manual_discount_data) && count($manual_discount_data) >= 1) {
                                $mdd_offer_discount = isset($manual_discount_data['value']) ? $manual_discount_data['value'] : 0;
                            }
                            $promo_details = [
                                'promo_type' => "manual_discount",
                                'offer_discount' => floatval(CCart::cleanNumber($mdd_offer_discount)),
                                'value' => CCart::cleanNumber($summary_item['raw']),
                            ];
                            break;
                        default:
                            break;
                    }
                }
            }

            if ($tax_enabled) {
                $tax_type = CCart::getTaxType();
                $tax_condition = CCart::getTaxCondition();
                if ($tax_type == "standard" || $tax_type == "euro") {
                    if (is_array($tax_condition) && count($tax_condition) >= 1) {
                        foreach ($tax_condition as $tax_item_cond) {
                            $tax = isset($tax_item_cond['tax_rate']) ? $tax_item_cond['tax_rate'] : 0;
                        }
                    }
                }
            }

            $model = new AR_ordernew;
            $model->scenario = $transaction_type;
            $model->flow_status = 'awaiting_payment';
            $model->order_uuid = CommonUtility::generateUIID();
            $model->merchant_id = intval($merchant_id);
            $model->client_id = intval($client_id);
            $model->service_code = $transaction_type;
            $model->validate_payment_change = false;
            $model->total_discount = floatval($total_discount);
            $model->points = floatval($points_earned);
            $model->sub_total = floatval($sub_total);
            $model->sub_total_less_discount = floatval($sub_total_less_discount);
            $model->service_fee = floatval($service_fee);
            $model->small_order_fee = floatval($small_order_fee);
            $model->delivery_fee = floatval($delivery_fee);
            $model->packaging_fee = floatval($packagin_fee);
            $model->card_fee = floatval($card_fee);
            $model->tax_type = $tax_type;
            $model->tax = floatval($tax);
            $model->tax_total = floatval($total_tax);
            $model->courier_tip = floatval($tip);
            $model->total = floatval($total);
            $model->total_original = floatval($total);
            $model->amount_due = floatval($amount_due);
            $model->wallet_amount = floatval($wallet_use_amount);

            $model->booking_enabled = $booking_enabled;
            $model->room_id = $room_uuid;
            $model->table_id = $table_uuid;
            $model->guest_number = $guest_number;

            if (is_array($promo_details) && count($promo_details) >= 1) {
                if ($promo_details['promo_type'] == "voucher") {
                    $model->promo_code = $promo_details['voucher_name'];
                    $model->promo_total = $promo_details['less_amount'];
                    $model->promo_owner = $promo_details['voucher_owner'];
                } elseif ($promo_details['promo_type'] == "offers") {
                    $offer_cap = isset($promo_details['max_discount_cap']) ? $promo_details['max_discount_cap'] : 0;
                    $model->offer_discount = $promo_details['less_amount'];
                    $model->offer_total = floatval($offer_total);
                    $model->offer_cap = floatval($offer_cap);
                } elseif ($promo_details['promo_type'] == "manual_discount") {
                    $model->offer_discount = floatval($promo_details['offer_discount']) ?? 0;
                    $model->offer_total = floatval($promo_details['value']) ?? 0;
                }
            }

            $model->whento_deliver = $whento_deliver;
            if ($model->whento_deliver == "now") {
                $model->delivery_date = CommonUtility::dateNow();
                $delivery_date_time = CommonUtility::dateNow();
            } else {
                $model->delivery_date = $delivery_date;
                $model->delivery_time = $delivery_time;
                $model->delivery_time_end = $delivery_time;
                $delivery_date_time = "$model->delivery_date $model->delivery_time";
            }

            $model->delivery_date_time = $delivery_date_time;
            $model->commission_type = $commision_type;
            $model->commission_value = $merchant_commission;
            $model->commission_based = $commission_based;
            $model->commission = floatval($commission);
            $model->commission_original = floatval($commission);
            $model->merchant_earning = floatval($merchant_earning);
            $model->merchant_earning_original = floatval($merchant_earning);

            $metas = CCart::getAttributesAll(
                $cart_uuid,
                [
                    'promo',
                    'promo_type',
                    'promo_id',
                    'tips',
                    'cash_change',
                    'customer_name',
                    'contact_number',
                    'contact_email',
                    'include_utensils',
                    'point_discount'
                ]
            );
            if (!$metas) {
                $metas = [];
            }
            $metas['customer_name'] = 'Walk-in Customer';
            $metas['self_delivery'] = $self_delivery == true ? 1 : 0;
            $metas['points_to_earn'] = floatval($points_to_earn);
            $metas['timezone'] = Yii::app()->timezone;
            $metas['order_version'] = 1;

            if (!empty($served_type)) {
                $metas['served_type'] = $served_type;
            }
            if (!empty($table_number)) {
                $metas['table_number'] = $table_number;
            }

            $model->items = $data['items'];
            $model->meta = $metas;
            $model->cart_uuid = $cart_uuid;

            //$model->address_component = $address_component;
            $model->tax_use = $tax_settings;
            $model->tax_for_delivery = $tax_delivery;

            $model->base_currency_code = $merchant_default_currency;
            $model->use_currency_code = $currency_code;
            $model->admin_base_currency = $base_currency;

            $model->exchange_rate = floatval($exchange_rate_base_customer);
            $model->exchange_rate_use_currency_to_admin = floatval($exchange_rate_use_currency_to_admin);
            $model->exchange_rate_merchant_to_admin = floatval($exchange_rate_merchant_to_admin);
            $model->exchange_rate_admin_to_merchant = floatval($exchange_rate_admin_to_merchant);

            $model->preparation_time_estimation = $preparation_time_estimation;
            $model->delivery_time_estimation = $delivery_time_estimation;

            $order_status = 'pending';
            $flow_status = 'kot';

            $model->request_from = "kiosk";
            $model->scenario = 'kiosk_entry_items';
            $model->payment_code = $payment_code;

            $is_payment_online = false;
            if (empty($payment_code) || $payment_code == 'none') {
                $is_payment_online = true;
            }

            if (!$is_payment_online) {
                $model->status = $order_status;
                $model->flow_status = $flow_status;
            }

            $model->kiosk_device_id = $this->currentKiosk['device_id'] ?? '';
            $model->display_order_code = CommonUtility::getOrderPrefix('kiosk');

            if ($model->save()) {
                $this->code = 1;
                $message = t("Please get your receipt and proceed to the counter for your payment");
                $next_page =  $is_payment_online ? 'create_payment' : "receipt";

                $this->msg = $message;
                $this->details = [
                    'order_id' => $model->order_id,
                    'order_uuid' => $model->order_uuid,
                    'queue_number' => $model->queue_number,
                    'order_number' => "{$model->display_order_code}-{$model->order_id}",
                    'payment_code' => $model->payment_code,
                    'next_page' => $next_page
                ];
            } else $this->msg = CommonUtility::parseModelErrorToString($model->getErrors());
        } catch (Exception $e) {
            $this->msg = KioskPayment::safeMessage($e);
        }
        $this->responseJson();
    }

    public function actioncheckPaymentStatus()
    {
        try {

            $order_uuid =  Yii::app()->request->getQuery('order_uuid', null);
            CCacheData::add();

            KioskPayment::loadOrder($order_uuid, $this->currentMerchant['merchant_id'] ?? null, $this->currentKiosk['device_id'] ?? null);
            $order = COrders::getWithoutCache($order_uuid);
            if ($order->payment_status == "unpaid") {
                $this->code = 3;
                $this->msg = t("Waiting");
                $this->details = [
                    'order->payment_status' => $order->payment_status
                ];
            } else if ($order->payment_status == "paid") {
                $this->code = 1;
                //$next_page =  $order->service_code == 'dinein' ? 'enter_table' : "receipt";
                $next_page =  "receipt";
                $this->msg = t("Succesful");
                $this->details = [
                    'order_id' => $order->order_id,
                    'order_uuid' => $order->order_uuid,
                    'queue_number' => $order->queue_number,
                    'order_number' => "{$order->display_order_code}-{$order->order_id}",
                    'payment_code' => $order->payment_code,
                    'payment_status' => $order->payment_status,
                    'next_page' => $next_page
                ];
            } else {
                $this->code = 2;
                $this->msg = t("Payment failed");
                $this->details = [
                    'payment_status' => $order->payment_status
                ];
            }
        } catch (Exception $e) {
            $this->msg = KioskPayment::safeMessage($e);
        }
        $this->responseJson();
    }

    public function actionorderDetails()
    {
        try {

            $order_uuid =  Yii::app()->request->getQuery('order_uuid', null);
            if (!$order_uuid) {
                $this->msg = t("Invalid order uuid");
                $this->responseJson();
            }

            KioskPayment::loadOrder($order_uuid, $this->currentMerchant['merchant_id'] ?? null);
            $exchange_rate = 1;
            $model_order = COrders::get($order_uuid);
            if ($model_order->base_currency_code != $model_order->use_currency_code) {
                $exchange_rate = $model_order->exchange_rate > 0 ? $model_order->exchange_rate : 1;
                Price_Formatter::init($model_order->use_currency_code);
            } else {
                Price_Formatter::init($model_order->use_currency_code);
            }
            COrders::setExchangeRate($exchange_rate);

            COrders::getContent($order_uuid, Yii::app()->language, 'customer');
            $merchant_id = COrders::getMerchantId($order_uuid);
            $merchant_info = COrders::getMerchant($merchant_id, Yii::app()->language);

            $items = COrders::getItems();
            $summary = COrders::getSummary();
            $order = COrders::orderInfo(Yii::app()->language);

            $data = array(
                'merchant' => $merchant_info,
                'order' => $order,
                'items' => $items,
                'summary' => $summary,
            );

            $this->code = 1;
            $this->msg = "ok";
            $this->details = $data;
        } catch (Exception $e) {
            $this->msg = KioskPayment::safeMessage($e);
        }
        $this->responseJson();
    }

    public function actioncreatePayment()
    {
        try {
            $order_uuid =  Yii::app()->request->getPost('order_uuid', null);
            $model = KioskPayment::loadOrder($order_uuid, $this->currentMerchant['merchant_id'] ?? null, $this->currentKiosk['device_id'] ?? null);
            if ($model['payment_status'] !== 'unpaid' || $model['flow_status'] !== 'awaiting_payment') {
                throw new Exception("This order cannot be paid online");
            }
            $order_id = $model['order_id'];

            // a new token replaces the previous one, so an older QR code stops working
            $token = KioskPayment::issueToken($order_id);
            $meta = COrders::getAttributesAll($order_id, ['payment_created_at', 'payment_expires_at']);
            $payment_created_at = $meta['payment_created_at'] ?? '';
            $payment_expires_at = $meta['payment_expires_at'] ?? '';

            $baseUrl = rtrim(CommonUtility::getHomebaseUrl(), '/');
            $payment_url = "{$baseUrl}/kiosk/pay/{$model['order_uuid']}/{$token}";

            $this->code = 1;
            $this->msg = "Ok";
            $this->details = [
                'payment_created_at' => $payment_created_at,
                'payment_expires_at' => $payment_expires_at,
                'payment_url' => $payment_url
            ];
        } catch (Exception $e) {
            $this->msg = KioskPayment::safeMessage($e);
        }
        $this->responseJson();
    }

    // Receipt data for the customer's phone (payment result / receipt pages), proven by the payment link token.
    // Only what those pages show: no customer, driver, commission or wallet data.
    public function actionphoneOrder()
    {
        try {
            $order_uuid = Yii::app()->request->getPost('order_uuid', null);
            $token = Yii::app()->request->getPost('payment_token', '');
            $link = KioskPayment::verifyLink($order_uuid, $token, false);
            $merchant_id = $link['merchant_id'];

            $model_order = COrders::get($order_uuid);
            if (!empty($model_order->base_currency_code)) {
                Price_Formatter::init($model_order->base_currency_code);
            }
            if ($model_order->is_commission_applied == 1) {
                COrders::setCommissionapplied(true);
            }

            COrders::getContent($order_uuid, Yii::app()->language);
            $merchant_info = COrders::getMerchant($merchant_id, Yii::app()->language);
            $order = COrders::orderInfo(Yii::app()->language, date("Y-m-d"));
            $info = $order['order_info'] ?? [];

            $items = [];
            foreach ((array) COrders::getItems() as $item) {
                $items[] = [
                    'item_name' => $item['item_name'] ?? '',
                    'qty' => $item['qty'] ?? 0,
                    'price' => $item['price'] ?? [],
                ];
            }
            $summary = [];
            foreach ((array) COrders::getSummary() as $line) {
                $summary[] = [
                    'name' => $line['name'] ?? '',
                    'value' => $line['value'] ?? '',
                    'type' => $line['type'] ?? '',
                ];
            }

            $this->code = 1;
            $this->msg = "OK";
            $this->details = [
                'data' => [
                    'merchant' => [
                        'restaurant_name' => $merchant_info['restaurant_name'] ?? '',
                        'logo' => $merchant_info['logo'] ?? '',
                        'url_logo' => $merchant_info['url_logo'] ?? '',
                    ],
                    'order' => [
                        'order_info' => [
                            'order_uuid' => $info['order_uuid'] ?? '',
                            'display_order_number' => $info['display_order_number'] ?? '',
                            'place_on_raw' => $info['place_on_raw'] ?? '',
                            'payment_status' => $info['payment_status'] ?? '',
                            'payment_code' => $info['payment_code'] ?? '',
                            'payment_name1' => $info['payment_name1'] ?? '',
                        ],
                    ],
                    'items' => $items,
                    'summary' => $summary,
                ],
            ];
        } catch (Exception $e) {
            $this->msg = KioskPayment::safeMessage($e);
        }
        $this->responseJson();
    }

    public function actionfetchorder()
    {
        try {

            $order_uuid = Yii::app()->request->getPost('order_uuid', null);
            $context = Yii::app()->request->getQuery('context', null);
            $exchange_rate = 1;

            KioskPayment::loadOrder($order_uuid, $this->currentMerchant['merchant_id'] ?? null);
            $model_order = COrders::get($order_uuid);
            $exchange_rate = $model_order->exchange_rate;
            if (!empty($model_order->base_currency_code)) {
                Price_Formatter::init($model_order->base_currency_code);
            }

            if ($model_order->is_commission_applied == 1) {
                COrders::setCommissionapplied(true);
            }

            COrders::getContent($order_uuid, Yii::app()->language);
            $merchant_id = $this->currentMerchant['merchant_id'];
            $merchant_info = COrders::getMerchant($merchant_id, Yii::app()->language);
            $items = COrders::getItems();
            $summary = COrders::getSummary();
            $summary_total = COrders::getSummaryTotal();
            $results_summary_subtotal = COrders::getSubTotal();
            $summary_subtotal = $results_summary_subtotal['sub_total'] ?? 0;

            $summary_transaction = COrders::getSummaryTransaction();

            $order = COrders::orderInfo(Yii::app()->language, date("Y-m-d"));
            $order_type = isset($order['order_info']) ? $order['order_info']['order_type'] : '';
            $payment_code = isset($order['order_info']) ? $order['order_info']['payment_code'] : '';
            $client_id = $order ? $order['order_info']['client_id'] : 0;
            $order_id = $order ? $order['order_info']['order_id'] : '';


            $customer = COrders::getClientInfo($client_id);

            $customer = is_array($customer) ? $customer : [];

            $buttons = array();
            $link_pdf = '';
            $print_settings = array();
            $payment_history = array();

            $driver_data = [];
            $driver_id = $order['order_info']['driver_id'];
            if ($driver_id > 0) {
                $now = date("Y-m-d");
                try {
                    $driver = CDriver::getDriver($driver_id);
                    $driver_data = [
                        'uuid' => $driver->driver_uuid,
                        'driver_name' => "$driver->first_name $driver->last_name",
                        'phone_number' => "+" . $driver->phone_prefix . $driver->phone,
                        'email_address' => $driver->email,
                        'photo_url' => CMedia::getImage($driver->photo, $driver->path, '@thumbnail', CommonUtility::getPlaceholderPhoto('driver')),
                        'url' => Yii::app()->createAbsoluteUrl("/merchantdriver/overview", ['id' => $driver->driver_uuid]),
                        'active_task' => CDriver::getCountActiveTask($driver->driver_id, $now)
                    ];
                } catch (Exception $e) {
                    //
                }
            }

            $order_table_data = [];
            if ($order_type == "dinein") {
                $order_table_data = COrders::orderMeta(['table_id', 'room_id', 'guest_number']);
                $room_id = isset($order_table_data['room_id']) ? $order_table_data['room_id'] : 0;
                $table_id = isset($order_table_data['table_id']) ? $order_table_data['table_id'] : 0;
                try {
                    $table_info = CBooking::getTableByID($table_id);
                    $order_table_data['table_name'] = $table_info->table_name;
                    $order_table_data['display_name'] = "{$table_info->table_prefix}-{$table_info->table_name}";
                } catch (Exception $e) {
                }
                try {
                    $room_info = CBooking::getRoomByID($room_id);
                    $order_table_data['room_name'] = $room_info->room_name;
                } catch (Exception $e) {
                }
            }

            $tip_added = 0;
            $merchant_settings = OptionsTools::find(['merchant_tip_type'], $merchant_id);
            $merchant_tip_type = $merchant_settings['merchant_tip_type'] ?? 'fixed';
            $tip_list = CTips::List($tip_added, $summary_subtotal, $merchant_tip_type, $exchange_rate);

            $points_balance = 0;
            $wallet_balance = 0;
            if ($client_id > 0 && $context == 'active') {
                $redemption_policy = Yii::app()->params['settings']['points_redemption_policy'] ?? 'universal';
                $points_balance = CPoints::getAvailableBalancePolicy($client_id, $redemption_policy, $merchant_id);
                $wallet_balance = CDigitalWallet::getAvailableBalance($client_id);
            }

            $data = array(
                'merchant' => $merchant_info,
                'order' => $order,
                'items' => $items,
                'summary' => $summary,
                'summary_total' => $summary_total,
                'summary_subtotal_raw' => $summary_subtotal,
                'summary_subtotal' => Price_Formatter::formatNumber($summary_subtotal),
                'summary_transaction' => $summary_transaction,
                'customer' => $customer,
                'buttons' => $buttons,
                'sold_out_options' => AttributesTools::soldOutOptions(),
                'link_pdf' => $link_pdf,
                'print_settings' => $print_settings,
                'payment_history' => $payment_history,
                'driver_data' => $driver_data,
                'order_table_data' => $order_table_data,
                'tip_list' => $tip_list,
                'points_balance' => [
                    'value' => Price_Formatter::convertToRaw($points_balance, 0, false, ","),
                    'raw' => $points_balance
                ],
                'wallet_balance' => [
                    'value' => Price_Formatter::formatNumber($wallet_balance),
                    'raw' => $wallet_balance
                ],
            );

            $this->code = 1;
            $this->msg = "OK";
            $this->details = array(
                'data' => $data,
            );
        } catch (Exception $e) {
            $this->msg = KioskPayment::safeMessage($e);
        }
        $this->responseJson();
    }
}
// end class
