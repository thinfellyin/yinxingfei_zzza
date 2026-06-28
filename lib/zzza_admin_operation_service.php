<?php
if(!defined('IN_DISCUZ')) {
	exit('Access Denied');
}

class zzza_admin_operation_service {

	public static function log($action, $target_type, $target_id, $before = null, $after = null) {
		global $_G;
		$admin_uid = isset($_G['uid']) ? intval($_G['uid']) : 0;
		$admin_name = '';
		if(isset($_G['member']['username'])) {
			$admin_name = (string)$_G['member']['username'];
		} elseif(isset($_G['username'])) {
			$admin_name = (string)$_G['username'];
		}
		return C::t('#yinxingfei_zzza#yinxingfei_zzza_admin_log')->insert_log(array(
			'admin_uid' => $admin_uid,
			'admin_name' => $admin_name,
			'action' => (string)$action,
			'target_type' => (string)$target_type,
			'target_id' => (string)$target_id,
			'before_data' => self::pack_data($before),
			'after_data' => self::pack_data($after),
			'ip' => zzza_security::client_ip(),
			'created_at' => TIMESTAMP,
		));
	}

	public static function action_text($action) {
		$map = array(
			'reward_rule_save' => '保存奖励规则',
			'level_rule_save' => '保存等级规则',
			'user_stat_adjust' => '修正用户统计',
			'draw_compensate' => '失败记录补偿发放',
			'draw_void' => '成功记录作废冲回',
			'draw_void_refund' => '成功记录作废冲回',
		);
		return isset($map[$action]) ? $map[$action] : $action;
	}

	private static function pack_data($data) {
		if($data === null) {
			return '';
		}
		if(is_scalar($data)) {
			return (string)$data;
		}
		return serialize($data);
	}
}
?>
