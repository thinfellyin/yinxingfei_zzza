<?php
if(!defined('IN_DISCUZ')) {
	exit('Access Denied');
}

class table_yinxingfei_zzza_draw extends discuz_table {

	const STATUS_PROCESSING = 0;
	const STATUS_SUCCESS = 1;
	const STATUS_FAILED = 2;
	const STATUS_VOID = 3;
	const STATUS_COMPENSATING = 4;
	const STATUS_VOIDING = 5;

	public function __construct() {
		$this->_table = 'yinxingfei_zzza_draw';
		$this->_pk = 'id';
		parent::__construct();
	}

	public function fetch_by_id($id) {
		return DB::fetch_first('SELECT * FROM %t WHERE id=%d', array($this->_table, intval($id)));
	}

	public function fetch_success_by_uid_asc($uid) {
		return DB::fetch_all('SELECT * FROM %t WHERE uid=%d AND status=%d ORDER BY draw_date ASC, id ASC', array(
			$this->_table,
			intval($uid),
			self::STATUS_SUCCESS,
		));
	}

	public function fetch_by_uid_date($uid, $draw_date) {
		return DB::fetch_first('SELECT * FROM %t WHERE uid=%d AND draw_date=%d', array(
			$this->_table,
			intval($uid),
			intval($draw_date),
		));
	}

	public function insert_draw($data) {
		$now = isset($data['created_at']) ? intval($data['created_at']) : TIMESTAMP;
		$insert = array(
			'uid' => intval($data['uid']),
			'username' => isset($data['username']) ? (string)$data['username'] : '',
			'draw_date' => intval($data['draw_date']),
			'award_points' => intval($data['award_points']),
			'credit_type' => intval($data['credit_type']),
			'credit_name' => isset($data['credit_name']) ? (string)$data['credit_name'] : '',
			'status' => isset($data['status']) ? intval($data['status']) : self::STATUS_PROCESSING,
			'credit_issued' => isset($data['credit_issued']) ? intval($data['credit_issued']) : 0,
			'task_type' => isset($data['task_type']) ? intval($data['task_type']) : 0,
			'task_required' => isset($data['task_required']) ? intval($data['task_required']) : 0,
			'task_finished' => isset($data['task_finished']) ? intval($data['task_finished']) : 0,
			'rule_id' => isset($data['rule_id']) ? intval($data['rule_id']) : 0,
			'error_message' => isset($data['error_message']) ? (string)$data['error_message'] : '',
			'ip' => isset($data['ip']) ? (string)$data['ip'] : '',
			'user_agent' => isset($data['user_agent']) ? (string)$data['user_agent'] : '',
			'created_at' => $now,
			'updated_at' => isset($data['updated_at']) ? intval($data['updated_at']) : $now,
		);
		return DB::insert($this->_table, $insert, true, false, true);
	}

	public function mark_success($id, $timestamp = 0) {
		return DB::update($this->_table, array(
			'status' => self::STATUS_SUCCESS,
			'credit_issued' => 1,
			'error_message' => '',
			'updated_at' => $timestamp ? intval($timestamp) : TIMESTAMP,
		), array('id' => intval($id)));
	}

	public function mark_failed($id, $message, $timestamp = 0) {
		return DB::update($this->_table, array(
			'status' => self::STATUS_FAILED,
			'credit_issued' => 0,
			'error_message' => cutstr((string)$message, 250, ''),
			'updated_at' => $timestamp ? intval($timestamp) : TIMESTAMP,
		), array('id' => intval($id)));
	}

	public function mark_void($id, $message = '', $timestamp = 0) {
		return DB::update($this->_table, array(
			'status' => self::STATUS_VOID,
			'credit_issued' => 0,
			'error_message' => $message ? cutstr((string)$message, 250, '') : '后台作废并冲回积分。',
			'updated_at' => $timestamp ? intval($timestamp) : TIMESTAMP,
		), array('id' => intval($id)));
	}

	public function mark_processing_timeout($id, $timeout_seconds = 600, $timestamp = 0) {
		$timestamp = $timestamp ? intval($timestamp) : TIMESTAMP;
		$deadline = max(0, $timestamp - max(60, intval($timeout_seconds)));
		DB::query(
			'UPDATE %t SET status=%d, credit_issued=0, error_message=%s, updated_at=%d WHERE id=%d AND status=%d AND created_at>0 AND created_at<=%d AND credit_issued=0',
			array(
				$this->_table,
				self::STATUS_FAILED,
				'摇奖请求处理超时，已自动转为失败记录。请管理员在抽奖记录中核对并补偿。',
				$timestamp,
				intval($id),
				self::STATUS_PROCESSING,
				$deadline,
			)
		);
		return DB::affected_rows();
	}

	public function lock_failed_for_compensation($id, $timestamp = 0) {
		$timestamp = $timestamp ? intval($timestamp) : TIMESTAMP;
		DB::query(
			'UPDATE %t SET status=%d, credit_issued=0, error_message=%s, updated_at=%d WHERE id=%d AND status=%d AND credit_issued=0',
			array(
				$this->_table,
				self::STATUS_COMPENSATING,
				'后台补偿发放处理中。',
				$timestamp,
				intval($id),
				self::STATUS_FAILED,
			)
		);
		return DB::affected_rows();
	}

	public function lock_success_for_void($id, $timestamp = 0) {
		$timestamp = $timestamp ? intval($timestamp) : TIMESTAMP;
		DB::query(
			'UPDATE %t SET status=%d, credit_issued=1, error_message=%s, updated_at=%d WHERE id=%d AND status=%d AND credit_issued=1',
			array(
				$this->_table,
				self::STATUS_VOIDING,
				'后台作废冲回处理中。',
				$timestamp,
				intval($id),
				self::STATUS_SUCCESS,
			)
		);
		return DB::affected_rows();
	}

	public function restore_success_after_void_failed($id, $message = '', $timestamp = 0) {
		$timestamp = $timestamp ? intval($timestamp) : TIMESTAMP;
		return DB::update($this->_table, array(
			'status' => self::STATUS_SUCCESS,
			'credit_issued' => 1,
			'error_message' => $message ? cutstr((string)$message, 250, '') : '后台作废冲回失败，记录已恢复为成功状态。',
			'updated_at' => $timestamp,
		), "id='".intval($id)."' AND status='".self::STATUS_VOIDING."' AND credit_issued='1'");
	}

	public function count_stale_processing($timeout_seconds = 600) {
		$deadline = max(0, TIMESTAMP - max(60, intval($timeout_seconds)));
		return intval(DB::result_first('SELECT COUNT(*) FROM %t WHERE status=%d AND credit_issued=0 AND created_at>0 AND created_at<=%d', array(
			$this->_table,
			self::STATUS_PROCESSING,
			$deadline,
		)));
	}

	public function count_admin_locked() {
		return intval(DB::result_first('SELECT COUNT(*) FROM %t WHERE status IN (%d, %d)', array(
			$this->_table,
			self::STATUS_COMPENSATING,
			self::STATUS_VOIDING,
		)));
	}


	public function count_admin_logs($filters = array()) {
		$where = $this->admin_where($filters);
		return intval(DB::result_first('SELECT COUNT(*) FROM %t WHERE 1 %i', array($this->_table, $where)));
	}

	public function fetch_admin_logs($filters = array(), $start = 0, $limit = 20) {
		$where = $this->admin_where($filters);
		return DB::fetch_all('SELECT * FROM %t WHERE 1 %i ORDER BY draw_date DESC, id DESC LIMIT %d, %d', array(
			$this->_table,
			$where,
			intval($start),
			intval($limit),
		));
	}

	private function admin_where($filters) {
		$where = '';
		if(isset($filters['uid']) && intval($filters['uid']) > 0) {
			$where .= ' AND uid='.intval($filters['uid']);
		}
		if(isset($filters['username']) && trim($filters['username']) !== '') {
			$where .= " AND username='".daddslashes(trim($filters['username']))."'";
		}
		if(isset($filters['draw_date']) && intval($filters['draw_date']) > 0) {
			$where .= ' AND draw_date='.intval($filters['draw_date']);
		}
		if(isset($filters['status']) && $filters['status'] !== '') {
			$where .= ' AND status='.intval($filters['status']);
		}
		return $where;
	}

	public function fetch_today_top($draw_date, $limit = 10) {
		return DB::fetch_all('SELECT * FROM %t WHERE draw_date=%d AND status=%d ORDER BY award_points DESC, updated_at ASC LIMIT %d', array(
			$this->_table,
			intval($draw_date),
			self::STATUS_SUCCESS,
			intval($limit),
		));
	}

	public function fetch_recent_fengyun($start_date, $end_date, $limit = 10) {
		return DB::fetch_all('SELECT uid, username, SUM(award_points) AS total_points, COUNT(*) AS draw_count FROM %t WHERE draw_date>=%d AND draw_date<=%d AND status=%d GROUP BY uid ORDER BY total_points DESC, draw_count DESC LIMIT %d', array(
			$this->_table,
			intval($start_date),
			intval($end_date),
			self::STATUS_SUCCESS,
			intval($limit),
		));
	}

	public function fetch_all_success_by_uid($uid, $start = 0, $limit = 20) {
		return DB::fetch_all('SELECT * FROM %t WHERE uid=%d AND status=%d ORDER BY draw_date DESC LIMIT %d, %d', array(
			$this->_table,
			intval($uid),
			self::STATUS_SUCCESS,
			intval($start),
			intval($limit),
		));
	}

	public function fetch_recent_success($limit = 10) {
		return DB::fetch_all('SELECT * FROM %t WHERE status=%d ORDER BY updated_at DESC, id DESC LIMIT %d', array(
			$this->_table,
			self::STATUS_SUCCESS,
			intval($limit),
		));
	}

	public function count_success_by_uid($uid) {
		return intval(DB::result_first('SELECT COUNT(*) FROM %t WHERE uid=%d AND status=%d', array(
			$this->_table,
			intval($uid),
			self::STATUS_SUCCESS,
		)));
	}

	public function count_month_success_by_uid($uid, $start_date, $end_date) {
		return intval(DB::result_first('SELECT COUNT(*) FROM %t WHERE uid=%d AND status=%d AND draw_date>=%d AND draw_date<=%d', array(
			$this->_table,
			intval($uid),
			self::STATUS_SUCCESS,
			intval($start_date),
			intval($end_date),
		)));
	}

	public function fetch_month_success_by_uid($uid, $start_date, $end_date) {
		$rows = DB::fetch_all('SELECT draw_date, award_points, updated_at FROM %t WHERE uid=%d AND status=%d AND draw_date>=%d AND draw_date<=%d ORDER BY draw_date ASC', array(
			$this->_table,
			intval($uid),
			self::STATUS_SUCCESS,
			intval($start_date),
			intval($end_date),
		));
		$map = array();
		foreach((array)$rows as $row) {
			$map[intval($row['draw_date'])] = $row;
		}
		return $map;
	}

	public function count_today_better_than($draw_date, $award_points, $updated_at) {
		return intval(DB::result_first('SELECT COUNT(*) FROM %t WHERE draw_date=%d AND status=%d AND (award_points>%d OR (award_points=%d AND updated_at<%d))', array(
			$this->_table,
			intval($draw_date),
			self::STATUS_SUCCESS,
			intval($award_points),
			intval($award_points),
			intval($updated_at),
		)));
	}

	public function count_fengyun_better_than($start_date, $end_date, $total_points, $draw_count) {
		// Discuz DB safecheck will reject "SELECT COUNT(*) FROM (SELECT ... GROUP BY ...)".
		// Keep the ranking rule unchanged, but count grouped rows in PHP after a safe aggregate query.
		$rows = DB::fetch_all('SELECT uid FROM %t WHERE draw_date>=%d AND draw_date<=%d AND status=%d GROUP BY uid HAVING SUM(award_points)>%d OR (SUM(award_points)=%d AND COUNT(*)>%d)', array(
			$this->_table,
			intval($start_date),
			intval($end_date),
			self::STATUS_SUCCESS,
			intval($total_points),
			intval($total_points),
			intval($draw_count),
		));
		return count($rows);
	}

	public function fetch_fengyun_stat_by_uid($uid, $start_date, $end_date) {
		return DB::fetch_first('SELECT uid, username, SUM(award_points) AS total_points, COUNT(*) AS draw_count FROM %t WHERE uid=%d AND draw_date>=%d AND draw_date<=%d AND status=%d GROUP BY uid', array(
			$this->_table,
			intval($uid),
			intval($start_date),
			intval($end_date),
			self::STATUS_SUCCESS,
		));
	}

	public function fetch_recent_fyb($start_date, $end_date, $limit = 10) {
		return $this->fetch_recent_fengyun($start_date, $end_date, $limit);
	}

	public function count_fyb_better_than($start_date, $end_date, $total_points, $draw_count) {
		return $this->count_fengyun_better_than($start_date, $end_date, $total_points, $draw_count);
	}

	public function fetch_fyb_stat_by_uid($uid, $start_date, $end_date) {
		return $this->fetch_fengyun_stat_by_uid($uid, $start_date, $end_date);
	}

}
?>
