INSERT INTO `st_addons` (`id`, `addon_name`, `uuid`, `version`, `activated`, `image`, `path`, `purchase_code`, `date_created`, `date_modified`, `ip_address`) VALUES
(NULL, 'Karenderia Restaurant Self-Ordering Kiosk App', 'gDQkncxxtMlwL2DZhJR4lExlRRgQMoik1pt+50Y+VEbgvQ0pGQhMXFsD3kykdjYnlE7OWzfk768HyLF/GHfup6xbMTH3E0iJl3wLMZA=', '1.0.1', 1, 'kiosk.png', 'upload/all', '', NOW(), NOW(), '127.0.0.1');

CREATE TABLE IF NOT EXISTS `st_kiosk_devices` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `merchant_id` int(11) NOT NULL,
  `device_id` varchar(64) NOT NULL,
  `kiosk_name` varchar(120) NOT NULL,
  `token_hash` char(64) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `date_created` datetime NOT NULL,
  `date_modified` datetime DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_kiosk_device_id` (`device_id`),
  UNIQUE KEY `uq_kiosk_token_hash` (`token_hash`),
  KEY `idx_kiosk_devices_merchant` (`merchant_id`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `st_kiosk_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `merchant_id` int(11) NOT NULL,
  `settings_json` mediumtext NOT NULL,
  `date_created` datetime NOT NULL,
  `date_modified` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_kiosk_settings_merchant` (`merchant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `st_kiosk_banners` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `merchant_id` int(11) NOT NULL,
  `title` varchar(150) NOT NULL DEFAULT '',
  `subtitle` varchar(255) NOT NULL DEFAULT '',
  `image` varchar(500) NOT NULL,
  `action` varchar(20) NOT NULL DEFAULT 'none',
  `item_id` int(11) DEFAULT NULL,
  `item_uuid` varchar(64) NOT NULL DEFAULT '',
  `cat_id` int(11) DEFAULT NULL,
  `sequence` int(11) NOT NULL DEFAULT '0',
  `status` tinyint(1) NOT NULL DEFAULT '1',
  `date_created` datetime NOT NULL,
  `date_modified` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_kiosk_banners_merchant` (`merchant_id`,`status`,`sequence`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET @kiosk_order_column_sql = IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='st_ordernew' AND COLUMN_NAME='kiosk_device_id')=0,
  'ALTER TABLE `st_ordernew` ADD COLUMN `kiosk_device_id` varchar(64) DEFAULT NULL, ADD KEY `idx_ordernew_kiosk_device` (`merchant_id`,`kiosk_device_id`)',
  'SELECT 1'
);
PREPARE kiosk_order_column_stmt FROM @kiosk_order_column_sql;
EXECUTE kiosk_order_column_stmt;
DEALLOCATE PREPARE kiosk_order_column_stmt;

INSERT INTO `st_menu` (`menu_type`,`menu_name`,`parent_id`,`link`,`action_name`,`sequence`,`status`,`visible`)
SELECT 'merchant','Kiosk',0,'kiosk/index','kiosk.index',900,1,1
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `st_menu` WHERE `menu_type`='merchant' AND `action_name`='kiosk.index');

INSERT INTO `st_menu` (`menu_type`,`menu_name`,`parent_id`,`link`,`action_name`,`sequence`,`status`,`visible`)
SELECT 'merchant','Settings',`menu_id`,'kiosk/index','kiosk.index',1,1,1
FROM `st_menu` WHERE `menu_type`='merchant' AND `action_name`='kiosk.index' AND `parent_id`=0
AND NOT EXISTS (SELECT 1 FROM `st_menu` WHERE `menu_type`='merchant' AND `action_name`='kiosk.index' AND `parent_id`>0);

INSERT INTO `st_menu` (`menu_type`,`menu_name`,`parent_id`,`link`,`action_name`,`sequence`,`status`,`visible`)
SELECT 'merchant','Devices',`menu_id`,'kiosk/devices','kiosk.devices',2,1,1
FROM `st_menu` WHERE `menu_type`='merchant' AND `action_name`='kiosk.index' AND `parent_id`=0
AND NOT EXISTS (SELECT 1 FROM `st_menu` WHERE `menu_type`='merchant' AND `action_name`='kiosk.devices');

INSERT INTO `st_menu` (`menu_type`,`menu_name`,`parent_id`,`link`,`action_name`,`sequence`,`status`,`visible`)
SELECT 'merchant','Promotional banners',`menu_id`,'kiosk/banners','kiosk.banners',3,1,1
FROM `st_menu` WHERE `menu_type`='merchant' AND `action_name`='kiosk.index' AND `parent_id`=0
AND NOT EXISTS (SELECT 1 FROM `st_menu` WHERE `menu_type`='merchant' AND `action_name`='kiosk.banners');
