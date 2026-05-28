<?php


if(!defined('IN_DISCUZ')) {
	exit('Access Denied');
}
if(!$_G['uid']) {
	showmessage('not_loggedin', NULL, array(), array('login' => 1));
}
$set = $_G['cache']['plugin']['yinxingfei_zzza'];
$zzza_jf = $set['zzza_jifen'];
$zzza_jfmc = $_G['setting']['extcredits'][$zzza_jf]['title'];//获取积分名称
$num = DB::result_first("SELECT jf_jt FROM ".DB::table('yinxingfei_zzza_rank')." WHERE zzza_uid = $_G[uid]");
$num = sprintf("%03d",$num);
$num = $num ? $num : '000';
include template('yinxingfei_zzza:zp');
?>