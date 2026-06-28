<?php
if(!defined('IN_DISCUZ')) {
	exit('Access Denied');
}

require_once dirname(__FILE__).'/lib/zzza_bootstrap.php';

class plugin_yinxingfei_zzza {

	public function global_usernav_extra1() {
		return zzza_reminder_service::usernav(1);
	}

	public function global_usernav_extra2() {
		return zzza_reminder_service::usernav(2);
	}

	public function global_usernav_extra3() {
		return zzza_reminder_service::usernav(3);
	}

	public function global_usernav_extra4() {
		return zzza_reminder_service::usernav(4);
	}

	public function global_footer() {
		return zzza_reminder_service::footer(false);
	}
}
?>
