<?php
/*
  Author name : basti
  Website : http://bastisapp.com
  Item buy link : https://codecanyon.net/item/karenderia-multiple-restaurant-system/9118694
*/

// change the following paths if necessary
$yii=dirname(__FILE__).'/../framework/yii.php';
require_once dirname(__FILE__).'/../k-config.php';
$config=dirname(__FILE__).'/protected/config/backend_main.php';

// Production-safe by default. Set YII_DEBUG=true in the ignored k-config.php
// for a local development environment before this fallback is reached.
defined('YII_DEBUG') or define('YII_DEBUG', false);

require_once($yii);
Yii::createWebApplication($config)->run();
