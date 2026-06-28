<?php
/**
 * yinxingfei_zzza 每日摇摇乐 - 全新重写版卸载脚本
 */
if(!defined('IN_DISCUZ')) {
	exit('Access Denied');
}

$sql = <<<EOF
DROP TABLE IF EXISTS cdb_yinxingfei_zzza_draw;
DROP TABLE IF EXISTS cdb_yinxingfei_zzza_user_stat;
DROP TABLE IF EXISTS cdb_yinxingfei_zzza_reward_rule;
DROP TABLE IF EXISTS cdb_yinxingfei_zzza_level_rule;
DROP TABLE IF EXISTS cdb_yinxingfei_zzza_admin_log;
DROP TABLE IF EXISTS cdb_yinxingfei_zzza_time;
DROP TABLE IF EXISTS cdb_yinxingfei_zzza_rank;
DROP TABLE IF EXISTS cdb_yinxingfei_zzza_tj;
DROP TABLE IF EXISTS cdb_yinxingfei_zzza_fyb;
DROP TABLE IF EXISTS cdb_yinxingfei_zzza_fw;
DROP TABLE IF EXISTS cdb_yinxingfei_zzza_dj;
DROP TABLE IF EXISTS cdb_yinxingfei_zzza_kuozhan;
EOF;

runquery($sql);

$finish = TRUE;
?>
