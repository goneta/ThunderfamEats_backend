<?php
class KioskModule extends CWebModule
{
	public function init()
	{
		$this->setImport(array(
			'kiosk.components.*',
			'kiosk.controllers.*',
			'kiosk.controllers.v1.*',
			'backend.components.*',
			'backend.models.*'
		));
		$this->layout = 'main-layout';
	}

	public function beforeControllerAction($controller, $action)
	{
		if (parent::beforeControllerAction($controller, $action)) {
			$addon = AR_addons::model()->find('uuid=:uuid AND activated=1', array(
				':uuid' => 'gDQkncxxtMlwL2DZhJR4lExlRRgQMoik1pt+50Y+VEbgvQ0pGQhMXFsD3kykdjYnlE7OWzfk768HyLF/GHfup6xbMTH3E0iJl3wLMZA='
			));
			if (!$addon) {
				throw new CHttpException(404, t('The Kiosk add-on is not active.'));
			}
			return true;
		} else
			return false;
	}
}
/*end class*/
