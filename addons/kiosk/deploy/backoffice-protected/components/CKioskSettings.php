<?php

/** Read/write the kiosk presentation and order-type settings for one merchant. */
class CKioskSettings
{
    public static function defaults($serviceCodes = array())
    {
        return array(
            'startup_video' => array('type' => 'image', 'link' => ''),
            'menu_style' => 2,
            'table_number' => 'disabled',
            'session' => array(
                'idle_timeout' => 0,
                'show_still_there' => false,
                'confirmation_timeout' => 15,
                'after_timeout' => 'welcome',
            ),
            'menu' => array(
                'layout' => 'sidebar',
                'show_category_banner' => true,
                'show_best_sellers' => true,
                'show_recommended_items' => false,
                'show_category_images' => false,
                'show_category_description' => true,
            ),
            'order_complete' => array(
                'success_duration' => 40,
                'show_order_number' => true,
                'show_view_receipt' => false,
                'return_to' => 'welcome',
            ),
            'ordering' => array(
                'order_types' => array_values(array_unique($serviceCodes)),
                'order_images' => array(),
            ),
        );
    }

    public static function forKiosk($merchantId, $serviceList = array())
    {
        $serviceCodes = self::serviceCodes($serviceList);
        $settings = self::defaults($serviceCodes);
        $row = Yii::app()->db->createCommand(
            'SELECT settings_json FROM {{kiosk_settings}} WHERE merchant_id=:merchant_id LIMIT 1'
        )->queryRow(true, array(':merchant_id' => (int) $merchantId));

        if ($row && !empty($row['settings_json'])) {
            $saved = json_decode($row['settings_json'], true);
            if (is_array($saved)) {
                $settings = self::merge($settings, $saved);
            }
        }

        $settings['menu_style'] = (int) $settings['menu_style'] === 2 ? 2 : 1;
        $settings['ordering']['order_types'] = array_values(array_intersect(
            $serviceCodes,
            array_map('strval', (array) $settings['ordering']['order_types'])
        ));
        $settings['ordering']['order_images'] = self::cleanOrderImages(
            $settings['ordering']['order_images'],
            $serviceCodes
        );

        return $settings;
    }

    public static function save($merchantId, $input, $serviceList)
    {
        $serviceCodes = self::serviceCodes($serviceList);
        $available = array_fill_keys($serviceCodes, true);
        $requested = array_values(array_unique(array_map('strval', (array) ($input['order_types'] ?? array()))));
        $orderTypes = array_values(array_filter($requested, function ($code) use ($available) {
            return isset($available[$code]);
        }));
        if (!$orderTypes) {
            throw new InvalidArgumentException(t('Select at least one order type currently offered by your restaurant.'));
        }

        $images = array();
        foreach ($serviceCodes as $code) {
            $images[$code] = self::cleanImagePath($input['order_images'][$code] ?? '');
        }

        $videoType = in_array(($input['startup_video_type'] ?? ''), array('image', 'internal', 'youtube'), true)
            ? $input['startup_video_type'] : 'image';
        $settings = array(
            'startup_video' => array(
                'type' => $videoType,
                'link' => self::cleanStartupLink($videoType, $input['startup_video_link'] ?? ''),
            ),
            'menu_style' => (int) ($input['menu_style'] ?? 1) === 2 ? 2 : 1,
            'table_number' => in_array(($input['table_number'] ?? ''), array('disabled', 'optional', 'required'), true)
                ? $input['table_number'] : 'disabled',
            'session' => array(
                'idle_timeout' => self::boundedInt($input['idle_timeout'] ?? 0, 0, 7200),
                'show_still_there' => !empty($input['show_still_there']),
                'confirmation_timeout' => self::boundedInt($input['confirmation_timeout'] ?? 15, 5, 600),
                'after_timeout' => 'welcome',
            ),
            'menu' => array(
                'layout' => ($input['menu_layout'] ?? '') === 'category' ? 'category' : 'sidebar',
                'show_category_banner' => !empty($input['show_category_banner']),
                'show_best_sellers' => !empty($input['show_best_sellers']),
                'show_recommended_items' => !empty($input['show_recommended_items']),
                'show_category_images' => !empty($input['show_category_images']),
                'show_category_description' => !empty($input['show_category_description']),
            ),
            'order_complete' => array(
                'success_duration' => self::boundedInt($input['success_duration'] ?? 40, 10, 600),
                'show_order_number' => !empty($input['show_order_number']),
                'show_view_receipt' => !empty($input['show_view_receipt']),
                'return_to' => 'welcome',
            ),
            'ordering' => array('order_types' => $orderTypes, 'order_images' => $images),
        );

        $json = CJSON::encode($settings);
        Yii::app()->db->createCommand('
            INSERT INTO {{kiosk_settings}} (merchant_id,settings_json,date_created,date_modified)
            VALUES (:merchant_id,:settings_json,NOW(),NOW())
            ON DUPLICATE KEY UPDATE settings_json=:updated_json,date_modified=NOW()
        ')->execute(array(
            ':merchant_id' => (int) $merchantId,
            ':settings_json' => $json,
            ':updated_json' => $json,
        ));

        return $settings;
    }

    public static function getOrderImages($merchantId)
    {
        $settings = self::forKiosk($merchantId);
        return $settings['ordering']['order_images'];
    }

    public static function withOrderImages($services, $images)
    {
        if (!is_array($services) || !is_array($images)) {
            return $services;
        }
        foreach ($services as &$service) {
            if (!is_array($service)) {
                continue;
            }
            $code = (string) ($service['service_code'] ?? '');
            if ($code !== '' && !empty($images[$code])) {
                $service['image'] = $images[$code];
            }
        }
        unset($service);
        return $services;
    }

    public static function filterServices($services, $selectedCodes)
    {
        if (!is_array($services) || !is_array($selectedCodes) || !$selectedCodes) {
            return $services;
        }
        $selected = array_fill_keys(array_map('strval', $selectedCodes), true);
        return array_values(array_filter($services, function ($service) use ($selected) {
            return is_array($service) && isset($selected[(string) ($service['service_code'] ?? '')]);
        }));
    }

    private static function serviceCodes($serviceList)
    {
        $codes = array();
        foreach ((array) $serviceList as $service) {
            if (is_array($service) && !empty($service['service_code'])) {
                $codes[] = (string) $service['service_code'];
            }
        }
        return array_values(array_unique($codes));
    }

    private static function merge($defaults, $saved)
    {
        foreach ($saved as $key => $value) {
            if (isset($defaults[$key]) && is_array($defaults[$key]) && is_array($value)) {
                $defaults[$key] = self::merge($defaults[$key], $value);
            } elseif (array_key_exists($key, $defaults)) {
                $defaults[$key] = $value;
            }
        }
        return $defaults;
    }

    private static function cleanOrderImages($images, $serviceCodes)
    {
        $clean = array();
        $codes = $serviceCodes ? $serviceCodes : array_keys((array) $images);
        foreach ($codes as $code) {
            $clean[$code] = self::cleanImagePath($images[$code] ?? '');
        }
        return $clean;
    }

    private static function cleanImagePath($value)
    {
        $value = trim((string) $value);
        if ($value === '' || strlen($value) > 500 || strpos($value, '..') !== false || !preg_match('#^upload/[A-Za-z0-9_./ -]+$#', $value)) {
            return '';
        }
        return ltrim($value, '/');
    }

    private static function cleanStartupLink($type, $value)
    {
        $value = trim((string) $value);
        if ($type !== 'youtube') {
            return self::cleanImagePath($value);
        }
        if (preg_match('/^[A-Za-z0-9_-]{11}$/', $value)) {
            return $value;
        }
        $parts = parse_url($value);
        $host = strtolower($parts['host'] ?? '');
        $allowedHosts = array('youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be', 'www.youtu.be', 'youtube-nocookie.com', 'www.youtube-nocookie.com');
        return in_array($host, $allowedHosts, true) && in_array(strtolower($parts['scheme'] ?? ''), array('http', 'https'), true)
            ? $value : '';
    }

    private static function boundedInt($value, $min, $max)
    {
        return max((int) $min, min((int) $max, (int) $value));
    }
}
