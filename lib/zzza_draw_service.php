<?php
if(!defined('IN_DISCUZ')) {
	exit('Access Denied');
}

class zzza_draw_service {

	const CREDIT_OP_DRAW = 'ZZD';
	const CREDIT_OP_COMPENSATE = 'ZZC';
	const CREDIT_OP_VOID = 'ZZV';
	const CREDIT_OP_ADMIN_ADJUST = 'ZZA';

	public static function processing_timeout_seconds() {
		return 600;
	}

	public static function today_draw($uid = 0) {
		$uid = $uid ? intval($uid) : zzza_security::uid();
		return $uid ? C::t('#yinxingfei_zzza#yinxingfei_zzza_draw')->fetch_by_uid_date($uid, zzza_date::today_int()) : false;
	}

	public static function has_drawn_today($uid = 0) {
		$draw = self::today_draw($uid);
		return !empty($draw) && intval($draw['status']) == table_yinxingfei_zzza_draw::STATUS_SUCCESS;
	}

	public static function can_draw_today($uid = 0) {
		$uid = $uid ? intval($uid) : zzza_security::uid();
		if(!$uid) {
			return self::result(false, 'not_login', '请先登录后再参与每日摇摇乐。');
		}
		if(!zzza_security::is_allowed_group()) {
			return self::result(false, 'group_denied', '当前用户组暂不能参与每日摇摇乐。');
		}

		$today_draw = self::today_draw($uid);
		if(!empty($today_draw)) {
			if(intval($today_draw['status']) == table_yinxingfei_zzza_draw::STATUS_SUCCESS) {
				return self::result(false, 'already_drawn', '今天已经摇过了，明天再来。', array('draw' => $today_draw));
			}
			if(intval($today_draw['status']) == table_yinxingfei_zzza_draw::STATUS_PROCESSING) {
				if(self::is_processing_stale($today_draw)) {
					C::t('#yinxingfei_zzza#yinxingfei_zzza_draw')->mark_processing_timeout($today_draw['id'], self::processing_timeout_seconds(), TIMESTAMP);
					$today_draw = self::today_draw($uid);
					return self::result(false, 'draw_timeout_failed', '上一次摇奖处理超时，已自动转为失败记录。请联系管理员在后台抽奖记录中核对并补偿。', array('draw' => $today_draw));
				}
				return self::result(false, 'draw_processing', '今日摇奖正在处理中，请勿重复提交。', array('draw' => $today_draw));
			}
			return self::result(false, 'draw_locked', '今日已有摇奖记录，不能重复参与。', array('draw' => $today_draw));
		}

		$task = zzza_task_service::today_status($uid);
		if(empty($task['completed'])) {
			return self::result(false, 'task_unfinished', '今日任务尚未完成，请完成后再摇奖。', array('task' => $task));
		}

		$credit_type = zzza_config::credit_type();
		if($credit_type <= 0) {
			return self::result(false, 'credit_type_invalid', '插件尚未正确配置奖励积分类型。', array('task' => $task));
		}

		return self::result(true, 'can_draw', '可以摇奖。', array('task' => $task));
	}

	public static function draw_today() {
		global $_G;

		$uid = zzza_security::uid();
		$username = zzza_security::username();
		zzza_debug_logger::log('draw.request.start', array('uid' => $uid, 'username' => $username));
		$check = self::can_draw_today($uid);
		if(empty($check['ok'])) {
			zzza_debug_logger::log('draw.request.rejected', array('uid' => $uid, 'code' => isset($check['code']) ? $check['code'] : '', 'message' => isset($check['message']) ? $check['message'] : ''));
			return $check;
		}

		$task = isset($check['task']) ? $check['task'] : zzza_task_service::today_status($uid);
		$award = zzza_reward_service::generate_award();
		$credit_type = zzza_config::credit_type();
		$credit_name = zzza_config::credit_name();
		$today = zzza_date::today_int();
		$now = TIMESTAMP;
		zzza_debug_logger::log('draw.award.generated', array('uid' => $uid, 'points' => intval($award['points']), 'rule_id' => intval($award['rule_id']), 'credit_type' => $credit_type, 'task' => $task));

		$draw_id = C::t('#yinxingfei_zzza#yinxingfei_zzza_draw')->insert_draw(array(
			'uid' => $uid,
			'username' => $username,
			'draw_date' => $today,
			'award_points' => intval($award['points']),
			'credit_type' => $credit_type,
			'credit_name' => $credit_name,
			'status' => table_yinxingfei_zzza_draw::STATUS_PROCESSING,
			'credit_issued' => 0,
			'task_type' => intval($task['type']),
			'task_required' => intval($task['required']),
			'task_finished' => intval($task['finished']),
			'rule_id' => intval($award['rule_id']),
			'ip' => zzza_security::client_ip(),
			'user_agent' => zzza_security::user_agent(),
			'created_at' => $now,
			'updated_at' => $now,
		));

		if(!$draw_id) {
			$existing = self::today_draw($uid);
			zzza_debug_logger::log('draw.insert.duplicate_or_failed', array('uid' => $uid, 'today' => $today, 'existing' => $existing));
			return self::result(false, 'already_drawn', '今天已经摇过了，不能重复领取。', array('draw' => $existing));
		}
		zzza_debug_logger::log('draw.insert.success', array('uid' => $uid, 'draw_id' => intval($draw_id), 'points' => intval($award['points'])));

		$credit_ok = true;
		if(intval($award['points']) != 0) {
			$credit_ok = self::issue_credit($uid, $credit_type, intval($award['points']), intval($draw_id));
		}
		if($credit_ok === false) {
			C::t('#yinxingfei_zzza#yinxingfei_zzza_draw')->mark_failed($draw_id, 'Discuz 积分发放失败。', $now);
			zzza_debug_logger::log('draw.credit.failed', array('uid' => $uid, 'draw_id' => intval($draw_id), 'credit_type' => $credit_type, 'points' => intval($award['points'])));
			return self::result(false, 'credit_issue_failed', '积分发放失败，请联系管理员。');
		}

		C::t('#yinxingfei_zzza#yinxingfei_zzza_draw')->mark_success($draw_id, $now);
		self::update_user_stat_after_draw($uid, $username, intval($award['points']), $today, $now);
		zzza_debug_logger::log('draw.success', array('uid' => $uid, 'draw_id' => intval($draw_id), 'points' => intval($award['points']), 'credit_type' => $credit_type));

		$draw = C::t('#yinxingfei_zzza#yinxingfei_zzza_draw')->fetch_by_uid_date($uid, $today);
		$stat = C::t('#yinxingfei_zzza#yinxingfei_zzza_user_stat')->fetch_by_uid($uid);

		return self::result(true, 'draw_success', '摇奖成功。', array(
			'draw' => $draw,
			'stat' => $stat,
			'award_points' => intval($award['points']),
			'credit_type' => $credit_type,
			'credit_name' => $credit_name,
		));
	}


	public static function admin_compensate_failed($draw_id) {
		$draw_id = intval($draw_id);
		$draw_table = C::t('#yinxingfei_zzza#yinxingfei_zzza_draw');
		$draw = $draw_table->fetch_by_id($draw_id);
		zzza_debug_logger::log('admin.compensate.start', array('draw_id' => $draw_id, 'draw' => $draw));
		if(empty($draw)) {
			return self::result(false, 'draw_not_found', '抽奖记录不存在。');
		}
		if(intval($draw['status']) != table_yinxingfei_zzza_draw::STATUS_FAILED || intval($draw['credit_issued']) != 0) {
			return self::result(false, 'draw_status_invalid', '只有未发放积分的失败记录可以补偿发放。', array('draw' => $draw));
		}
		$points = intval($draw['award_points']);
		$credit_type = intval($draw['credit_type']);
		if($points > 0 && $credit_type <= 0) {
			return self::result(false, 'credit_type_invalid', '该记录缺少有效积分类型，不能补偿。', array('draw' => $draw));
		}
		$locked = $draw_table->lock_failed_for_compensation($draw_id, TIMESTAMP);
		if(!$locked) {
			$current = $draw_table->fetch_by_id($draw_id);
			return self::result(false, 'draw_already_handled', '该失败记录状态已变化，可能已被其他管理员处理，请刷新后再查看。', array('draw' => $current));
		}
		if($points > 0) {
			$credit_ok = self::update_discuz_credit(intval($draw['uid']), $credit_type, $points, self::CREDIT_OP_COMPENSATE, $draw_id, '每日摇摇乐后台补偿', '后台补偿发放每日摇摇乐奖励');
			if($credit_ok === false) {
				$draw_table->mark_failed($draw_id, '后台补偿发放失败：Discuz 积分接口返回失败。', TIMESTAMP);
				return self::result(false, 'credit_issue_failed', '补偿发放失败：Discuz 积分接口返回失败。', array('draw' => $draw_table->fetch_by_id($draw_id)));
			}
		}
		$draw_table->mark_success($draw_id, TIMESTAMP);
		self::rebuild_user_stat(intval($draw['uid']), $draw['username']);
		$after = $draw_table->fetch_by_id($draw_id);
		zzza_debug_logger::log('admin.compensate.success', array('draw_id' => $draw_id, 'after' => $after));
		return self::result(true, 'compensate_success', '失败记录已补偿发放。', array('draw' => $after));
	}

	public static function admin_void_success($draw_id) {
		$draw_id = intval($draw_id);
		$draw_table = C::t('#yinxingfei_zzza#yinxingfei_zzza_draw');
		$draw = $draw_table->fetch_by_id($draw_id);
		zzza_debug_logger::log('admin.void.start', array('draw_id' => $draw_id, 'draw' => $draw));
		if(empty($draw)) {
			return self::result(false, 'draw_not_found', '抽奖记录不存在。');
		}
		if(intval($draw['status']) != table_yinxingfei_zzza_draw::STATUS_SUCCESS || intval($draw['credit_issued']) != 1) {
			return self::result(false, 'draw_status_invalid', '只有已成功发放积分的记录可以作废并冲回。', array('draw' => $draw));
		}
		$points = intval($draw['award_points']);
		$credit_type = intval($draw['credit_type']);
		if($points > 0 && $credit_type <= 0) {
			return self::result(false, 'credit_type_invalid', '该记录缺少有效积分类型，不能冲回。', array('draw' => $draw));
		}
		$locked = $draw_table->lock_success_for_void($draw_id, TIMESTAMP);
		if(!$locked) {
			$current = $draw_table->fetch_by_id($draw_id);
			return self::result(false, 'draw_already_handled', '该成功记录状态已变化，可能已被其他管理员处理，请刷新后再查看。', array('draw' => $current));
		}
		if($points > 0) {
			$credit_ok = self::update_discuz_credit(intval($draw['uid']), $credit_type, 0 - $points, self::CREDIT_OP_VOID, $draw_id, '每日摇摇乐后台作废', '后台作废并冲回每日摇摇乐奖励');
			if($credit_ok === false) {
				$draw_table->restore_success_after_void_failed($draw_id, '后台作废冲回失败：Discuz 积分接口返回失败。', TIMESTAMP);
				return self::result(false, 'credit_refund_failed', '作废失败：Discuz 积分冲回接口返回失败，记录已恢复为成功状态。', array('draw' => $draw_table->fetch_by_id($draw_id)));
			}
		}
		$draw_table->mark_void($draw_id, '后台作废并冲回积分。', TIMESTAMP);
		self::rebuild_user_stat(intval($draw['uid']), $draw['username']);
		$after = $draw_table->fetch_by_id($draw_id);
		zzza_debug_logger::log('admin.void.success', array('draw_id' => $draw_id, 'after' => $after));
		return self::result(true, 'void_success', '成功记录已作废并冲回积分。', array('draw' => $after));
	}

	public static function rebuild_user_stat($uid, $username = '') {
		$uid = intval($uid);
		if(!$uid) {
			return false;
		}
		$rows = C::t('#yinxingfei_zzza#yinxingfei_zzza_draw')->fetch_success_by_uid_asc($uid);
		$total_points = 0;
		$draw_count = 0;
		$streak_days = 0;
		$max_streak_days = 0;
		$last_draw_date = 0;
		$last_draw_at = 0;
		foreach((array)$rows as $row) {
			$draw_count++;
			$total_points += intval($row['award_points']);
			$draw_date = intval($row['draw_date']);
			if($last_draw_date && zzza_date::add_days_int($last_draw_date, 1) == $draw_date) {
				$streak_days++;
			} else {
				$streak_days = 1;
			}
			$max_streak_days = max($max_streak_days, $streak_days);
			$last_draw_date = $draw_date;
			$last_draw_at = intval($row['updated_at']);
			if($username === '' && !empty($row['username'])) {
				$username = $row['username'];
			}
		}
		if($username === '') {
			$member = DB::fetch_first('SELECT username FROM %t WHERE uid=%d', array('common_member', $uid));
			$username = $member ? $member['username'] : '';
		}
		return C::t('#yinxingfei_zzza#yinxingfei_zzza_user_stat')->replace_rebuilt_stat($uid, array(
			'username' => $username,
			'total_points' => $total_points,
			'draw_count' => $draw_count,
			'streak_days' => $draw_count ? $streak_days : 0,
			'max_streak_days' => $max_streak_days,
			'last_draw_date' => $last_draw_date,
			'last_draw_at' => $last_draw_at,
		));
	}

	private static function is_processing_stale($draw) {
		if(empty($draw) || intval($draw['status']) != table_yinxingfei_zzza_draw::STATUS_PROCESSING) {
			return false;
		}
		$created_at = isset($draw['created_at']) ? intval($draw['created_at']) : 0;
		return $created_at > 0 && $created_at <= TIMESTAMP - self::processing_timeout_seconds();
	}

	public static function credit_field($credit_type) {
		$credit_type = intval($credit_type);
		return $credit_type > 0 ? 'extcredits'.$credit_type : '';
	}

	public static function update_discuz_credit($uid, $credit_type, $points, $operation, $relatedid, $title, $memo) {
		$uid = intval($uid);
		$points = intval($points);
		$field = self::credit_field($credit_type);
		if(!$uid || $field === '' || $points == 0) {
			return false;
		}

		$before = self::fetch_member_credit_value($uid, $field);
		if($before === false) {
			zzza_debug_logger::log('credit.before.read_failed', array('uid' => $uid, 'field' => $field, 'points' => $points));
			return false;
		}

		$operation = self::normalize_credit_operation($operation);
		zzza_debug_logger::log('credit.update.start', array('uid' => $uid, 'field' => $field, 'points' => $points, 'before' => $before, 'operation' => $operation, 'relatedid' => intval($relatedid)));
		updatemembercount($uid, array($field => $points), true, $operation, intval($relatedid), '', $title, $memo);

		$after = self::fetch_member_credit_value($uid, $field);
		if($after === false) {
			zzza_debug_logger::log('credit.after.read_failed', array('uid' => $uid, 'field' => $field, 'points' => $points));
			return false;
		}

		$ok = intval($after) === intval($before) + $points;
		zzza_debug_logger::log($ok ? 'credit.update.success' : 'credit.update.mismatch', array('uid' => $uid, 'field' => $field, 'points' => $points, 'before' => $before, 'after' => $after, 'expected' => intval($before) + $points, 'operation' => $operation));
		return $ok;
	}

	public static function fetch_member_credit_value($uid, $field) {
		$uid = intval($uid);
		$field = (string)$field;
		if(!$uid || !preg_match('/^extcredits[1-8]$/', $field)) {
			return false;
		}
		$row = DB::fetch_first('SELECT `'.$field.'` AS credit_value FROM '.DB::table('common_member_count').' WHERE uid='.intval($uid));
		if(!is_array($row) || !array_key_exists('credit_value', $row)) {
			return false;
		}
		return intval($row['credit_value']);
	}

	private static function issue_credit($uid, $credit_type, $points, $draw_id) {
		return self::update_discuz_credit($uid, $credit_type, $points, self::CREDIT_OP_DRAW, $draw_id, '每日摇摇乐', '每日摇摇乐奖励');
	}

	private static function normalize_credit_operation($operation) {
		$operation = strtoupper(preg_replace('/[^A-Z0-9]/i', '', (string)$operation));
		if($operation === '') {
			return self::CREDIT_OP_DRAW;
		}
		return substr($operation, 0, 3);
	}

	private static function update_user_stat_after_draw($uid, $username, $award_points, $draw_date, $timestamp) {
		$stat_table = C::t('#yinxingfei_zzza#yinxingfei_zzza_user_stat');
		$stat = $stat_table->create_if_missing($uid, $username, $timestamp);
		$streak_days = zzza_date::next_streak_days(isset($stat['last_draw_date']) ? $stat['last_draw_date'] : 0, isset($stat['streak_days']) ? $stat['streak_days'] : 0, $draw_date);
		$max_streak_days = max($streak_days, isset($stat['max_streak_days']) ? intval($stat['max_streak_days']) : 0);
		$stat_table->update_after_draw($uid, $username, $award_points, $draw_date, $streak_days, $max_streak_days, $timestamp);
	}

	private static function result($ok, $code, $message, $extra = array()) {
		$data = array(
			'ok' => $ok ? true : false,
			'code' => (string)$code,
			'message' => (string)$message,
		);
		foreach((array)$extra as $key => $value) {
			$data[$key] = $value;
		}
		return $data;
	}
}
?>
