<?php
if(!defined('IN_DISCUZ')) {
	exit('Access Denied');
}

class zzza_reward_service {

	const MODE_SEGMENTED_RULES = 1;
	const MODE_SIMPLE_RANGE = 2;

	public static function generate_award() {
		$mode = self::reward_mode();
		if($mode == self::MODE_SIMPLE_RANGE) {
			return self::fallback_award();
		}

		$rules = C::t('#yinxingfei_zzza#yinxingfei_zzza_reward_rule')->fetch_enabled_rules();
		if(empty($rules)) {
			return self::fallback_award();
		}

		$total_weight = 0;
		foreach($rules as $rule) {
			$total_weight += max(0, intval($rule['weight']));
		}
		if($total_weight <= 0) {
			return self::fallback_award();
		}

		$hit = self::random_int(1, $total_weight);
		foreach($rules as $rule) {
			$hit -= max(0, intval($rule['weight']));
			if($hit <= 0) {
				$min = intval($rule['min_points']);
				$max = intval($rule['max_points']);
				if($max < $min) {
					$max = $min;
				}
				return array(
					'rule_id' => intval($rule['id']),
					'points' => self::random_int($min, $max),
				);
			}
		}

		return self::fallback_award();
	}

	public static function reward_mode() {
		$mode = zzza_config::reward_mode();
		return $mode == self::MODE_SIMPLE_RANGE ? self::MODE_SIMPLE_RANGE : self::MODE_SEGMENTED_RULES;
	}

	private static function fallback_award() {
		$range = trim((string)zzza_config::get('zzza_wfdyjfw', '1,10'));
		$parts = explode(',', $range);
		$min = isset($parts[0]) ? intval($parts[0]) : 1;
		$max = isset($parts[1]) ? intval($parts[1]) : 10;
		$min = max(0, $min);
		$max = $max < $min ? $min : $max;
		return array('rule_id' => 0, 'points' => self::random_int($min, $max));
	}

	private static function random_int($min, $max) {
		$min = intval($min);
		$max = intval($max);
		if($max <= $min) {
			return $min;
		}
		if(function_exists('random_int')) {
			return random_int($min, $max);
		}
		return mt_rand($min, $max);
	}
}
?>
