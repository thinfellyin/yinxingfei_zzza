<?php
if(!defined('IN_DISCUZ')) {
	exit('Access Denied');
}

class zzza_date {

	public static function today_int() {
		global $_G;
		return intval(dgmdate(TIMESTAMP, 'Ymd', $_G['setting']['timeoffset']));
	}

	public static function yesterday_int() {
		global $_G;
		return intval(dgmdate(TIMESTAMP - 86400, 'Ymd', $_G['setting']['timeoffset']));
	}

	public static function day_start_timestamp() {
		global $_G;
		$date = dgmdate(TIMESTAMP, 'Y-m-d', $_G['setting']['timeoffset']);
		return strtotime($date);
	}

	public static function next_streak_days($last_draw_date, $current_streak, $draw_date = 0) {
		$draw_date = $draw_date ? intval($draw_date) : self::today_int();
		if(intval($last_draw_date) === self::yesterday_int()) {
			return intval($current_streak) + 1;
		}
		if(intval($last_draw_date) === $draw_date) {
			return intval($current_streak);
		}
		return 1;
	}

	public static function int_to_label($date_int, $format = 'Y-m-d') {
		$date_int = intval($date_int);
		if($date_int <= 0) {
			return '';
		}
		$year = intval(substr((string)$date_int, 0, 4));
		$month = intval(substr((string)$date_int, 4, 2));
		$day = intval(substr((string)$date_int, 6, 2));
		$timestamp = mktime(0, 0, 0, $month, $day, $year);
		return date($format, $timestamp);
	}

	public static function add_days_int($date_int, $days) {
		$date_int = intval($date_int);
		$year = intval(substr((string)$date_int, 0, 4));
		$month = intval(substr((string)$date_int, 4, 2));
		$day = intval(substr((string)$date_int, 6, 2));
		return intval(date('Ymd', mktime(0, 0, 0, $month, $day + intval($days), $year)));
	}

	public static function current_month_bounds() {
		global $_G;
		$year = intval(dgmdate(TIMESTAMP, 'Y', $_G['setting']['timeoffset']));
		$month = intval(dgmdate(TIMESTAMP, 'n', $_G['setting']['timeoffset']));
		$start = intval(sprintf('%04d%02d01', $year, $month));
		$last_day = intval(date('t', mktime(0, 0, 0, $month, 1, $year)));
		$end = intval(sprintf('%04d%02d%02d', $year, $month, $last_day));
		return array('year' => $year, 'month' => $month, 'start' => $start, 'end' => $end, 'days' => $last_day);
	}

	public static function recent_start_date($days) {
		$days = max(1, intval($days));
		return self::add_days_int(self::today_int(), 1 - $days);
	}
}
?>
