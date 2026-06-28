<?php
if(!defined('IN_DISCUZ')) {
	exit('Access Denied');
}

class zzza_task_service {

	public static function today_status($uid = 0) {
		$uid = $uid ? intval($uid) : zzza_security::uid();
		$required = max(0, zzza_config::get_int('zzza_ftyj', 1));
		$type = max(0, zzza_config::get_int('zzza_lx', 0));

		if(!$uid || zzza_security::is_no_task_group() || $required <= 0) {
			return array('required' => 0, 'finished' => 0, 'remaining' => 0, 'completed' => true, 'type' => $type);
		}

		$finished = self::count_today_posts($uid, $type, zzza_config::task_forums());
		$remaining = max(0, $required - $finished);

		return array(
			'required' => $required,
			'finished' => $finished,
			'remaining' => $remaining,
			'completed' => $remaining <= 0,
			'type' => $type,
		);
	}

	private static function count_today_posts($uid, $type, $forum_ids) {
		$uid = intval($uid);
		$type = intval($type);
		$forum_ids = array_map('intval', (array)$forum_ids);
		$forum_ids = array_filter($forum_ids);
		if(!$uid) {
			return 0;
		}

		$first_condition = '';
		if($type === 1) {
			$first_condition = ' AND first=1';
		} elseif($type === 2) {
			$first_condition = ' AND first=0';
		}

		// 未选择任务版块时，按全站可见帖子统计。
		// 这样管理员只配置“任务数量”也能正常启用任务门槛，避免用户永远无法完成任务。
		if(empty($forum_ids)) {
			return intval(DB::result_first('SELECT COUNT(*) FROM %t WHERE authorid=%d %i AND dateline>=%d AND invisible=0', array(
				'forum_post',
				$uid,
				$first_condition,
				zzza_date::day_start_timestamp(),
			)));
		}

		return intval(DB::result_first('SELECT COUNT(*) FROM %t WHERE authorid=%d %i AND fid IN(%n) AND dateline>=%d AND invisible=0', array(
			'forum_post',
			$uid,
			$first_condition,
			$forum_ids,
			zzza_date::day_start_timestamp(),
		)));
	}
}
?>
