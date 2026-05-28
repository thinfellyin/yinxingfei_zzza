<?php


if(!defined('IN_DISCUZ')) {
	exit('Access Denied');
}

class mobileplugin_yinxingfei_zzza {
	function global_footer_mobile() {
		
		global $_G;
		$set = $_G['cache']['plugin']['yinxingfei_zzza'];
		$zzza_group = unserialize($set['zzza_group']);
		$zzza_group = array_filter($zzza_group);
		if($_G['uid']){
			if(!in_array($_G['groupid'], $zzza_group)){
				$no_group = '1';
			}else{
				$ftyj = $set['zzza_ftyj'];
				$zzza_lx = $set['zzza_lx'];
				$norw = unserialize($set['zzza_norw']);
				$zzza_bankuai = unserialize($set['zzza_bankuai']);
				$zzza_bankuai = array_filter($zzza_bankuai);
				$norw = array_filter($norw);
				$zzza_bankuair = implode(",",$zzza_bankuai);
				$zzza_bankuair = empty($zzza_bankuair) ? 0 : $zzza_bankuair;
				$cdb_pper['zzza_uid'] = intval($_G['uid']);//获取当前用户UID
				$querya = DB::fetch_first("SELECT * FROM ".DB::table("yinxingfei_zzza_rank")." WHERE zzza_uid = '{$cdb_pper['zzza_uid']}'");
				//用户数据处理
				$jf = DB::fetch_first("SELECT * FROM ".DB::table('yinxingfei_zzza_rank')." WHERE zzza_uid = '$_G[uid]'");
				$zzza_count = $jf['cj_cs'];//用户摇奖次数
				$jf['zzza_lasttime'] = empty($jf['zzza_lasttime'])? 0 : $jf['zzza_lasttime'];
				$zzza_istime = $jf['zzza_lasttime'];//用户上次摇奖时间
				//判断用户今天是否参与过摇奖
				if(dgmdate($_G['timestamp'],'Ymd',$_G['setting']['timeoffset']) == $jf['zzza_lasttime']){
					$zzza_time = 1;//标记今天已经摇奖
				}else{
					$zzza_time = 0;//标记今天还没摇奖
				}
			}
			if ($zzza_time == 0){
				if($set['zzza_txwzsj'] != '3'){
					include template('yinxingfei_zzza:a');
				}else{
					$return = '';
				}
				return $return;
			}
		}else{
			if($set['zzza_wdlxs'] == '1' && $set['zzza_txwzsj'] != '3'){
				include template('yinxingfei_zzza:a');
			}else{
				$return = '';
			}
			return $return;
		}
	}
}

?>