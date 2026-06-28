<?php
if(!defined('IN_DISCUZ')) {
	exit('Access Denied');
}

class zzza_mobile_controller {

	public function handle() {
		global $_G;

		$zzza_version = ZZZA_VERSION;
		$zzza_uid = isset($_G['uid']) ? intval($_G['uid']) : 0;
		$zzza_username = isset($_G['username']) ? $_G['username'] : '';
		$zzza_today = zzza_date::today_int();
		$zzza_formhash = FORMHASH;
		$zzza_draw_url = 'plugin.php?id=yinxingfei_zzza:yinxingfei_zzza_post';
		$zzza_credit_name = zzza_config::credit_name();
		$zzza_today_draw = $zzza_uid ? zzza_draw_service::today_draw($zzza_uid) : false;
		$zzza_slot_digits = array('0', '0', '0');
		if($zzza_today_draw && intval($zzza_today_draw['status']) == table_yinxingfei_zzza_draw::STATUS_SUCCESS) {
			$zzza_slot_text = substr('000'.intval($zzza_today_draw['award_points']), -3);
			$zzza_slot_digits = array(substr($zzza_slot_text, 0, 1), substr($zzza_slot_text, 1, 1), substr($zzza_slot_text, 2, 1));
		}
		$zzza_task = $zzza_uid ? zzza_task_service::today_status($zzza_uid) : array('required' => 0, 'finished' => 0, 'remaining' => 0, 'completed' => false, 'type' => 0);
		$zzza_stat = $zzza_uid ? C::t('#yinxingfei_zzza#yinxingfei_zzza_user_stat')->create_if_missing($zzza_uid, $zzza_username) : false;
		$zzza_check = $zzza_uid ? zzza_draw_service::can_draw_today($zzza_uid) : array('ok' => false, 'code' => 'not_login', 'message' => '请先登录后再参与每日摇摇乐。');
		$zzza_can_draw = !empty($zzza_check['ok']);
		$zzza_status_message = isset($zzza_check['message']) ? $zzza_check['message'] : '';
		$zzza_my_ranks = $zzza_uid ? zzza_leaderboard_service::my_ranks($zzza_uid) : array('today' => 0, 'total' => 0, 'streak' => 0, 'fengyun' => 0, 'fyb' => 0);
		$zzza_recent_draws = $zzza_uid ? zzza_history_service::recent_draws($zzza_uid, 5) : array();
		$zzza_level_score = $zzza_stat ? zzza_level_service::level_score($zzza_stat['total_points'], $zzza_stat['draw_count']) : 0;
		$zzza_level = $zzza_stat ? zzza_level_service::match_by_stat($zzza_stat) : false;

		include template('yinxingfei_zzza:mobile');
	}
}
?>
