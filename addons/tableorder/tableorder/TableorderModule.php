<?php
class TableorderModule extends CWebModule
{
	public function init()
	{
		$this->setImport(array(
			'tableorder.components.*',
			'tableorder.models.*',
			'tableorder.controllers.*',
			'tableorder.controllers.v1.*'
		));
		
		$this->layout = 'table-layout';
	}

	public function beforeControllerAction($controller, $action)
	{
		if (parent::beforeControllerAction($controller, $action)) {
			// this method is called before any module controller action is performed
			// you may place customized code here									
			return true;
		} else
			return false;
	}
}
/*end class*/