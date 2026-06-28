<?php
if(!defined('IN_DISCUZ')) {
	exit('Access Denied');
}

class zzza_leaderboard_service {

	public static function today_top($limit = 10) {
		return C::t('#yinxingfei_zzza#yinxingfei_zzza_draw')->fetch_today_top(zzza_date::today_int(), $limit);
	}

	public static function total_top($limit = 10) {
		return C::t('#yinxingfei_zzza#yinxingfei_zzza_user_stat')->fetch_total_top($limit);
	}

	public static function streak_top($limit = 10) {
		return C::t('#yinxingfei_zzza#yinxingfei_zzza_user_stat')->fetch_streak_top($limit);
	}

	public static function count_top($limit = 10) {
		return C::t('#yinxingfei_zzza#yinxingfei_zzza_user_stat')->fetch_count_top($limit);
	}

	public static function fengyun_top($limit = 10) {
		$days = self::fengyun_days();
		return C::t('#yinxingfei_zzza#yinxingfei_zzza_draw')->fetch_recent_fengyun(zzza_date::recent_start_date($days), zzza_date::today_int(), $limit);
	}

	public static function fengyun_days() {
		$days = zzza_config::get_int('zzza_fyb', 7);
		return $days > 0 ? $days : 7;
	}

	public static function fyb_top($limit = 10) {
		return self::fengyun_top($limit);
	}

	public static function fyb_days() {
		return self::fengyun_days();
	}

	public static function my_ranks($uid) {
		$uid = intval($uid);
		$empty = array('today' => 0, 'total' => 0, 'count' => 0, 'streak' => 0, 'fengyun' => 0, 'fyb' => 0);
		if(!$uid) {
			return $empty;
		}

		$draw_table = C::t('#yinxingfei_zzza#yinxingfei_zzza_draw');
		$stat_table = C::t('#yinxingfei_zzza#yinxingfei_zzza_user_stat');
		$today_draw = $draw_table->fetch_by_uid_date($uid, zzza_date::today_int());
		$stat = $stat_table->fetch_by_uid($uid);

		$ranks = $empty;
		if($today_draw && intval($today_draw['status']) == table_yinxingfei_zzza_draw::STATUS_SUCCESS) {
			$ranks['today'] = $draw_table->count_today_better_than($today_draw['draw_date'], $today_draw['award_points'], $today_draw['updated_at']) + 1;
		}

		if($stat && intval($stat['draw_count']) > 0) {
			$ranks['total'] = $stat_table->count_total_better_than($stat['total_points'], $stat['last_draw_at']) + 1;
			$ranks['count'] = $stat_table->count_draw_count_better_than($stat['draw_count'], $stat['last_draw_at']) + 1;
			$ranks['streak'] = $stat_table->count_streak_better_than($stat['streak_days'], $stat['last_draw_at']) + 1;
		}

		$days = self::fengyun_days();
		$fengyun_stat = $draw_table->fetch_fengyun_stat_by_uid($uid, zzza_date::recent_start_date($days), zzza_date::today_int());
		if($fengyun_stat && intval($fengyun_stat['draw_count']) > 0) {
			$ranks['fengyun'] = $draw_table->count_fengyun_better_than(zzza_date::recent_start_date($days), zzza_date::today_int(), $fengyun_stat['total_points'], $fengyun_stat['draw_count']) + 1;
			$ranks['fyb'] = $ranks['fengyun'];
		}

		return $ranks;
	}
}
?>
