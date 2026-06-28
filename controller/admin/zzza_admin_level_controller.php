<?php
if(!defined('IN_DISCUZ') || !defined('IN_ADMINCP')) {
	exit('Access Denied');
}

class zzza_admin_level_controller {

	public function handle() {
		if(submitcheck('zzzasubmit')) {
			$this->save();
			return;
		}
		$this->show();
	}

	private function show() {
		$rules = C::t('#yinxingfei_zzza#yinxingfei_zzza_level_rule')->fetch_all_rules();
		showformheader(zzza_admin_helper::admin_action('yinxingfei_zzza_dengji'));
		showtips('为保持旧版插件玩法，等级按“等级分 = (累计积分 + 累计摇奖次数) / 10”匹配。区间建议连续且不重叠，例如 0~2、2~3、3~4。');
		showtableheader('每日摇摇乐 - 等级规则');
		showsubtitle(array('删除', '启用', '排序', '等级序号', '等级名称', '等级分下限', '等级分上限', '图标'));
		foreach((array)$rules as $rule) {
			$id = intval($rule['id']);
			showtablerow('', array('class="td25"', 'class="td25"', 'class="td60"', 'class="td60"', '', 'class="td80"', 'class="td80"', ''), array(
				'<input class="checkbox" type="checkbox" name="delete['.$id.']" value="1">',
				'<input class="checkbox" type="checkbox" name="enabled['.$id.']" value="1"'.zzza_admin_helper::checked($rule['enabled']).'>',
				'<input type="number" class="txt" size="5" name="display_order['.$id.']" value="'.intval($rule['display_order']).'">',
				'<input type="number" class="txt" size="5" name="level_no['.$id.']" value="'.intval($rule['level_no']).'">',
				'<input type="text" class="txt" size="16" name="level_name['.$id.']" value="'.dhtmlspecialchars($rule['level_name']).'">',
				'<input type="number" class="txt" size="8" name="min_draw_count['.$id.']" value="'.intval($rule['min_draw_count']).'">',
				'<input type="number" class="txt" size="8" name="max_draw_count['.$id.']" value="'.intval($rule['max_draw_count']).'">',
				'<input type="text" class="txt" size="18" name="icon['.$id.']" value="'.dhtmlspecialchars($rule['icon']).'">',
			));
		}
		showtablerow('', array('', '', '', '', '', '', '', ''), array('<strong>新增等级</strong>', '', '', '', '', '', '', ''));
		for($i = 0; $i < 3; $i++) {
			showtablerow('', array('class="td25"', 'class="td25"', 'class="td60"', 'class="td60"', '', 'class="td80"', 'class="td80"', ''), array(
				'-',
				'<input class="checkbox" type="checkbox" name="new_enabled['.$i.']" value="1" checked="checked">',
				'<input type="number" class="txt" size="5" name="new_display_order['.$i.']" value="'.(($i + 1) * 10 + 100).'">',
				'<input type="number" class="txt" size="5" name="new_level_no['.$i.']" value="">',
				'<input type="text" class="txt" size="16" name="new_level_name['.$i.']" value="">',
				'<input type="number" class="txt" size="8" name="new_min_draw_count['.$i.']" value="">',
				'<input type="number" class="txt" size="8" name="new_max_draw_count['.$i.']" value="">',
				'<input type="text" class="txt" size="18" name="new_icon['.$i.']" value="">',
			));
		}
		showsubmit('zzzasubmit', '提交');
		showtablefooter();
		showformfooter();
	}

	private function save() {
		$before_rules = C::t('#yinxingfei_zzza#yinxingfei_zzza_level_rule')->fetch_all_rules();
		$rules = array();
		$delete = zzza_admin_helper::request_array('delete');
		$this->collect_rules($rules, false, $delete);
		$this->collect_rules($rules, true, array());
		if(empty($rules)) {
			cpmsg('至少需要保留一条等级规则。', '', 'error');
		}
		$level_nos = array();
		foreach($rules as $rule) {
			if($rule['max_draw_count'] < $rule['min_draw_count']) {
				cpmsg('等级规则保存失败：等级分上限不能小于等级分下限。', '', 'error');
			}
			if(isset($level_nos[$rule['level_no']])) {
				cpmsg('等级规则保存失败：等级序号不能重复。', '', 'error');
			}
			$level_nos[$rule['level_no']] = 1;
		}
		C::t('#yinxingfei_zzza#yinxingfei_zzza_level_rule')->replace_rules($rules);
		$after_rules = C::t('#yinxingfei_zzza#yinxingfei_zzza_level_rule')->fetch_all_rules();
		zzza_admin_operation_service::log('level_rule_save', 'level_rule', 'all', $before_rules, $after_rules);
		cpmsg('等级规则保存成功。', zzza_admin_helper::admin_url('yinxingfei_zzza_dengji'), 'succeed');
	}

	private function collect_rules(&$rules, $is_new, $delete) {
		$prefix = $is_new ? 'new_' : '';
		$level_no = zzza_admin_helper::request_array($prefix.'level_no');
		$level_name = zzza_admin_helper::request_array($prefix.'level_name');
		$min = zzza_admin_helper::request_array($prefix.'min_draw_count');
		$max = zzza_admin_helper::request_array($prefix.'max_draw_count');
		$icon = zzza_admin_helper::request_array($prefix.'icon');
		$enabled = zzza_admin_helper::request_array($prefix.'enabled');
		$order = zzza_admin_helper::request_array($prefix.'display_order');
		foreach((array)$level_no as $id => $no) {
			if(!$is_new && isset($delete[intval($id)])) {
				continue;
			}
			if($is_new && trim((string)$no) === '' && trim((string)(isset($level_name[$id]) ? $level_name[$id] : '')) === '') {
				continue;
			}
			$name = trim((string)(isset($level_name[$id]) ? $level_name[$id] : ''));
			if($name === '') {
				cpmsg('等级名称不能为空。', '', 'error');
			}
			$rules[] = array(
				'level_no' => max(1, intval($no)),
				'level_name' => $name,
				'min_draw_count' => max(0, intval(isset($min[$id]) ? $min[$id] : 0)),
				'max_draw_count' => max(0, intval(isset($max[$id]) ? $max[$id] : 0)),
				'icon' => trim((string)(isset($icon[$id]) ? $icon[$id] : '')),
				'enabled' => isset($enabled[$id]) ? 1 : 0,
				'display_order' => intval(isset($order[$id]) ? $order[$id] : 0),
			);
		}
	}
}
?>
