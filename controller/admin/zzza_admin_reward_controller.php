<?php
if(!defined('IN_DISCUZ') || !defined('IN_ADMINCP')) {
	exit('Access Denied');
}

class zzza_admin_reward_controller {

	public function handle() {
		if(submitcheck('zzzasubmit')) {
			$this->save();
			return;
		}
		$this->show();
	}

	private function show() {
		$rules = C::t('#yinxingfei_zzza#yinxingfei_zzza_reward_rule')->fetch_all_rules();

		showformheader(zzza_admin_helper::admin_action('yinxingfei_zzza_range'));
		showtips('配置每日摇奖的积分区间与权重。权重越高，抽中概率越高；默认回归旧版玩法：10~20 权重 80、20~30 权重 20。若基础设置中选择“无分段随机范围”，则本页规则不参与抽奖。');
		showtableheader('每日摇摇乐 - 奖励规则');
		showsubtitle(array('删除', '启用', '排序', '最低积分', '最高积分', '权重'));

		foreach((array)$rules as $rule) {
			$id = intval($rule['id']);
			showtablerow('', array('class="td25"', 'class="td25"', 'class="td80"', 'class="td80"', 'class="td80"', 'class="td80"'), array(
				'<input class="checkbox" type="checkbox" name="delete['.$id.']" value="1">',
				'<input class="checkbox" type="checkbox" name="enabled['.$id.']" value="1"'.zzza_admin_helper::checked($rule['enabled']).'>',
				'<input type="number" class="txt" size="6" name="display_order['.$id.']" value="'.intval($rule['display_order']).'">',
				'<input type="number" class="txt" size="8" name="min_points['.$id.']" value="'.intval($rule['min_points']).'">',
				'<input type="number" class="txt" size="8" name="max_points['.$id.']" value="'.intval($rule['max_points']).'">',
				'<input type="number" class="txt" size="8" name="weight['.$id.']" value="'.intval($rule['weight']).'">',
			));
		}

		showtablerow('', array('', '', '', '', '', ''), array('<strong>新增规则</strong>', '', '', '', '', ''));
		for($i = 0; $i < 5; $i++) {
			showtablerow('', array('class="td25"', 'class="td25"', 'class="td80"', 'class="td80"', 'class="td80"', 'class="td80"'), array(
				'-',
				'<input class="checkbox" type="checkbox" name="new_enabled['.$i.']" value="1" checked="checked">',
				'<input type="number" class="txt" size="6" name="new_display_order['.$i.']" value="'.(($i + 1) * 10 + 100).'">',
				'<input type="number" class="txt" size="8" name="new_min_points['.$i.']" value="">',
				'<input type="number" class="txt" size="8" name="new_max_points['.$i.']" value="">',
				'<input type="number" class="txt" size="8" name="new_weight['.$i.']" value="">',
			));
		}

		showsubmit('zzzasubmit', '提交');
		showtablefooter();
		showformfooter();
	}

	private function save() {
		$before_rules = C::t('#yinxingfei_zzza#yinxingfei_zzza_reward_rule')->fetch_all_rules();
		$delete = zzza_admin_helper::request_array('delete');
		$enabled = zzza_admin_helper::request_array('enabled');
		$orders = zzza_admin_helper::request_array('display_order');
		$mins = zzza_admin_helper::request_array('min_points');
		$maxs = zzza_admin_helper::request_array('max_points');
		$weights = zzza_admin_helper::request_array('weight');
		$rules = array();

		foreach((array)$mins as $id => $min) {
			$id = intval($id);
			if(!$id || isset($delete[$id])) {
				continue;
			}
			$min = max(0, intval($min));
			$max = max(0, intval(isset($maxs[$id]) ? $maxs[$id] : 0));
			$weight = max(0, intval(isset($weights[$id]) ? $weights[$id] : 0));
			if($max < $min) {
				cpmsg('奖励规则保存失败：最高积分不能小于最低积分。', '', 'error');
			}
			$rules[] = array(
				'min_points' => $min,
				'max_points' => $max,
				'weight' => $weight,
				'enabled' => isset($enabled[$id]) ? 1 : 0,
				'display_order' => intval(isset($orders[$id]) ? $orders[$id] : 0),
			);
		}

		$new_enabled = zzza_admin_helper::request_array('new_enabled');
		$new_orders = zzza_admin_helper::request_array('new_display_order');
		$new_mins = zzza_admin_helper::request_array('new_min_points');
		$new_maxs = zzza_admin_helper::request_array('new_max_points');
		$new_weights = zzza_admin_helper::request_array('new_weight');
		foreach((array)$new_mins as $i => $min) {
			if(trim((string)$min) === '' && trim((string)(isset($new_maxs[$i]) ? $new_maxs[$i] : '')) === '' && trim((string)(isset($new_weights[$i]) ? $new_weights[$i] : '')) === '') {
				continue;
			}
			$min = max(0, intval($min));
			$max = max(0, intval(isset($new_maxs[$i]) ? $new_maxs[$i] : 0));
			$weight = max(0, intval(isset($new_weights[$i]) ? $new_weights[$i] : 0));
			if($max < $min) {
				cpmsg('新增奖励规则失败：最高积分不能小于最低积分。', '', 'error');
			}
			$rules[] = array(
				'min_points' => $min,
				'max_points' => $max,
				'weight' => $weight,
				'enabled' => isset($new_enabled[$i]) ? 1 : 0,
				'display_order' => intval(isset($new_orders[$i]) ? $new_orders[$i] : 0),
			);
		}

		$has_enabled = false;
		foreach($rules as $rule) {
			if(!empty($rule['enabled']) && intval($rule['weight']) > 0) {
				$has_enabled = true;
				break;
			}
		}
		if(!$has_enabled) {
			cpmsg('至少需要保留一条已启用且权重大于 0 的奖励规则。', '', 'error');
		}

		C::t('#yinxingfei_zzza#yinxingfei_zzza_reward_rule')->replace_rules($rules);
		$after_rules = C::t('#yinxingfei_zzza#yinxingfei_zzza_reward_rule')->fetch_all_rules();
		zzza_admin_operation_service::log('reward_rule_save', 'reward_rule', 'all', $before_rules, $after_rules);
		cpmsg('奖励规则保存成功。', zzza_admin_helper::admin_url('yinxingfei_zzza_range'), 'succeed');
	}
}
?>
