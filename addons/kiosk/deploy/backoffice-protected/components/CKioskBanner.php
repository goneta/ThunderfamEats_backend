<?php

/** Merchant-scoped banner reads used by the public kiosk API. */
class CKioskBanner
{
    public static function forKiosk($merchantId)
    {
        $rows = Yii::app()->db->createCommand('
            SELECT title,subtitle,image,`action`,item_id,item_uuid,cat_id
            FROM {{kiosk_banners}}
            WHERE merchant_id=:merchant_id AND status=1
            ORDER BY sequence ASC,id ASC
        ')->queryAll(true, array(':merchant_id' => (int) $merchantId));
        return is_array($rows) ? $rows : array();
    }

    public static function safeImagePath($value)
    {
        $value = trim((string) $value);
        if ($value === '' || strlen($value) > 500 || strpos($value, '..') !== false || !preg_match('#^upload/[A-Za-z0-9_./ -]+$#', $value)) {
            return '';
        }
        return ltrim($value, '/');
    }
}
