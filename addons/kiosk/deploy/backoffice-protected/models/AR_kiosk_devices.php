<?php

class AR_kiosk_devices extends CActiveRecord
{
    public static function model($className = __CLASS__)
    {
        return parent::model($className);
    }

    public function tableName()
    {
        return '{{kiosk_devices}}';
    }

    public function primaryKey()
    {
        return 'id';
    }

    public function rules()
    {
        return array(
            array('merchant_id,device_id,kiosk_name,status', 'required'),
            array('merchant_id', 'numerical', 'integerOnly' => true),
            array('device_id', 'length', 'max' => 64),
            array('kiosk_name', 'length', 'max' => 120),
            array('status', 'in', 'range' => array('active', 'inactive')),
            array('device_id', 'unique'),
            array('token_hash,date_created,date_modified,ip_address', 'safe'),
        );
    }
}
