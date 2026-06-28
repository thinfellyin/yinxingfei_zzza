<?php
if(!defined('IN_DISCUZ')) {
	exit('Access Denied');
}

class zzza_history_service {

	public static function recent_draws($uid, $limit = 7) {
		$uid = intval($uid);
		if(!$uid) {
			return array();
		}
		$rows = C::t('#yinxingfei_zzza#yinxingfei_zzza_draw')->fetch_all_success_by_uid($uid, 0, $limit);
		return self::format_recent_rows($rows);
	}

	public static function recent_activity($limit = 8) {
		$rows = C::t('#yinxingfei_zzza#yinxingfei_zzza_draw')->fetch_recent_success($limit);
		return self::format_recent_rows($rows);
	}

	private static function format_recent_rows($rows) {
		foreach((array)$rows as $key => $row) {
			$timestamp = !empty($row['updated_at']) ? intval($row['updated_at']) : intval($row['created_at']);
			$rows[$key]['date_label'] = zzza_date::int_to_label($row['draw_date'], 'm-d');
			$rows[$key]['display_time'] = self::display_time($timestamp, intval($row['draw_date']));
			$rows[$key]['username'] = isset($row['username']) && $row['username'] !== '' ? $row['username'] : '匿名用户';
		}
		return $rows;
	}

	private static function display_time($timestamp, $draw_date = 0) {
		global $_G;
		$timestamp = intval($timestamp);
		$draw_date = intval($draw_date);
		if($timestamp > 0) {
			$today = intval(dgmdate(TIMESTAMP, 'Ymd', $_G['setting']['timeoffset']));
			$yesterday = intval(dgmdate(TIMESTAMP - 86400, 'Ymd', $_G['setting']['timeoffset']));
			$row_day = intval(dgmdate($timestamp, 'Ymd', $_G['setting']['timeoffset']));
			if($row_day === $today) {
				return dgmdate($timestamp, 'H:i', $_G['setting']['timeoffset']);
			}
			if($row_day === $yesterday) {
				return '昨天 '.dgmdate($timestamp, 'H:i', $_G['setting']['timeoffset']);
			}
			$current_year = dgmdate(TIMESTAMP, 'Y', $_G['setting']['timeoffset']);
			$row_year = dgmdate($timestamp, 'Y', $_G['setting']['timeoffset']);
			return $row_year === $current_year ? dgmdate($timestamp, 'm-d', $_G['setting']['timeoffset']) : dgmdate($timestamp, 'Y-m-d', $_G['setting']['timeoffset']);
		}
		return $draw_date > 0 ? zzza_date::int_to_label($draw_date, 'm-d') : '';
	}

	public static function month_summary($uid) {
		$uid = intval($uid);
		$bounds = zzza_date::current_month_bounds();
		$empty = array(
			'year' => $bounds['year'],
			'month' => $bounds['month'],
			'days' => $bounds['days'],
			'drawn_count' => 0,
			'items' => array(),
		);
		if(!$uid) {
			return $empty;
		}

		$draw_table = C::t('#yinxingfei_zzza#yinxingfei_zzza_draw');
		$draw_map = $draw_table->fetch_month_success_by_uid($uid, $bounds['start'], $bounds['end']);
		$items = array();
		for($day = 1; $day <= $bounds['days']; $day++) {
			$date_int = intval(sprintf('%04d%02d%02d', $bounds['year'], $bounds['month'], $day));
			$draw = isset($draw_map[$date_int]) ? $draw_map[$date_int] : false;
			$items[] = array(
				'day' => $day,
				'date' => $date_int,
				'drawn' => $draw ? 1 : 0,
				'award_points' => $draw ? intval($draw['award_points']) : 0,
			);
		}
		$empty['drawn_count'] = count($draw_map);
		$empty['items'] = $items;
		return $empty;
	}
}
?>
