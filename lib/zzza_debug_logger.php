<?php
if(!defined('IN_DISCUZ')) {
	exit('Access Denied');
}

class zzza_debug_logger {

	public static function enabled() {
		return intval(zzza_config::get('zzza_debug_log', 0)) === 1;
	}

	public static function log_path() {
		if(defined('DISCUZ_ROOT')) {
			return DISCUZ_ROOT.'./data/log/yinxingfei_zzza.log';
		}
		return dirname(dirname(__FILE__)).'/yinxingfei_zzza.log';
	}

	public static function log($event, $context = array()) {
		if(!self::enabled()) {
			return false;
		}
		$event = self::clean_scalar($event);
		if($event === '') {
			$event = 'unknown';
		}
		$path = self::log_path();
		$dir = dirname($path);
		if(!is_dir($dir)) {
			@mkdir($dir, 0777, true);
		}
		if(!is_dir($dir) || !is_writable($dir)) {
			return false;
		}

		global $_G;
		$uid = isset($_G['uid']) ? intval($_G['uid']) : 0;
		$username = isset($_G['username']) ? (string)$_G['username'] : '';
		$ip = method_exists('zzza_security', 'client_ip') ? zzza_security::client_ip() : '';
		$payload = self::encode_context($context);
		$time = function_exists('dgmdate') ? dgmdate(TIMESTAMP, 'Y-m-d H:i:s') : date('Y-m-d H:i:s');
		$line = '['.$time.'] uid='.$uid.' username='.self::clean_scalar($username).' ip='.self::clean_scalar($ip).' event='.$event.' data='.$payload."\n";
		return @file_put_contents($path, $line, FILE_APPEND | LOCK_EX) !== false;
	}

	public static function is_log_writable() {
		$path = self::log_path();
		$dir = dirname($path);
		if(is_file($path)) {
			return is_writable($path);
		}
		return is_dir($dir) && is_writable($dir);
	}

	private static function encode_context($context) {
		$context = self::normalize($context, 0);
		if(function_exists('json_encode')) {
			$json = json_encode($context);
			if($json !== false) {
				return cutstr($json, 4000, '...');
			}
		}
		return cutstr(str_replace(array("\r", "\n"), ' ', var_export($context, true)), 4000, '...');
	}

	private static function normalize($value, $depth) {
		if($depth > 3) {
			return '...';
		}
		if(is_array($value)) {
			$out = array();
			$count = 0;
			foreach($value as $key => $item) {
				$count++;
				if($count > 30) {
					$out['__truncated__'] = true;
					break;
				}
				$out[self::clean_scalar($key)] = self::normalize($item, $depth + 1);
			}
			return $out;
		}
		if(is_object($value)) {
			return self::normalize(get_object_vars($value), $depth + 1);
		}
		return self::clean_scalar($value);
	}

	private static function clean_scalar($value) {
		if(is_bool($value)) {
			return $value ? '1' : '0';
		}
		if(is_null($value)) {
			return '';
		}
		if(is_scalar($value)) {
			$value = (string)$value;
		} else {
			$value = '[non-scalar]';
		}
		$value = str_replace(array("\r", "\n", "\t"), ' ', $value);
		return cutstr($value, 500, '...');
	}
}
?>
