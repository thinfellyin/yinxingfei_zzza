<?php
if(!defined('IN_DISCUZ')) {
	exit('Access Denied');
}

class zzza_level_service {

	public static function level_score($total_points, $draw_count) {
		return (intval($total_points) + intval($draw_count)) / 10;
	}

	public static function match_by_stat($stat) {
		$total_points = is_array($stat) && isset($stat['total_points']) ? intval($stat['total_points']) : 0;
		$draw_count = is_array($stat) && isset($stat['draw_count']) ? intval($stat['draw_count']) : 0;
		return self::match_by_score(self::level_score($total_points, $draw_count));
	}

	public static function match_by_score($score) {
		return C::t('#yinxingfei_zzza#yinxingfei_zzza_level_rule')->match_by_score($score);
	}

	public static function match_by_draw_count($draw_count) {
		// 兼容旧调用名。新版为保持旧版插件玩法，等级不再单看累计次数，
		// 这里仅保留兜底：无积分统计上下文时按次数折算等级分。
		return self::match_by_score(self::level_score(0, $draw_count));
	}
}
?>
