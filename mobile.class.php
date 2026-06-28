<?php
if(!defined('IN_DISCUZ')) {
	exit('Access Denied');
}

require_once dirname(__FILE__).'/lib/zzza_bootstrap.php';

class mobileplugin_yinxingfei_zzza {

	public function global_footer_mobile() {
		return zzza_reminder_service::footer(true);
	}
}
?>
