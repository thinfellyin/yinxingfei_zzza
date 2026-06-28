<?php
if(!defined('IN_DISCUZ')) {
	exit('Access Denied');
}

class zzza_config {

	public static function all() {
		global $_G;
		return isset($_G['cache']['plugin']['yinxingfei_zzza']) && is_array($_G['cache']['plugin']['yinxingfei_zzza'])
			? $_G['cache']['plugin']['yinxingfei_zzza']
			: array();
	}

	public static function has($key) {
		$config = self::all();
		return array_key_exists($key, $config);
	}

	public static function get($key, $default = '') {
		$config = self::all();
		return array_key_exists($key, $config) ? $config[$key] : $default;
	}

	public static function get_int($key, $default = 0) {
		return intval(self::get($key, $default));
	}

	public static function get_array($key) {
		$value = self::get($key, array());
		if(is_array($value)) {
			return array_values(array_filter($value, 'strlen'));
		}
		if(is_string($value) && $value !== '') {
			if(function_exists('dunserialize')) {
				$decoded = dunserialize($value);
			} else {
				$decoded = @unserialize($value);
			}
			if(is_array($decoded)) {
				return array_values(array_filter($decoded, 'strlen'));
			}
		}
		return array();
	}


	public static function reward_mode() {
		$mode = self::get_int('zzza_yjfwsz', 1);
		return $mode == 2 ? 2 : 1;
	}

	public static function credit_type() {
		return max(0, intval(self::get('zzza_jifen', 2)));
	}

	public static function credit_name() {
		global $_G;
		$credit_type = self::credit_type();
		return isset($_G['setting']['extcredits'][$credit_type]['title']) ? $_G['setting']['extcredits'][$credit_type]['title'] : '';
	}


	public static function debug_enabled() {
		return intval(self::get('zzza_debug_log', 0)) === 1;
	}

	public static function hall_url() {
		$url = trim((string)self::get('zzza_link', ''));
		return $url !== '' ? $url : 'plugin.php?id=yinxingfei_zzza:yinxingfei_zzza_hall';
	}

	public static function mobile_hall_url() {
		$url = trim((string)self::get('zzza_link', ''));
		return $url !== '' ? $url : 'plugin.php?id=yinxingfei_zzza:mobile_hall';
	}

	public static function allowed_groups() {
		if(!self::has('zzza_group')) {
			return array(1,2,3,4,5,6,7,8,9,10,11,12,13,14,15,16,17,18,19,20);
		}
		return array_map('intval', self::get_array('zzza_group'));
	}

	public static function no_task_groups() {
		return array_map('intval', self::get_array('zzza_norw'));
	}

	public static function task_forums() {
		return array_map('intval', self::get_array('zzza_bankuai'));
	}
}
?>
