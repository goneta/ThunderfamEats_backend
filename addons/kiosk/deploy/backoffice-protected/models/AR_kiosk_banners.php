<?php

class AR_kiosk_banners extends CActiveRecord
{
    public static function model($className = __CLASS__)
    {
        return parent::model($className);
    }

    public function tableName()
    {
        return '{{kiosk_banners}}';
    }

    public function primaryKey()
    {
        return 'id';
    }

    public function rules()
    {
        return array(
            array('merchant_id,image,action', 'required'),
            array('merchant_id,item_id,cat_id,sequence,status', 'numerical', 'integerOnly' => true),
            array('title', 'length', 'max' => 150),
            array('subtitle', 'length', 'max' => 255),
            array('image', 'length', 'max' => 500),
            array('action', 'in', 'range' => array('none', 'food', 'category')),
            array('item_uuid', 'length', 'max' => 64),
            array('date_created,date_modified', 'safe'),
        );
    }
}
