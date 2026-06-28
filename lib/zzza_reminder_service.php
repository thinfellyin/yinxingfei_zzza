<?php
if(!defined('IN_DISCUZ')) {
	exit('Access Denied');
}

class zzza_reminder_service {

	public static function usernav($position) {
		$position = intval($position);
		$config_position = zzza_config::get_int('zzza_dbwz', 0);
		if($config_position !== $position) {
			return '';
		}
		$text = trim((string)zzza_config::get('zzza_dbwznr', '每日摇摇乐'));
		if($text === '') {
			$text = '每日摇摇乐';
		}
		$color = self::safe_color(zzza_config::get('zzza_dbwzys', '#333333'), '#333333');
		$url = zzza_config::hall_url();
		return '<a href="'.self::escape($url).'" style="color:'.$color.';">'.self::escape($text).'</a>';
	}

	public static function footer($mobile = false) {
		global $_G;

		if(self::is_plugin_page()) {
			return '';
		}

		$mobile = $mobile ? true : false;
		$position = zzza_config::get_int($mobile ? 'zzza_txwzsj' : 'zzza_txwz', 3);
		if($position === 3) {
			return '';
		}

		$uid = zzza_security::uid();
		if(!$uid && $mobile && zzza_config::get_int('zzza_wdlxs', 1) === 2) {
			return '';
		}

		$state = self::build_state($mobile);
		return $mobile ? self::render_mobile($state, $position) : self::render_pc($state, $position);
	}

	private static function build_state($mobile = false) {
		$uid = zzza_security::uid();
		$hall_url = $mobile ? zzza_config::mobile_hall_url() : zzza_config::hall_url();
		$credit_name = zzza_config::credit_name();
		if($credit_name === '') {
			$credit_name = '积分';
		}

		$state = array(
			'uid' => $uid,
			'hall_url' => $hall_url,
			'credit_name' => $credit_name,
			'button_text' => '去摇奖',
			'button_href' => $hall_url,
			'button_disabled' => false,
			'title' => '每日摇摇乐',
			'message' => '每天来摇一摇，领取论坛奖励。',
			'meta' => '',
			'badge' => '摇',
			'status_class' => 'ready',
			'streak_days' => 0,
			'total_points' => 0,
		);

		if(!$uid) {
			$state['title'] = '每日摇摇乐';
			$state['message'] = '登录后即可参与每日摇奖。';
			$state['meta'] = '奖励：'.$credit_name;
			$state['button_text'] = '去看看';
			$state['status_class'] = 'guest';
			$state['badge'] = '摇';
			return $state;
		}

		if(!zzza_security::is_allowed_group()) {
			$state['title'] = '每日摇摇乐';
			$state['message'] = '当前用户组暂不能参与。';
			$state['button_text'] = '查看规则';
			$state['status_class'] = 'denied';
			$state['badge'] = '限';
			return $state;
		}

		$stat = C::t('#yinxingfei_zzza#yinxingfei_zzza_user_stat')->fetch_by_uid($uid);
		if(!$stat) {
			$stat = C::t('#yinxingfei_zzza#yinxingfei_zzza_user_stat')->create_if_missing($uid, zzza_security::username());
		}
		$state['streak_days'] = $stat ? intval($stat['streak_days']) : 0;
		$state['total_points'] = $stat ? intval($stat['total_points']) : 0;

		$draw = zzza_draw_service::today_draw($uid);
		if($draw && intval($draw['status']) == table_yinxingfei_zzza_draw::STATUS_SUCCESS) {
			$state['title'] = '今日已摇过';
			$state['message'] = '今天已领取 '.$draw['award_points'].' '.$credit_name.'，明天再来。';
			$state['meta'] = '连续 '.$state['streak_days'].' 天 · 累计 '.$state['total_points'].' '.$credit_name;
			$state['button_text'] = '查看榜单';
			$state['status_class'] = 'done';
			$state['badge'] = '✓';
			return $state;
		}

		$task = zzza_task_service::today_status($uid);
		if(empty($task['completed'])) {
			$label = self::task_type_label(isset($task['type']) ? $task['type'] : 0);
			$remaining = max(0, intval(isset($task['remaining']) ? $task['remaining'] : 0));
			$finished = max(0, intval(isset($task['finished']) ? $task['finished'] : 0));
			$required = max(0, intval(isset($task['required']) ? $task['required'] : 0));
			$state['title'] = '今日任务未完成';
			$state['message'] = '还差 '.$remaining.' 个'.$label.'，完成后可摇奖。';
			$state['meta'] = '已完成 '.$finished.' / '.$required;
			$state['button_text'] = '查看规则';
			$state['status_class'] = 'task';
			$state['badge'] = '!';
			return $state;
		}

		$state['title'] = '今日可以摇奖';
		$state['message'] = '任务已完成，现在可以领取今日奖励。';
		$state['meta'] = '连续 '.$state['streak_days'].' 天 · 累计 '.$state['total_points'].' '.$credit_name;
		$state['button_text'] = '立即摇奖';
		$state['status_class'] = 'ready';
		$state['badge'] = '摇';
		return $state;
	}

	private static function render_pc($state, $position) {
		$side = intval($position) === 1 ? 'left' : 'right';
		$close_id = 'zzzaReminderClosePc';
		$html = array();
		$html[] = '<link rel="stylesheet" type="text/css" href="source/plugin/yinxingfei_zzza/static/css/reminder.css?'.VERHASH.'" />';
		$html[] = '<div id="zzzaReminderPc" class="zzza-reminder zzza-reminder-pc zzza-reminder-'.$side.' zzza-reminder-'.self::escape($state['status_class']).'">';
		$html[] = '<button type="button" id="'.$close_id.'" class="zzza-reminder-close" aria-label="关闭">×</button>';
		$html[] = '<a class="zzza-reminder-badge" href="'.self::escape($state['hall_url']).'">'.self::escape($state['badge']).'</a>';
		$html[] = '<div class="zzza-reminder-main">';
		$html[] = '<div class="zzza-reminder-title">'.self::escape($state['title']).'</div>';
		$html[] = '<div class="zzza-reminder-message">'.self::escape($state['message']).'</div>';
		if($state['meta'] !== '') {
			$html[] = '<div class="zzza-reminder-meta">'.self::escape($state['meta']).'</div>';
		}
		$html[] = '<a class="zzza-reminder-button" href="'.self::escape($state['button_href']).'">'.self::escape($state['button_text']).'</a>';
		$html[] = '</div>';
		$html[] = '</div>';
		$html[] = '<script type="text/javascript">(function(){var b=document.getElementById("'.$close_id.'"),r=document.getElementById("zzzaReminderPc");if(b&&r){b.onclick=function(){r.style.display="none";};}})();</script>';
		return implode("\n", $html);
	}

	private static function render_mobile($state, $position) {
		$side = intval($position) === 1 ? 'left' : 'right';
		$html = array();
		$html[] = '<link rel="stylesheet" type="text/css" href="source/plugin/yinxingfei_zzza/static/css/reminder.css?'.VERHASH.'" />';
		$html[] = '<a class="zzza-reminder-mobile zzza-reminder-mobile-'.$side.' zzza-reminder-'.self::escape($state['status_class']).'" href="'.self::escape($state['hall_url']).'">';
		$html[] = '<span class="zzza-reminder-mobile-badge">'.self::escape($state['badge']).'</span>';
		$html[] = '<span class="zzza-reminder-mobile-text">'.self::escape($state['title']).'</span>';
		$html[] = '</a>';
		return implode("\n", $html);
	}

	private static function is_plugin_page() {
		$id = isset($_GET['id']) ? (string)$_GET['id'] : '';
		return strpos($id, 'yinxingfei_zzza') === 0;
	}

	private static function task_type_label($type) {
		$type = intval($type);
		if($type === 1) {
			return '主题';
		}
		if($type === 2) {
			return '回复';
		}
		return '帖子';
	}

	private static function safe_color($value, $default) {
		$value = trim((string)$value);
		if(preg_match('/^#[0-9a-fA-F]{3}([0-9a-fA-F]{3})?$/', $value)) {
			return $value;
		}
		return $default;
	}

	private static function escape($value) {
		return dhtmlspecialchars((string)$value);
	}
}
?>
