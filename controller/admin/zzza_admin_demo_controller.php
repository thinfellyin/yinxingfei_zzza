<?php
if(!defined('IN_DISCUZ') || !defined('IN_ADMINCP')) {
	exit('Access Denied');
}

/**
 * 每日摇摇乐演示数据工具
 *
 * 说明：
 * - 仅写入 yinxingfei_zzza_draw / yinxingfei_zzza_user_stat 插件表。
 * - 不创建 Discuz 用户账号。
 * - 不调用 updatemembercount，不发放真实积分。
 * - 用于 UI 验收、视觉调试、排行榜效果检查。
 */
class zzza_admin_demo_controller {

	const DEMO_UID_START = 880001;
	const DEMO_UID_END = 880040;
	const DEMO_MARK = 'ZZZA_DEMO_DATA';

	public function handle() {
		if(submitcheck('seedsubmit')) {
			$this->seed();
			return;
		}
		if(submitcheck('clearsubmit')) {
			$this->clear();
			return;
		}
		$this->show();
	}

	private function show() {
		$demo_count = intval(DB::result_first('SELECT COUNT(*) FROM %t WHERE user_agent=%s', array(
			'yinxingfei_zzza_draw',
			self::DEMO_MARK,
		)));
		$demo_user_count = intval(DB::result_first('SELECT COUNT(DISTINCT uid) FROM %t WHERE user_agent=%s', array(
			'yinxingfei_zzza_draw',
			self::DEMO_MARK,
		)));

		showtableheader('每日摇摇乐 - 演示数据工具');
		showtablerow('', array('width="180"', ''), array('当前版本', dhtmlspecialchars(ZZZA_VERSION)));
		showtablerow('', array(), array('演示数据标记', self::DEMO_MARK));
		showtablerow('', array(), array('当前演示记录', $demo_count.' 条 / '.$demo_user_count.' 个演示用户'));
		showtablefooter();

		showtips('此工具用于查看 PC 页面 UI 效果。它只写插件表，不创建 Discuz 用户、不发放真实积分、不修改 common_member_count。正式上线前请点击“清理演示数据”。');

		showformheader(zzza_admin_helper::admin_action('admin_demo'));
		showtableheader('生成演示数据');
		showsetting('生成天数', 'demo_days', 28, 'text', '', 0, '建议 28 或 31。会生成近 N 天抽奖流水，用于填充风云榜、排行榜、最近记录和本月日历。');
		showsetting('演示用户数', 'demo_users', 18, 'text', '', 0, '建议 12~24。虚拟 UID 使用 880001 起的区间，不创建真实会员。');
		showsetting('包含当前管理员战绩', 'include_me', 0, 'radio', '', 0, '开启后会给当前管理员 UID 追加演示抽奖流水，便于查看“我的战绩/我的排名”。不发放真实积分。');
		showsubmit('seedsubmit', '生成/刷新演示数据');
		showtablefooter();
		showformfooter();

		showformheader(zzza_admin_helper::admin_action('admin_demo'));
		showtableheader('清理演示数据');
		showtablerow('', array(), array('清理范围', '删除 user_agent='.self::DEMO_MARK.' 的抽奖流水，并按剩余真实流水重建相关用户统计。演示虚拟用户若无真实流水，会清理其 user_stat。'));
		showsubmit('clearsubmit', '清理演示数据');
		showtablefooter();
		showformfooter();

		showtableheader('建议查看位置');
		showtablerow('', array('width="180"', ''), array('PC 大厅', '<a href="plugin.php?id=yinxingfei_zzza:yinxingfei_zzza_hall" target="_blank">打开每日摇摇乐大厅</a>'));
		showtablerow('', array(), array('抽奖记录', '<a href="'.ADMINSCRIPT.'?'.zzza_admin_helper::admin_url('extend').'" target="_blank">查看后台抽奖记录</a>'));
		showtablefooter();
	}

	private function seed() {
		global $_G;

		$days = max(7, min(31, intval(zzza_admin_helper::request('demo_days', 28))));
		$user_count = max(8, min(30, intval(zzza_admin_helper::request('demo_users', 18))));
		$include_me = intval(zzza_admin_helper::request('include_me', 0)) ? 1 : 0;

		$this->clear_demo_rows(false);

		$users = array_slice($this->demo_users(), 0, $user_count);
		if($include_me && !empty($_G['uid'])) {
			array_unshift($users, array(
				'uid' => intval($_G['uid']),
				'username' => $_G['username'] ? $_G['username'] : '当前管理员',
				'base' => 31,
				'pace' => 1,
				'skip' => 0,
			));
		}

		$credit_type = zzza_config::credit_type();
		$credit_name = zzza_config::credit_name();
		$draw_table = C::t('#yinxingfei_zzza#yinxingfei_zzza_draw');
		$affected_uids = array();
		$inserted = 0;

		foreach($users as $index => $user) {
			$uid = intval($user['uid']);
			$username = (string)$user['username'];
			$pace = max(1, intval($user['pace']));
			$skip = max(0, intval($user['skip']));
			$base = intval($user['base']);
			for($i = $days - 1; $i >= 0; $i--) {
				if($skip > 0 && (($i + $index) % $skip) === 0) {
					continue;
				}
				if($pace > 1 && (($i + $index) % $pace) !== 0) {
					continue;
				}
				$draw_date = $this->date_int_days_ago($i);
				if($draw_table->fetch_by_uid_date($uid, $draw_date)) {
					continue;
				}
				$award = $this->award_points($base, $uid, $i, $index);
				$timestamp = TIMESTAMP - ($i * 86400) + (($index + 1) * 173);
				$draw_table->insert_draw(array(
					'uid' => $uid,
					'username' => $username,
					'draw_date' => $draw_date,
					'award_points' => $award,
					'credit_type' => $credit_type,
					'credit_name' => $credit_name,
					'status' => table_yinxingfei_zzza_draw::STATUS_SUCCESS,
					'credit_issued' => 1,
					'task_type' => 0,
					'task_required' => 1,
					'task_finished' => 1,
					'rule_id' => 0,
					'error_message' => '演示数据：未发放真实 Discuz 积分。',
					'ip' => '127.0.0.1',
					'user_agent' => self::DEMO_MARK,
					'created_at' => $timestamp,
					'updated_at' => $timestamp,
				));
				$inserted++;
				$affected_uids[$uid] = $username;
			}
		}

		foreach($affected_uids as $uid => $username) {
			zzza_draw_service::rebuild_user_stat($uid, $username);
		}
		zzza_admin_operation_service::log('demo_seed', 'demo', 'seed', array(), array(
			'days' => $days,
			'user_count' => $user_count,
			'include_me' => $include_me,
			'inserted' => $inserted,
		));
		cpmsg('演示数据已生成：'.$inserted.' 条抽奖流水。请清理模板缓存后打开 PC 大厅查看效果。', zzza_admin_helper::admin_url('admin_demo'), 'succeed');
	}

	private function clear() {
		$result = $this->clear_demo_rows(true);
		cpmsg('演示数据已清理：删除 '.$result['deleted_draws'].' 条抽奖流水，处理 '.$result['affected_users'].' 个用户统计。', zzza_admin_helper::admin_url('admin_demo'), 'succeed');
	}

	private function clear_demo_rows($write_log = true) {
		$rows = DB::fetch_all('SELECT DISTINCT uid, username FROM %t WHERE user_agent=%s', array(
			'yinxingfei_zzza_draw',
			self::DEMO_MARK,
		));
		$affected = array();
		foreach((array)$rows as $row) {
			$affected[intval($row['uid'])] = (string)$row['username'];
		}
		$deleted = DB::delete('yinxingfei_zzza_draw', "user_agent='".daddslashes(self::DEMO_MARK)."'");
		foreach($affected as $uid => $username) {
			$success_count = intval(DB::result_first('SELECT COUNT(*) FROM %t WHERE uid=%d AND status=%d', array(
				'yinxingfei_zzza_draw',
				$uid,
				table_yinxingfei_zzza_draw::STATUS_SUCCESS,
			)));
			if($success_count > 0) {
				zzza_draw_service::rebuild_user_stat($uid, $username);
			} else {
				DB::delete('yinxingfei_zzza_user_stat', 'uid='.intval($uid));
			}
		}
		if($write_log) {
			zzza_admin_operation_service::log('demo_clear', 'demo', 'clear', array(), array(
				'deleted_draws' => intval($deleted),
				'affected_users' => count($affected),
			));
		}
		return array('deleted_draws' => intval($deleted), 'affected_users' => count($affected));
	}

	private function demo_users() {
		return array(
			array('uid' => 880001, 'username' => '风云榜一号', 'base' => 34, 'pace' => 1, 'skip' => 0),
			array('uid' => 880002, 'username' => '连续摇王', 'base' => 31, 'pace' => 1, 'skip' => 9),
			array('uid' => 880003, 'username' => '金钱猎手', 'base' => 29, 'pace' => 1, 'skip' => 7),
			array('uid' => 880004, 'username' => '每日打卡', 'base' => 24, 'pace' => 1, 'skip' => 6),
			array('uid' => 880005, 'username' => '论坛锦鲤', 'base' => 30, 'pace' => 2, 'skip' => 0),
			array('uid' => 880006, 'username' => '好运常在', 'base' => 22, 'pace' => 1, 'skip' => 5),
			array('uid' => 880007, 'username' => '摇奖达人', 'base' => 20, 'pace' => 2, 'skip' => 0),
			array('uid' => 880008, 'username' => '积分小能手', 'base' => 19, 'pace' => 1, 'skip' => 4),
			array('uid' => 880009, 'username' => '幸运星河', 'base' => 23, 'pace' => 3, 'skip' => 0),
			array('uid' => 880010, 'username' => '清风一摇', 'base' => 18, 'pace' => 2, 'skip' => 6),
			array('uid' => 880011, 'username' => '蓝色金币', 'base' => 21, 'pace' => 3, 'skip' => 0),
			array('uid' => 880012, 'username' => '榜上有名', 'base' => 17, 'pace' => 1, 'skip' => 3),
			array('uid' => 880013, 'username' => '快乐摇摇', 'base' => 16, 'pace' => 2, 'skip' => 5),
			array('uid' => 880014, 'username' => '今日欧皇', 'base' => 28, 'pace' => 4, 'skip' => 0),
			array('uid' => 880015, 'username' => '论坛老友', 'base' => 14, 'pace' => 1, 'skip' => 4),
			array('uid' => 880016, 'username' => '签到冠军', 'base' => 15, 'pace' => 2, 'skip' => 0),
			array('uid' => 880017, 'username' => '人品爆发', 'base' => 27, 'pace' => 5, 'skip' => 0),
			array('uid' => 880018, 'username' => '积分收藏家', 'base' => 13, 'pace' => 1, 'skip' => 5),
			array('uid' => 880019, 'username' => '幸运蓝鲸', 'base' => 18, 'pace' => 3, 'skip' => 4),
			array('uid' => 880020, 'username' => '金币守护者', 'base' => 12, 'pace' => 2, 'skip' => 7),
			array('uid' => 880021, 'username' => '晨光摇客', 'base' => 16, 'pace' => 3, 'skip' => 5),
			array('uid' => 880022, 'username' => '夜航星', 'base' => 20, 'pace' => 4, 'skip' => 0),
			array('uid' => 880023, 'username' => '排名追击者', 'base' => 15, 'pace' => 2, 'skip' => 3),
			array('uid' => 880024, 'username' => '好运加倍', 'base' => 26, 'pace' => 5, 'skip' => 0),
		);
	}

	private function award_points($base, $uid, $days_ago, $index) {
		$bonus = (($uid + $days_ago * 7 + $index * 11) % 9);
		if($days_ago % 11 === 0) {
			$bonus += 6;
		}
		return max(8, intval($base) + intval($bonus));
	}

	private function date_int_days_ago($days_ago) {
		return intval(dgmdate(TIMESTAMP - intval($days_ago) * 86400, 'Ymd'));
	}
}
?>
