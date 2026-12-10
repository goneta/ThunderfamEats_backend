<?php

/** Merchant-owned Kiosk configuration, device pairing, and promotion management. */
class KioskController extends Commonmerchant
{
    const ADDON_UUID = 'gDQkncxxtMlwL2DZhJR4lExlRRgQMoik1pt+50Y+VEbgvQ0pGQhMXFsD3kykdjYnlE7OWzfk768HyLF/GHfup6xbMTH3E0iJl3wLMZA=';

    public function beforeAction($action)
    {
        $addon = AR_addons::model()->find('uuid=:uuid AND activated=1', array(':uuid' => self::ADDON_UUID));
        if (!$addon) {
            throw new CHttpException(404, t('The Kiosk add-on is not active.'));
        }
        return parent::beforeAction($action);
    }

    public function actionIndex()
    {
        $merchantId = (int) Yii::app()->merchant->merchant_id;
        $services = $this->merchantServices($merchantId);
        $settings = CKioskSettings::forKiosk($merchantId, $services);

        if (Yii::app()->request->isPostRequest) {
            try {
                $settings = CKioskSettings::save($merchantId, $_POST, $services);
                Yii::app()->user->setFlash('success', t('Kiosk settings saved.'));
            } catch (Exception $e) {
                Yii::app()->user->setFlash('error', $e->getMessage());
            }
            $this->redirect(array('index'));
        }

        $this->pageTitle = t('Kiosk settings');
        $this->render('settings', array('settings' => $settings, 'services' => $services));
    }

    public function actionDevices()
    {
        $merchantId = (int) Yii::app()->merchant->merchant_id;

        if (Yii::app()->request->isPostRequest) {
            $operation = (string) Yii::app()->request->getPost('operation', '');
            $id = (int) Yii::app()->request->getPost('id', 0);
            if ($operation === 'create') {
                $model = new AR_kiosk_devices();
                $model->merchant_id = $merchantId;
                $model->device_id = CKioskDevice::issueDeviceId();
                $model->kiosk_name = trim(strip_tags((string) Yii::app()->request->getPost('kiosk_name', '')));
                $model->status = 'active';
                $model->date_created = CommonUtility::dateNow();
                $model->ip_address = CommonUtility::userIp();
                if (mb_strlen($model->kiosk_name, 'UTF-8') < 2 || mb_strlen($model->kiosk_name, 'UTF-8') > 120) {
                    Yii::app()->user->setFlash('error', t('Enter a device name between 2 and 120 characters.'));
                } elseif ($model->save()) {
                    Yii::app()->user->setFlash('success', t('Device registered. Enter its device ID in the Kiosk app to pair it.'));
                } else {
                    Yii::app()->user->setFlash('error', CommonUtility::parseModelErrorToString($model->getErrors()));
                }
            } elseif ($operation === 'reset' || $operation === 'toggle') {
                $model = AR_kiosk_devices::model()->findByAttributes(array('id' => $id, 'merchant_id' => $merchantId));
                if (!$model) {
                    Yii::app()->user->setFlash('error', t('Device not found for this restaurant.'));
                } else {
                    $oldHash = (string) $model->token_hash;
                    if ($operation === 'reset') {
                        $model->token_hash = null;
                        $message = t('Device pairing was reset. Pair it again using its device ID.');
                    } else {
                        $model->status = $model->status === 'active' ? 'inactive' : 'active';
                        if ($model->status !== 'active') {
                            $model->token_hash = null;
                        }
                        $message = $model->status === 'active' ? t('Device enabled.') : t('Device disabled.');
                    }
                    $model->date_modified = CommonUtility::dateNow();
                    if ($model->save(false)) {
                        if ($oldHash !== '') {
                            Yii::app()->cache->delete(CKioskDevice::sessionCacheKeyFromHash($oldHash));
                        }
                        Yii::app()->user->setFlash('success', $message);
                    } else {
                        Yii::app()->user->setFlash('error', t('The device could not be updated.'));
                    }
                }
            }
            $this->redirect(array('devices'));
        }

        $devices = AR_kiosk_devices::model()->findAllByAttributes(
            array('merchant_id' => $merchantId),
            array('order' => 'date_created DESC, id DESC')
        );
        $this->pageTitle = t('Kiosk devices');
        $this->render('devices', array('devices' => $devices));
    }

    public function actionBanners()
    {
        $merchantId = (int) Yii::app()->merchant->merchant_id;

        if (Yii::app()->request->isPostRequest) {
            $operation = (string) Yii::app()->request->getPost('operation', 'create');
            $id = (int) Yii::app()->request->getPost('id', 0);
            if ($operation === 'delete') {
                $banner = AR_kiosk_banners::model()->findByAttributes(array('id' => $id, 'merchant_id' => $merchantId));
                if ($banner && $banner->delete()) {
                    Yii::app()->user->setFlash('success', t('Banner removed.'));
                } else {
                    Yii::app()->user->setFlash('error', t('Banner not found for this restaurant.'));
                }
                $this->redirect(array('banners'));
            }

            $image = CKioskBanner::safeImagePath(Yii::app()->request->getPost('image', ''));
            $action = (string) Yii::app()->request->getPost('action', 'none');
            $itemId = (int) Yii::app()->request->getPost('item_id', 0);
            $categoryId = (int) Yii::app()->request->getPost('cat_id', 0);
            $itemUuid = '';
            if ($action === 'food') {
                $item = Yii::app()->db->createCommand('SELECT item_token FROM {{item}} WHERE item_id=:id AND merchant_id=:merchant_id LIMIT 1')
                    ->queryRow(true, array(':id' => $itemId, ':merchant_id' => $merchantId));
                if ($item) {
                    $itemUuid = (string) $item['item_token'];
                }
            } elseif ($action === 'category') {
                $category = Yii::app()->db->createCommand('SELECT cat_id FROM {{category}} WHERE cat_id=:id AND merchant_id=:merchant_id LIMIT 1')
                    ->queryRow(true, array(':id' => $categoryId, ':merchant_id' => $merchantId));
                if (!$category) {
                    $categoryId = 0;
                }
            }

            $validAction = in_array($action, array('none', 'food', 'category'), true);
            $validTarget = ($action === 'none') || ($action === 'food' && $itemUuid !== '') || ($action === 'category' && $categoryId > 0);
            if (!$image || !$validAction || !$validTarget) {
                Yii::app()->user->setFlash('error', t('Use an uploaded image and a valid item or category from this restaurant.'));
                $this->redirect(array('banners'));
            }

            $banner = new AR_kiosk_banners();
            $banner->merchant_id = $merchantId;
            $banner->image = $image;
            $banner->title = mb_substr(trim(strip_tags((string) Yii::app()->request->getPost('title', ''))), 0, 150, 'UTF-8');
            $banner->subtitle = mb_substr(trim(strip_tags((string) Yii::app()->request->getPost('subtitle', ''))), 0, 255, 'UTF-8');
            $banner->action = $action;
            $banner->item_id = $action === 'food' ? $itemId : null;
            $banner->item_uuid = $itemUuid;
            $banner->cat_id = $action === 'category' ? $categoryId : null;
            $banner->date_created = CommonUtility::dateNow();
            $banner->sequence = (int) Yii::app()->db->createCommand('SELECT COALESCE(MAX(sequence),0)+1 FROM {{kiosk_banners}} WHERE merchant_id=:merchant_id')
                ->queryScalar(array(':merchant_id' => $merchantId));
            $banner->status = 1;
            if ($banner->save()) {
                Yii::app()->user->setFlash('success', t('Banner added.'));
            } else {
                Yii::app()->user->setFlash('error', CommonUtility::parseModelErrorToString($banner->getErrors()));
            }
            $this->redirect(array('banners'));
        }

        $banners = AR_kiosk_banners::model()->findAllByAttributes(
            array('merchant_id' => $merchantId),
            array('order' => 'sequence ASC,id ASC')
        );
        $this->pageTitle = t('Kiosk banners');
        $this->render('banners', array('banners' => $banners));
    }

    private function merchantServices($merchantId)
    {
        try {
            return CServices::getMerchantServices($merchantId, Yii::app()->language, '', 'services');
        } catch (Exception $e) {
            return array();
        }
    }
}
