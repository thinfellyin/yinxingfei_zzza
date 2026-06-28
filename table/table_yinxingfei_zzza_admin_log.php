<?php
if(!defined('IN_DISCUZ')) {
	exit('Access Denied');
}

class table_yinxingfei_zzza_admin_log extends discuz_table {

	public function __construct() {
		$this->_table = 'yinxingfei_zzza_admin_log';
		$this->_pk = 'id';
		parent::__construct();
	}

	public function insert_log($data) {
		$now = isset($data['created_at']) ? intval($data['created_at']) : TIMESTAMP;
		return DB::insert($this->_table, array(
			'admin_uid' => isset($data['admin_uid']) ? intval($data['admin_uid']) : 0,
			'admin_name' => isset($data['admin_name']) ? (string)$data['admin_name'] : '',
			'action' => isset($data['action']) ? cutstr((string)$data['action'], 50, '') : '',
			'target_type' => isset($data['target_type']) ? cutstr((string)$data['target_type'], 50, '') : '',
			'target_id' => isset($data['target_id']) ? cutstr((string)$data['target_id'], 50, '') : '',
			'before_data' => isset($data['before_data']) ? (string)$data['before_data'] : '',
			'after_data' => isset($data['after_data']) ? (string)$data['after_data'] : '',
			'ip' => isset($data['ip']) ? cutstr((string)$data['ip'], 45, '') : '',
			'created_at' => $now,
		), true);
	}

	public function count_logs($filters = array()) {
		$where = $this->build_where($filters);
		return intval(DB::result_first('SELECT COUNT(*) FROM %t WHERE 1 %i', array($this->_table, $where)));
	}

	public function fetch_logs($filters = array(), $start = 0, $limit = 20) {
		$where = $this->build_where($filters);
		return DB::fetch_all('SELECT * FROM %t WHERE 1 %i ORDER BY id DESC LIMIT %d, %d', array(
			$this->_table,
			$where,
			intval($start),
			intval($limit),
		));
	}

	public function fetch_recent($limit = 20) {
		return $this->fetch_logs(array(), 0, $limit);
	}

	private function build_where($filters) {
		$where = '';
		if(isset($filters['action']) && trim((string)$filters['action']) !== '') {
			$where .= " AND action='".daddslashes(trim((string)$filters['action']))."'";
		}
		if(isset($filters['admin_name']) && trim((string)$filters['admin_name']) !== '') {
			$where .= " AND admin_name='".daddslashes(trim((string)$filters['admin_name']))."'";
		}
		if(isset($filters['target_type']) && trim((string)$filters['target_type']) !== '') {
			$where .= " AND target_type='".daddslashes(trim((string)$filters['target_type']))."'";
		}
		if(isset($filters['target_id']) && trim((string)$filters['target_id']) !== '') {
			$where .= " AND target_id='".daddslashes(trim((string)$filters['target_id']))."'";
		}
		return $where;
	}
}
?>
