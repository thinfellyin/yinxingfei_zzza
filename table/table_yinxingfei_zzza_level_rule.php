<?php
if(!defined('IN_DISCUZ')) {
	exit('Access Denied');
}

class table_yinxingfei_zzza_level_rule extends discuz_table {

	public function __construct() {
		$this->_table = 'yinxingfei_zzza_level_rule';
		$this->_pk = 'id';
		parent::__construct();
	}

	public function fetch_enabled_rules() {
		return DB::fetch_all('SELECT * FROM %t WHERE enabled=1 ORDER BY display_order ASC, level_no ASC', array($this->_table));
	}

	public function fetch_all_rules() {
		return DB::fetch_all('SELECT * FROM %t ORDER BY display_order ASC, level_no ASC', array($this->_table));
	}

	public function count_enabled_rules() {
		return intval(DB::result_first('SELECT COUNT(*) FROM %t WHERE enabled=1', array($this->_table)));
	}

	public function match_by_score($score) {
		$score = max(0, floatval($score));
		$score_sql = sprintf('%.6F', $score);
		return DB::fetch_first('SELECT * FROM %t WHERE enabled=1 AND min_draw_count<=%i AND max_draw_count>%i ORDER BY level_no DESC LIMIT 1', array(
			$this->_table,
			$score_sql,
			$score_sql,
		));
	}

	public function match_by_draw_count($draw_count) {
		return $this->match_by_score($draw_count);
	}

	public function delete_all_rules() {
		return DB::query('DELETE FROM %t', array($this->_table));
	}

	public function replace_rules($rules) {
		$this->delete_all_rules();
		foreach((array)$rules as $rule) {
			DB::insert($this->_table, array(
				'level_no' => intval($rule['level_no']),
				'level_name' => (string)$rule['level_name'],
				'min_draw_count' => intval($rule['min_draw_count']),
				'max_draw_count' => intval($rule['max_draw_count']),
				'icon' => isset($rule['icon']) ? (string)$rule['icon'] : '',
				'enabled' => empty($rule['enabled']) ? 0 : 1,
				'display_order' => intval($rule['display_order']),
			));
		}
	}
}
?>
