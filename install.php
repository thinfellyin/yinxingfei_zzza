<?php
/**
 * yinxingfei_zzza 每日摇摇乐 - 全新重写版安装脚本
 *
 * 说明：本重写版不兼容旧表结构，不迁移旧数据。安装时会清理旧版插件表，
 * 并创建新的 5 张核心表：draw / user_stat / reward_rule / level_rule / admin_log。
 */
if(!defined('IN_DISCUZ')) {
	exit('Access Denied');
}

$sql = <<<EOF
DELETE FROM cdb_common_cron WHERE filename = 'cron_zzza_jl.php';
DROP TABLE IF EXISTS cdb_yinxingfei_zzza_time;
DROP TABLE IF EXISTS cdb_yinxingfei_zzza_rank;
DROP TABLE IF EXISTS cdb_yinxingfei_zzza_tj;
DROP TABLE IF EXISTS cdb_yinxingfei_zzza_fyb;
DROP TABLE IF EXISTS cdb_yinxingfei_zzza_fw;
DROP TABLE IF EXISTS cdb_yinxingfei_zzza_dj;
DROP TABLE IF EXISTS cdb_yinxingfei_zzza_kuozhan;

DROP TABLE IF EXISTS cdb_yinxingfei_zzza_draw;
CREATE TABLE cdb_yinxingfei_zzza_draw (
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

DROP TABLE IF EXISTS cdb_yinxingfei_zzza_user_stat;
CREATE TABLE cdb_yinxingfei_zzza_user_stat (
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

DROP TABLE IF EXISTS cdb_yinxingfei_zzza_reward_rule;
CREATE TABLE cdb_yinxingfei_zzza_reward_rule (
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

INSERT INTO cdb_yinxingfei_zzza_reward_rule
  (id, min_points, max_points, weight, enabled, display_order, created_at, updated_at)
VALUES
  (1, 10, 20, 80, 1, 10, UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
  (2, 20, 30, 20, 1, 20, UNIX_TIMESTAMP(), UNIX_TIMESTAMP());

DROP TABLE IF EXISTS cdb_yinxingfei_zzza_level_rule;
CREATE TABLE cdb_yinxingfei_zzza_level_rule (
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

INSERT INTO cdb_yinxingfei_zzza_level_rule
  (level_no, level_name, min_draw_count, max_draw_count, icon, enabled, display_order)
VALUES
  (1, '1级', 0, 2, '', 1, 10),
  (2, '2级', 2, 3, '', 1, 20),
  (3, '3级', 3, 4, '', 1, 30),
  (4, '4级', 4, 5, '', 1, 40),
  (5, '5级', 5, 6, '', 1, 50),
  (6, '6级', 6, 7, '', 1, 60),
  (7, '7级', 7, 8, '', 1, 70),
  (8, '8级', 8, 9, '', 1, 80),
  (9, '9级', 9, 10, '', 1, 90),
  (10, '10级', 10, 11, '', 1, 100),
  (11, '11级', 11, 12, '', 1, 110),
  (12, '12级', 12, 13, '', 1, 120),
  (13, '13级', 13, 14, '', 1, 130),
  (14, '14级', 14, 15, '', 1, 140),
  (15, '15级', 15, 16, '', 1, 150),
  (16, '16级', 16, 17, '', 1, 160),
  (17, '17级', 17, 18, '', 1, 170),
  (18, '18级', 18, 19, '', 1, 180),
  (19, '19级', 19, 20, '', 1, 190),
  (20, '20级', 20, 999, '', 1, 200);

DROP TABLE IF EXISTS cdb_yinxingfei_zzza_admin_log;
CREATE TABLE cdb_yinxingfei_zzza_admin_log (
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

$finish = TRUE;
?>
