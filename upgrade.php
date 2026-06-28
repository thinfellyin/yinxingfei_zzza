<?php
/**
 * yinxingfei_zzza 每日摇摇乐 - 全新重写版升级脚本
 *
 * 说明：重写版按全新表结构运行，不迁移旧表数据。本脚本用于覆盖升级场景：
 * - 幂等创建 5 张新核心表；
 * - 表已存在时补齐核心主键字段、普通字段与索引；
 * - 奖励规则/等级规则为空时补默认规则；
 * - 清理旧计划任务入口。
 */
if(!defined('IN_DISCUZ')) {
	exit('Access Denied');
}

$sql = <<<EOF
DELETE FROM cdb_common_cron WHERE filename = 'cron_zzza_jl.php';

CREATE TABLE IF NOT EXISTS cdb_yinxingfei_zzza_draw (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  uid MEDIUMINT(8) UNSIGNED NOT NULL,
  username VARCHAR(80) NOT NULL DEFAULT '',
  draw_date INT UNSIGNED NOT NULL,
  award_points INT UNSIGNED NOT NULL DEFAULT 0,
  credit_type TINYINT UNSIGNED NOT NULL DEFAULT 0,
  credit_name VARCHAR(50) NOT NULL DEFAULT '',
  status TINYINT UNSIGNED NOT NULL DEFAULT 0,
  credit_issued TINYINT UNSIGNED NOT NULL DEFAULT 0,
  task_type TINYINT UNSIGNED NOT NULL DEFAULT 0,
  task_required INT UNSIGNED NOT NULL DEFAULT 0,
  task_finished INT UNSIGNED NOT NULL DEFAULT 0,
  rule_id INT UNSIGNED NOT NULL DEFAULT 0,
  error_message VARCHAR(255) NOT NULL DEFAULT '',
  ip VARCHAR(45) NOT NULL DEFAULT '',
  user_agent VARCHAR(255) NOT NULL DEFAULT '',
  created_at INT UNSIGNED NOT NULL DEFAULT 0,
  updated_at INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uk_uid_date (uid, draw_date),
  KEY idx_date_status (draw_date, status),
  KEY idx_uid_status (uid, status),
  KEY idx_award_points (award_points)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

CREATE TABLE IF NOT EXISTS cdb_yinxingfei_zzza_user_stat (
  uid MEDIUMINT(8) UNSIGNED NOT NULL,
  username VARCHAR(80) NOT NULL DEFAULT '',
  total_points INT UNSIGNED NOT NULL DEFAULT 0,
  draw_count INT UNSIGNED NOT NULL DEFAULT 0,
  streak_days INT UNSIGNED NOT NULL DEFAULT 0,
  max_streak_days INT UNSIGNED NOT NULL DEFAULT 0,
  last_draw_date INT UNSIGNED NOT NULL DEFAULT 0,
  last_draw_at INT UNSIGNED NOT NULL DEFAULT 0,
  updated_at INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (uid),
  KEY idx_total_points (total_points),
  KEY idx_draw_count (draw_count),
  KEY idx_streak_days (streak_days)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

CREATE TABLE IF NOT EXISTS cdb_yinxingfei_zzza_reward_rule (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  min_points INT UNSIGNED NOT NULL DEFAULT 0,
  max_points INT UNSIGNED NOT NULL DEFAULT 0,
  weight INT UNSIGNED NOT NULL DEFAULT 0,
  enabled TINYINT UNSIGNED NOT NULL DEFAULT 1,
  display_order INT UNSIGNED NOT NULL DEFAULT 0,
  created_at INT UNSIGNED NOT NULL DEFAULT 0,
  updated_at INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_enabled_order (enabled, display_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

CREATE TABLE IF NOT EXISTS cdb_yinxingfei_zzza_level_rule (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  level_no INT UNSIGNED NOT NULL,
  level_name VARCHAR(50) NOT NULL DEFAULT '',
  min_draw_count INT UNSIGNED NOT NULL DEFAULT 0,
  max_draw_count INT UNSIGNED NOT NULL DEFAULT 0,
  icon VARCHAR(100) NOT NULL DEFAULT '',
  enabled TINYINT UNSIGNED NOT NULL DEFAULT 1,
  display_order INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uk_level_no (level_no),
  KEY idx_draw_range (min_draw_count, max_draw_count)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

CREATE TABLE IF NOT EXISTS cdb_yinxingfei_zzza_admin_log (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  admin_uid MEDIUMINT(8) UNSIGNED NOT NULL DEFAULT 0,
  admin_name VARCHAR(80) NOT NULL DEFAULT '',
  action VARCHAR(50) NOT NULL DEFAULT '',
  target_type VARCHAR(50) NOT NULL DEFAULT '',
  target_id VARCHAR(50) NOT NULL DEFAULT '',
  before_data MEDIUMTEXT,
  after_data MEDIUMTEXT,
  ip VARCHAR(45) NOT NULL DEFAULT '',
  created_at INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_action_time (action, created_at),
  KEY idx_admin_time (admin_uid, created_at),
  KEY idx_target (target_type, target_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

EOF;

runquery($sql);

function zzza_upgrade_table_exists($table) {
	$row = DB::fetch_first('SHOW TABLES LIKE %s', array(DB::table($table)));
	return !empty($row);
}

function zzza_upgrade_column_exists($table, $column) {
	if(!zzza_upgrade_table_exists($table)) {
		return false;
	}
	$row = DB::fetch_first('SHOW COLUMNS FROM %t LIKE %s', array($table, $column));
	return !empty($row);
}

function zzza_upgrade_index_exists($table, $index) {
	if(!zzza_upgrade_table_exists($table)) {
		return false;
	}
	$row = DB::fetch_first('SHOW INDEX FROM %t WHERE Key_name=%s', array($table, $index));
	return !empty($row);
}

function zzza_upgrade_primary_exists($table) {
	return zzza_upgrade_index_exists($table, 'PRIMARY');
}

function zzza_upgrade_add_raw_column_first($table, $column, $definition) {
	if(!zzza_upgrade_column_exists($table, $column)) {
		DB::query('ALTER TABLE %t ADD COLUMN `%i` %i FIRST', array($table, $column, $definition));
	}
}

function zzza_upgrade_add_primary_column_first($table, $column, $definition_without_key, $definition_with_key) {
	if(!zzza_upgrade_column_exists($table, $column)) {
		$definition = zzza_upgrade_primary_exists($table) ? $definition_without_key : $definition_with_key;
		DB::query('ALTER TABLE %t ADD COLUMN `%i` %i FIRST', array($table, $column, $definition));
	}
}

function zzza_upgrade_add_primary_key($table, $column) {
	if(zzza_upgrade_column_exists($table, $column) && !zzza_upgrade_primary_exists($table)) {
		DB::query('ALTER TABLE %t ADD PRIMARY KEY (`%i`)', array($table, $column));
	}
}


function zzza_upgrade_add_column($table, $column, $definition, $after = '') {
	if(!zzza_upgrade_column_exists($table, $column)) {
		$after_sql = $after !== '' && zzza_upgrade_column_exists($table, $after) ? ' AFTER `'.$after.'`' : '';
		DB::query('ALTER TABLE %t ADD COLUMN `%i` %i%i', array($table, $column, $definition, $after_sql));
	}
}

function zzza_upgrade_add_index($table, $index, $definition) {
	if(!zzza_upgrade_index_exists($table, $index)) {
		DB::query('ALTER TABLE %t ADD %i', array($table, $definition));
	}
}

function zzza_upgrade_repair_draw_table() {
	$table = 'yinxingfei_zzza_draw';
	zzza_upgrade_add_primary_column_first($table, 'id', 'BIGINT UNSIGNED NOT NULL DEFAULT 0', 'BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY');
	zzza_upgrade_add_primary_key($table, 'id');
	zzza_upgrade_add_column($table, 'uid', 'MEDIUMINT(8) UNSIGNED NOT NULL DEFAULT 0', 'id');
	zzza_upgrade_add_column($table, 'username', "VARCHAR(80) NOT NULL DEFAULT ''", 'uid');
	zzza_upgrade_add_column($table, 'draw_date', 'INT UNSIGNED NOT NULL DEFAULT 0', 'username');
	zzza_upgrade_add_column($table, 'award_points', 'INT UNSIGNED NOT NULL DEFAULT 0', 'draw_date');
	zzza_upgrade_add_column($table, 'credit_type', 'TINYINT UNSIGNED NOT NULL DEFAULT 0', 'award_points');
	zzza_upgrade_add_column($table, 'credit_name', "VARCHAR(50) NOT NULL DEFAULT ''", 'credit_type');
	zzza_upgrade_add_column($table, 'status', 'TINYINT UNSIGNED NOT NULL DEFAULT 0', 'credit_name');
	zzza_upgrade_add_column($table, 'credit_issued', 'TINYINT UNSIGNED NOT NULL DEFAULT 0', 'status');
	zzza_upgrade_add_column($table, 'task_type', 'TINYINT UNSIGNED NOT NULL DEFAULT 0', 'credit_issued');
	zzza_upgrade_add_column($table, 'task_required', 'INT UNSIGNED NOT NULL DEFAULT 0', 'task_type');
	zzza_upgrade_add_column($table, 'task_finished', 'INT UNSIGNED NOT NULL DEFAULT 0', 'task_required');
	zzza_upgrade_add_column($table, 'rule_id', 'INT UNSIGNED NOT NULL DEFAULT 0', 'task_finished');
	zzza_upgrade_add_column($table, 'error_message', "VARCHAR(255) NOT NULL DEFAULT ''", 'rule_id');
	zzza_upgrade_add_column($table, 'ip', "VARCHAR(45) NOT NULL DEFAULT ''", 'error_message');
	zzza_upgrade_add_column($table, 'user_agent', "VARCHAR(255) NOT NULL DEFAULT ''", 'ip');
	zzza_upgrade_add_column($table, 'created_at', 'INT UNSIGNED NOT NULL DEFAULT 0', 'user_agent');
	zzza_upgrade_add_column($table, 'updated_at', 'INT UNSIGNED NOT NULL DEFAULT 0', 'created_at');
	zzza_upgrade_add_index($table, 'uk_uid_date', 'UNIQUE KEY uk_uid_date (uid, draw_date)');
	zzza_upgrade_add_index($table, 'idx_date_status', 'KEY idx_date_status (draw_date, status)');
	zzza_upgrade_add_index($table, 'idx_uid_status', 'KEY idx_uid_status (uid, status)');
	zzza_upgrade_add_index($table, 'idx_award_points', 'KEY idx_award_points (award_points)');
}

function zzza_upgrade_repair_user_stat_table() {
	$table = 'yinxingfei_zzza_user_stat';
	zzza_upgrade_add_primary_column_first($table, 'uid', 'MEDIUMINT(8) UNSIGNED NOT NULL DEFAULT 0', 'MEDIUMINT(8) UNSIGNED NOT NULL DEFAULT 0 PRIMARY KEY');
	zzza_upgrade_add_primary_key($table, 'uid');
	zzza_upgrade_add_column($table, 'username', "VARCHAR(80) NOT NULL DEFAULT ''", 'uid');
	zzza_upgrade_add_column($table, 'total_points', 'INT UNSIGNED NOT NULL DEFAULT 0', 'username');
	zzza_upgrade_add_column($table, 'draw_count', 'INT UNSIGNED NOT NULL DEFAULT 0', 'total_points');
	zzza_upgrade_add_column($table, 'streak_days', 'INT UNSIGNED NOT NULL DEFAULT 0', 'draw_count');
	zzza_upgrade_add_column($table, 'max_streak_days', 'INT UNSIGNED NOT NULL DEFAULT 0', 'streak_days');
	zzza_upgrade_add_column($table, 'last_draw_date', 'INT UNSIGNED NOT NULL DEFAULT 0', 'max_streak_days');
	zzza_upgrade_add_column($table, 'last_draw_at', 'INT UNSIGNED NOT NULL DEFAULT 0', 'last_draw_date');
	zzza_upgrade_add_column($table, 'updated_at', 'INT UNSIGNED NOT NULL DEFAULT 0', 'last_draw_at');
	zzza_upgrade_add_index($table, 'idx_total_points', 'KEY idx_total_points (total_points)');
	zzza_upgrade_add_index($table, 'idx_draw_count', 'KEY idx_draw_count (draw_count)');
	zzza_upgrade_add_index($table, 'idx_streak_days', 'KEY idx_streak_days (streak_days)');
}

function zzza_upgrade_repair_reward_rule_table() {
	$table = 'yinxingfei_zzza_reward_rule';
	zzza_upgrade_add_primary_column_first($table, 'id', 'INT UNSIGNED NOT NULL DEFAULT 0', 'INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY');
	zzza_upgrade_add_primary_key($table, 'id');
	zzza_upgrade_add_column($table, 'min_points', 'INT UNSIGNED NOT NULL DEFAULT 0', 'id');
	zzza_upgrade_add_column($table, 'max_points', 'INT UNSIGNED NOT NULL DEFAULT 0', 'min_points');
	zzza_upgrade_add_column($table, 'weight', 'INT UNSIGNED NOT NULL DEFAULT 0', 'max_points');
	zzza_upgrade_add_column($table, 'enabled', 'TINYINT UNSIGNED NOT NULL DEFAULT 1', 'weight');
	zzza_upgrade_add_column($table, 'display_order', 'INT UNSIGNED NOT NULL DEFAULT 0', 'enabled');
	zzza_upgrade_add_column($table, 'created_at', 'INT UNSIGNED NOT NULL DEFAULT 0', 'display_order');
	zzza_upgrade_add_column($table, 'updated_at', 'INT UNSIGNED NOT NULL DEFAULT 0', 'created_at');
	zzza_upgrade_add_index($table, 'idx_enabled_order', 'KEY idx_enabled_order (enabled, display_order)');
}

function zzza_upgrade_repair_level_rule_table() {
	$table = 'yinxingfei_zzza_level_rule';
	zzza_upgrade_add_primary_column_first($table, 'id', 'INT UNSIGNED NOT NULL DEFAULT 0', 'INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY');
	zzza_upgrade_add_primary_key($table, 'id');
	zzza_upgrade_add_column($table, 'level_no', 'INT UNSIGNED NOT NULL DEFAULT 0', 'id');
	zzza_upgrade_add_column($table, 'level_name', "VARCHAR(50) NOT NULL DEFAULT ''", 'level_no');
	zzza_upgrade_add_column($table, 'min_draw_count', 'INT UNSIGNED NOT NULL DEFAULT 0', 'level_name');
	zzza_upgrade_add_column($table, 'max_draw_count', 'INT UNSIGNED NOT NULL DEFAULT 0', 'min_draw_count');
	zzza_upgrade_add_column($table, 'icon', "VARCHAR(100) NOT NULL DEFAULT ''", 'max_draw_count');
	zzza_upgrade_add_column($table, 'enabled', 'TINYINT UNSIGNED NOT NULL DEFAULT 1', 'icon');
	zzza_upgrade_add_column($table, 'display_order', 'INT UNSIGNED NOT NULL DEFAULT 0', 'enabled');
	zzza_upgrade_add_index($table, 'uk_level_no', 'UNIQUE KEY uk_level_no (level_no)');
	zzza_upgrade_add_index($table, 'idx_draw_range', 'KEY idx_draw_range (min_draw_count, max_draw_count)');
}

function zzza_upgrade_repair_admin_log_table() {
	$table = 'yinxingfei_zzza_admin_log';
	zzza_upgrade_add_primary_column_first($table, 'id', 'BIGINT UNSIGNED NOT NULL DEFAULT 0', 'BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY');
	zzza_upgrade_add_primary_key($table, 'id');
	zzza_upgrade_add_column($table, 'admin_uid', 'MEDIUMINT(8) UNSIGNED NOT NULL DEFAULT 0', 'id');
	zzza_upgrade_add_column($table, 'admin_name', "VARCHAR(80) NOT NULL DEFAULT ''", 'admin_uid');
	zzza_upgrade_add_column($table, 'action', "VARCHAR(50) NOT NULL DEFAULT ''", 'admin_name');
	zzza_upgrade_add_column($table, 'target_type', "VARCHAR(50) NOT NULL DEFAULT ''", 'action');
	zzza_upgrade_add_column($table, 'target_id', "VARCHAR(50) NOT NULL DEFAULT ''", 'target_type');
	zzza_upgrade_add_column($table, 'before_data', 'MEDIUMTEXT', 'target_id');
	zzza_upgrade_add_column($table, 'after_data', 'MEDIUMTEXT', 'before_data');
	zzza_upgrade_add_column($table, 'ip', "VARCHAR(45) NOT NULL DEFAULT ''", 'after_data');
	zzza_upgrade_add_column($table, 'created_at', 'INT UNSIGNED NOT NULL DEFAULT 0', 'ip');
	zzza_upgrade_add_index($table, 'idx_action_time', 'KEY idx_action_time (action, created_at)');
	zzza_upgrade_add_index($table, 'idx_admin_time', 'KEY idx_admin_time (admin_uid, created_at)');
	zzza_upgrade_add_index($table, 'idx_target', 'KEY idx_target (target_type, target_id)');
}

zzza_upgrade_repair_draw_table();
zzza_upgrade_repair_user_stat_table();
zzza_upgrade_repair_reward_rule_table();
function zzza_upgrade_seed_legacy_reward_defaults($force = false) {
	$rows = DB::fetch_all('SELECT * FROM %t ORDER BY display_order ASC, id ASC', array('yinxingfei_zzza_reward_rule'));
	$should_replace = $force;
	if(!$should_replace && count($rows) == 3) {
		$signature = array();
		foreach($rows as $row) {
			$signature[] = intval($row['min_points']).'-'.intval($row['max_points']).'-'.intval($row['weight']);
		}
		$should_replace = implode(',', $signature) === '1-10-80,11-20-15,21-30-5';
	}
	if(!$should_replace) {
		return;
	}
	$now = TIMESTAMP;
	DB::query('DELETE FROM %t', array('yinxingfei_zzza_reward_rule'));
	DB::insert('yinxingfei_zzza_reward_rule', array('min_points' => 10, 'max_points' => 20, 'weight' => 80, 'enabled' => 1, 'display_order' => 10, 'created_at' => $now, 'updated_at' => $now));
	DB::insert('yinxingfei_zzza_reward_rule', array('min_points' => 20, 'max_points' => 30, 'weight' => 20, 'enabled' => 1, 'display_order' => 20, 'created_at' => $now, 'updated_at' => $now));
}

function zzza_upgrade_seed_legacy_level_defaults($force = false) {
	$rows = DB::fetch_all('SELECT * FROM %t ORDER BY display_order ASC, level_no ASC', array('yinxingfei_zzza_level_rule'));
	$should_replace = $force;
	if(!$should_replace && count($rows) == 4) {
		$signature = array();
		foreach($rows as $row) {
			$signature[] = intval($row['level_no']).'-'.intval($row['min_draw_count']).'-'.intval($row['max_draw_count']);
		}
		$should_replace = implode(',', $signature) === '1-0-2,2-3-9,3-10-29,4-30-999999';
	}
	if(!$should_replace) {
		return;
	}
	DB::query('DELETE FROM %t', array('yinxingfei_zzza_level_rule'));
	for($i = 1; $i <= 20; $i++) {
		DB::insert('yinxingfei_zzza_level_rule', array(
			'level_no' => $i,
			'level_name' => $i.'级',
			'min_draw_count' => $i == 1 ? 0 : $i,
			'max_draw_count' => $i == 1 ? 2 : ($i == 20 ? 999 : $i + 1),
			'icon' => '',
			'enabled' => 1,
			'display_order' => $i * 10,
		));
	}
}

zzza_upgrade_repair_level_rule_table();
zzza_upgrade_repair_admin_log_table();

if(DB::result_first('SELECT COUNT(*) FROM %t', array('yinxingfei_zzza_reward_rule')) < 1) {
	zzza_upgrade_seed_legacy_reward_defaults(true);
}
zzza_upgrade_seed_legacy_reward_defaults(false);

if(DB::result_first('SELECT COUNT(*) FROM %t', array('yinxingfei_zzza_level_rule')) < 1) {
	zzza_upgrade_seed_legacy_level_defaults(true);
}
zzza_upgrade_seed_legacy_level_defaults(false);


$finish = TRUE;
?>
