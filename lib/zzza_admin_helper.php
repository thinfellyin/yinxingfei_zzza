<?php
if(!defined('IN_DISCUZ')) {
	exit('Access Denied');
}

class zzza_admin_helper {

	public static function request($key, $default = '') {
		if(isset($_POST[$key])) {
			return $_POST[$key];
		}
		if(isset($_GET[$key])) {
			return $_GET[$key];
		}
		return $default;
	}

	public static function request_array($key) {
		$value = self::request($key, array());
		return is_array($value) ? $value : array();
	}

	public static function checked($value) {
		return $value ? ' checked="checked"' : '';
	}

	public static function status_text($status) {
		$status = intval($status);
		if($status === table_yinxingfei_zzza_draw::STATUS_SUCCESS) {
			return '<span style="color:#090">成功</span>';
		}
		if($status === table_yinxingfei_zzza_draw::STATUS_PROCESSING) {
			return '<span style="color:#f60">处理中</span>';
		}
		if($status === table_yinxingfei_zzza_draw::STATUS_FAILED) {
			return '<span style="color:#c00">失败</span>';
		}
		if($status === table_yinxingfei_zzza_draw::STATUS_VOID) {
			return '<span style="color:#999">作废</span>';
		}
		if($status === table_yinxingfei_zzza_draw::STATUS_COMPENSATING) {
			return '<span style="color:#06c">补偿处理中</span>';
		}
		if($status === table_yinxingfei_zzza_draw::STATUS_VOIDING) {
			return '<span style="color:#06c">作废处理中</span>';
		}
		return '<span style="color:#999">未知</span>';
	}

	public static function date_text($date) {
		$date = intval($date);
		if(!$date) {
			return '-';
		}
		$text = sprintf('%08d', $date);
		return substr($text, 0, 4).'-'.substr($text, 4, 2).'-'.substr($text, 6, 2);
	}

	public static function time_text($timestamp) {
		$timestamp = intval($timestamp);
		return $timestamp ? dgmdate($timestamp, 'Y-m-d H:i') : '-';
	}

	public static function admin_action($pmod, $extra = '') {
		$url = 'plugins&operation=config&identifier=yinxingfei_zzza&pmod='.$pmod;
		return $extra ? $url.'&'.$extra : $url;
	}

	public static function admin_url($pmod, $extra = '') {
		$url = 'action='.self::admin_action($pmod);
		return $extra ? $url.'&'.$extra : $url;
	}
}
?>
