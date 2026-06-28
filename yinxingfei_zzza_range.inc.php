<?php
if(!defined('IN_DISCUZ') || !defined('IN_ADMINCP')) {
	exit('Access Denied');
}
require_once DISCUZ_ROOT.'./source/plugin/yinxingfei_zzza/lib/zzza_bootstrap.php';
require_once DISCUZ_ROOT.'./source/plugin/yinxingfei_zzza/controller/admin/zzza_admin_reward_controller.php';
$controller = new zzza_admin_reward_controller();
$controller->handle();
?>
