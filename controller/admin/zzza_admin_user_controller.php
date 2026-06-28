<?php
if(!defined('IN_DISCUZ') || !defined('IN_ADMINCP')) {
	exit('Access Denied');
}

class zzza_admin_user_controller {

	public function handle() {
		if(submitcheck('zzzasubmit')) {
			$this->save();
			return;
		}
		$this->show();
	}

	private function show() {
		$username = trim((string)zzza_admin_helper::request('username', ''));
		$this->show_search($username);
		if($username !== '') {
			$this->show_user($username);
		}
	}

	private function show_search($username) {
		showformheader(zzza_admin_helper::admin_action('yinxingfei_zzza_user'));
		showtableheader('每日摇摇乐 - 用户数据查询');
		showsetting('用户名', 'username', dhtmlspecialchars($username), 'text');
		showsubmit('searchsubmit', '搜索');
		showtablefooter();
		showformfooter();
	}

	private function show_user($username) {
		$member = DB::fetch_first('SELECT uid, username FROM %t WHERE username=%s', array('common_member', $username));
		if(empty($member)) {
			cpmsg('用户不存在：'.$username, '', 'error');
		}
		$uid = intval($member['uid']);
		$stat = C::t('#yinxingfei_zzza#yinxingfei_zzza_user_stat')->create_if_missing($uid, $member['username']);
		$recent = C::t('#yinxingfei_zzza#yinxingfei_zzza_draw')->fetch_all_success_by_uid($uid, 0, 10);
		$level = zzza_level_service::match_by_draw_count(isset($stat['draw_count']) ? intval($stat['draw_count']) : 0);

		showformheader(zzza_admin_helper::admin_action('yinxingfei_zzza_user'));
		showtableheader('每日摇摇乐 - 用户统计修正');
		echo '<input type="hidden" name="uid" value="'.$uid.'">';
		echo '<input type="hidden" name="username" value="'.dhtmlspecialchars($member['username']).'">';
		showsetting('UID', '', $uid, '');
		showsetting('用户名', '', dhtmlspecialchars($member['username']), '');
		showsetting('当前等级', '', $level ? dhtmlspecialchars($level['level_name']) : '-', '');
		showsetting('累计积分', 'total_points', intval($stat['total_points']), 'number');
		showsetting('累计摇奖次数', 'draw_count', intval($stat['draw_count']), 'number');
		showsetting('当前连续天数', 'streak_days', intval($stat['streak_days']), 'number');
		showsetting('最高连续天数', 'max_streak_days', intval($stat['max_streak_days']), 'number');
		showsetting('最后摇奖日期', 'last_draw_date', intval($stat['last_draw_date']), 'number');
		showsetting('最后摇奖时间戳', 'last_draw_at', intval($stat['last_draw_at']), 'number');
		showtips('保存时会同步调整 Discuz 积分：新累计积分 - 旧累计积分 = 本次积分变动。若只想修正展示统计，请保持累计积分不变。');
		showsubmit('zzzasubmit', '保存并同步积分');
		showtablefooter();
		showformfooter();

		showtableheader('最近 10 条成功摇奖记录');
		showsubtitle(array('日期', '奖励积分', '积分类型', '任务完成', '发放时间'));
		if(empty($recent)) {
			showtablerow('', array(), array('暂无记录', '', '', '', ''));
		} else {
			foreach($recent as $row) {
				showtablerow('', array(), array(
					zzza_admin_helper::date_text($row['draw_date']),
					intval($row['award_points']),
					dhtmlspecialchars($row['credit_name']).' #'.intval($row['credit_type']),
					intval($row['task_finished']).' / '.intval($row['task_required']),
					zzza_admin_helper::time_text($row['updated_at']),
				));
			}
		}
		showtablefooter();
	}

	private function save() {
		$uid = intval(zzza_admin_helper::request('uid', 0));
		$username = trim((string)zzza_admin_helper::request('username', ''));
		if(!$uid || $username === '') {
			cpmsg('用户参数不完整。', '', 'error');
		}
		$old = C::t('#yinxingfei_zzza#yinxingfei_zzza_user_stat')->create_if_missing($uid, $username);
		$new_total = max(0, intval(zzza_admin_helper::request('total_points', 0)));
		$diff = $new_total - intval($old['total_points']);
		$data = array(
			'username' => $username,
			'total_points' => $new_total,
			'draw_count' => max(0, intval(zzza_admin_helper::request('draw_count', 0))),
			'streak_days' => max(0, intval(zzza_admin_helper::request('streak_days', 0))),
			'max_streak_days' => max(0, intval(zzza_admin_helper::request('max_streak_days', 0))),
			'last_draw_date' => max(0, intval(zzza_admin_helper::request('last_draw_date', 0))),
			'last_draw_at' => max(0, intval(zzza_admin_helper::request('last_draw_at', 0))),
		);

		$credit_type = zzza_config::credit_type();
		if($diff != 0) {
			zzza_debug_logger::log('admin.user_stat_adjust.credit_start', array('uid' => $uid, 'old_total' => intval($old['total_points']), 'new_total' => $new_total, 'diff' => $diff, 'credit_type' => $credit_type));
			if($credit_type <= 0 || zzza_draw_service::credit_field($credit_type) === '') {
				cpmsg('插件奖励积分类型配置无效，不能同步修正 Discuz 用户积分。请先在插件基础设置中配置有效积分类型。', '', 'error');
			}
			$credit_ok = zzza_draw_service::update_discuz_credit($uid, $credit_type, $diff, zzza_draw_service::CREDIT_OP_ADMIN_ADJUST, $uid, '每日摇摇乐后台修正', '后台修正累计积分');
			if($credit_ok === false) {
				zzza_debug_logger::log('admin.user_stat_adjust.credit_failed', array('uid' => $uid, 'diff' => $diff, 'credit_type' => $credit_type));
				cpmsg('Discuz 积分同步失败，插件统计未保存。请检查积分类型、用户积分下限和数据库日志。', '', 'error');
			}
			zzza_debug_logger::log('admin.user_stat_adjust.credit_success', array('uid' => $uid, 'diff' => $diff, 'credit_type' => $credit_type));
		}

		C::t('#yinxingfei_zzza#yinxingfei_zzza_user_stat')->update_admin_stat($uid, $data);
		$after = C::t('#yinxingfei_zzza#yinxingfei_zzza_user_stat')->fetch_by_uid($uid);
		zzza_admin_operation_service::log('user_stat_adjust', 'user_stat', $uid, $old, $after);
		zzza_debug_logger::log('admin.user_stat_adjust.saved', array('uid' => $uid, 'old' => $old, 'after' => $after));
		cpmsg('用户数据保存成功。', zzza_admin_helper::admin_url('yinxingfei_zzza_user', 'username='.rawurlencode($username)), 'succeed');
	}
}
?>
