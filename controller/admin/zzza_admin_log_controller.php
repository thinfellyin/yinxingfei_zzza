<?php
if(!defined('IN_DISCUZ') || !defined('IN_ADMINCP')) {
	exit('Access Denied');
}

class zzza_admin_log_controller {

	public function handle() {
		$op = trim((string)zzza_admin_helper::request('op', ''));
		if($op === 'compensate') {
			$this->compensate();
			return;
		}
		if($op === 'void') {
			$this->void_success();
			return;
		}
		$this->show();
	}

	private function compensate() {
		$id = intval(zzza_admin_helper::request('id', 0));
		if(!checkformhash()) {
			cpmsg('表单校验失败，请刷新后重试。', '', 'error');
		}
		$before = C::t('#yinxingfei_zzza#yinxingfei_zzza_draw')->fetch_by_id($id);
		$result = zzza_draw_service::admin_compensate_failed($id);
		if(empty($result['ok'])) {
			cpmsg($result['message'], '', 'error');
		}
		$after = C::t('#yinxingfei_zzza#yinxingfei_zzza_draw')->fetch_by_id($id);
		zzza_admin_operation_service::log('draw_compensate', 'draw', $id, $before, $after);
		cpmsg($result['message'], zzza_admin_helper::admin_url('extend'), 'succeed');
	}

	private function void_success() {
		$id = intval(zzza_admin_helper::request('id', 0));
		if(!checkformhash()) {
			cpmsg('表单校验失败，请刷新后重试。', '', 'error');
		}
		$before = C::t('#yinxingfei_zzza#yinxingfei_zzza_draw')->fetch_by_id($id);
		$result = zzza_draw_service::admin_void_success($id);
		if(empty($result['ok'])) {
			cpmsg($result['message'], '', 'error');
		}
		$after = C::t('#yinxingfei_zzza#yinxingfei_zzza_draw')->fetch_by_id($id);
		zzza_admin_operation_service::log('draw_void', 'draw', $id, $before, $after);
		cpmsg($result['message'], zzza_admin_helper::admin_url('extend'), 'succeed');
	}

	private function show() {
		$username = trim((string)zzza_admin_helper::request('username', ''));
		$date_text = trim((string)zzza_admin_helper::request('draw_date', ''));
		$status = zzza_admin_helper::request('status', '');
		$page = max(1, intval(zzza_admin_helper::request('page', 1)));
		$perpage = 20;
		$draw_date = $this->parse_date($date_text);
		$filters = array(
			'username' => $username,
			'draw_date' => $draw_date,
			'status' => $status === '' ? '' : intval($status),
		);
		$total = C::t('#yinxingfei_zzza#yinxingfei_zzza_draw')->count_admin_logs($filters);
		$rows = C::t('#yinxingfei_zzza#yinxingfei_zzza_draw')->fetch_admin_logs($filters, ($page - 1) * $perpage, $perpage);

		showformheader(zzza_admin_helper::admin_action('extend'));
		showtableheader('每日摇摇乐 - 抽奖记录筛选');
		showsetting('用户名', 'username', dhtmlspecialchars($username), 'text');
		showsetting('摇奖日期', 'draw_date', dhtmlspecialchars($date_text), 'text', '', 0, '格式：20260528 或 2026-05-28');
		showsetting('状态', array('status', array(
			array('', '全部'),
			array(table_yinxingfei_zzza_draw::STATUS_PROCESSING, '处理中'),
			array(table_yinxingfei_zzza_draw::STATUS_SUCCESS, '成功'),
			array(table_yinxingfei_zzza_draw::STATUS_FAILED, '失败'),
			array(table_yinxingfei_zzza_draw::STATUS_VOID, '作废'),
			array(table_yinxingfei_zzza_draw::STATUS_COMPENSATING, '补偿处理中'),
			array(table_yinxingfei_zzza_draw::STATUS_VOIDING, '作废处理中'),
		)), $status, 'select');
		showsubmit('searchsubmit', '搜索');
		showtablefooter();
		showformfooter();

		showtableheader('抽奖记录，共 '.$total.' 条');
		showsubtitle(array('ID', '用户', '日期', '奖励', '状态', '任务', '规则', 'IP', '时间', '错误信息', '操作'));
		if(empty($rows)) {
			showtablerow('', array(), array('暂无记录', '', '', '', '', '', '', '', '', '', ''));
		} else {
			foreach($rows as $row) {
				showtablerow('', array(), array(
					intval($row['id']),
					dhtmlspecialchars($row['username']).' (#'.intval($row['uid']).')',
					zzza_admin_helper::date_text($row['draw_date']),
					intval($row['award_points']).' '.dhtmlspecialchars($row['credit_name']),
					zzza_admin_helper::status_text($row['status']),
					intval($row['task_finished']).' / '.intval($row['task_required']),
					'#'.intval($row['rule_id']),
					dhtmlspecialchars($row['ip']),
					zzza_admin_helper::time_text($row['updated_at']),
					dhtmlspecialchars(cutstr($row['error_message'], 40)),
					$this->row_actions($row),
				));
			}
		}
		showtablefooter();

		$url = ADMINSCRIPT.'?'.zzza_admin_helper::admin_url('extend')
			.'&username='.rawurlencode($username)
			.'&draw_date='.rawurlencode($date_text)
			.'&status='.rawurlencode((string)$status);
		if($total > $perpage) {
			echo multi($total, $perpage, $page, $url);
		}

		$this->show_operation_logs();
	}

	private function row_actions($row) {
		$id = intval($row['id']);
		$base = ADMINSCRIPT.'?'.zzza_admin_helper::admin_url('extend');
		$links = array();
		if(intval($row['status']) == table_yinxingfei_zzza_draw::STATUS_FAILED && intval($row['credit_issued']) == 0) {
			$links[] = '<a href="'.$base.'&op=compensate&id='.$id.'&formhash='.FORMHASH.'" onclick="return confirm(\'确认补偿发放这条失败记录的积分？\');">补偿发放</a>';
		}
		if(intval($row['status']) == table_yinxingfei_zzza_draw::STATUS_SUCCESS && intval($row['credit_issued']) == 1) {
			$links[] = '<a href="'.$base.'&op=void&id='.$id.'&formhash='.FORMHASH.'" onclick="return confirm(\'确认作废这条成功记录，并从用户积分中冲回对应积分？\');">作废冲回</a>';
		}
		return $links ? implode(' | ', $links) : '-';
	}

	private function show_operation_logs() {
		$logs = C::t('#yinxingfei_zzza#yinxingfei_zzza_admin_log')->fetch_recent(20);
		showtableheader('最近 20 条后台操作日志');
		showsubtitle(array('ID', '管理员', '动作', '对象', 'IP', '时间', '变更摘要'));
		if(empty($logs)) {
			showtablerow('', array(), array('暂无记录', '', '', '', '', '', ''));
		} else {
			foreach($logs as $log) {
				showtablerow('', array(), array(
					intval($log['id']),
					dhtmlspecialchars($log['admin_name']).' (#'.intval($log['admin_uid']).')',
					dhtmlspecialchars(zzza_admin_operation_service::action_text($log['action'])),
					dhtmlspecialchars($log['target_type']).' #'.dhtmlspecialchars($log['target_id']),
					dhtmlspecialchars($log['ip']),
					zzza_admin_helper::time_text($log['created_at']),
					dhtmlspecialchars(cutstr($log['after_data'], 80)),
				));
			}
		}
		showtablefooter();
	}

	private function parse_date($date_text) {
		$date_text = trim((string)$date_text);
		if($date_text === '') {
			return 0;
		}
		$date_text = str_replace('-', '', $date_text);
		if(strlen($date_text) !== 8 || !is_numeric($date_text)) {
			return 0;
		}
		return intval($date_text);
	}
}
?>
