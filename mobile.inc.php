<?php
if(!defined('IN_DISCUZ')) {
	exit('Access Denied');
}

require_once dirname(__FILE__).'/lib/zzza_bootstrap.php';
zzza_require_controller('zzza_mobile_controller');

$controller = new zzza_mobile_controller();
$controller->handle();
?>
