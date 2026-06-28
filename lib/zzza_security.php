<?php
if(!defined('IN_DISCUZ')) {
	exit('Access Denied');
}

class zzza_security {

	public static function uid() {
		global $_G;
		return isset($_G['uid']) ? intval($_G['uid']) : 0;
	}

	public static function groupid() {
		global $_G;
		return isset($_G['groupid']) ? intval($_G['groupid']) : 0;
	}

	public static function username() {
		global $_G;
		return isset($_G['username']) ? (string)$_G['username'] : '';
	}

	public static function is_logged_in() {
		return self::uid() > 0;
	}

	public static function is_allowed_group() {
		$groups = zzza_config::allowed_groups();
		return empty($groups) ? false : in_array(self::groupid(), $groups);
	}

	public static function is_no_task_group() {
		$groups = zzza_config::no_task_groups();
		return !empty($groups) && in_array(self::groupid(), $groups);
	}

	public static function check_formhash() {
		return isset($_POST['formhash']) && $_POST['formhash'] === FORMHASH;
	}

	public static function client_ip() {
		global $_G;
		return isset($_G['clientip']) ? (string)$_G['clientip'] : '';
	}

	public static function user_agent() {
		return isset($_SERVER['HTTP_USER_AGENT']) ? cutstr((string)$_SERVER['HTTP_USER_AGENT'], 250, '') : '';
	}
}
?>
