<?php
if(!defined('IN_DISCUZ')) {
	exit('Access Denied');
}

if(!defined('ZZZA_PLUGIN_DIR')) {
	define('ZZZA_PLUGIN_DIR', dirname(dirname(__FILE__)));
}

require_once ZZZA_PLUGIN_DIR.'/zzza_version.php';
require_once ZZZA_PLUGIN_DIR.'/lib/zzza_config.php';
require_once ZZZA_PLUGIN_DIR.'/lib/zzza_security.php';
require_once ZZZA_PLUGIN_DIR.'/lib/zzza_date.php';
require_once ZZZA_PLUGIN_DIR.'/lib/zzza_task_service.php';
require_once ZZZA_PLUGIN_DIR.'/lib/zzza_reward_service.php';
require_once ZZZA_PLUGIN_DIR.'/lib/zzza_draw_service.php';
require_once ZZZA_PLUGIN_DIR.'/lib/zzza_leaderboard_service.php';
require_once ZZZA_PLUGIN_DIR.'/lib/zzza_history_service.php';
require_once ZZZA_PLUGIN_DIR.'/lib/zzza_level_service.php';
require_once ZZZA_PLUGIN_DIR.'/lib/zzza_reminder_service.php';
require_once ZZZA_PLUGIN_DIR.'/lib/zzza_admin_helper.php';
require_once ZZZA_PLUGIN_DIR.'/lib/zzza_admin_operation_service.php';
require_once ZZZA_PLUGIN_DIR.'/lib/zzza_debug_logger.php';

function zzza_require_controller($name) {
	$file = ZZZA_PLUGIN_DIR.'/controller/'.$name.'.php';
	if(file_exists($file)) {
		require_once $file;
	}
}
?>
