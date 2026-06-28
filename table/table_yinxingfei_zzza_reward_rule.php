<?php
if(!defined('IN_DISCUZ')) {
	exit('Access Denied');
}

class table_yinxingfei_zzza_reward_rule extends discuz_table {

	public function __construct() {
		$this->_table = 'yinxingfei_zzza_reward_rule';
		$this->_pk = 'id';
		parent::__construct();
	}

	public function fetch_enabled_rules() {
		return DB::fetch_all('SELECT * FROM %t WHERE enabled=1 AND weight>0 AND max_points>=min_points ORDER BY display_order ASC, id ASC', array($this->_table));
	}

	public function fetch_all_rules() {
		return DB::fetch_all('SELECT * FROM %t ORDER BY display_order ASC, id ASC', array($this->_table));
	}

	public function count_enabled_rules() {
		return intval(DB::result_first('SELECT COUNT(*) FROM %t WHERE enabled=1 AND weight>0 AND max_points>=min_points', array($this->_table)));
	}

	public function delete_all_rules() {
		return DB::query('DELETE FROM %t', array($this->_table));
	}

	public function replace_rules($rules) {
		$this->delete_all_rules();
		$now = TIMESTAMP;
		foreach((array)$rules as $rule) {
			DB::insert($this->_table, array(
				'min_points' => intval($rule['min_points']),
				'max_points' => intval($rule['max_points']),
				'weight' => intval($rule['weight']),
				'enabled' => empty($rule['enabled']) ? 0 : 1,
				'display_order' => intval($rule['display_order']),
				'created_at' => $now,
				'updated_at' => $now,
			));
		}
	}
}
?>
