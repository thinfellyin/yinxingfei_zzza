<?php
if(!defined('IN_DISCUZ')) {
	exit('Access Denied');
}

class table_yinxingfei_zzza_user_stat extends discuz_table {

	public function __construct() {
		$this->_table = 'yinxingfei_zzza_user_stat';
		$this->_pk = 'uid';
		parent::__construct();
	}

	public function fetch_by_uid($uid) {
		return DB::fetch_first('SELECT * FROM %t WHERE uid=%d', array($this->_table, intval($uid)));
	}

	public function create_if_missing($uid, $username, $timestamp = 0) {
		$uid = intval($uid);
		$timestamp = $timestamp ? intval($timestamp) : TIMESTAMP;
		if(!$uid) {
			return false;
		}
		$exists = $this->fetch_by_uid($uid);
		if($exists) {
			return $exists;
		}
		DB::insert($this->_table, array(
			'uid' => $uid,
			'username' => (string)$username,
			'total_points' => 0,
			'draw_count' => 0,
			'streak_days' => 0,
			'max_streak_days' => 0,
			'last_draw_date' => 0,
			'last_draw_at' => 0,
			'updated_at' => $timestamp,
		), false, false, true);
		return $this->fetch_by_uid($uid);
	}

	public function update_after_draw($uid, $username, $award_points, $draw_date, $streak_days, $max_streak_days, $timestamp = 0) {
		$uid = intval($uid);
		$timestamp = $timestamp ? intval($timestamp) : TIMESTAMP;
		$this->create_if_missing($uid, $username, $timestamp);
		return DB::query('UPDATE %t SET username=%s, total_points=total_points+%d, draw_count=draw_count+1, streak_days=%d, max_streak_days=%d, last_draw_date=%d, last_draw_at=%d, updated_at=%d WHERE uid=%d', array(
			$this->_table,
			(string)$username,
			intval($award_points),
			intval($streak_days),
			intval($max_streak_days),
			intval($draw_date),
			$timestamp,
			$timestamp,
			$uid,
		));
	}


	public function replace_rebuilt_stat($uid, $data) {
		$uid = intval($uid);
		if(!$uid) {
			return false;
		}
		$update = array(
			'username' => isset($data['username']) ? (string)$data['username'] : '',
			'total_points' => max(0, intval(isset($data['total_points']) ? $data['total_points'] : 0)),
			'draw_count' => max(0, intval(isset($data['draw_count']) ? $data['draw_count'] : 0)),
			'streak_days' => max(0, intval(isset($data['streak_days']) ? $data['streak_days'] : 0)),
			'max_streak_days' => max(0, intval(isset($data['max_streak_days']) ? $data['max_streak_days'] : 0)),
			'last_draw_date' => max(0, intval(isset($data['last_draw_date']) ? $data['last_draw_date'] : 0)),
			'last_draw_at' => max(0, intval(isset($data['last_draw_at']) ? $data['last_draw_at'] : 0)),
			'updated_at' => TIMESTAMP,
		);
		$exists = $this->fetch_by_uid($uid);
		if($exists) {
			return DB::update($this->_table, $update, array('uid' => $uid));
		}
		$update['uid'] = $uid;
		return DB::insert($this->_table, $update, false, false, true);
	}

	public function update_admin_stat($uid, $data) {
		$uid = intval($uid);
		if(!$uid) {
			return false;
		}
		$update = array(
			'username' => isset($data['username']) ? (string)$data['username'] : '',
			'total_points' => max(0, intval($data['total_points'])),
			'draw_count' => max(0, intval($data['draw_count'])),
			'streak_days' => max(0, intval($data['streak_days'])),
			'max_streak_days' => max(0, intval($data['max_streak_days'])),
			'last_draw_date' => max(0, intval($data['last_draw_date'])),
			'last_draw_at' => max(0, intval($data['last_draw_at'])),
			'updated_at' => TIMESTAMP,
		);
		return DB::update($this->_table, $update, array('uid' => $uid));
	}

	public function fetch_total_top($limit = 10) {
		return DB::fetch_all('SELECT * FROM %t ORDER BY total_points DESC, last_draw_at ASC LIMIT %d', array(
			$this->_table,
			intval($limit),
		));
	}

	public function fetch_count_top($limit = 10) {
		return DB::fetch_all('SELECT * FROM %t ORDER BY draw_count DESC, last_draw_at ASC LIMIT %d', array(
			$this->_table,
			intval($limit),
		));
	}

	public function count_draw_count_better_than($draw_count, $last_draw_at) {
		return intval(DB::result_first('SELECT COUNT(*) FROM %t WHERE draw_count>%d OR (draw_count=%d AND last_draw_at<%d)', array(
			$this->_table,
			intval($draw_count),
			intval($draw_count),
			intval($last_draw_at),
		)));
	}

	public function fetch_streak_top($limit = 10) {
		return DB::fetch_all('SELECT * FROM %t ORDER BY streak_days DESC, last_draw_at ASC LIMIT %d', array(
			$this->_table,
			intval($limit),
		));
	}

	public function count_total_better_than($total_points, $last_draw_at) {
		return intval(DB::result_first('SELECT COUNT(*) FROM %t WHERE total_points>%d OR (total_points=%d AND last_draw_at<%d)', array(
			$this->_table,
			intval($total_points),
			intval($total_points),
			intval($last_draw_at),
		)));
	}

	public function count_streak_better_than($streak_days, $last_draw_at) {
		return intval(DB::result_first('SELECT COUNT(*) FROM %t WHERE streak_days>%d OR (streak_days=%d AND last_draw_at<%d)', array(
			$this->_table,
			intval($streak_days),
			intval($streak_days),
			intval($last_draw_at),
		)));
	}
}
?>
