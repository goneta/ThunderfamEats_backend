<?php
require_once Yii::getPathOfAlias('backend_webroot') . DIRECTORY_SEPARATOR . 'protected/vendor/php-jwt/vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class ApiController extends ApiBaseController
{
    // optional callable run by SubmitOrder() after an order is saved: function ($order, $api)
    public $afterOrderSaved = null;

    public function actioncreateTableSession()
    {
        try {

            $session_id = Yii::app()->request->getPost('session_id', null);
            $customer_token = Yii::app()->request->getPost('customer_token', null);

            $merchant_id = Yii::app()->request->getPost('merchant_id', null);
            $table_id = Yii::app()->request->getPost('table_id', null);

            $table_resp = CBooking::fetchTable($table_id, 'table_id');
            $table_uuid = $table_resp['table_uuid'];
            $table_status = $table_resp['status'];

            if ($session_id && $customer_token) {
                try {
                    $session_resp = CTableOrder::fetchSession($session_id, false, true, $table_id);
                    if ($session_resp['status'] == 'active') {
                        $customer_resp = CTableOrder::fetchCustomer($customer_token);
                        if ($customer_resp) {
                            $table_session = [
                                'session_id' => $session_id,
                                'order_id' => $session_resp['order_id'],
                                'status' => $session_resp['status'],
                                'join_code' => $session_resp['join_code'],
                                'customer_token' => $customer_token,
                                'is_host' => $customer_resp['is_host'] == 1 ? true : false
                            ];
                            $this->code = 1;
                            $this->msg = "Ok";
                            $this->details = [
                                'table_session' => $table_session
                            ];
                        }
                        $this->responseJson();
                    }
                } catch (Exception $e) {
                }
            }

            $tableStatus = ['occupied'];
            if (in_array($table_status, $tableStatus)) {
                $table_session_status = $session_resp['status'] ?? '';
                //dump($table_session_status);
                $this->code = 1;
                $this->msg = "Ok";
                //$redirect = $table_session_status == 'paid' ? $this->createAbsoluteUrl("/qr/order-paid/$table_uuid")  : $this->createAbsoluteUrl("/qr/join/$table_uuid");
                $redirect = $this->createAbsoluteUrl("/qr/join/$table_uuid");
                if ($table_session_status == 'paid') {
                    $redirect = $this->createAbsoluteUrl("/qr/order-paid/$table_uuid");
                } else if ($table_session_status == 'closed') {
                    $redirect = $this->createAbsoluteUrl("/qr/closed/$table_uuid");
                }
                $this->details = [
                    'redirect' => $redirect
                ];
                $this->responseJson();
            }

            $session_resp = CTableOrder::resolveTableSession([
                'table_id' => $table_id,
                'merchant_id' => $merchant_id,
            ]);
            $session_id = $session_resp['session_id'] ?? null;

            $customer_resp = CTableOrder::resolveCustomer([
                'session_id' => $session_id,
                'customer_token' => null,
            ]);

            $table_session = array_merge($session_resp, $customer_resp);

            $this->code = 1;
            $this->msg = "Ok";
            $this->details = [
                'table_session' => $table_session,
            ];
        } catch (Exception $e) {
            $this->msg = t($e->getMessage());
        }
        $this->responseJson();
    }

    public function actiongetTableSession()
    {
        try {
            $session_id = Yii::app()->request->getPost('session_id', null);
            $customer_token = Yii::app()->request->getPost('customer_token', null);

            $resp = CTableOrder::fetchSession($session_id, false, true);
            $table_session_status = $resp['status'];

            $redirect = null;

            switch ($table_session_status) {
                case 'paid':
                    $orders = COrders::fetchOrder($resp['order_id'], 'order_id');
                    $redirect = Yii::app()->createAbsoluteUrl("/qr/payment-success/" . $orders['order_uuid']);
                    break;

                case "closed":
                case "reset":
                    try {
                        $table = CBooking::fetchTable($resp['table_id'], 'table_id');
                    } catch (Exception $e) {
                    }
                    $redirect = Yii::app()->createAbsoluteUrl("/qr/closed/" . $table['table_uuid'] ?? '');
                    break;
            }

            $table_session = [
                'session_id' => $resp['session_id'],
                'order_id' => $resp['order_id'],
                'status' => $resp['status'],
                'join_code' => $resp['join_code'] ?? '',
                'customer_token' => $customer_token
            ];

            $customer_session = CTableOrder::fetchCustomer($customer_token);
            $customer_session['is_host'] = $customer_session['is_host'] == 1 ? true : false;
            if (!$customer_session) {
                $this->msg = t("Invalid customer session");
                $this->responseJson();
            }

            $current_user = null;
            if ($this->currentUser) {
                $current_user = [
                    'client_uuid' => $this->currentUser->client_uuid,
                    'first_name' => $this->currentUser->first_name,
                    'last_name' => $this->currentUser->last_name,
                ];
                CTableOrder::updateTableCustomer([
                    'customer_token' => $customer_token,
                    'customer_id' => $this->currentUser->client_id,
                    'name' => $this->currentUser->first_name . " " . $this->currentUser->last_name,
                ]);
            }

            $phone_prefix = AttributesTools::countryMobilePrefix();

            $this->code = 1;
            $this->msg = "Ok";
            $this->details = [
                'table_session' => $table_session,
                'customer_session' => $customer_session,
                'current_user' => $current_user,
                'redirect' => $redirect,
                'phone_prefix' => $phone_prefix ? $phone_prefix : [],
            ];
        } catch (Exception $e) {
            $this->msg = t($e->getMessage());
        }
        $this->responseJson();
    }

    public function actionMenu()
    {
        try {

            $merchant_id = $this->currentMerchant['merchant_id'];
            $currency_code = Yii::app()->request->getPost('currency_code', null);
            $base_currency = Price_Formatter::$number_format['currency_code'];

            $multicurrency_enabled = isset(Yii::app()->params['settings']['multicurrency_enabled']) ? Yii::app()->params['settings']['multicurrency_enabled'] : false;
            $multicurrency_enabled = $multicurrency_enabled == 1 ? true : false;

            $exchange_rate = 1;

            // CHECK IF MERCHANT HAS DIFFERENT TIMEZONE
            $options_merchant = OptionsTools::find(['merchant_timezone', 'merchant_default_currency'], $merchant_id);
            $merchant_timezone = isset($options_merchant['merchant_timezone']) ? $options_merchant['merchant_timezone'] : '';
            $merchant_default_currency = isset($options_merchant['merchant_default_currency']) ? $options_merchant['merchant_default_currency'] : '';
            $merchant_default_currency = !empty($merchant_default_currency) ? $merchant_default_currency : $base_currency;
            if (!empty($merchant_timezone)) {
                Yii::app()->timezone = $merchant_timezone;
            }

            $currency_code = !empty($currency_code) ? $currency_code : (empty($merchant_default_currency) ? $base_currency : $merchant_default_currency);

            // SET CURRENCY
            if (!empty($currency_code) && $multicurrency_enabled) {
                Price_Formatter::init($currency_code);
                if ($currency_code != $merchant_default_currency) {
                    $exchange_rate = CMulticurrency::getExchangeRate($merchant_default_currency, $currency_code);
                }
            }

            CMerchantMenu::setExchangeRate($exchange_rate);

            $category = CMerchantMenu::getCategory($merchant_id, Yii::app()->language);
            $category = CMerchantMenu::getCategory($merchant_id, Yii::app()->language);
            $items = CMerchantMenu::getMenu($merchant_id, Yii::app()->language);
            $promoItems = CMerchantMenu::getPromoItems($merchant_id);
            $items_not_available = CMerchantMenu::getItemAvailability($merchant_id, date("w"), date("H:h:i"));
            $category_not_available = CMerchantMenu::getCategoryAvailability($merchant_id, date("w"), date("H:h:i"));
            $dish = CMerchantMenu::getDish(Yii::app()->language);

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

            foreach ($category as &$categories) {
                $categories['available'] = true;
                $category_available = true;
                if (in_array($categories['cat_id'], (array)$category_not_available)) {
                    $categories['available'] = false;
                    $category_available = false;
                }
                foreach ($categories['items'] as $item_id) {
                    if (isset($items[$item_id])) {
                        $available = $items[$item_id]['available'] ?? false;
                        $items[$item_id]['available']  = $available && $category_available;
                        $categories['item_list'][] = $items[$item_id];
                    }
                }
            }

            // MERCHANT PROMO
            $promo_list = [];
            try {
                CPromos::setExchangeRate($exchange_rate);
                $promo_list = CPromos::getAvaialblePromoNew([$merchant_id], CommonUtility::dateOnly(), false, true);
            } catch (Exception $e) {
            }

            $recommended_items = [];
            try {
                $recommended_items = CMerchantMenu::getItemFeaturedV2($merchant_id, 'recommended', Yii::app()->language);
            } catch (Exception $e) {
            }

            $data = array(
                'category' => $category,
                'items' => $items,
                'items_not_available' => $items_not_available,
                'category_not_available' => $category_not_available,
                'dish' => $dish,
                'promo_list' => $promo_list,
                'recommended_items' => $recommended_items
            );

            $this->code = 1;
            $this->msg = "OK";
            $this->details = array(
                'merchant_id' => $merchant_id,
                'data' => $data,
            );
        } catch (Exception $e) {
            $this->msg = t($e->getMessage());
        }
        $this->responseJson();
    }

    public function actiongetMenuItem()
    {
        try {

            $merchant_id = $this->currentMerchant['merchant_id'];
            $cat_id =  Yii::app()->request->getQuery('cat_id', null);
            $item_uuid =  Yii::app()->request->getQuery('item_uuid', null);
            $customer_id =  Yii::app()->request->getQuery('customer_id', null);
            $session_id =  Yii::app()->request->getQuery('session_id', null);

            CTableOrder::updateTableActivity($session_id);

            $points_enabled = Yii::app()->params['settings']['points_enabled'] ?? false;
            $points_enabled = $points_enabled == 1 ? true : false;
            $points_earning_rule = isset(Yii::app()->params['settings']['points_earning_rule']) ? Yii::app()->params['settings']['points_earning_rule'] : 'sub_total';
            $points_earning_points = isset(Yii::app()->params['settings']['points_earning_points']) ? Yii::app()->params['settings']['points_earning_points'] : 0;

            if ($points_enabled && ($meta = AR_merchant_meta::getValue($merchant_id, 'loyalty_points'))) {
                $points_enabled = $meta['meta_value'] == 1;
            }

            if ($customer_id == "walkin" || empty($customer_id) || is_null($customer_id)) {
                $points_enabled = false;
            }

            $exchange_rate = 1;

            $points = [
                'points_enabled' => $points_enabled,
                'points_earning_rule' => $points_earning_rule,
                'points_earning_points' => $points_earning_points,
            ];

            CMerchantMenu::setExchangeRate($exchange_rate);
            CMerchantMenu::setAdminExchangeRate($exchange_rate);
            CMerchantMenu::setPointsRate($points_enabled, $points_earning_rule, $points_earning_points);

            $items = CMerchantMenu::getMenuItem($merchant_id, $cat_id, $item_uuid, Yii::app()->language);
            $addons = CMerchantMenu::getItemAddonCategory($merchant_id, $item_uuid, Yii::app()->language);
            $addon_items = CMerchantMenu::getAddonItems($merchant_id, $item_uuid, Yii::app()->language);
            $meta = CMerchantMenu::getItemMeta($merchant_id, $item_uuid);
            $meta_details = CMerchantMenu::getMeta($merchant_id, $item_uuid, Yii::app()->language);

            $items_not_available = CMerchantMenu::getItemAvailability($merchant_id, date("w"), date("H:h:i"));
            $category_not_available = CMerchantMenu::getCategoryAvailability($merchant_id, date("w"), date("H:h:i"));

            $items['save_item'] = false;
            if ($this->currentUser) {
                try {
                    CSavedStore::getSaveItems($this->currentUser->client_id, $merchant_id, $items['item_id']);
                    $items['save_item'] = true;
                } catch (Exception $e) {
                }
            }

            $data = array(
                'items' => $items,
                'addons' => $addons,
                'addon_items' => $addon_items,
                'meta' => $meta,
                'meta_details' => $meta_details,
                'items_not_available' => $items_not_available,
                'category_not_available' => $category_not_available
            );

            $config = array();
            $format = Price_Formatter::$number_format;
            $config = [
                'precision' => $format['decimals'],
                'decimal' => $format['decimal_separator'],
                'thousands' => $format['thousand_separator'],
                'prefix' => $format['position'] == 'left' ? $format['currency_symbol'] : '',
                'suffix' => $format['position'] == 'right' ? $format['currency_symbol'] : ''
            ];
            $this->code = 1;
            $this->msg = "ok";
            $this->details = array(
                'next_action' => "show_item_details",
                'sold_out_options' => AttributesTools::soldOutOptions(),
                'default_sold_out_options' => [
                    'label' => t("Go with merchant recommendation"),
                    'value' => "substitute"
                ],
                'data' => $data,
                'points' => $points,
                'config' => $config
            );
        } catch (Exception $e) {
            $this->msg = t($e->getMessage());
        }
        $this->responseJson();
    }

    public function actionaddCartItems()
    {
        try {

            $is_request_bill = $this->data['is_request_bill'] ?? false;
            $is_request_bill = $is_request_bill == 1 ? true : false;
            $order_uuid = $this->data['order_uuid'] ?? null;
            if ($is_request_bill && $order_uuid) {
                CTableOrder::requestBillCancel($order_uuid);
            }

            $merchant_id = $this->currentMerchant['merchant_id'];
            if (!$merchant_id) {
                $this->msg = t("Invalid merchant id");
                $this->responseJson();
            }

            $uuid = CommonUtility::createUUID("{{cart}}", 'cart_uuid');
            $cart_row = CommonUtility::generateUIID();
            $cart_uuid = isset($this->data['cart_uuid']) ? $this->data['cart_uuid'] : '';
            $transaction_type = isset($this->data['transaction_type']) ? $this->data['transaction_type'] : '';
            $cart_uuid = !empty($cart_uuid) ? $cart_uuid : $uuid;
            $cat_id = isset($this->data['cat_id']) ? (int)$this->data['cat_id'] : '';
            $item_token = isset($this->data['item_token']) ? $this->data['item_token'] : '';
            $item_size_id = isset($this->data['item_size_id']) ? (int)$this->data['item_size_id'] : 0;
            $item_qty = isset($this->data['item_qty']) ? (int)$this->data['item_qty'] : 0;
            $special_instructions = isset($this->data['special_instructions']) ? $this->data['special_instructions'] : '';
            $if_sold_out = isset($this->data['if_sold_out']) ? $this->data['if_sold_out'] : '';
            $inline_qty = isset($this->data['inline_qty']) ? (int)$this->data['inline_qty'] : 0;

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
                'inline_qty' => $inline_qty,
                'transaction_type' => $transaction_type
            );

            // Universal QR "Edit" in the cart: the edited item replaces its old row (one transaction, so a failure keeps the old row)
            $replace_row = trim((string) ($this->data['replace_row'] ?? ''));
            if ($replace_row !== '') {
                $transaction = Yii::app()->db->beginTransaction();
                try {
                    CCart::remove($cart_uuid, $replace_row);
                    CCart::add($items);
                    $transaction->commit();
                } catch (Exception $e) {
                    $transaction->rollback();
                    throw $e;
                }
            } else {
                CCart::add($items);
            }
            CCart::applyAutoAddPromo($cart_uuid, $merchant_id);

            $this->code = 1;
            $this->msg = "OK";
            $this->details = array(
                'cart_uuid' => $cart_uuid
            );
        } catch (Exception $e) {
            $this->msg = t($e->getMessage());
        }
        $this->responseJson();
    }

    public function actiongetcart()
    {
        try {

            $merchant_id = $this->currentMerchant['merchant_id'];
            $cart_uuid = $this->data['cart_uuid'] ?? null;
            $payload = $this->data['payload'] ?? null;
            $location = $this->data['location'] ?? null;

            $latitude = $this->data['latitude'] ?? null;
            $longitude = $this->data['longitude'] ?? null;

            $currency_code = $this->data['currency_code'] ?? '';
            $base_currency = Price_Formatter::$number_format['currency_code'];

            $post_transaction_type = $this->data['transaction_type'] ?? null;

            if (!$merchant_id) {
                $this->msg = t("Invalid merchant id");
                $this->responseJson();
            }
            if (!$cart_uuid) {
                $cart_uuid = CommonUtility::createUUID("{{cart}}", 'cart_uuid');
            }

            $distance = 0;
            $unit = isset(Yii::app()->params['settings']['home_search_unit_type']) ? Yii::app()->params['settings']['home_search_unit_type'] : 'mi';
            $error = array();
            $minimum_order = 0;
            $maximum_order = 0;
            $min_order_free_delivery = 0;
            $merchant_info = array();
            $delivery_fee = 0;
            $distance_covered = 0;
            $merchant_lat = '';
            $merchant_lng = '';
            $out_of_range = false;
            $address_component = array();
            $exchange_rate = 1;
            $admin_exchange_rate = 1;
            $points_to_earn = 0;
            $points_label = '';
            $free_delivery_on_first_order = false;
            $table_data = [];
            $driver_data = [];

            $cart_model = AR_cart::model()->find("merchant_id=:merchant_id AND cart_uuid=:cart_uuid", [
                ':merchant_id' => $merchant_id,
                ':cart_uuid' => $cart_uuid
            ]);

            if (!$cart_model) {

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
                    'driver_data',
                    'table_prefix'
                ]);

                $transaction_type = $customer_atts['transaction_type'] ?? $post_transaction_type;
                $address_component = isset($customer_atts['pos_address']) ? $customer_atts['pos_address'] : '';
                $address_component = !empty($address_component) ? json_decode($address_component, true) : '';

                $client_id = isset($customer_atts['client_id']) ? $customer_atts['client_id'] : 0;
                //$customer_name = $customer_atts['customer_name'] ?? t('Walk-in Customer');
                $customer_name = $customer_atts['customer_name'] ?? '';

                $driver_data = $customer_atts['driver_data'] ?? null;
                $driver_data = $driver_data ? json_decode($driver_data, true) : null;

                if ($transaction_type) {
                    CCart::savedAttributes($cart_uuid, Yii::app()->params->local_transtype, $transaction_type);
                }

                // $customer_data = [
                //     'id' => $client_id,
                //     'data' => [
                //         'value' => $client_id > 0 ? $client_id : 'walkin',
                //         'label' => $customer_name,
                //     ]
                // ];

                // if ($table_data = CCart::getAttributesAll($cart_uuid, ['guest_number', 'table_uuid', 'room_uuid', 'table_prefix'])) {
                //     $table_uuid = isset($table_data['table_uuid']) ? $table_data['table_uuid'] : '';
                //     try {
                //         $table_details = CBooking::getTable($table_uuid);
                //         $table_data['table_name'] = $table_details->table_name;
                //         $table_data['min_covers'] = $table_details->min_covers;
                //         $table_data['max_covers'] = $table_details->max_covers;
                //         $table_data['display_name'] = "{$table_details->table_prefix}-{$table_details->table_name}";
                //     } catch (Exception $e) {
                //     }
                // } else $table_data = [];

                $table_uuid = $this->data['table_uuid'] ?? null;
                $saved_table_uuid = $customer_atts['table_uuid'] ?? null;
                if (empty($saved_table_uuid) && $table_uuid) {
                    if ($table_info = CBooking::getTableDetails($merchant_id, $table_uuid)) {
                        CCart::savedAttributes($cart_uuid, 'room_uuid', $table_info['room_uuid']);
                        CCart::savedAttributes($cart_uuid, 'table_uuid', $table_info['table_uuid']);
                        CCart::savedAttributes($cart_uuid, 'guest_number', null);
                        CCart::savedAttributes($cart_uuid, 'table_name', $table_info['table_name']);
                        CCart::savedAttributes($cart_uuid, 'table_prefix', $table_info['table_prefix']);
                        $table_data  = [
                            'table_name' => $table_info['table_name'],
                            'min_covers' => '',
                            'max_covers' => '',
                            'display_name' => "{$table_info['table_prefix']}-{$table_info['table_name']}",
                        ];
                    }
                }

                $this->msg = t("Cart is empty");

                $this->details = [
                    'cart_uuid' => $cart_uuid,
                    'transaction_type' => $transaction_type,
                    //'customer_data' => $customer_data,
                    'address_component' => $address_component,
                    'table_data' => $table_data,
                    'driver_data' => $driver_data
                ];
                $this->responseJson();
            }

            if ($table_data = CCart::getAttributesAll($cart_uuid, ['guest_number', 'table_uuid', 'room_uuid'])) {
                $table_uuid = isset($table_data['table_uuid']) ? $table_data['table_uuid'] : '';
                try {
                    $table_details = CBooking::getTable($table_uuid);
                    $table_data['table_name'] = $table_details->table_name;
                    $table_data['min_covers'] = $table_details->min_covers;
                    $table_data['max_covers'] = $table_details->max_covers;
                    $table_data['display_name'] = "{$table_details->table_prefix}-{$table_details->table_name}";
                } catch (Exception $e) {
                }
            } else $table_data = [];

            $customer_data = [];
            $customer_atts = CCart::getAttributesAll($cart_uuid, [
                'customer_name',
                'last_name',
                'first_name',
                'client_id',
                'pos_address',
                'transaction_type',
                'driver_data',
                'delivery_hash',
                'distance',
                'delivery_time_estimation',
                'provider_type',
                'provider_code'
            ]);

            $transaction_type = $customer_atts['transaction_type'] ??  null;
            $client_id = isset($customer_atts['client_id']) ? $customer_atts['client_id'] : 0;
            $customer_name = isset($customer_atts['customer_name']) ? $customer_atts['customer_name'] : '';
            $last_name = isset($customer_atts['last_name']) ? $customer_atts['last_name'] : '';
            $first_name = isset($customer_atts['first_name']) ? $customer_atts['first_name'] : '';

            $address_component = isset($customer_atts['pos_address']) ? $customer_atts['pos_address'] : '';
            $address_component = !empty($address_component) ? json_decode($address_component, true) : '';
            $latitude = $address_component['latitude'] ?? null;
            $longitude = $address_component['longitude'] ?? null;

            $driver_data = $customer_atts['driver_data'] ?? null;
            $driver_data = $driver_data ? json_decode($driver_data, true) : null;
            $order_delivery_hash = $customer_atts['delivery_hash'] ??  null;
            $distance = $customer_atts['distance'] ??  null;
            $delivery_time_estimation = $customer_atts['delivery_time_estimation'] ??  null;
            $provider_type = $customer_atts['provider_type'] ??  null;
            $provider_code = $customer_atts['provider_code'] ??  null;
            // dump($customer_atts);
            // dump($order_delivery_hash);
            // dump($distance);
            // die();

            $social_strategy = 'web';
            try {
                $model_customer = ACustomer::get($client_id);
                $social_strategy = $model_customer->social_strategy;
            } catch (Exception $e) {
            }

            $points_enabled = isset(Yii::app()->params['settings']['points_enabled']) ? Yii::app()->params['settings']['points_enabled'] : false;
            $points_enabled = $points_enabled == 1 ? true : false;
            if ($points_enabled && ($meta = AR_merchant_meta::getValue($merchant_id, 'loyalty_points'))) {
                $points_enabled = $meta['meta_value'] == 1;
            }

            if ($client_id <= 0 || $client_id == 'walkin') {
                $points_enabled = false;
            }

            $points_earning_rule = isset(Yii::app()->params['settings']['points_earning_rule']) ? Yii::app()->params['settings']['points_earning_rule'] : 'sub_total';
            $points_earning_points = isset(Yii::app()->params['settings']['points_earning_points']) ? Yii::app()->params['settings']['points_earning_points'] : 0;
            $points_minimum_purchase = isset(Yii::app()->params['settings']['points_minimum_purchase']) ? Yii::app()->params['settings']['points_minimum_purchase'] : 0;
            $points_maximum_purchase = isset(Yii::app()->params['settings']['points_maximum_purchase']) ? Yii::app()->params['settings']['points_maximum_purchase'] : 0;

            CCart::setExchangeRate($exchange_rate);
            CCart::setAdminExchangeRate($admin_exchange_rate);
            CCart::setPointsRate($points_enabled, $points_earning_rule, $points_earning_points, $points_minimum_purchase, $points_maximum_purchase);

            $is_pos = true;

            require_once Yii::getPathOfAlias('application.models') . DIRECTORY_SEPARATOR . 'get-cart.php';

            // if (!empty($customer_name)) {
            //     $customer_data = [
            //         'id' => $client_id,
            //         'data' => [
            //             'value' => $client_id > 0 ? $client_id : 'walkin',
            //             'label' => t($customer_name),
            //         ]
            //     ];
            // } else {
            //     $customer_name = 'Walk-in Customer';
            //     CCart::savedAttributes($cart_uuid, 'customer_name', $customer_name);
            //     $customer_data = [
            //         'id' => 0,
            //         'data' => [
            //             'value' => 'walkin',
            //             'label' => t($customer_name)
            //         ]
            //     ];
            // }

            $total_sendorder = 0;
            $total_unsendorder = CCart::getTotalSendOrder($cart_uuid, 0);

            AR_cart::model()->updateAll(array(
                'total' => floatval($total),
            ), "cart_uuid=:cart_uuid", [
                ":cart_uuid" => $cart_uuid
            ]);

            if (in_array("viewed", (array)$payload)) {
                $cart_model->is_view = 1;
                $cart_model->save();
            }

            $this->code = 1;
            $this->msg = "ok";
            $this->details = array(
                'client_id' => $client_id,
                'cart_uuid' => $cart_uuid,
                'error' => $error,
                'checkout_data' => $checkout_data,
                'out_of_range' => $out_of_range,
                'address_component' => $address_component,
                'go_checkout' => $go_checkout,
                'items_count' => $items_count,
                'data' => $data,
                'customer_data' => $customer_data,
                'order_reference' => $cart_model->order_reference,
                'table_data' => $table_data,
                'total_sendorder' => $total_sendorder,
                'total_unsendorder' => $total_unsendorder,
                'points_data' => [
                    'points_enabled' => $points_enabled,
                    'points_to_earn' => $points_to_earn,
                    'points_label' => $points_label,
                ],
                'driver_data' => $driver_data,
                'provider_type' => $provider_type,
                'provider_code' => $provider_code,
            );
        } catch (Exception $e) {
            $cart_row = CommonUtility::generateUIID();
            CCart::deleteAttributesAll($cart_uuid, [
                'client_id',
                'contact_number',
                'contact_email',
                'last_name',
                'first_name',
                'contact_number_prefix'
            ]);
            $customer_name = 'Walk-in Customer';
            CCart::savedAttributes($cart_uuid, 'customer_name', $customer_name);
            $customer_data = [
                'value' => 'walkin',
                'label' => t($customer_name)
            ];
            $this->msg = t($e->getMessage());
            $this->details = [
                'cart_uuid' => $cart_row,
                'table_data' => $table_data,
                'customer_data' => $customer_data
            ];
        }
        $this->responseJson();
    }

    public function actionupdateCartItems()
    {
        try {

            $cart_uuid =  Yii::app()->request->getPost('cart_uuid', '');
            $row =  Yii::app()->request->getPost('row', '');
            $item_qty =  Yii::app()->request->getPost('item_qty', '');

            CCart::update($cart_uuid, $row, $item_qty);
            $merchant_id = CCart::getMerchantId($cart_uuid);
            CCart::applyAutoAddPromo($cart_uuid, $merchant_id);
            $this->code = 1;
            $this->msg = "Ok";
            $this->details = array(
                'data' => array()
            );
        } catch (Exception $e) {
            $this->msg = t($e->getMessage());
        }
        $this->responseJson();
    }

    public function actionremoveCartItem()
    {
        try {
            $cart_uuid = Yii::app()->input->post('cart_uuid');
            $row = Yii::app()->input->post('row');
            CCart::remove($cart_uuid, $row);
            CCacheData::add();
            $this->code = 1;
            $this->msg = "Ok";
            $this->details = array(
                'data' => array()
            );
        } catch (Exception $e) {
            $this->msg = t($e->getMessage());
        }
        $this->responseJson();
    }

    public function actionfetchOrder()
    {
        $order_uuid =  Yii::app()->request->getPost('order_uuid', null);
        $this->actiongetOrder($order_uuid);
    }

    public function actiongetOrder($orderUUID = null)
    {

        $order_uuid = null;
        $session_id = Yii::app()->request->getQuery('session_id', null);
        $context = Yii::app()->request->getQuery('context', null);
        $exchange_rate = 1;

        try {

            if ($orderUUID) {
                $model_order = COrders::get($orderUUID);
            } else {
                //dump('d2');
                $table_session = CTableOrder::fetchSession($session_id, false, true);
                //dump($table_session);
                $order_id = $table_session['order_id'];
                $model_order = COrders::getByID($order_id);
            }

            $order_uuid = $model_order->order_uuid;
            if (!empty($model_order->base_currency_code)) {
                Price_Formatter::init($model_order->base_currency_code);
            }

            if ($model_order->is_commission_applied == 1) {
                COrders::setCommissionapplied(true);
            }

            COrders::getContent($order_uuid, Yii::app()->language);
            $merchant_id = $this->currentMerchant['merchant_id'] ?? null;
            if (!$merchant_id) {
                $merchant_id = COrders::getMerchantId($order_uuid);
            }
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

            //dump($client_id);die();

            $customer = COrders::getClientInfo($client_id);
            //$count = COrders::getCustomerOrderCount($client_id, $merchant_id);

            $customer = is_array($customer) ? $customer : [];
            //$customer['order_count'] = $count;

            $buttons = array();
            $link_pdf = '';
            $print_settings = array();
            $payment_history = array();

            //$order_status = isset($order['order_info']) ? $order['order_info']['status'] : '';

            $credit_card_details = '';
            if ($payment_code == "ocr") {
                try {
                    $credit_card_details = COrders::getCreditCard2($order_id);
                } catch (Exception $e) {
                    //
                }
            }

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

            // $kot_details = Ckitchen::KOTdetails($order_id);
            // $found_kitchen = $kot_details ? true : false;
            // $kitchen_addon = CommonUtility::checkModuleAddon("Karenderia Kitchen App");

            // $timeline = null;
            // try {
            //     $timeline = COrders::OrderTimeline($order_uuid, $order_id);
            // } catch (Exception $e) {
            // }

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

            $table_participants = [];
            $table_session = CTableOrder::fetchSessionByOrder($order_id);
            if ($table_session) {
                $session_id = $table_session['session_id'];
                $table_participants = CTableOrder::TableSessionParticipants($session_id);
            }

            $over_all_status = CTableOrder::getOverallOrderStatus($order_id);
            $over_all_status = $over_all_status ? $over_all_status : 'Received';
            $progress_steps = CTableOrder::getOrderProgressTracker($over_all_status);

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
                'credit_card_details' => $credit_card_details,
                'driver_data' => $driver_data,
                'order_table_data' => $order_table_data,
                'tip_list' => $tip_list,
                // 'points_balance_raw' => $points_balance,
                // 'points_balance' => Price_Formatter::convertToRaw($points_balance, 0, false, ","),
                'points_balance' => [
                    'value' => Price_Formatter::convertToRaw($points_balance, 0, false, ","),
                    'raw' => $points_balance
                ],
                'wallet_balance' => [
                    'value' => Price_Formatter::formatNumber($wallet_balance),
                    'raw' => $wallet_balance
                ],
                'table_participants' => $table_participants,
                'over_all_status' => $over_all_status,
                'progress_steps' => $progress_steps
            );

            $this->code = 1;
            $this->msg = "OK";
            $this->details = array(
                'data' => $data,
            );
        } catch (Exception $e) {
            $this->msg = t($e->getMessage());
        }
        $this->responseJson();
    }

    public function actionSendOrder()
    {
        $flow_status = Yii::app()->request->getPost('flow_status', null);
        if (!$flow_status) {
            $this->msg = t("Invalid flow status");
            $this->responseJson();
        }
        $status = 'pending';
        if ($flow_status == 'billedpay' || $flow_status == 'billed') {
            $flow_status = 'billed';
            $status = 'preparing';
        } else if ($flow_status == 'kot') {
            $status = 'preparing';
        } else if ($flow_status == 'draft') {
            $status = 'draft';
        }

        try {
            $session_id = Yii::app()->request->getPost('session_id', null);
            $table_session = CTableOrder::fetchSession($session_id);
            if (!empty($table_session['order_id'])) {
                $this->actionSubmitNewKot();
            }
        } catch (Exception $e) {
            $this->msg = t($e->getMessage());
            $this->responseJson();
        }

        // UPDATE CART WITH CUSTOMER ID        
        $cart_uuid = Yii::app()->request->getPost('cart_uuid', null);
        $customer_token = Yii::app()->request->getPost('customer_token', null);
        CTableOrder::updateCartCustomer($session_id, $cart_uuid);

        $this->SubmitOrder($status, $flow_status);
    }

    public function SubmitOrder($order_status = '', $flow_status = '')
    {
        try {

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

            $merchant_id = $this->currentMerchant['merchant_id'];
            $order_id = Yii::app()->request->getPost('order_id', null);
            $cart_uuid = Yii::app()->request->getPost('cart_uuid', null);
            $currency_code = Yii::app()->request->getPost('currency_code', '');
            $create_kot = Yii::app()->request->getPost('create_kot', false);
            $table_required = Yii::app()->request->getPost('table_required', false);
            $table_required = $table_required == 1 ? true : false;
            $session_id = Yii::app()->request->getPost('session_id', null);
            $customer_token = Yii::app()->request->getPost('customer_token', null);


            $base_currency = Price_Formatter::$number_format['currency_code'];

            if (!$cart_uuid) {
                $this->msg = t("Invalid cart id");
                $this->responseJson();
            }

            if (!$merchant_id) {
                $this->msg = t("Invalid merchant id");
                $this->responseJson();
            }


            $options_merchant = OptionsTools::find(['merchant_timezone', 'merchant_default_currency', 'booking_enabled'], $merchant_id);
            $merchant_default_currency = isset($options_merchant['merchant_default_currency']) ? $options_merchant['merchant_default_currency'] : '';
            $merchant_default_currency = !empty($merchant_default_currency) ? $merchant_default_currency : $base_currency;
            $currency_code = !empty($currency_code) ? $currency_code : (empty($merchant_default_currency) ? $base_currency : $merchant_default_currency);

            // $booking_enabled = $options_merchant['booking_enabled'] ?? false;
            // $booking_enabled = $booking_enabled == 1 ? true : false;
            $booking_enabled = false;

            $payload = array(
                'items',
                'merchant_info',
                'service_fee',
                'delivery_fee',
                'packaging',
                'tax',
                'tips',
                'checkout',
                'discount',
                'distance_new',
                'summary',
                'total',
                'card_fee',
                'points',
                'points_discount',
                'bags_capacity'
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
                'driver_id',
                'delivery_hash',
                'distance',
                'delivery_time_estimation'
            ));
            $transaction_type = $atts['transaction_type'] ?? '';
            if (empty($transaction_type)) {
                $transaction_type = Yii::app()->request->getPost('transaction_type', '');
            }

            $whento_deliver = $atts['whento_deliver'] ?? 'now';
            $room_uuid = $atts['room_uuid'] ?? '';
            $table_uuid = $atts['table_uuid'] ?? '';
            $guest_number = $atts['guest_number'] ?? 0;
            $table_uuid = $atts['table_uuid'] ?? '';
            $customer_name = $atts['customer_name'] ?? '';
            $address_uuid = $atts['address_uuid'] ?? null;
            $client_id = $atts['client_id'] ?? null;
            $pos_address = $atts['pos_address'] ?? null;
            $driver_id = $atts['driver_id'] ?? 0;

            $delivery_date = $atts['delivery_date'] ??  '';
            $delivery_time = $atts['delivery_time'] ??  '';

            $order_delivery_hash = $atts['delivery_hash'] ??  null;
            $distance = $atts['distance'] ??  null;
            $delivery_time_estimation = $atts['delivery_time_estimation'] ??  null;

            $address_format_use = isset(Yii::app()->params['settings']['address_format_use']) ? (!empty(Yii::app()->params['settings']['address_format_use']) ? Yii::app()->params['settings']['address_format_use'] : '') : '';
            $address_format_use = !empty($address_format_use) ? $address_format_use : 1;

            if ($client_id && $address_uuid) {
                $client_address = AR_client_address::model()->find('address_uuid=:address_uuid AND client_id=:client_id', [
                    ':address_uuid' => $address_uuid,
                    ':client_id' => $client_id
                ]);
                if ($client_address) {
                    $latitude = $client_address->latitude;
                    $longitude = $client_address->longitude;
                    $address_component['latitude'] = $client_address->latitude;
                    $address_component['longitude'] = $client_address->longitude;

                    if ($client_address->address_format_use == 1) {
                        $complete_delivery_address = implode(', ', array_filter([
                            $client_address->address1,
                            $client_address->formatted_address,
                            $client_address->city,
                            $client_address->state,
                            $client_address->postal_code,
                            $client_address->country,
                        ]));
                        $address_component['formattedAddress'] = $complete_delivery_address;
                    } else {
                        $complete_delivery_address = implode(', ', array_filter([
                            $client_address->address1,
                            $client_address->address2,
                            $client_address->city,
                            $client_address->state,
                            $client_address->postal_code,
                            $client_address->country,
                        ]));
                        $address_component['formattedAddress'] = $complete_delivery_address;
                    }

                    // $address_component['address1'] = $client_address->address1;
                    // $address_component['address2'] = $client_address->address2;
                    //$address_component['country_code'] = $client_address->country_code;
                    $address_component['latitude'] = $client_address->latitude;
                    $address_component['longitude'] = $client_address->longitude;
                    $address_component['location_name']     = $client_address->location_name;
                    $address_component['delivery_options']     = $client_address->delivery_options;
                    $address_component['delivery_instructions']     = $client_address->delivery_instructions;
                    $address_component['address_label']     = $client_address->address_label;
                    //$address_component['postal_code']     = $client_address->postal_code;
                    //$address_component['company']     = $client_address->company;
                    $address_component['address_format_use'] =  $address_format_use;
                    //$address_component['custom_field1'] =  $client_address->custom_field1;
                    //$address_component['custom_field2'] =  $client_address->custom_field2;
                }
            } else {
                $posAddress = $pos_address ? json_decode($pos_address, true) : null;
                $latitude = $posAddress['latitude'] ?? null;
                $longitude = $posAddress['longitude'] ?? null;
                $address_component = $posAddress ?? null;
                $address_component['address_format_use'] =  $address_format_use;
            }


            $customer_session_id = null;
            if ($customer_token) {
                $customer_session = CTableOrder::fetchCustomer($customer_token);
                $customer_session_id = $customer_session['customer_session_id'] ?? null;
                if ($customer_session) {
                    CCart::setCustomerSession($customer_session);
                }
            }

            require_once Yii::getPathOfAlias('application.models') . DIRECTORY_SEPARATOR . 'get-cart.php';


            if ($flow_status != 'draft') {
                if (is_array($error) && count($error) >= 1) {
                    $this->msg = $error;
                    $this->responseJson();
                }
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

            //dump($summary);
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
                                'discount_type' => CCart::valueIsPercentage($mdd_offer_discount) ? 'percentage' : 'fixed',
                                'promo_type' => "manual_discount",
                                'offer_discount' => floatval(CCart::cleanNumber($mdd_offer_discount)),
                                'value' => CCart::cleanNumber($summary_item['raw']),
                            ];
                            $total_discount += CCart::cleanNumber($summary_item['raw']);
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

            // dump($delivery_fee);
            // dump($address_component);
            // die();

            $model = new AR_ordernew;
            $model->scenario = $transaction_type;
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
                    $model->offer_type = $promo_details['discount_type'] ?? 'percentagex';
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
            $metas['self_delivery'] = $self_delivery == true ? 1 : 0;
            $metas['points_to_earn'] = floatval($points_to_earn);
            $metas['timezone'] = Yii::app()->timezone;
            $metas['order_version'] = 1;
            if ($transaction_type == "dinein") {
                $metas['guest_number'] = $guest_number;
                try {
                    $model_room = CBooking::getRoom($room_uuid);
                    $metas['room_uuid'] = $model_room->room_uuid;
                    $metas['room_id'] = $model_room->room_id;
                } catch (Exception $e) {
                }

                try {
                    $model_table = CBooking::getTable($table_uuid);
                    $metas['table_uuid'] = $model_table->table_uuid;
                    $metas['table_name'] = $model_table->table_name;
                    $metas['table_id'] = $model_table->table_id;
                    $metas['table_display_name'] = "{$model_table->table_prefix}-{$model_table->table_name}";
                } catch (Exception $e) {
                }
            }

            $model->items = $data['items'];
            $model->meta = $metas;
            $model->cart_uuid = $cart_uuid;

            $model->address_component = $address_component;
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

            $model->request_from = "qr";
            $model->status = $order_status;
            $model->flow_status = $flow_status;
            $model->payment_code = "none";
            $model->scenario = 'pos_entry_items';
            $model->display_order_code = CommonUtility::getOrderPrefix('qr');
            $model->is_view = 1;
            $model->create_kot = $create_kot == 1 ? true : false;
            $model->bag_fee = floatval($bag_charge);
            $model->total_bags = intval($total_bags);
            $model->bring_own_bag = intval($bring_own_bag);

            if ($driver_id > 0) {
                $meta = AR_admin_meta::getValue('status_assigned');
                $status_assigned = isset($meta['meta_value']) ? $meta['meta_value'] : 'unassigned';

                $options = OptionsTools::find(['driver_allowed_number_task', 'driver_time_allowed_accept_order']);
                $allowed_number_task = isset($options['driver_allowed_number_task']) ? $options['driver_allowed_number_task'] : 0;
                $time_allowed_accept_order = isset($options['driver_time_allowed_accept_order']) ? $options['driver_time_allowed_accept_order'] : 1;
                $time_allowed_accept_order = $time_allowed_accept_order > 0 ? $time_allowed_accept_order : 1;
                $dateTime = new DateTime();
                $dateTime->modify("+$time_allowed_accept_order minutes");

                $model->driver_id = intval($driver_id);
                $model->delivery_status = $status_assigned;
                $model->assigned_at = CommonUtility::dateNow();
                $model->assigned_expired_at = $dateTime->format('Y-m-d H:i:s');
            }

            $model->is_hold = $model->flow_status == 'draft' ? true : false;
            $model->table_required =  $table_required;
            $model->formatted_address = $address_component['formattedAddress'] ?? '';
            //$model->change_by = $this->currentMerchantUser->first_name;
            $model->table_session_id = $session_id;
            $model->customer_session_id = $customer_session_id;

            if ($model->save()) {
                $this->code = 1;
                $billed_status = ['billedpay', 'billed'];
                if (in_array($flow_status, $billed_status)) {
                    $this->msg = t("Bill ready for payment");
                } else if ($flow_status == 'kot') {
                    $this->msg = t("Order sent! Table {table_name}'s ticket is now in the kitchen queue.", [
                        '{table_name}' => $metas['table_display_name'] ?? ''
                    ]);
                } else if ($flow_status == 'draft') {
                    $this->msg = t("Order held. You can resume it anytime");
                } else {
                    $this->msg = t("Order created succesfully");
                }

                $new_cart_uuid = CommonUtility::createUUID("{{cart}}", 'cart_uuid');
                $this->details = [
                    'order_uuid' => $model->order_uuid,
                    'cart_uuid' => $new_cart_uuid,
                    'display_order' => "{$model->display_order_code}-{$model->order_id}",
                    'kot_number' => t("KOT #{kot_number}", [
                        '{kot_number}' => $model->kot_number
                    ]),
                    'kot_id' => $model->kot_id,
                    'total' => Price_Formatter::formatNumber($model->total)
                ];
                // set only by the Universal QR order action, never by the table app
                if (is_callable($this->afterOrderSaved)) {
                    call_user_func($this->afterOrderSaved, $model, $this);
                }
            } else $this->msg = CommonUtility::parseModelErrorToString($model->getErrors());
        } catch (Exception $e) {
            $this->msg = $e->getMessage();
        }
        $this->responseJson();
    }

    public function actionSubmitNewKot()
    {
        try {

            $order_uuid = null;
            $session_id = Yii::app()->request->getPost('session_id', null);
            $cart_uuid = Yii::app()->request->getPost('cart_uuid', null);
            $customer_token = Yii::app()->request->getPost('customer_token', null);

            if (!$session_id) {
                $this->msg = t("Invalid table session id");
                $this->responseJson();
            }

            CTableOrder::updateTableActivity($session_id);

            $table_session = CTableOrder::fetchSession($session_id);
            $order_id = $table_session['order_id'];

            $model_order = COrders::getByID($order_id);

            if ($model_order->bill_requested === 1) {
                $this->msg = t("The bill has already been requested for this table. New orders can no longer be placed.");
                $this->responseJson();
            }

            $order_id = $model_order->order_id;
            $order_uuid = $model_order->order_uuid;
            $flow_status = $model_order->flow_status;
            $queue_number = $model_order->queue_number;

            $is_pos = true;
            $error = array();
            $distance = 0;
            $unit = Yii::app()->params['settings']['home_search_unit_type'] ?? 'mi';
            $payload = array(
                'items',
                'merchant_info'
            );

            if ($customer_token) {
                $customer_session = CTableOrder::fetchCustomer($customer_token);
                if ($customer_session) {
                    CCart::setCustomerSession($customer_session);
                }
            }

            require_once Yii::getPathOfAlias('application.models') . DIRECTORY_SEPARATOR . 'get-cart.php';


            $kot_items_array = [];

            $merchant_info = CMerchants::fetchMerchant($model_order->merchant_id);
            if ($merchant_info['restaurant_type'] == "brand") {
                $stationId = Ckitchen::addStation($merchant_info['parent_merchant_id']);
            } else $stationId = Ckitchen::addStation($merchant_id);

            $added_items = CCart::getItems();
            $customer_session_id = null;
            $item_ids = [];

            if (is_array($added_items) && count($added_items)) {
                foreach ($added_items as $items) {
                    $line_item = new AR_ordernew_item;
                    $line_item->order_id = intval($order_id);
                    $line_item->item_row = $items['cart_row'];
                    $line_item->cat_id = intval($items['cat_id']);
                    $line_item->item_id = intval($items['item_id']);
                    $line_item->item_token = $items['item_token'];
                    $line_item->item_size_id = intval($items['price']['item_size_id']);
                    $line_item->qty = intval($items['qty']);
                    $line_item->special_instructions = $items['special_instructions'];
                    $line_item->if_sold_out = $items['if_sold_out'];
                    $line_item->price = floatval($items['price']['price']);
                    $line_item->discount = floatval($items['price']['discount']);
                    $line_item->discount_type = $items['price']['discount_type'];
                    $line_item->tax_use = isset($items['tax']) ? json_encode($items['tax']) : '';
                    $line_item->is_free = $items['is_free'] ?? 0;
                    $line_item->table_customer_session_id = $items['customer_session_id'] ?? null;
                    $line_item->table_customer_name = $items['customer_name'] ?? null;
                    if ($line_item->save()) {

                        $item_ids[] = $line_item->id;

                        $override_station_id = $items['override_station_id'] ?? null;
                        $assigned_station = $items['station_id'] ?? null;
                        if ($override_station_id > 0) {
                            $assigned_station = $override_station_id;
                        }

                        if (!$assigned_station) {
                            $assigned_station = $stationId;
                        }

                        if ($line_item->table_customer_session_id) {
                            $customer_session_id = $line_item->table_customer_session_id;
                        }

                        $kot_addons = null;

                        /*ADDONS*/
                        if (isset($items['addons']) && count($items['addons']) >= 1) {
                            foreach ($items['addons'] as $addons) {
                                $subcat_id = $addons['subcat_id'];
                                foreach ($addons['addon_items'] as $addon_items) {
                                    $addon = new AR_ordernew_addons;
                                    $addon->order_id = intval($order_id);
                                    $addon->item_row = $items['cart_row'];
                                    $addon->subcat_id = intval($subcat_id);
                                    $addon->sub_item_id = intval($addon_items['sub_item_id']);
                                    $addon->qty = floatval($addon_items['qty']);
                                    $addon->price = floatval($addon_items['price']);
                                    $addon->addons_total = floatval($addon_items['addons_total']);
                                    $addon->multi_option = $addon_items['multiple'];
                                    $addon->save();
                                    $kot_addons[] = [
                                        'addon_id' => intval($addon_items['sub_item_id']),
                                        'qty' => floatval($addon_items['qty']),
                                        'price' => floatval($addon_items['price']),
                                        'addon_name' => $addon_items['sub_item_name'],
                                        'group_name' => "addons"
                                    ];
                                }
                            }
                        }
                        /*END ADDONS*/

                        /*ATTRIBUTES*/
                        if (isset($items['attributes_raw']) && count($items['attributes_raw']) >= 1) {
                            if (isset($items['attributes_raw']['cooking_ref']) && count($items['attributes_raw']['cooking_ref']) >= 1) {
                                foreach ($items['attributes_raw']['cooking_ref'] as $cooking_id => $cooking_ref) {
                                    $attributes = new AR_ordernew_attributes;
                                    $attributes->order_id = intval($order_id);;
                                    $attributes->item_row = $items['cart_row'];
                                    $attributes->meta_name = 'cooking_ref';
                                    $attributes->meta_value = $cooking_id;
                                    $attributes->save();
                                    $kot_addons[] = [
                                        'addon_id' => $cooking_id,
                                        'qty' => 0,
                                        'addon_name' => $cooking_ref,
                                        'group_name' => "cooking_ref"
                                    ];
                                }
                            }

                            if (isset($items['attributes_raw']['ingredients']) && count($items['attributes_raw']['ingredients']) >= 1) {
                                foreach ($items['attributes_raw']['ingredients'] as $ingredients_id => $ingredients) {
                                    $attributes = new AR_ordernew_attributes;
                                    $attributes->order_id = intval($order_id);;
                                    $attributes->item_row = $items['cart_row'];
                                    $attributes->meta_name = 'ingredients';
                                    $attributes->meta_value = $ingredients_id;
                                    $attributes->save();
                                    $kot_addons[] = [
                                        'addon_id' => $ingredients_id,
                                        'qty' => 0,
                                        'addon_name' => $ingredients,
                                        'group_name' => "ingredients"
                                    ];
                                }
                            }
                        }
                        /*END ATTRIBUTES*/

                        $itemPrice = $items['price'];
                        if (is_array($itemPrice)) {
                            $item_size_id = $itemPrice['item_size_id'] ?? null;
                            $size_name = $itemPrice['size_name'] ?? null;
                            if (!empty($size_name)) {
                                $kot_addons[] = [
                                    'addon_id' => $item_size_id,
                                    'qty' => 0,
                                    'addon_name' => $size_name,
                                    'group_name' => "size"
                                ];
                            }
                        }

                        $kot_items_array[] = [
                            'item_row' => $items['cart_row'],
                            'item_id' => $items['item_id'],
                            'item_name' => $items['item_name'],
                            'qty' => $line_item->qty,
                            'price' => $line_item->price,
                            'note' => $line_item->special_instructions,
                            'station_id' => $assigned_station,
                            'addons' => $kot_addons
                        ];
                    }
                    // end save               
                } // for each

                $metas = COrders::getAttributesAll($order_id, ['customer_name', 'table_uuid']);
                $customer_name = $metas['customer_name'] ?? '';
                $table_uuid = $metas['table_uuid'] ?? null;

                $table_name = null;
                $table_id = null;
                $table_display_name = null;
                try {
                    $model_table = CBooking::getTable($table_uuid);
                    $table_name = $model_table->table_name;
                    $table_id = $model_table->table_id;
                    $table_display_name = "{$model_table->table_prefix}-{$model_table->table_name}";
                } catch (Exception $e) {
                }

                $kot_number = Ckitchen::getLastKOTIncrement($merchant_id);
                $model_kot = new AR_kot_tickets();
                $model_kot->kot_number = $kot_number;
                $model_kot->order_id = $order_id;
                $model_kot->queue_number = $queue_number;
                $model_kot->merchant_id = $merchant_id;
                $model_kot->display_order_code = $model_order->display_order_code;
                $model_kot->customer_name = $customer_name;
                $model_kot->table_id = $table_id;
                $model_kot->table_name = $table_name;
                $model_kot->transaction_type = $model_order->service_code;
                $model_kot->total_items = count((array)$kot_items_array);
                $model_kot->pending_count = count((array)$kot_items_array);
                $model_kot->save();
                $kot_id = $model_kot ? $model_kot->kot_id : null;

                $kot_addons_params = null;
                if (!empty($kot_items_array) && is_array($kot_items_array)) {
                    foreach ($kot_items_array as &$kotItems) {
                        $kotItems['kot_id'] = $model_kot->kot_id;
                        $kotItems['created_at'] = CommonUtility::dateNow();
                        $kot_addons = $kotItems['addons'] ?? null;
                        unset($kotItems['addons']);

                        $builder = Yii::app()->db->schema->commandBuilder;
                        $command = $builder->createInsertCommand('{{kot_items}}', $kotItems);
                        $command->execute();

                        $kot_item_id = Yii::app()->db->getLastInsertID();
                        if (is_array($kot_addons)) {
                            foreach ($kot_addons as $kotAddons) {
                                $kot_addons_params[] = [
                                    'kot_item_id' => $kot_item_id,
                                    'kot_id' => $model_kot->kot_id,
                                    'item_id' => $kotItems['item_id'],
                                    'addon_id' => $kotAddons['addon_id'],
                                    'qty' => $kotAddons['qty'],
                                    'price' => $kotAddons['price'] ?? 0,
                                    'addon_name' => $kotAddons['addon_name'],
                                    'group_name' => $kotAddons['group_name'],
                                    'created_at' => CommonUtility::dateNow()
                                ];
                            }
                        }
                    }

                    unset($kotItems);
                    if (!empty($kot_addons_params)) {
                        $builder = Yii::app()->db->schema->commandBuilder;
                        $command = $builder->createMultipleInsertCommand('{{kot_item_addons}}', $kot_addons_params);
                        $command->execute();
                    }
                }

                try {
                    (new RecalculateKOT(['kot_id' => $kot_id]))->execute();
                } catch (Exception $e) {
                }

                try {
                    CCart::clear($cart_uuid);
                } catch (Exception $e) {
                }

                try {
                    (new OrderUpdate(['order_uuid' => $order_uuid]))->execute();
                } catch (Exception $e) {
                }

                try {
                    (new NewKot(['kot_id' => $kot_id]))->execute();
                } catch (Exception $e) {
                }

                // CommonUtility::pushJobs("QrAdditionalorder", [
                //     "order_uuid" => $order_uuid
                // ]);
                try {
                    (new QrAdditionalorder(['order_uuid' => $order_uuid]))->execute();
                } catch (Exception $e) {
                }

                if ($customer_session_id) {
                    // CommonUtility::pushJobs("QrTableNotification", [
                    //     'customer_session_id' => $customer_session_id,
                    //     'item_ids' => $item_ids
                    // ]);
                    try {
                        (new QrTableNotification([
                            'customer_session_id' => $customer_session_id,
                            'item_ids' => $item_ids
                        ]))->execute();
                    } catch (Exception $e) {
                    }
                }

                // INSERT LOGS
                try {
                    AR_ordernew::insertLogs([
                        'order_id' => $order_id,
                        'status' => 'KOT',
                        'remarks' => 'Created new KOT {{kot_number}}',
                        'ramarks_trans' => [
                            '{{kot_number}}' => $kot_number
                        ],
                        'change_by' => '',
                    ]);
                } catch (Exception $e) {
                }

                $this->code = 1;
                $this->msg = t("Order sent! Table {table_name}'s ticket is now in the kitchen queue.", [
                    '{table_name}' => $table_display_name ?? ''
                ]);
                $this->details = [
                    'order_uuid' => $order_uuid,
                    'flow_status' => $flow_status
                ];
            } else $this->msg = t("No items to send to kitchen");
        } catch (Exception $e) {
            $this->msg = t($e->getMessage());
        }
        $this->responseJson();
    }

    public function actionCreateBill()
    {
        try {
            $order_uuid = Yii::app()->request->getPost('order_uuid', null);
            if (!$order_uuid) {
                $this->msg = t("Invalid order id");
                $this->responseJson();
            }
            $model = COrders::get($order_uuid);
            $model->scenario = "update_flow_status";
            $model->flow_status = 'billed';
            $model->change_by = '';
            if ($model->save()) {
                $this->code = 1;
                $this->msg = t("Bill requested - your server is preparing it now.");
            } else $this->msg = CommonUtility::parseModelErrorToString($model->getErrors());
        } catch (Exception $e) {
            $this->msg = t($e->getMessage());
        }
        $this->responseJson();
    }

    public function actionrequestBill()
    {
        try {

            $order_uuid = Yii::app()->request->getPost('order_uuid', null);
            $session_id = Yii::app()->request->getPost('session_id', null);
            CTableOrder::updateTableActivity($session_id);
            CTableOrder::requestBill($order_uuid);
            $this->code = 1;
            $this->msg = t("Bill requested - your server is preparing it now.");
        } catch (Exception $e) {
            $this->msg = t($e->getMessage());
        }
        $this->responseJson();
    }

    public function actioncancelBillRequest()
    {
        try {
            $order_uuid = Yii::app()->request->getPost('order_uuid', null);
            $session_id = Yii::app()->request->getPost('session_id', null);
            CTableOrder::updateTableActivity($session_id);
            CTableOrder::requestBillCancel($order_uuid);
            $this->code = 1;
            $this->msg = t("Bill request cancelled");
        } catch (Exception $e) {
            $this->msg = t($e->getMessage());
        }
        $this->responseJson();
    }

    public function actionfecthCallRequestList()
    {

        $session_id = null;
        $customer_session_id = null;
        $session_id = $this->data['session_id'] ?? null;
        if (!$session_id) {
            $this->msg = t("Invalid table session ID");
            $this->responseJson();
        }

        $merchant_id = $this->currentMerchant['merchant_id'];

        try {
            $session = CTableOrder::fetchSession($session_id, true);
            $session_id = $session['session_id'];
            $customer_session_id = $session['customer_session_id'];
        } catch (Exception $e) {
            $this->msg = t($e->getMessage());
            $this->responseJson();
        }

        $requested_list = [];
        try {
            $requested_list = CTableOrder::callRequestedList([
                'session_id' => $session_id,
                'customer_session_id' => $customer_session_id,
            ]);
        } catch (Exception $e) {
        }

        $data = null;
        try {
            $data = CTableManager::merchantRequesList($merchant_id);
        } catch (Exception $e) {
        }

        try {
            if (!$data) {
                $data = CTableOrder::metaList('call_staff_menu', Yii::app()->language);
            }
            $this->code = 1;
            $this->msg = "Ok";
            $this->details = [
                'request_list' => $data,
                'requested_list' => $requested_list,
            ];
        } catch (Exception $e) {
            $this->msg = t($e->getMessage());
        }
        $this->responseJson();
    }

    public function actionsendTableRequest()
    {
        try {

            $session_id = $this->data['session_id'] ?? null;
            $customer_token = $this->data['customer_token'] ?? null;
            $request_type = $this->data['request_type'] ?? null;
            $request_icons = $this->data['request_icons'] ?? 'bell';
            $message = $this->data['message'] ?? null;

            CTableOrder::updateTableActivity($session_id);

            $session = CTableOrder::fetchSession($session_id, true);
            $merchant_id = $session['merchant_id'];
            $table_id = $session['table_id'];
            $model_table = CBooking::fetchTable($table_id, 'table_id');
            $table_display_name = $model_table['table_prefix'] . "-" . $model_table['table_name'];

            $table_snapshot = [
                'table_name' => $model_table['table_name'] ?? '',
                'table_prefix' => $model_table['table_prefix'] ?? '',
                'display_name' => $model_table['table_prefix'] . "-" . $model_table['table_name']
            ];

            $options = OptionsTools::find(['table_request_per_session', 'enabled_table_request'], $merchant_id);
            $table_request_per_session = $options['table_request_per_session'] ?? 3;
            $enabled_table_request = (bool) ($options['enabled_table_request'] ?? false);
            if (!$enabled_table_request) {
                $this->msg = t("Table request is disabled by this restaurant");
                $this->responseJson();
            }

            $merchant = CMerchants::fetchMerchant($merchant_id);

            $model = new AR_table_special_requests();
            $model->merchant_id = (int) $merchant_id;
            $model->restaurant_name = $merchant['restaurant_name'] ?? '';
            $model->max_request = (int) $table_request_per_session;
            $model->table_session_id = $session['session_id'];
            $model->customer_session_id = $session['customer_session_id'];
            $model->table_id = (int) $table_id;
            $model->table_snapshot = json_encode($table_snapshot);
            if (!empty($message)) {
                $model->message = $message;
            }
            $model->request_type = $request_type;
            $model->request_icons = $request_icons;
            if ($model->save()) {
                $this->code = 1;
                $this->msg = t('"{request_type}" sent to staff - Table {table_id}', [
                    '{request_type}' => $request_type,
                    '{table_id}' => $table_display_name
                ]);

                $requested_list = [];
                try {
                    $requested_list = CTableOrder::callRequestedList([
                        'id' => $model->id
                    ]);
                } catch (Exception $e) {
                }

                $this->details = [
                    'requested_list' => $requested_list
                ];
            } else $this->msg = CommonUtility::parseModelErrorToString($model->getErrors());
        } catch (Exception $e) {
            $this->msg = t($e->getMessage());
        }
        $this->responseJson();
    }

    public function actionLogin()
    {
        try {

            $username = Yii::app()->request->getPost('username', null);
            $password = Yii::app()->request->getPost('password', null);
            $customer_token = Yii::app()->request->getPost('customer_token', null);

            $login = new AR_customer_login;
            $login->username = $username;
            $login->password = $password;
            $login->merchant_id = 0;
            if ($login->validate() && $login->login()) {

                if ($customer_token) {
                    CTableOrder::updateTableCustomer([
                        'customer_token' => $customer_token,
                        'customer_id' => Yii::app()->user->id,
                        'name' => Yii::app()->user->first_name . " " . Yii::app()->user->last_name
                    ]);
                    CTableOrder::updateOrderWithCusctomer($customer_token);
                }

                $this->code = 1;
                $this->msg = t("Signed in as {username}", [
                    '{username}' => Yii::app()->user->username
                ]);
                $user_data = [
                    'client_uuid' => Yii::app()->user->client_uuid,
                    'first_name' => Yii::app()->user->first_name,
                    'last_name' => Yii::app()->user->last_name,
                    'email_address' => Yii::app()->user->email_address,
                    'contact_number' => Yii::app()->user->contact_number,
                    'phone_prefix' => Yii::app()->user->phone_prefix,
                    'contact_number_noprefix' => str_replace(Yii::app()->user->phone_prefix, "", Yii::app()->user->contact_number),
                    'avatar' => Yii::app()->user->avatar,
                    'initials' => CommonUtility::getInitials(Yii::app()->user->first_name . ' ' . Yii::app()->user->last_name),
                    'member_since' => Date_Formatter::date(Yii::app()->user->member_since, "MMM yyyy", true)
                ];
                $payload = [
                    'iss' => Yii::app()->request->getServerName(),
                    'sub' => 0,
                    'iat' => time(),
                    'token' => Yii::app()->user->logintoken,
                    'username' => Yii::app()->user->username,
                    'hash' => Yii::app()->user->hash,
                ];
                $user_data = JWT::encode($user_data, CRON_KEY, 'HS256');
                $jwt_token = JWT::encode($payload, CRON_KEY, 'HS256');
                $this->details = [
                    'user_token' => $jwt_token,
                    'user_data' => $user_data,
                ];
            } else $this->msg = CommonUtility::parseModelErrorToString($login->getErrors());
        } catch (Exception $e) {
            $this->msg = t($e->getMessage());
        }
        $this->responseJson();
    }

    public function actionclearTableCustomer()
    {
        try {
            $customer_token = Yii::app()->request->getPost('customer_token', null);
            if (!$customer_token) {
                $this->msg = t("Invalid customer token");
                $this->responseJson();
            }
            CTableOrder::updateTableCustomer([
                'customer_token' => $customer_token,
                'customer_id' => null,
                'name' => null
            ]);
            $this->code = 1;
            $this->msg = "Ok";
        } catch (Exception $e) {
            $this->msg = t($e->getMessage());
        }
        $this->responseJson();
    }

    public function actionsaveProfile()
    {

        $userProfile = $this->currentUser;

        $first_name = $this->data['first_name'] ?? '';
        $last_name = $this->data['last_name'] ?? '';
        $email = $this->data['email'] ?? '';
        $prefix = $this->data['prefix'] ?? '';
        $phone = $this->data['phone'] ?? '';

        try {
            $userProfile->first_name = $first_name;
            $userProfile->last_name = $last_name;
            $userProfile->email_address = $email;
            $userProfile->phone_prefix  = $prefix;
            $userProfile->contact_phone  = $phone;

            $user_data = [
                'client_uuid' => $userProfile->client_uuid,
                'first_name' => $userProfile->first_name,
                'last_name' => $userProfile->last_name,
                'email_address' => $userProfile->email_address,
                'contact_number' => $userProfile->contact_phone,
                'phone_prefix' => $userProfile->phone_prefix,
                'contact_number_noprefix' => str_replace($userProfile->phone_prefix, "", $userProfile->contact_phone),
                'avatar' => Yii::app()->user->avatar,
                'initials' => CommonUtility::getInitials($userProfile->first_name . ' ' . $userProfile->last_name),
                'member_since' => Date_Formatter::date($userProfile->date_created, "MMM yyyy", true)
            ];
            $user_data = JWT::encode($user_data, CRON_KEY, 'HS256');

            if ($userProfile->save()) {
                $this->code = 1;
                $this->msg = t("Profile updated");
                $this->details = [
                    'user_data' => $user_data,
                ];
            } else $this->msg = CommonUtility::parseError($userProfile->getErrors());
        } catch (Exception $e) {
            $this->msg = t($e->getMessage());
        }
        $this->responseJson();
    }

    public function actionOrders()
    {

        $merchant_id = $this->currentMerchant['merchant_id'];
        $client_id = $this->currentUser->client_id;

        $data = COrders::OrderList([
            'page' => Yii::app()->request->getQuery('page', 1),
            'page_size' => Yii::app()->request->getQuery('page_size', 10),
            'sortKey' => Yii::app()->request->getQuery('sortKey', null),
            'sortOrder' => Yii::app()->request->getQuery('sortOrder', null),
            'merchant_id' => (int) $merchant_id,
            'client_id' => $client_id
        ]);

        $this->code = 1;
        $this->msg = "Ok";
        $this->details = $data;
        $this->responseJson();
    }

    public function actionPoints()
    {
        $this->actionWallet('customer_points');
    }

    public function actionWallet($account_type = 'digital_wallet')
    {
        $client_id = $this->currentUser->client_id;
        $balance = CWallet::ClientBalance($client_id, $account_type);
        $card_id = CWallet::getCardnumber($client_id, $account_type);
        $card_id = CWallet::getCardnumber($client_id, $account_type);
        $data = CWallet::TransactionsHistory([
            'page' => Yii::app()->request->getQuery('page', 1),
            'page_size' => Yii::app()->request->getQuery('page_size', 10),
            'card_id' => $card_id
        ]);
        $data['balance'] = Price_Formatter::formatNumber($balance);
        $data['balance_raw'] = $balance;

        $options = OptionsTools::find(['points_use_thresholds']);
        $pts_use_thresholds = $options['points_use_thresholds'] ?? false;
        $pts_use_thresholds = $pts_use_thresholds == 1 ? true : false;

        $data['pts_use_thresholds'] = $pts_use_thresholds;
        if ($pts_use_thresholds) {
            $pts_progress = CPoints::getPointsProgress($balance);
            $data['pts_needed'] = t("{pts} pts to next reward", [
                "{pts}" => $pts_progress['points_needed'] ?? 0
            ]);
            $data['pts_progress'] = $pts_progress['percentage'] ?? 0;
        }

        $this->code = 1;
        $this->msg = "Ok";
        $this->details = $data;
        $this->responseJson();
    }

    public function actionPromo()
    {
        try {
            $merchant_id = $this->currentMerchant['merchant_id'];
            $currency_code = Yii::app()->input->post('currency_code');
            $base_currency = Price_Formatter::$number_format['currency_code'];
            $cart_uuid = Yii::app()->input->post('cart_uuid');

            $multicurrency_enabled = isset(Yii::app()->params['settings']['multicurrency_enabled']) ? Yii::app()->params['settings']['multicurrency_enabled'] : false;
            $multicurrency_enabled = $multicurrency_enabled == 1 ? true : false;
            $exchange_rate = 1;

            $options_merchant = OptionsTools::find(['merchant_default_currency'], $merchant_id);
            $merchant_default_currency = isset($options_merchant['merchant_default_currency']) ? $options_merchant['merchant_default_currency'] : '';
            $merchant_default_currency = !empty($merchant_default_currency) ? $merchant_default_currency : $base_currency;
            $currency_code = !empty($currency_code) ? $currency_code : (empty($merchant_default_currency) ? $base_currency : $merchant_default_currency);

            // SET CURRENCY
            if (!empty($currency_code) && $multicurrency_enabled) {
                Price_Formatter::init($currency_code);
                if ($currency_code != $merchant_default_currency) {
                    $exchange_rate = CMulticurrency::getExchangeRate($merchant_default_currency, $currency_code);
                }
            }

            CPromos::setExchangeRate($exchange_rate);

            $data = CPromos::getAvaialblePromoNew([$merchant_id], CommonUtility::dateOnly(), false, true);

            $this->code = 1;
            $this->msg = "ok";
            $this->details = array(
                'data' => $data,
            );
        } catch (Exception $e) {
            $this->msg = t($e->getMessage());
        }
        $this->responseJson();
    }

    public function actionFavorites()
    {
        $client_id = $this->currentUser->client_id;
        $data = CMerchantMenu::getFavorites([
            'page' => Yii::app()->request->getQuery('page', 1),
            'page_size' => Yii::app()->request->getQuery('page_size', 10),
            'client_id' => $client_id
        ]);
        $this->code = 1;
        $this->msg = "Ok";
        $this->details = $data;
        $this->responseJson();
    }

    public function actionaddTofav()
    {
        try {
            if (!$this->currentUser) {
                $this->msg = t("Session has expired");
                $this->responseJson();
            }
            $client_id = $this->currentUser->client_id;
            $item_token = Yii::app()->request->getPost('item_token', null);
            $cat_id = Yii::app()->request->getPost('cat_id', null);

            $resp = CMerchantMenu::toggleFavorite([
                'client_id' => $client_id,
                'item_token' => $item_token,
                'cat_id' => $cat_id,
            ]);

            $resp['item_token'] = $item_token;

            $this->code = 1;
            $this->msg = "Ok";
            $this->details = $resp;
        } catch (Exception $e) {
            $this->msg = t($e->getMessage());
        }
        $this->responseJson();
    }

    public function actionNotifications()
    {
        $data = CNotifications::getNotifications([
            'page' => Yii::app()->request->getQuery('page', 1),
            'page_size' => Yii::app()->request->getQuery('page_size', 10),
            'notification_channel' => $this->currentUser->client_uuid
        ]);
        $this->code = 1;
        $this->msg = "Ok";
        $this->details = $data;
        $this->responseJson();
    }

    public function actionreOrder()
    {
        $cart_uuid = '';
        $order_uuid = Yii::app()->request->getQuery('order_uuid', null);
        $transaction_type = Yii::app()->request->getQuery('transaction_type', null);

        try {
            $current_cart_uuid = Yii::app()->request->getQuery('cart_uuid', null);
            CCart::clear($current_cart_uuid);
        } catch (Exception $e) {
            //
        }

        try {

            COrders::$buy_again = true;
            COrders::getContent($order_uuid, Yii::app()->language);
            //$merchant_id = COrders::getMerchantId($order_uuid);
            $merchant_id = $this->currentMerchant['merchant_id'];
            $items = COrders::getItems();

            $merchant = CMerchantListingV1::getMerchant($merchant_id);
            if ($merchant->is_ready <= 0) {
                $this->msg = t("Merchant is not accepting orders");
                $this->responseJson();
            }

            $cart_uuid = CCart::addOrderToCart($merchant_id, $items);

            CCart::savedAttributes($cart_uuid, Yii::app()->params->local_transtype, $transaction_type);
            CCart::savedAttributes($cart_uuid, 'whento_deliver', 'now');
            CommonUtility::WriteCookie("cart_uuid_local", $cart_uuid);

            $this->code = 1;
            $this->msg = "OK";
            $this->details = array(
                'cart_uuid' => $cart_uuid,
            );
        } catch (Exception $e) {
            $this->msg = t($e->getMessage());
        }
        $this->responseJson();
    }

    public function actionapplyPromoCode()
    {
        $transaction = Yii::app()->db->beginTransaction();
        try {

            $order_uuid = Yii::app()->request->getPost('order_uuid', null);
            $promo_code = Yii::app()->request->getPost('voucher_code', null);
            $transaction_type = Yii::app()->request->getPost('transaction_type', null);

            if (!$order_uuid) {
                $this->msg = t("Invalid order uuid");
                $this->responseJson();
            }
            if (!$promo_code) {
                $this->msg = t("Invalid promo code");
                $this->responseJson();
            }

            $orders = COrders::get($order_uuid);
            $order_id = $orders->order_id;
            $client_id = $orders->client_id;
            $merchant_id = $orders->merchant_id;
            $sub_total = $orders->sub_total;
            $now = date("Y-m-d");

            $model = AR_voucher::model()->find(
                'voucher_name=:voucher_name',
                array(':voucher_name' => $promo_code)
            );
            if (!$model) {
                $this->msg = t("Promo code not found");
                $this->responseJson();
            }

            $promo_id = $model->voucher_id;
            $voucher_owner = $model->voucher_owner;
            $promo_type = 'voucher';

            $resp = CPromos::applyVoucher($merchant_id, $promo_id, $client_id, $now, $sub_total, $transaction_type);
            $less_amount = $resp['less_amount'];

            $params = array(
                'name' => "less voucher",
                'type' => $promo_type,
                'id' => $promo_id,
                'target' => 'subtotal',
                'value' => "-$less_amount",
                'voucher_owner' => $voucher_owner,
                'promo_code' => $resp['voucher_name'] ?? ''
            );
            $orders->scenario = 'order_update';
            $orders->promo_code = $promo_code;
            $orders->promo_total = (float)$less_amount;
            $orders->promo_owner = $voucher_owner;
            if ($orders->save()) {
                COrders::savedAttributes($order_id, 'promo', json_encode($params));
                COrders::savedAttributes($order_id, 'promo_type', $promo_type);
                COrders::savedAttributes($order_id, 'promo_id', $promo_id);
                $transaction->commit();
                $this->code = 1;
                $this->msg = t("Discount successfully applied to your order.");
                try {
                    (new OrderUpdate(['order_uuid' => $order_uuid]))->execute();
                } catch (Exception $e) {
                }
            } else $this->msg = CommonUtility::parseError2($model->getErrors());
        } catch (Exception $e) {
            $transaction->rollback();
            $this->msg = t($e->getMessage());
        }
        $this->responseJson();
    }


    public function actionaddTip()
    {
        $transaction = Yii::app()->db->beginTransaction();
        try {
            $order_uuid = Yii::app()->request->getPost('order_uuid', null);
            $tip =  (float) Yii::app()->request->getPost('tip_value', 0);
            $discount_type = Yii::app()->request->getPost('tip_type', 'fixed');

            if (!$order_uuid) {
                $this->msg = t("Invalid order uuid");
                $this->responseJson();
            }
            if ($tip <= 0) {
                $this->msg = t("Tips must be greater than zero");
                $this->responseJson();
            }

            $model_order = COrders::get($order_uuid);
            $order_id = $model_order->order_id;
            $merchant_id = $model_order->merchant_id;
            $sub_total = $model_order->sub_total;
            $model_order->scenario = 'order_update';

            $options_data = OptionsTools::find(['merchant_enabled_tip', 'merchant_tip_type'], $merchant_id);
            $enabled_tip = $options_data['merchant_enabled_tip'] ?? false;
            if (!$enabled_tip) {
                $this->msg = t("Tip are disabled for this restaurant");
                $this->responseJson();
            }

            $model_order->courier_tip = $tip;
            if ($model_order->save()) {
                COrders::savedAttributes($order_id, 'tips', $tip);
                $this->code = 1;
                $this->msg = t("Tip has been added to your order.");
                $this->details = array(
                    'tips' => $tip,
                );
                $transaction->commit();

                try {
                    (new OrderUpdate(['order_uuid' => $order_uuid]))->execute();
                } catch (Exception $e) {
                }
            } else $this->msg = CommonUtility::parseError2($model->getErrors());
        } catch (Exception $e) {
            $transaction->rollback();
            $this->msg = t($e->getMessage());
        }
        $this->responseJson();
    }

    public function actionremoveAdjustment()
    {
        $transaction = Yii::app()->db->beginTransaction();
        try {
            $order_uuid = Yii::app()->request->getPost('order_uuid', null);
            $promotype = Yii::app()->request->getPost('promotype', null);

            if (!$order_uuid) {
                $this->msg = t("Invalid order uuid");
                $this->responseJson();
            }
            if (!$promotype) {
                $this->msg = t("Invalid Promo type");
                $this->responseJson();
            }

            $model_order = COrders::get($order_uuid);
            $order_id = $model_order->order_id;

            switch ($promotype) {
                case 'voucher':
                case 'manual_discount':
                    $model_order->scenario = 'order_update';
                    $model_order->promo_code = '';
                    $model_order->promo_total = 0;
                    $model_order->promo_owner = 0;
                    if ($model_order->save()) {
                        COrders::deleteAttributes($order_id, CCart::CONDITION_RM);
                        $transaction->commit();
                        $this->code = 1;
                        $this->msg = "Ok";
                    } else $this->msg = CommonUtility::parseError2($model->getErrors());
                    break;

                case "offers":
                    $model_order->scenario = 'order_update';
                    $model_order->offer_discount = '';
                    $model_order->offer_total = 0;
                    if ($model_order->save()) {
                        COrders::deleteAttributes($order_id, CCart::CONDITION_RM);
                        $transaction->commit();
                        $this->code = 1;
                        $this->msg = "Ok";
                    } else $this->msg = CommonUtility::parseError2($model->getErrors());
                    break;

                case "tip";
                    $model_order->scenario = 'order_update';
                    $model_order->courier_tip = 0;
                    if ($model_order->save()) {
                        COrders::deleteAttributes($order_id, ['tips']);
                        $transaction->commit();
                        $this->code = 1;
                        $this->msg = "Ok";
                    } else $this->msg = CommonUtility::parseError2($model->getErrors());
                    break;

                case "points_discount":
                    $model_order->scenario = 'order_update';
                    $model_order->points = 0;
                    if ($model_order->save()) {
                        COrders::deleteAttributes($order_id, ['point_discount']);
                        $transaction->commit();
                        $this->code = 1;
                        $this->msg = "Ok";
                    } else $this->msg = CommonUtility::parseError2($model->getErrors());
                    break;
            }

            if ($this->code == 1) {
                try {
                    (new OrderUpdate(['order_uuid' => $order_uuid]))->execute();
                } catch (Exception $e) {
                }
            }
        } catch (Exception $e) {
            $transaction->rollback();
            $this->msg = t($e->getMessage());
        }
        $this->responseJson();
    }

    public function actionPointsThreshold()
    {
        try {

            $merchant_id = $this->currentMerchant['merchant_id'];
            $currency_code =  Yii::app()->request->getQuery('currency_code', '');

            $base_currency = Price_Formatter::$number_format['currency_code'];
            $exchange_rate = 1;

            $multicurrency_enabled = Yii::app()->params['settings']['multicurrency_enabled'] ?? false;
            $multicurrency_enabled = $multicurrency_enabled == 1 ? true : false;

            $options_merchant = OptionsTools::find(['merchant_default_currency'], $merchant_id);
            $merchant_default_currency = isset($options_merchant['merchant_default_currency']) ? $options_merchant['merchant_default_currency'] : '';
            $merchant_default_currency = !empty($merchant_default_currency) ? $merchant_default_currency : $base_currency;
            $currency_code = !empty($currency_code) ? $currency_code : (empty($merchant_default_currency) ? $base_currency : $merchant_default_currency);

            if ($multicurrency_enabled) {
                Price_Formatter::init($currency_code);
                $exchange_rate = CMulticurrency::getExchangeRate($base_currency, $currency_code);
            }

            $data = CPoints::getThresholds($exchange_rate);

            $this->code = 1;
            $this->msg = "Ok";
            $this->details = [
                'data' => $data
            ];
        } catch (Exception $e) {
            $this->msg = t($e->getMessage());
        }
        $this->responseJson();
    }

    public function actionRedeemPoints()
    {
        try {

            $order_uuid = Yii::app()->request->getPost('order_uuid', null);
            $points_id = Yii::app()->request->getPost('points_id', null);
            $points = Yii::app()->request->getPost('points', null);

            $merchant_id = $this->currentMerchant['merchant_id'];
            $client_id = $this->currentUser->client_id;

            if (!$order_uuid) {
                $this->msg = t("Invalid order uuid");
                $this->responseJson();
            }

            $base_currency = AttributesTools::defaultCurrency(false);
            $redemption_policy = Yii::app()->params['settings']['points_redemption_policy'] ?? 'universal';
            $balance = CPoints::getAvailableBalancePolicy($client_id, $redemption_policy, $merchant_id);

            if ($points > $balance) {
                $this->msg = t("Insufficient balance");
                $this->responseJson();
            }

            $attrs = OptionsTools::find(['points_redeemed_points', 'points_redeemed_value', 'points_maximum_redeemed', 'points_minimum_redeemed']);
            $points_maximum_redeemed = isset($attrs['points_maximum_redeemed']) ? floatval($attrs['points_maximum_redeemed']) : 0;
            $points_minimum_redeemed = isset($attrs['points_minimum_redeemed']) ? floatval($attrs['points_minimum_redeemed']) : 0;
            $points_redeemed_points = isset($attrs['points_redeemed_points']) ? floatval($attrs['points_redeemed_points']) : 0;

            if ($points_maximum_redeemed > 0 && $points > $points_maximum_redeemed) {
                $this->msg = t("Maximum points for redemption: {points} points.", [
                    '{points}' => $points_maximum_redeemed
                ]);
                $this->responseJson();
            }

            if ($points_minimum_redeemed > 0 && $points < $points_minimum_redeemed) {
                $this->msg = t("Minimum points for redemption: {points} points.", [
                    '{points}' => $points_minimum_redeemed
                ]);
                $this->responseJson();
            }

            $multicurrency_enabled = isset(Yii::app()->params['settings']['multicurrency_enabled']) ? Yii::app()->params['settings']['multicurrency_enabled'] : false;
            $multicurrency_enabled = $multicurrency_enabled == 1 ? true : false;

            $options_merchant = OptionsTools::find(['merchant_default_currency'], $merchant_id);
            $merchant_default_currency = isset($options_merchant['merchant_default_currency']) ? $options_merchant['merchant_default_currency'] : '';
            $merchant_default_currency = !empty($merchant_default_currency) ? $merchant_default_currency : $base_currency;

            $currency_code = !empty($currency_code) ? $currency_code : (empty($merchant_default_currency) ? $base_currency : $merchant_default_currency);

            $exchange_rate = 1;
            $exchange_rate_to_merchant = 1;
            $admin_exchange_rate = 1;
            if (!empty($currency_code) && $multicurrency_enabled) {
                $exchange_rate = CMulticurrency::getExchangeRate($base_currency, $merchant_default_currency);
                $exchange_rate_to_merchant = CMulticurrency::getExchangeRate($merchant_default_currency, $currency_code);
            }

            $discount = $points * (1 / $points_redeemed_points);
            if ($points_id > 0) {
                if ($points_data = CPoints::getThresholdData($points_id)) {
                    $points = $points_data['points'];
                    $discount = $points_data['value'];
                }
            }
            $discount = $discount * $exchange_rate;
            $discount2 = $discount * $exchange_rate_to_merchant;
            CCart::setExchangeRate($exchange_rate_to_merchant);

            $model_order = COrders::get($order_uuid);
            $sub_total = $model_order->sub_total;

            $total = floatval($sub_total) - floatval($discount2);
            if ($total <= 0) {
                $this->msg = t("Discount cannot be applied due to total less than zero after discount");
                $this->responseJson();
            }

            $params = [
                'name' => "Less Points",
                'type' => "points_discount",
                'target' => "subtotal",
                'value' => -$discount,
                'points' => $points
            ];
            $model_order->scenario = 'order_update';
            $model_order->points = (float) $discount;
            if ($model_order->save()) {
                $this->code = 1;
                $this->msg = "OK";
                try {
                    (new OrderUpdate(['order_uuid' => $order_uuid]))->execute();
                } catch (Exception $e) {
                }
            } else $this->msg = CommonUtility::parseError2($model_order->getErrors());
        } catch (Exception $e) {
            $this->msg = t($e->getMessage());
        }
        $this->responseJson();
    }

    public function actionpayOrderWithWallet()
    {
        try {

            $order_uuid = Yii::app()->request->getPost('order_uuid', null);
            $session_id = Yii::app()->request->getPost('session_id', null);
            $customer_token = Yii::app()->request->getPost('customer_token', null);
            $client_id = $this->currentUser->client_id;
            $model_order = COrders::get($order_uuid);

            if ($model_order->payment_status == 'paid') {
                $this->msg = t("Order payment status is already been paid");
                $this->responseJson();
            }

            CTableOrder::updateTableActivity($session_id);

            $table_session = CTableOrder::fetchSession($session_id);
            $table_session_status = $table_session['status'] ?? null;
            if ($table_session_status != 'active') {
                $this->msg = t("Table session is not active anymore", [
                    '{status}' => $table_session_status
                ]);
                $this->responseJson();
            }

            $wallet_balance = CDigitalWallet::getAvailableBalance($client_id);

            if ($wallet_balance <= $model_order->total) {
                $this->msg = t("Insufficient Balance");
                $this->responseJson();
            }

            $model_order->scenario = "qr_table_customer_paid";
            $model_order->flow_status = 'paid';
            $model_order->payment_status = 'paid';
            $model_order->wallet_amount = $model_order->total;
            $model_order->payment_code = CDigitalWallet::transactionName();
            if ($model_order->save()) {
                $this->code = 1;
                $this->msg = "Ok";
                $this->details = [
                    'order_uuid' => $order_uuid
                ];
            } else $this->msg = CommonUtility::parseError2($model_order->getErrors());
        } catch (Exception $e) {
            $this->msg = t($e->getMessage());
        }
        $this->responseJson();
    }

    public function actioncreateInvite()
    {
        try {

            $session_id = Yii::app()->request->getPost('session_id', null);
            $customer_token = Yii::app()->request->getPost('customer_token', null);

            $data = CTableOrder::CreateInvite($session_id, $customer_token);
            $data['participants'] = [];
            $participants = CTableOrder::TableSessionParticipants($session_id);
            if ($participants) {
                foreach ($participants as &$items) {
                    if ($items['customer_token'] == $customer_token) {
                        $items['name'] = t("You");
                    }
                    $items['initials'] = CommonUtility::getInitials($items['name']);
                }
                $data['participants'] = $participants;
            }
            $this->code = 1;
            $this->msg = "Ok";
            $this->details = [
                'data' => $data,
            ];
        } catch (Exception $e) {
            $this->msg = t($e->getMessage());
        }
        $this->responseJson();
    }

    public function actiongetParticipants()
    {
        try {

            $session_id = Yii::app()->request->getPost('session_id', null);
            $customer_token = Yii::app()->request->getPost('customer_token', null);

            $participants = CTableOrder::TableSessionParticipants($session_id);
            if (!$participants) {
                $this->msg = t(HELPER_NO_RESULTS);
                $this->responseJson();
            }
            if ($participants) {
                foreach ($participants as &$items) {
                    if ($items['customer_token'] == $customer_token) {
                        $items['name'] = t("You");
                    }
                    $items['initials'] = CommonUtility::getInitials($items['name']);
                }
            }

            $this->code = 1;
            $this->msg = "Ok";
            $this->details = [
                'participants' => $participants,
            ];
        } catch (Exception $e) {
            $this->msg = t($e->getMessage());
        }
        $this->responseJson();
    }

    public function actionJoinTable()
    {
        try {

            $table_uuid = Yii::app()->request->getPost('table_uuid', null);
            $table_code = Yii::app()->request->getPost('table_code', null);
            $customer_name = Yii::app()->request->getPost('customer_name', null);
            if (empty($table_code)) {
                $this->msg = t("Please enter a table code");
                $this->responseJson();
            }
            if (empty($table_uuid)) {
                $this->msg = t("Invalid table parameter");
                $this->responseJson();
            }

            $tables = CBooking::fetchTable($table_uuid);
            $table_id = $tables['table_id'];
            $merchant_id = $tables['merchant_id'];

            $table_session = CTableOrder::getActiveTableSession([
                'table_id' => $table_id,
                'merchant_id' => $merchant_id,
                'status' => "active"
            ]);
            $join_code = $table_session['join_code'];
            if ($join_code != $table_code) {
                $this->msg = t("Invalid table code");
                $this->responseJson();
            }

            $session_id = $table_session['session_id'];
            $customer_resp = CTableOrder::resolveCustomer([
                'session_id' => $session_id,
                'customer_token' => null,
                'name' => $customer_name
            ]);
            $session_resp = [
                'session_id' => $session_id,
                'order_id' => $table_session['order_id'],
                'status' => $table_session['status'],
                'join_code' => $table_session['join_code'],
            ];
            $table_session = array_merge($session_resp, $customer_resp);

            //CommonUtility::pushJobs("QrguestJoin", $table_session);
            try {
                (new QrguestJoin($table_session))->execute();
            } catch (Exception $e) {
            }

            $this->code = 1;
            $this->msg = "Ok";
            $this->details = [
                'table_session' => $table_session
            ];
        } catch (Exception $e) {
            $this->msg = t($e->getMessage());
        }
        $this->responseJson();
    }

    public function actionJoin()
    {
        try {

            $customer_name = Yii::app()->request->getPost('customer_name', null);
            $invite_token = Yii::app()->request->getPost('invite_token', null);
            $invite_resp = CTableOrder::fetchSessionInvite($invite_token, 'active', 'invite_token');
            if (!$invite_resp) {
                $this->msg = t("Invite is not valid");
                $this->responseJson();
            }
            $session_id = $invite_resp['session_id'];

            $tableSession = CTableOrder::fetchSession($session_id);
            if ($tableSession['status'] != 'active') {
                $this->msg = t("Table session status is not active anymore");
                $this->responseJson();
            }
            $customer_resp = CTableOrder::resolveCustomer([
                'session_id' => $session_id,
                'customer_token' => null,
                'name' => $customer_name
            ]);
            $session_resp = [
                'session_id' => $session_id,
                'order_id' => $tableSession['order_id'],
                'status' => $tableSession['status'],
                'join_code' => $tableSession['join_code'],
            ];
            $table_session = array_merge($session_resp, $customer_resp);

            try {
                (new QrguestJoin($table_session))->execute();
            } catch (Exception $e) {
            }

            $this->code = 1;
            $this->msg = "Ok";
            $this->details = [
                'table_session' => $table_session
            ];
        } catch (Exception $e) {
            $this->msg = t($e->getMessage());
        }
        $this->responseJson();
    }

    public function actionSignup()
    {
        try {

            $customer_token = Yii::app()->request->getQuery('customer_token', null);
            $first_name = $this->data['first_name'] ?? '';
            $last_name = $this->data['last_name'] ?? '';
            $email = $this->data['email'] ?? '';
            $password = $this->data['password'] ?? '';
            $cpassword = $this->data['cpassword'] ?? '';

            $model = new AR_clientsignup;
            $model->scenario = 'register';
            $model->capcha = false;
            $model->first_name = $first_name;
            $model->last_name = $last_name;
            $model->email_address = $email;
            $model->contact_phone = '';
            $model->password = $password;
            $model->cpassword = $cpassword;
            $model->merchant_id = 0;
            if ($model->save()) {

                if ($customer_token) {
                    CTableOrder::updateTableCustomer([
                        'customer_token' => $customer_token,
                        'customer_id' => $model->client_id,
                        'name' => $first_name . " " . $last_name
                    ]);
                    CTableOrder::updateOrderWithCusctomer($customer_token);
                }

                $login = new AR_customer_login;
                $login->username = $email;
                $login->password = $password;
                $login->rememberMe = 1;
                if ($login->validate() && $login->login()) {

                    $user_data = [
                        'client_uuid' => Yii::app()->user->client_uuid,
                        'first_name' => Yii::app()->user->first_name,
                        'last_name' => Yii::app()->user->last_name,
                        'email_address' => Yii::app()->user->email_address,
                        'contact_number' => Yii::app()->user->contact_number,
                        'phone_prefix' => Yii::app()->user->phone_prefix,
                        'contact_number_noprefix' => str_replace(Yii::app()->user->phone_prefix, "", Yii::app()->user->contact_number),
                        'avatar' => Yii::app()->user->avatar,
                        'initials' => CommonUtility::getInitials(Yii::app()->user->first_name . ' ' . Yii::app()->user->last_name),
                        'member_since' => Date_Formatter::date(Yii::app()->user->member_since, "MMM yyyy", true)
                    ];
                    $payload = [
                        'iss' => Yii::app()->request->getServerName(),
                        'sub' => 0,
                        'iat' => time(),
                        'token' => Yii::app()->user->logintoken,
                        'username' => Yii::app()->user->username,
                        'hash' => Yii::app()->user->hash,
                    ];
                    $user_data = JWT::encode($user_data, CRON_KEY, 'HS256');
                    $jwt_token = JWT::encode($payload, CRON_KEY, 'HS256');
                    $this->code = 1;
                    $this->msg = t("Signed in as {username}", [
                        '{username}' => $first_name
                    ]);
                    $this->details = [
                        'user_token' => $jwt_token,
                        'user_data' => $user_data,
                    ];
                } else $this->msg = CommonUtility::parseModelErrorToString($login->getErrors());
            } else $this->msg = CommonUtility::parseModelErrorToString($model->getErrors());
        } catch (Exception $e) {
            $this->msg = t($e->getMessage());
        }
        $this->responseJson();
    }

    public function actionResetTableSession()
    {
        try {

            $session_id = Yii::app()->request->getPost('session_id', null);
            $model = AR_table_session::model()->find("session_id=:session_id", [
                ':session_id' => (int)$session_id
            ]);
            if (!$model) {
                $this->msg = t("Table session not found");
                $this->responseJson();
            }
            $model->status = "reset";
            if ($model->save()) {
                $this->code = 1;
                $this->msg = "Ok";
            } else $this->msg = CommonUtility::parseModelErrorToString($model->getErrors());
        } catch (Exception $e) {
            $this->msg = t($e->getMessage());
        }
        $this->responseJson();
    }

    public function actionGoogleLogin()
    {
        try {

            $google_client_id = Yii::app()->params['settings']['google_client_id'] ?? '';
            $customer_token = Yii::app()->request->getQuery('customer_token', null);
            $token = Yii::app()->request->getPost('token', null);
            $type = Yii::app()->request->getPost('type', null);
            $social_strategy = 'google';
            if (!$token) {
                $this->msg = t("Invalid login token");
                $this->responseJson();
            }
            $userInfo = null;
            if ($type === 'id_token') {
                $payload = CSocialLogin::validateIDToken($token, $google_client_id);
                $userInfo = [
                    'email' => $payload['email'] ?? '',
                    'name' => $payload['name'] ?? '',
                    'first_name' => $payload['given_name'] ?? '',
                    'last_name' => $payload['family_name'] ?? '',
                    'id' => $payload['sub'] ?? '',
                    'social_strategy' => $social_strategy,
                ];
            } else {
                $payload = CSocialLogin::validateIDTokenv3($token);
                $userInfo = [
                    'email' => $payload['email'] ?? '',
                    'name' => $payload['name'] ?? '',
                    'first_name' => $payload['given_name'] ?? '',
                    'last_name' => $payload['family_name'] ?? '',
                    'id' => $payload['sub'] ?? '',
                    'social_strategy' => $social_strategy
                ];
            }

            $results = CSocialLogin::autoLogin($userInfo, $token);
            $user_data = $results['user_data'] ?? '';
            $payload = $results['payload'] ?? '';
            $client_id = $results['client_id'] ?? '';
            $first_name = $user_data['first_name'] ?? '';
            $last_name = $user_data['last_name'] ?? '';

            if ($customer_token) {
                CTableOrder::updateTableCustomer([
                    'customer_token' => $customer_token,
                    'customer_id' => $client_id,
                    'name' => $first_name . " " . $last_name
                ]);
                CTableOrder::updateOrderWithCusctomer($customer_token);
            }

            $user_data = JWT::encode($user_data, CRON_KEY, 'HS256');
            $jwt_token = JWT::encode($payload, CRON_KEY, 'HS256');

            $this->code = 1;
            $this->msg = t("Signed in as {username}", [
                '{username}' => $first_name
            ]);
            $this->details = [
                'user_token' => $jwt_token,
                'user_data' => $user_data,
            ];
        } catch (Exception $e) {
            $this->msg = t($e->getMessage());
        }
        $this->responseJson();
    }


    public function actionFacebookLogin()
    {
        try {

            $fb_app_id = Yii::app()->params['settings']['fb_app_id'] ?? null;
            $customer_token = Yii::app()->request->getQuery('customer_token', null);
            $token = Yii::app()->request->getPost('token', null);
            $user_id = Yii::app()->request->getPost('user_id', null);
            $social_strategy = "facebook";

            if (!$token || !$user_id || !$fb_app_id) {
                $this->msg = t("Missing Facebook credentials.");
                $this->responseJson();
            }

            $payload = CSocialLogin::validateFbAccessToken($token);
            $fullName = trim($payload['name'] ?? '');
            $nameParts = !empty($fullName) ? explode(' ', $fullName, 2) : ['', ''];
            $firstName = $nameParts[0] ?? '';
            $lastName = $nameParts[1] ?? '';
            $userInfo = [
                'email' => $payload['email'] ?? '',
                'name' => $payload['name'] ?? '',
                'first_name' => $firstName,
                'last_name' => $lastName,
                'id' => $payload['id'] ?? $payload['sub'] ?? '',
                'social_strategy' => $social_strategy
            ];

            $results = CSocialLogin::autoLogin($userInfo, $token);
            $user_data = $results['user_data'] ?? '';
            $payload = $results['payload'] ?? '';
            $client_id = $results['client_id'] ?? '';
            $first_name = $user_data['first_name'] ?? '';
            $last_name = $user_data['last_name'] ?? '';

            if ($customer_token) {
                CTableOrder::updateTableCustomer([
                    'customer_token' => $customer_token,
                    'customer_id' => $client_id,
                    'name' => $first_name . " " . $last_name
                ]);
                CTableOrder::updateOrderWithCusctomer($customer_token);
            }

            $user_data = JWT::encode($user_data, CRON_KEY, 'HS256');
            $jwt_token = JWT::encode($payload, CRON_KEY, 'HS256');

            $this->code = 1;
            $this->msg = t("Signed in as {username}", [
                '{username}' => $first_name
            ]);
            $this->details = [
                'user_token' => $jwt_token,
                'user_data' => $user_data,
            ];
        } catch (Exception $e) {
            $this->msg = t($e->getMessage());
        }
        $this->responseJson();
    }

    public function actionAppleLogin()
    {
        try {

            $request = json_decode(file_get_contents('php://input'), true);
            $customer_token = Yii::app()->request->getQuery('customer_token', null);
            $idToken = $request['id_token'] ?? null;
            $appleUser = $request['user'] ?? null;
            $social_strategy = "apple";

            if (!$idToken) {
                $this->msg = t("Missing Apple ID token.");
                $this->responseJson();
            }

            $tokenParts = explode('.', $idToken);
            if (count($tokenParts) !== 3) {
                $this->msg = t("Invalid Apple token structure.");
                $this->responseJson();
            }

            $payload = json_decode(base64_decode(str_replace(['-', '_'], ['+', '/'], $tokenParts[1])), true);

            if (($payload['iss'] ?? '') !== 'https://appleid.apple.com' || ($payload['aud'] ?? '') !== 'com.yourdomain.service.id') {
                $this->msg = t("Apple token validation failed.");
                $this->responseJson();
            }

            $appleId = $payload['sub'] ?? null;
            $email = $payload['email'] ?? ($appleUser['email'] ?? null);

            if (!$email || !$appleId) {
                $this->msg = t("Unable to retrieve email from Apple.");
                $this->responseJson();
            }

            $firstName = '';
            $lastName = '';
            if (isset($appleUser['name'])) {
                $firstName = $appleUser['name']['firstName'] ?? '';
                $lastName = $appleUser['name']['lastName'] ?? '';
            }
            $fullName = trim($firstName . ' ' . $lastName);

            $userInfo = [
                'email' => $email,
                'name' => $fullName,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'id' => $appleId,
                'social_strategy' => $social_strategy
            ];

            $results = CSocialLogin::autoLogin($userInfo, $idToken);
            $user_data = $results['user_data'] ?? '';
            $payload = $results['payload'] ?? '';
            $client_id = $results['client_id'] ?? '';
            $first_name = $user_data['first_name'] ?? '';
            $last_name = $user_data['last_name'] ?? '';

            if ($customer_token) {
                CTableOrder::updateTableCustomer([
                    'customer_token' => $customer_token,
                    'customer_id' => $client_id,
                    'name' => $first_name . " " . $last_name
                ]);
                CTableOrder::updateOrderWithCusctomer($customer_token);
            }

            $user_data = JWT::encode($user_data, CRON_KEY, 'HS256');
            $jwt_token = JWT::encode($payload, CRON_KEY, 'HS256');

            $this->code = 1;
            $this->msg = t("Signed in as {username}", [
                '{username}' => $first_name
            ]);
            $this->details = [
                'user_token' => $jwt_token,
                'user_data' => $user_data,
            ];
        } catch (Exception $e) {
            $this->msg = t($e->getMessage());
        }
        $this->responseJson();
    }

    // Universal QR checkout, step "Customer Information": validated against the merchant's
    // Universal QR settings, then kept on the cart (the order copies these attributes into its meta)
    public function actionuniversalSaveCustomer()
    {
        try {
            $merchant_id = (int) $this->currentMerchant['merchant_id'];
            $cart_uuid = trim((string) ($this->data['cart_uuid'] ?? ''));

            $cart = $cart_uuid === '' ? null : AR_cart::model()->find("merchant_id=:merchant_id AND cart_uuid=:cart_uuid", [
                ':merchant_id' => $merchant_id,
                ':cart_uuid' => $cart_uuid
            ]);
            if (!$cart) {
                throw new Exception(t("Your cart is empty"));
            }

            $clean = CUniversalQr::validateCustomerInfo($merchant_id, $this->data['customer'] ?? []);

            $attributes = [
                'customer_name' => $clean['name'],
                'contact_number_prefix' => $clean['prefix'],
                'contact_number' => $clean['mobile'] !== '' ? "+" . $clean['prefix'] . $clean['mobile'] : '',
                'contact_email' => $clean['email'],
            ];
            foreach ($attributes as $meta_name => $value) {
                if ($value !== '') {
                    CCart::savedAttributes($cart_uuid, $meta_name, $value);
                } else {
                    CCart::deleteAttributesAll($cart_uuid, [$meta_name]);
                }
            }

            $this->code = 1;
            $this->msg = t("Details saved");
            $this->details = $clean;
        } catch (Exception $e) {
            $this->msg = t($e->getMessage());
        }
        $this->responseJson();
    }

    // Universal QR checkout, step "Payment": Pay Now / Pay Later and the method, checked against the
    // merchant's Universal QR settings for the service of this cart, then kept on the cart. The order
    // action of a later step must check the same rules again, this is only the customer's choice.
    public function actionuniversalSavePayment()
    {
        try {
            $merchant_id = (int) $this->currentMerchant['merchant_id'];
            $cart_uuid = trim((string) ($this->data['cart_uuid'] ?? ''));

            $cart = $cart_uuid === '' ? null : AR_cart::model()->find("merchant_id=:merchant_id AND cart_uuid=:cart_uuid", [
                ':merchant_id' => $merchant_id,
                ':cart_uuid' => $cart_uuid
            ]);
            if (!$cart) {
                throw new Exception(t("Your cart is empty"));
            }

            // the service is the one the cart was created with, never what the browser says
            $atts = CCart::getAttributesAll($cart_uuid, ['transaction_type']);
            $service_code = (string) ($atts['transaction_type'] ?? '');

            $choice = CUniversalQr::validatePayment(
                $merchant_id,
                $service_code,
                $this->data['timing'] ?? '',
                $this->data['method'] ?? '',
                $this->universalWalletUsable()
            );

            CCart::savedAttributes($cart_uuid, 'qr_payment_timing', $choice['timing']);
            CCart::savedAttributes($cart_uuid, 'qr_payment_method', $choice['method']);

            $this->code = 1;
            $this->msg = t("Payment option saved");
            $this->details = $choice;
        } catch (Exception $e) {
            $this->msg = t($e->getMessage());
            if ($e->getCode() === CUniversalQr::ERR_ORDER_TYPE_UNAVAILABLE) {
                $this->details = ['reason' => 'order_type_unavailable'];
            }
        }
        $this->responseJson();
    }

    // Universal QR, optional account: who the user token belongs to (the token is checked by the base controller, an
    // invalid one never gets here). Used to fill the customer form and to show the account state.
    public function actionuniversalCurrentUser()
    {
        $user = $this->currentUser ?? null;
        $this->code = 1;
        $this->msg = "OK";
        $this->details = null;
        if ($user) {
            $prefix = (string) ($user->phone_prefix ?? '');
            $number = (string) ($user->contact_phone ?? '');
            $this->details = [
                'name' => trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? '')),
                'prefix' => $prefix,
                'mobile' => $prefix !== '' && strpos($number, $prefix) === 0 ? substr($number, strlen($prefix)) : $number,
                'email' => (string) ($user->email_address ?? ''),
                'wallet' => null,
            ];
            if ($this->universalWalletUsable()) {
                $balance = (float) CDigitalWallet::getAvailableBalance((int) $user->client_id);
                $this->details['wallet'] = [
                    'balance_raw' => $balance,
                    'balance' => Price_Formatter::formatNumber($balance),
                ];
            }
        }
        $this->responseJson();
    }

    // the wallet can be used by this request: a valid user token and the website's digital wallet switched on
    private function universalWalletUsable()
    {
        if (!$this->currentUser) {
            return false;
        }
        $options = OptionsTools::find(['digitalwallet_enabled']);
        return ($options['digitalwallet_enabled'] ?? 0) == 1;
    }

    // ---------------------------------------------------------------------------------------------
    // Universal QR, Review screen: VOUCHER / COUPON, TIP and POINTS on the cart. They are the cart attributes the
    // website's checkout uses (promo, promo_type, promo_id, tips, point_discount), so the cart summary shows them and
    // the order creation takes them (SubmitOrder reads the same attributes). The table page does the same on an
    // existing order; here the order does not exist yet.
    // ---------------------------------------------------------------------------------------------

    // the cart of this restaurant and the order type it holds
    private function universalAdjustCart($cart_uuid)
    {
        $merchant_id = (int) $this->currentMerchant['merchant_id'];
        $cart = $cart_uuid === '' ? null : AR_cart::model()->find("merchant_id=:merchant_id AND cart_uuid=:cart_uuid", [
            ':merchant_id' => $merchant_id,
            ':cart_uuid' => $cart_uuid
        ]);
        if (!$cart) {
            throw new Exception(t("Your cart is empty"));
        }
        $atts = CCart::getAttributesAll($cart_uuid, ['transaction_type']);
        return [$merchant_id, (string) ($atts['transaction_type'] ?? '')];
    }

    private function universalCartSubTotal($cart_uuid)
    {
        CCart::getContent($cart_uuid, Yii::app()->language);
        $subtotal = CCart::getSubTotal();
        return floatval($subtotal['sub_total']);
    }

    // is the tip offered for this restaurant and order type
    private function universalTipOptions($merchant_id, $service_code)
    {
        $options = OptionsTools::find(['merchant_enabled_tip', 'tips_in_transactions', 'merchant_tip_type'], $merchant_id);
        $enabled = !empty($options['merchant_enabled_tip']);
        $only_for = !empty($options['tips_in_transactions']) ? (array) json_decode($options['tips_in_transactions']) : [];
        if ($enabled && $only_for && !in_array($service_code, $only_for)) {
            $enabled = false;
        }
        return ['enabled' => $enabled, 'type' => $options['merchant_tip_type'] ?? 'fixed'];
    }

    // the loyalty points the customer may use here (a logged in customer, the website's points on)
    private function universalPointsOptions($merchant_id)
    {
        $p = Yii::app()->params['settings'] ?? [];
        $enabled = !empty($p['points_enabled']) && $p['points_enabled'] == 1;
        if ($enabled && ($meta = AR_merchant_meta::getValue($merchant_id, 'loyalty_points'))) {
            $enabled = $meta['meta_value'] == 1;
        }
        return [
            'enabled' => $enabled && $this->currentUser,
            'thresholds' => !empty($p['points_use_thresholds']) && $p['points_use_thresholds'] == 1,
            'policy' => $p['points_redemption_policy'] ?? 'universal',
        ];
    }

    // what the Review screen shows: which of the three are offered, what is applied now, the tip choices, the points balance
    public function actionuniversalAdjustments()
    {
        try {
            $cart_uuid = trim((string) ($this->data['cart_uuid'] ?? ''));
            list($merchant_id, $service_code) = $this->universalAdjustCart($cart_uuid);
            $sub_total = $this->universalCartSubTotal($cart_uuid);

            $merchant_options = OptionsTools::find(['merchant_enabled_voucher'], $merchant_id);
            $tip = $this->universalTipOptions($merchant_id, $service_code);
            $points = $this->universalPointsOptions($merchant_id);

            $applied = CCart::getAttributesAll($cart_uuid, ['promo', 'tips', 'point_discount']);
            $promo = !empty($applied['promo']) ? json_decode($applied['promo'], true) : null;
            $tip_value = isset($applied['tips']) ? floatval($applied['tips']) : 0;
            $point_discount = !empty($applied['point_discount']) ? json_decode($applied['point_discount'], true) : null;

            $balance = 0;
            $thresholds = [];
            if ($points['enabled']) {
                $balance = (float) CPoints::getAvailableBalancePolicy((int) $this->currentUser->client_id, $points['policy'], $merchant_id);
                if ($points['thresholds']) {
                    $thresholds = CPoints::getThresholds(1) ?: [];
                }
            }

            $this->code = 1;
            $this->msg = "OK";
            $this->details = [
                'voucher' => [
                    'enabled' => !empty($merchant_options['merchant_enabled_voucher']),
                    'applied' => ($promo && ($promo['type'] ?? '') === 'voucher') ? [
                        'code' => (string) ($promo['promo_code'] ?? ''),
                        'saving' => Price_Formatter::formatNumber(abs(floatval($promo['value'] ?? 0))),
                    ] : null,
                ],
                'tip' => [
                    'enabled' => $tip['enabled'],
                    'list' => $tip['enabled'] ? CTips::List($tip_value, $sub_total, $tip['type'], 1) : [],
                    'applied' => $tip_value > 0 ? ['value' => $tip_value, 'pretty' => Price_Formatter::formatNumber($tip_value)] : null,
                ],
                'points' => [
                    'enabled' => (bool) $points['enabled'],
                    'use_thresholds' => (bool) $points['thresholds'],
                    'thresholds' => $thresholds,
                    'balance' => $balance,
                    'balance_pretty' => Price_Formatter::convertToRaw($balance, 0, false, ","),
                    'applied' => $point_discount ? [
                        'points' => floatval($point_discount['points'] ?? 0),
                        'saving' => Price_Formatter::formatNumber(abs(floatval($point_discount['value'] ?? 0))),
                    ] : null,
                ],
            ];
        } catch (Exception $e) {
            $this->msg = t($e->getMessage());
        }
        $this->responseJson();
    }

    public function actionuniversalApplyVoucher()
    {
        try {
            $cart_uuid = trim((string) ($this->data['cart_uuid'] ?? ''));
            $code = trim((string) ($this->data['voucher_code'] ?? ''));
            list($merchant_id, $service_code) = $this->universalAdjustCart($cart_uuid);
            if ($code === '') {
                throw new Exception(t("Voucher is required"));
            }
            $options = OptionsTools::find(['merchant_enabled_voucher'], $merchant_id);
            if (empty($options['merchant_enabled_voucher'])) {
                throw new Exception(t("Vouchers are not accepted by this restaurant"));
            }
            $this->universalSetVoucher($cart_uuid, $merchant_id, $service_code, $code);

            $this->code = 1;
            $this->msg = t("Discount successfully applied to your order.");
        } catch (Exception $e) {
            $this->msg = t($e->getMessage());
        }
        $this->responseJson();
    }

    // finds the voucher, lets the website's own promo logic say what it takes off this cart and keeps it on the cart
    private function universalSetVoucher($cart_uuid, $merchant_id, $service_code, $code)
    {
        $model = AR_voucher::model()->find('voucher_name=:voucher_name', [':voucher_name' => $code]);
        if (!$model) {
            throw new Exception(t("Promo code not found"));
        }
        $client_id = $this->currentUser ? (int) $this->currentUser->client_id : 0;
        $sub_total = $this->universalCartSubTotal($cart_uuid);
        $resp = CPromos::applyVoucher($merchant_id, $model->voucher_id, $client_id, date("Y-m-d"), $sub_total, $service_code);
        $less_amount = $resp['less_amount'];

        CCart::savedAttributes($cart_uuid, 'promo', json_encode([
            'name' => "less voucher",
            'type' => 'voucher',
            'id' => $model->voucher_id,
            'target' => 'subtotal',
            'value' => "-$less_amount",
            'voucher_owner' => $model->voucher_owner,
            'promo_code' => $model->voucher_name,
        ]));
        CCart::savedAttributes($cart_uuid, 'promo_type', 'voucher');
        CCart::savedAttributes($cart_uuid, 'promo_id', $model->voucher_id);
    }

    public function actionuniversalSetTip()
    {
        try {
            $cart_uuid = trim((string) ($this->data['cart_uuid'] ?? ''));
            $tip = (float) ($this->data['tip_value'] ?? 0);
            list($merchant_id, $service_code) = $this->universalAdjustCart($cart_uuid);
            if (!$this->universalTipOptions($merchant_id, $service_code)['enabled']) {
                throw new Exception(t("Tip are disabled for this restaurant"));
            }
            if ($tip <= 0 || $tip > 100000) {
                throw new Exception(t("Tips must be greater than zero"));
            }
            CCart::savedAttributes($cart_uuid, 'tips', $tip);

            $this->code = 1;
            $this->msg = t("Tip has been added to your order.");
        } catch (Exception $e) {
            $this->msg = t($e->getMessage());
        }
        $this->responseJson();
    }

    // points: the website's rules (balance, minimum / maximum redemption, minimum subtotal, thresholds), as its checkout applies them
    public function actionuniversalApplyPoints()
    {
        try {
            $cart_uuid = trim((string) ($this->data['cart_uuid'] ?? ''));
            $points = floatval($this->data['points'] ?? 0);
            $points_id = intval($this->data['points_id'] ?? 0);
            list($merchant_id) = $this->universalAdjustCart($cart_uuid);

            $options = $this->universalPointsOptions($merchant_id);
            if (!$options['enabled']) {
                throw new Exception(t("Please log in to use your points"));
            }
            $client_id = (int) $this->currentUser->client_id;

            $minimum_options = OptionsTools::find(['points_minimum_subtotal']);
            $minimum_amount = isset($minimum_options['points_minimum_subtotal']) ? floatval($minimum_options['points_minimum_subtotal']) : 0;

            $balance = CPoints::getAvailableBalancePolicy($client_id, $options['policy'], $merchant_id);
            $attrs = OptionsTools::find(['points_redeemed_points', 'points_redeemed_value', 'points_maximum_redeemed', 'points_minimum_redeemed']);
            $points_maximum_redeemed = isset($attrs['points_maximum_redeemed']) ? floatval($attrs['points_maximum_redeemed']) : 0;
            $points_minimum_redeemed = isset($attrs['points_minimum_redeemed']) ? floatval($attrs['points_minimum_redeemed']) : 0;
            $points_redeemed_points = isset($attrs['points_redeemed_points']) ? floatval($attrs['points_redeemed_points']) : 0;
            if ($points_redeemed_points <= 0) {
                throw new Exception(t("Points cannot be redeemed right now"));
            }

            $discount = $points * (1 / $points_redeemed_points);
            if ($points_id > 0) {
                if ($points_data = CPoints::getThresholdData($points_id)) {
                    $points = $points_data['points'];
                    $discount = $points_data['value'];
                }
            }
            if ($points <= 0) {
                throw new Exception(t("Please enter the points to use"));
            }
            if ($points > $balance) {
                throw new Exception(t("Insufficient balance"));
            }
            if ($points_maximum_redeemed > 0 && $points > $points_maximum_redeemed) {
                throw new Exception(t("Maximum points for redemption: {points} points.", ['{points}' => $points_maximum_redeemed]));
            }
            if ($points_minimum_redeemed > 0 && $points < $points_minimum_redeemed) {
                throw new Exception(t("Minimum points for redemption: {points} points.", ['{points}' => $points_minimum_redeemed]));
            }

            $sub_total = $this->universalCartSubTotal($cart_uuid);
            if (floatval($sub_total) - floatval($discount) <= 0) {
                throw new Exception(t("Discount cannot be applied due to total less than zero after discount"));
            }
            if ($minimum_amount > 0 && $sub_total < $minimum_amount) {
                throw new Exception(t("A minimum subtotal of {minimum_amount} is required to apply points.", [
                    '{minimum_amount}' => Price_Formatter::formatNumber($minimum_amount)
                ]));
            }

            $points_cover_cost = Yii::app()->params['settings']['points_cover_cost'] ?? '';
            CCart::savedAttributes($cart_uuid, 'point_discount', json_encode([
                'name' => "Less Points",
                'type' => "points_discount",
                'target' => "subtotal",
                'value' => -$discount,
                'points' => $points,
                'discount_owner' => $points_cover_cost == 'website' ? 'platform' : 'merchant',
            ]));

            $this->code = 1;
            $this->msg = t("Points applied to your order.");
        } catch (Exception $e) {
            $this->msg = t($e->getMessage());
        }
        $this->responseJson();
    }

    // "Clear cart" of the Your cart sheet: every item of this cart goes. An unpaid online order that was made from it is
   // left alone (it expires by itself).
    public function actionuniversalClearCart()
    {
        try {
            $cart_uuid = trim((string) ($this->data['cart_uuid'] ?? ''));
            $this->universalAdjustCart($cart_uuid);
            CCart::clear($cart_uuid);
            $this->code = 1;
            $this->msg = t("Your cart was cleared");
        } catch (Exception $e) {
            $this->msg = t($e->getMessage());
        }
        $this->responseJson();
    }

    public function actionuniversalRemoveAdjustment()
    {
        try {
            $cart_uuid = trim((string) ($this->data['cart_uuid'] ?? ''));
            $type = (string) ($this->data['type'] ?? '');
            $this->universalAdjustCart($cart_uuid);
            if ($type === 'voucher') {
                CCart::deleteAttributesAll($cart_uuid, CCart::CONDITION_RM);
            } elseif ($type === 'tip') {
                // 0, not deleted: without the attribute the cart puts the restaurant's default tip back
                CCart::savedAttributes($cart_uuid, 'tips', 0);
            } elseif ($type === 'points') {
                CCart::deleteAttributesAll($cart_uuid, ['point_discount']);
            } else {
                throw new Exception(t("Invalid Promo type"));
            }
            $this->code = 1;
            $this->msg = t("Removed");
        } catch (Exception $e) {
            $this->msg = t($e->getMessage());
        }
        $this->responseJson();
    }

    // Place Order: what was applied earlier is checked again with the cart as it is now (items may have changed, the
    // points may have been used elsewhere); a voucher that no longer fits is dropped with a message, never kept silently
    private function universalRevalidateAdjustments($cart_uuid, $merchant_id, $service_code)
    {
        $atts = CCart::getAttributesAll($cart_uuid, ['promo', 'promo_id', 'point_discount']);

        if (!empty($atts['promo_id'])) {
            $promo = !empty($atts['promo']) ? json_decode($atts['promo'], true) : [];
            try {
                $this->universalSetVoucher($cart_uuid, $merchant_id, $service_code, (string) ($promo['promo_code'] ?? ''));
            } catch (Exception $e) {
                CCart::deleteAttributesAll($cart_uuid, CCart::CONDITION_RM);
                throw new Exception(t("Your voucher can no longer be applied: {reason}. Please review your order.", ['{reason}' => $e->getMessage()]));
            }
        }

        if (!empty($atts['point_discount'])) {
            $used = floatval((json_decode($atts['point_discount'], true) ?: [])['points'] ?? 0);
            $options = $this->universalPointsOptions($merchant_id);
            $balance = $options['enabled'] ? (float) CPoints::getAvailableBalancePolicy((int) $this->currentUser->client_id, $options['policy'], $merchant_id) : 0;
            if ($used <= 0 || $used > $balance) {
                CCart::deleteAttributesAll($cart_uuid, ['point_discount']);
                throw new Exception(t("Your points can no longer be used for this order. Please review your order."));
            }
        }
    }

    // Universal QR, Review screen: the customer picks another order type without losing the cart. The service is
    // an attribute of the cart; the payment choice depends on the service, so it is dropped and asked again.
    public function actionuniversalChangeService()
    {
        try {
            $merchant_id = (int) $this->currentMerchant['merchant_id'];
            $cart_uuid = trim((string) ($this->data['cart_uuid'] ?? ''));
            $service_code = trim((string) ($this->data['service'] ?? ''));

            $cart = $cart_uuid === '' ? null : AR_cart::model()->find("merchant_id=:merchant_id AND cart_uuid=:cart_uuid", [
                ':merchant_id' => $merchant_id,
                ':cart_uuid' => $cart_uuid
            ]);
            if (!$cart) {
                throw new Exception(t("Your cart is empty"));
            }

            $offered = array_column(CUniversalQr::eligibleServices($merchant_id), 'code');
            if (!in_array($service_code, $offered, true)) {
                throw new Exception(t("This order type is not available right now."));
            }

            CCart::savedAttributes($cart_uuid, Yii::app()->params->local_transtype, $service_code);
            CCart::savedAttributes($cart_uuid, 'qr_payment_timing', '');
            CCart::savedAttributes($cart_uuid, 'qr_payment_method', '');
            // a voucher may not fit the other order type: it is applied again if the customer still wants it
            CCart::deleteAttributesAll($cart_uuid, CCart::CONDITION_RM);

            $this->code = 1;
            $this->msg = t("Order type changed");
            $this->details = ['service' => $service_code];
        } catch (Exception $e) {
            $this->msg = t($e->getMessage());
        }
        $this->responseJson();
    }

    // A fingerprint of what the customer is ordering (items, sizes, add-ons, notes, cart settings such as the
    // tip, and the customer details): an unpaid order made from an identical cart can be shown again
    private function universalCartHash($cart_uuid)
    {
        $db = Yii::app()->db;
        $params = [':uuid' => $cart_uuid];
        $items = $db->createCommand("
        SELECT cart_row, item_token, item_size_id, qty, special_instructions, if_sold_out
        FROM {{cart}} WHERE cart_uuid=:uuid ORDER BY cart_row")->queryAll(true, $params);
        $addons = $db->createCommand("
        SELECT cart_row, subcat_id, sub_item_id, qty
        FROM {{cart_addons}} WHERE cart_uuid=:uuid ORDER BY cart_row, subcat_id, sub_item_id")->queryAll(true, $params);
        // the choices of each item, and the cart settings that change what the order is
        $attributes = $db->createCommand("
        SELECT cart_row, meta_name, meta_id
        FROM {{cart_attributes}}
        WHERE cart_uuid=:uuid
        AND (cart_row NOT IN ('0', '') OR meta_name IN (
            'transaction_type', 'tips', 'promo', 'promo_id', 'promo_type', 'point_discount',
            'customer_name', 'contact_number', 'contact_number_prefix', 'contact_email'
        ))
        ORDER BY cart_row, meta_name, meta_id")->queryAll(true, $params);
        return md5(json_encode([$items, $addons, $attributes]));
    }

    // An order that was never paid is cancelled (same cancel status the merchant uses); the update only
    // applies while it is still waiting for its payment, so an order paid at the same moment is never cancelled
    // Pay Now with the wallet: the order was just created unpaid. The balance is checked here (the total is only known
    // now); when it is enough the order is paid the way the table page pays with the wallet (scenario
    // qr_table_customer_paid, which also debits the wallet) and completePayment sends it to the kitchen. The flow
    // status is left as it is: completePayment recognises the waiting Universal order by it. When the balance is not
    // enough the new order is cancelled and the customer keeps the cart.
    private function universalPayWithWallet($order, $by)
    {
        $client_id = (int) $this->currentUser->client_id;
        $model = COrders::get($order->order_uuid);
        $balance = (float) CDigitalWallet::getAvailableBalance($client_id);
        if ($balance < (float) $model->total) {
            $this->universalCancelUnpaid(
                ['order_id' => $order->order_id, 'order_uuid' => $order->order_uuid, 'table_session_id' => $order->table_session_id],
                $by,
                'The wallet balance was not enough for the order.'
            );
            $this->code = 0;
            $this->msg = t("Your wallet balance is not enough for this order.");
            $this->details = null;
            return;
        }

        $model->scenario = "qr_table_customer_paid";
        $model->payment_status = 'paid';
        $model->wallet_amount = $model->total;
        $model->payment_code = CDigitalWallet::transactionName();
        if (!$model->save()) {
            $this->universalCancelUnpaid(
                ['order_id' => $order->order_id, 'order_uuid' => $order->order_uuid, 'table_session_id' => $order->table_session_id],
                $by,
                'The wallet payment could not be saved.'
            );
            $this->code = 0;
            $this->msg = CommonUtility::parseError2($model->getErrors());
            $this->details = null;
            return;
        }
        $this->msg = t("Your order has been placed and paid with your wallet.");
        $this->details['paid'] = true;
    }

    private function universalCancelUnpaid($order, $by = '', $remarks = 'Payment was not completed. The customer placed the order again.')
    {
        $meta = AR_admin_meta::getValue('status_cancel_order');
        $status = !empty($meta['meta_value']) ? $meta['meta_value'] : 'cancelled';

        $changed = Yii::app()->db->createCommand("
        UPDATE {{ordernew}} SET status=:new_status, flow_status=:new_flow
        WHERE order_id=:order_id AND flow_status=:awaiting
        ")->execute([
            ':new_status' => $status,
            ':new_flow' => $status,
            ':order_id' => (int) $order['order_id'],
            ':awaiting' => 'awaiting_payment',
        ]);
        if (!$changed) {
            throw new Exception(t("Your previous order was just paid. Please check your order."));
        }
        AR_ordernew::insertLogs([
            'order_id' => $order['order_id'],
            'status' => $status,
            'remarks' => $remarks,
            'change_by' => $by,
        ]);
        Yii::app()->db->createCommand("
        UPDATE {{table_session}} SET status='closed', closed_at=:now WHERE session_id=:id AND table_id=0
        ")->execute([':now' => CommonUtility::dateNow(), ':id' => (int) $order['table_session_id']]);
    }

    // Universal QR checkout, step "Place Order". Phase scope: PAY LATER only (the kitchen gets the order
    // at once, the customer pays afterwards); Pay Now is refused until its own phase exists. Nothing the
    // browser sends decides the flow: the cart, the service, the customer details, the payment choice and
    // the opening hours are all checked again here, then the table app's own SubmitOrder() creates the
    // order and its kitchen ticket. There is no table: a session with table_id = 0 is created for this order.
    public function actionuniversalPlaceOrder()
    {
        $lock_name = null;
        try {
            $merchant_id = (int) $this->currentMerchant['merchant_id'];
            $cart_uuid = trim((string) ($this->data['cart_uuid'] ?? ''));
            if ($cart_uuid === '') {
                throw new Exception(t("Your cart is empty"));
            }

            // one order per cart, even with a double tap or a second device
            $lock_name = 'uq_order_' . md5($cart_uuid);
            $got = Yii::app()->db->createCommand("SELECT GET_LOCK(:name, 0)")->queryScalar([':name' => $lock_name]);
            if ((int) $got !== 1) {
                $lock_name = null;
                throw new Exception(t("Your order is already being placed"));
            }

            $cart = AR_cart::model()->find("merchant_id=:merchant_id AND cart_uuid=:cart_uuid", [
                ':merchant_id' => $merchant_id,
                ':cart_uuid' => $cart_uuid
            ]);
            if (!$cart) {
                throw new Exception(t("Your cart is empty"));
            }

            $settings = CUniversalQr::get($merchant_id, CUniversalQr::serviceList()[0]);
            if (!$settings['enabled']) {
                throw new Exception(t("Ordering with this QR code is not available right now."));
            }
            $availability = CUniversalQr::availability($merchant_id, $settings['availability']);
            if (!$availability['open']) {
                throw new Exception($availability['detail'] !== '' ? $availability['detail'] : t("This restaurant is closed right now."));
            }

            $atts = CCart::getAttributesAll($cart_uuid, [
                'transaction_type', 'customer_name', 'contact_number', 'contact_number_prefix',
                'contact_email', 'qr_payment_timing', 'qr_payment_method'
            ]);
            $service_code = (string) ($atts['transaction_type'] ?? '');

            // the customer details of the previous step, checked against the settings again
            $prefix = (string) ($atts['contact_number_prefix'] ?? '');
            $number = (string) ($atts['contact_number'] ?? '');
            $mobile = ($prefix !== '' && strpos($number, '+' . $prefix) === 0) ? substr($number, strlen($prefix) + 1) : '';
            $customer = CUniversalQr::validateCustomerInfo($merchant_id, [
                'name' => $atts['customer_name'] ?? '',
                'prefix' => $prefix,
                'mobile' => $mobile,
                'email' => $atts['contact_email'] ?? '',
            ]);

            // with a single payment way the customer never saw a choice and nothing was saved: the way is taken from the settings
            $choice = CUniversalQr::validatePayment(
                $merchant_id,
                $service_code,
                $atts['qr_payment_timing'] ?? '',
                $atts['qr_payment_method'] ?? '',
                $this->universalWalletUsable()
            );
            // Pay Now: the kitchen waits for the payment. Online = the payment page, At the counter = the POS payment
            $pay_now = $choice['timing'] === CUniversalQr::PAY_NOW;
            $pay_online = $pay_now && $choice['method'] === 'online';
            // the wallet pays at once while the order is placed: the order waits as unpaid only for a moment
            $pay_wallet = $pay_now && $choice['method'] === 'wallet';

            // The cart is kept until a payment completes, so a customer who left the payment page finds it
            // again. An order of this cart still waiting for its payment is shown the same way: the same cart
            // gets the same order back (no second order), a changed cart, or "pay later" now, replaces it.
            // voucher and points applied on the Review are checked again against the cart as it is now
            $this->universalRevalidateAdjustments($cart_uuid, $merchant_id, $service_code);

            $cart_hash = $this->universalCartHash($cart_uuid);
            CUniversalQr::expireUnpaid();
            $pending_uuid = (string) (CCart::getAttributesAll($cart_uuid, ['qr_pending_order'])['qr_pending_order'] ?? '');
            if ($pending_uuid !== '') {
                $pending = Yii::app()->db->createCommand("
                SELECT order_id, order_uuid, display_order_code, queue_number, total, service_code, table_session_id,
                flow_status, payment_status
                FROM {{ordernew}}
                WHERE order_uuid=:order_uuid AND merchant_id=:merchant_id
                ")->queryRow(true, [':order_uuid' => $pending_uuid, ':merchant_id' => $merchant_id]);
                if ($pending && $pending['flow_status'] === 'awaiting_payment' && $pending['payment_status'] !== 'paid') {
                    $pending_meta = COrders::getAttributesAll($pending['order_id'], ['qr_cart_hash']);
                    if ($pay_online && ($pending_meta['qr_cart_hash'] ?? '') === $cart_hash) {
                        $pending_token = (string) Yii::app()->db->createCommand("
                        SELECT customer_token FROM {{table_session_customer}} WHERE session_id=:id LIMIT 1
                        ")->queryScalar([':id' => (int) $pending['table_session_id']]);
                        Yii::app()->db->createCommand("SELECT RELEASE_LOCK(:name)")->queryScalar([':name' => $lock_name]);
                        $lock_name = null;
                        $this->code = 1;
                        $this->msg = t("Your order has been placed. Please complete your payment.");
                        $this->details = [
                            'order_uuid' => $pending['order_uuid'],
                            'display_order' => "{$pending['display_order_code']}-{$pending['order_id']}",
                            'total' => Price_Formatter::formatNumber($pending['total']),
                            'queue_number' => $pending['queue_number'],
                            'service' => $pending['service_code'],
                            'payment' => $choice,
                            'tracking_token' => $pending_token,
                            'pay_url' => $this->createAbsoluteUrl("/qr/pay/{$pending['order_uuid']}"),
                            'reused' => true,
                        ];
                        $this->responseJson();
                    }
                    $this->universalCancelUnpaid($pending, $customer['name']);
                }
            }

            // a session for this one order (no table, no table session code, no joining)
            $now = CommonUtility::dateNow();
            $token = bin2hex(random_bytes(16));
            $session = new AR_table_session();
            $session->merchant_id = $merchant_id;
            $session->table_id = 0;
            $session->started_at = $now;
            $session->last_activity_at = $now;
            if (!$session->save()) {
                throw new Exception(CommonUtility::parseError2($session->getErrors()));
            }
            $session_id = (int) $session->session_id;

            $session_customer = new AR_table_session_customer();
            $session_customer->session_id = $session_id;
            $session_customer->customer_token = $token;
            $session_customer->name = $customer['name'];
            if ($this->currentUser) {
                $session_customer->customer_id = (int) $this->currentUser->client_id;
            }
            $session_customer->is_host = 1;
            $session_customer->joined_at = $now;
            $session_customer->last_activity_at = $now;
            if (!$session_customer->save()) {
                throw new Exception(CommonUtility::parseError2($session_customer->getErrors()));
            }

            // SubmitOrder() ends the request itself: when no order came out of it, take the empty session
            // back; either way release the lock
            $api = $this;
            Yii::app()->attachEventHandler('onEndRequest', function () use ($api, $session_id, $lock_name) {
                try {
                    if ((int) $api->code !== 1) {
                        Yii::app()->db->createCommand("DELETE FROM {{table_session_customer}} WHERE session_id=:id")->execute([':id' => $session_id]);
                        Yii::app()->db->createCommand("DELETE FROM {{table_session}} WHERE session_id=:id AND order_id IS NULL")->execute([':id' => $session_id]);
                    }
                    Yii::app()->db->createCommand("SELECT RELEASE_LOCK(:name)")->queryScalar([':name' => $lock_name]);
                } catch (Exception $e) {
                    //
                }
            });

            // Pay Later: sent to the kitchen now (what the table app's SendOrder does with flow 'kot').
            // Pay Now: kept unpaid with no kitchen ticket (the kiosk's 'awaiting_payment'); the ticket is made
            // when the payment is confirmed (jobs/completePayment.php)
            // a logged in customer's order belongs to the account (it then shows in the account's My Orders on any device)
            CCart::savedAttributes($cart_uuid, 'client_id', $this->currentUser ? (int) $this->currentUser->client_id : 0);

            $_POST['cart_uuid'] = $cart_uuid;
            // Pay Now online waits for the payment page ('awaiting_payment'); Pay Now at the counter waits for the POS payment ('payment_due')
            $hold_flow = ($pay_online || $pay_wallet) ? 'awaiting_payment' : 'payment_due';
            $_POST['flow_status'] = $pay_now ? $hold_flow : 'kot';
            $_POST['create_kot'] = $pay_now ? 0 : 1;
            $_POST['table_required'] = 0;
            $_POST['session_id'] = $session_id;
            $_POST['customer_token'] = $token;
            $_POST['transaction_type'] = $service_code;

            $this->afterOrderSaved = function ($order, $api) use ($choice, $token, $pay_now, $pay_online, $pay_wallet, $cart_uuid, $customer) {
                COrders::savedAttributes($order->order_id, 'qr_universal', 1);
                COrders::savedAttributes($order->order_id, 'qr_payment_timing', $choice['timing']);
                COrders::savedAttributes($order->order_id, 'qr_payment_method', $choice['method']);
                $api->msg = t("Your order has been placed.");
                $api->details['queue_number'] = $order->queue_number;
                $api->details['service'] = $order->service_code;
                $api->details['payment'] = $choice;
                $api->details['tracking_token'] = $token;

                if ($pay_now) {
                    // the order model stops before its history when nothing goes to the kitchen
                    try {
                        AR_ordernew::insertLogs([
                            'order_id' => $order->order_id,
                            'status' => $order->status,
                            'remarks' => 'Order placed by {{customer_name}}',
                            'ramarks_trans' => ['{{customer_name}}' => $customer['name']],
                            'change_by' => $customer['name'],
                        ]);
                    } catch (Exception $e) {
                        //
                    }
                    if ($pay_online || $pay_wallet) {
                        // The cart is NOT cleared here: it stays until the payment completes
                        // (jobs/completePayment.php clears it), so a customer who cancels or whose payment fails still has it
                        try {
                            COrders::savedAttributes($order->order_id, 'qr_cart_uuid', $cart_uuid);
                            // measured now, after the order was built, so it matches the cart as it stays
                            COrders::savedAttributes($order->order_id, 'qr_cart_hash', $api->universalCartHash($cart_uuid));
                            CCart::savedAttributes($cart_uuid, 'qr_pending_order', $order->order_uuid);
                        } catch (Exception $e) {
                            //
                        }
                        if ($pay_wallet) {
                            $api->universalPayWithWallet($order, $customer['name']);
                        } else {
                            $api->msg = t("Your order has been placed. Please complete your payment.");
                            $api->details['pay_url'] = $api->createAbsoluteUrl("/qr/pay/{$order->order_uuid}");
                        }
                    } else {
                        // paying at the counter: there is no payment page to come back from, the order waits for the
                        // POS payment and the cart is done
                        try {
                            CCart::clear($cart_uuid);
                        } catch (Exception $e) {
                            //
                        }
                        $api->msg = t("Your order has been placed. Please pay at the counter.");
                        $api->details['pay_at_counter'] = true;
                        // nothing reaches the kitchen yet, so the staff are told here that an order waits for its payment
                        try {
                            (new QrnewOrder([
                                'order_uuid' => $order->order_uuid,
                                'language' => Yii::app()->language,
                                'waiting_payment' => true,
                            ]))->execute();
                        } catch (Exception $e) {
                            //
                        }
                    }
                }
            };

            if ($pay_now) {
                $this->SubmitOrder('pending', $hold_flow);
            } else {
                $this->SubmitOrder('preparing', 'kot');
            }
        } catch (Exception $e) {
            if ($lock_name !== null) {
                try {
                    Yii::app()->db->createCommand("SELECT RELEASE_LOCK(:name)")->queryScalar([':name' => $lock_name]);
                } catch (Exception $e2) {
                    //
                }
            }
            $this->msg = t($e->getMessage());
            if ($e->getCode() === CUniversalQr::ERR_ORDER_TYPE_UNAVAILABLE) {
                $this->details = ['reason' => 'order_type_unavailable'];
            }
        }
        $this->responseJson();
    }

    public function actionTest()
    {
        try {
        } catch (Exception $e) {
            $this->msg = t($e->getMessage());
        }
        $this->responseJson();
    }
}
// end class
