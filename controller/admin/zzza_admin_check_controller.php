<?php
if(!defined('IN_DISCUZ') || !defined('IN_ADMINCP')) {
	exit('Access Denied');
}

class zzza_admin_check_controller {

	private $required_tables = array(
		'yinxingfei_zzza_draw' => array(
			'label' => '抽奖流水表',
			'fields' => array('id', 'uid', 'username', 'draw_date', 'award_points', 'credit_type', 'credit_name', 'status', 'credit_issued', 'task_type', 'task_required', 'task_finished', 'rule_id', 'error_message', 'ip', 'user_agent', 'created_at', 'updated_at'),
			'indexes' => array('PRIMARY', 'uk_uid_date', 'idx_date_status', 'idx_uid_status', 'idx_award_points'),
		),
		'yinxingfei_zzza_user_stat' => array(
			'label' => '用户统计表',
			'fields' => array('uid', 'username', 'total_points', 'draw_count', 'streak_days', 'max_streak_days', 'last_draw_date', 'last_draw_at', 'updated_at'),
			'indexes' => array('PRIMARY', 'idx_total_points', 'idx_draw_count', 'idx_streak_days'),
		),
		'yinxingfei_zzza_reward_rule' => array(
			'label' => '奖励规则表',
			'fields' => array('id', 'min_points', 'max_points', 'weight', 'enabled', 'display_order', 'created_at', 'updated_at'),
			'indexes' => array('PRIMARY', 'idx_enabled_order'),
		),
		'yinxingfei_zzza_level_rule' => array(
			'label' => '等级规则表',
			'fields' => array('id', 'level_no', 'level_name', 'min_draw_count', 'max_draw_count', 'icon', 'enabled', 'display_order'),
			'indexes' => array('PRIMARY', 'uk_level_no', 'idx_draw_range'),
		),
		'yinxingfei_zzza_admin_log' => array(
			'label' => '后台操作日志表',
			'fields' => array('id', 'admin_uid', 'admin_name', 'action', 'target_type', 'target_id', 'before_data', 'after_data', 'ip', 'created_at'),
			'indexes' => array('PRIMARY', 'idx_action_time', 'idx_admin_time', 'idx_target'),
		),
	);

	public function handle() {
		$op = trim((string)zzza_admin_helper::request('op', ''));
		if($op !== '') {
			$this->handle_repair($op);
			return;
		}
		$this->show();
	}

	private function show() {
		$checks = array_merge(
			$this->check_runtime(),
			$this->check_plugin_config(),
			$this->check_config_keys(),
			$this->check_xml_metadata(),
			$this->check_tables(),
			$this->check_business_data(),
			$this->check_files(),
			$this->check_legacy_residue()
		);
		$summary = $this->summary($checks);

		showtableheader('每日摇摇乐 - 系统自检');
		showtablerow('', array('width="180"', ''), array('插件版本', dhtmlspecialchars(ZZZA_VERSION)));
		showtablerow('', array(), array('检查时间', dgmdate(TIMESTAMP, 'Y-m-d H:i:s')));
		showtablerow('', array(), array('检查结果', $this->summary_html($summary)));
		showtablefooter();

		showtableheader('检查明细');
		showsubtitle(array('项目', '状态', '说明', '建议'));
		foreach($checks as $check) {
			showtablerow('', array('width="180"', 'width="80"', '', ''), array(
				dhtmlspecialchars($check['name']),
				$this->status_html($check['status']),
				dhtmlspecialchars($check['message']),
				dhtmlspecialchars($check['suggestion']),
			));
		}
		showtablefooter();

		$this->show_repair_tools();

		showtips('自检页默认只读取配置、表结构和关键数据，不会改动业务数据。下方“安全修复工具”只有管理员主动点击后才会执行修复动作。若出现“失败”，优先重新执行插件安装/升级脚本；若出现“警告”，通常表示配置未完成或暂时没有业务数据。');
	}

	private function check_runtime() {
		$items = array();
		$items[] = array(
			'name' => 'Discuz 入口常量',
			'status' => defined('IN_DISCUZ') ? 'ok' : 'fail',
			'message' => defined('IN_DISCUZ') ? 'IN_DISCUZ 已定义。' : 'IN_DISCUZ 未定义。',
			'suggestion' => defined('IN_DISCUZ') ? '' : '请通过 Discuz 插件后台进入。',
		);
		$items[] = array(
			'name' => '插件目录常量',
			'status' => (defined('ZZZA_PLUGIN_DIR') && is_dir(ZZZA_PLUGIN_DIR)) ? 'ok' : 'fail',
			'message' => defined('ZZZA_PLUGIN_DIR') ? ZZZA_PLUGIN_DIR : 'ZZZA_PLUGIN_DIR 未定义。',
			'suggestion' => (defined('ZZZA_PLUGIN_DIR') && is_dir(ZZZA_PLUGIN_DIR)) ? '' : '检查 lib/zzza_bootstrap.php 是否正确加载。',
		);
		$items[] = array(
			'name' => '积分接口',
			'status' => function_exists('updatemembercount') ? 'ok' : 'fail',
			'message' => function_exists('updatemembercount') ? 'updatemembercount 可用。' : 'updatemembercount 不可用。',
			'suggestion' => function_exists('updatemembercount') ? '' : '确认当前页面运行在 Discuz 环境内。',
		);
		return $items;
	}

	private function check_plugin_config() {
		$config = zzza_config::all();
		$credit_type = zzza_config::credit_type();
		$items = array();
		$items[] = array(
			'name' => '插件配置缓存',
			'status' => is_array($config) ? 'ok' : 'fail',
			'message' => is_array($config) ? '已读取插件配置缓存。' : '插件配置缓存读取失败。',
			'suggestion' => is_array($config) ? '' : '在后台保存一次插件设置并更新缓存。',
		);
		$debug_enabled = class_exists('zzza_debug_logger') && zzza_debug_logger::enabled();
		$items[] = array(
			'name' => '调试日志开关',
			'status' => $debug_enabled ? (zzza_debug_logger::is_log_writable() ? 'ok' : 'warn') : 'ok',
			'message' => $debug_enabled ? '已开启，日志路径：'.zzza_debug_logger::log_path() : '未开启。生产环境建议默认关闭，排查问题时临时开启。',
			'suggestion' => $debug_enabled && !zzza_debug_logger::is_log_writable() ? '请检查 data/log 目录或 yinxingfei_zzza.log 文件是否可写。' : '',
		);
		$items[] = array(
			'name' => '奖励积分类型',
			'status' => $credit_type > 0 ? 'ok' : 'fail',
			'message' => $credit_type > 0 ? '当前积分类型：extcredits'.$credit_type.' / '.zzza_config::credit_name() : '未配置有效积分类型。',
			'suggestion' => $credit_type > 0 ? '' : '在插件基础设置中选择一个有效积分类型。',
		);
		$credit_field = class_exists('zzza_draw_service') ? zzza_draw_service::credit_field($credit_type) : '';
		$items[] = array(
			'name' => '积分发放字段',
			'status' => $credit_field !== '' ? 'ok' : 'fail',
			'message' => $credit_field !== '' ? '发放/冲回统一使用字段 '.$credit_field.'。' : '无法生成 extcreditsN 积分字段。',
			'suggestion' => $credit_field !== '' ? '' : '检查 zzza_jifen 配置是否为 1~8 的 Discuz 扩展积分编号。',
		);
		$credit_ops = class_exists('zzza_draw_service') ? array(zzza_draw_service::CREDIT_OP_DRAW, zzza_draw_service::CREDIT_OP_COMPENSATE, zzza_draw_service::CREDIT_OP_VOID, zzza_draw_service::CREDIT_OP_ADMIN_ADJUST) : array();
		$credit_ops_valid = !empty($credit_ops);
		foreach($credit_ops as $op) {
			if(strlen($op) > 3 || !preg_match('/^[A-Z0-9]{1,3}$/', $op)) {
				$credit_ops_valid = false;
			}
		}
		$items[] = array(
			'name' => '积分日志操作码',
			'status' => $credit_ops_valid ? 'ok' : 'fail',
			'message' => $credit_ops_valid ? '当前操作码：'.implode(', ', $credit_ops).'，符合 Discuz common_credit_log.operation char(3) 限制。' : '积分日志操作码不符合 char(3) 限制。',
			'suggestion' => $credit_ops_valid ? '' : '操作码必须控制在 1~3 位大写字母/数字内，避免积分日志写入失败。',
		);
		$items[] = array(
			'name' => '积分结果校验',
			'status' => class_exists('zzza_draw_service') && method_exists('zzza_draw_service', 'fetch_member_credit_value') ? 'ok' : 'fail',
			'message' => class_exists('zzza_draw_service') && method_exists('zzza_draw_service', 'fetch_member_credit_value') ? '积分发放/补偿/冲回后会复查 common_member_count 中的 extcreditsN 实际值。' : '缺少积分结果校验方法。',
			'suggestion' => class_exists('zzza_draw_service') && method_exists('zzza_draw_service', 'fetch_member_credit_value') ? '' : '检查 lib/zzza_draw_service.php 是否为最新版本。',
		);
		$items[] = array(
			'name' => '允许参与用户组',
			'status' => count(zzza_config::allowed_groups()) > 0 ? 'ok' : 'warn',
			'message' => '已配置 '.count(zzza_config::allowed_groups()).' 个允许用户组。',
			'suggestion' => count(zzza_config::allowed_groups()) > 0 ? '' : '建议配置允许参与摇奖的用户组，否则普通用户可能无法参与。',
		);

		$task_required = max(0, zzza_config::get_int('zzza_ftyj', 1));
		$forum_count = count(zzza_config::task_forums());
		if($task_required <= 0) {
			$task_message = '当前未启用今日任务门槛。';
		} elseif($forum_count > 0) {
			$task_message = '今日任务已启用，限定统计 '.$forum_count.' 个版块。';
		} else {
			$task_message = '今日任务已启用，未选择任务版块，将按全站可见帖子统计。';
		}
		$items[] = array(
			'name' => '任务版块口径',
			'status' => 'ok',
			'message' => $task_message,
			'suggestion' => $task_required > 0 && $forum_count <= 0 ? '如只想统计指定版块，请在基础设置里选择任务版块；不选择则视为全站统计。' : '',
		);
		return $items;
	}

	private function check_config_keys() {
		$required = array(
			'zzza_group' => '允许参与用户组',
			'zzza_jifen' => '奖励积分类型',
			'zzza_ftyj' => '今日任务数量',
			'zzza_lx' => '今日任务类型',
			'zzza_yjfwsz' => '摇奖奖励模式',
			'zzza_wfdyjfw' => '兜底摇奖范围',
			'zzza_dbwz' => '顶部入口位置',
			'zzza_txwz' => 'PC 浮动提醒位置',
			'zzza_txwzsj' => '手机浮动提醒位置',
			'zzza_wdlxs' => '手机未登录提醒',
			'zzza_debug_log' => '调试日志开关',
		);
		$missing = array();
		foreach($required as $key => $label) {
			if(!zzza_config::has($key)) {
				$missing[] = $key.'('.$label.')';
			}
		}
		return array(array(
			'name' => '基础配置项',
			'status' => empty($missing) ? 'ok' : 'warn',
			'message' => empty($missing) ? '关键配置项已进入插件缓存。' : '缺少配置项：'.implode('，', $missing),
			'suggestion' => empty($missing) ? '' : '请在 Discuz 后台重新导入/升级新版 XML，或在插件设置页保存一次基础设置。',
		));
	}


	private function check_xml_metadata() {
		$items = array();
		$xml_files = array(
			'discuz_plugin_yinxingfei_zzza_SC_UTF8.xml',
			'discuz_plugin_yinxingfei_zzza_SC_GBK.xml',
			'discuz_plugin_yinxingfei_zzza_TC_UTF8.xml',
			'discuz_plugin_yinxingfei_zzza_TC_BIG5.xml',
		);
		$required_modules = array(
			'mobile' => '28',
			'yinxingfei_zzza_hook' => '11',
			'yinxingfei_zzza_range' => '3',
			'yinxingfei_zzza_user' => '3',
			'yinxingfei_zzza_dengji' => '3',
			'extend' => '3',
			'admin_check' => '3',
			'yinxingfei_zzza_hall' => '1',
			'yinxingfei_zzza_post' => '1',
			'hall' => '1',
			'draw' => '1',
			'mobile_hall' => '1',
		);

		foreach($xml_files as $xml_file) {
			$path = ZZZA_PLUGIN_DIR.'/'.$xml_file;
			if(!file_exists($path)) {
				$items[] = array(
					'name' => 'XML 元数据：'.$xml_file,
					'status' => 'fail',
					'message' => $xml_file.' 缺失。',
					'suggestion' => '请重新覆盖完整插件包，确保四份插件 XML 均存在。',
				);
				continue;
			}

			$xml = file_get_contents($path);
			$missing = array();
			foreach(array('installfile', 'uninstallfile', 'upgradefile') as $key) {
				if(strpos($xml, '<item id="'.$key.'">') === false) {
					$missing[] = $key;
				}
			}
			foreach($required_modules as $module => $type) {
				if(!$this->xml_has_module($xml, $module, $type)) {
					$missing[] = $module.'(type='.$type.')';
				}
			}
			if(strpos($xml, ZZZA_VERSION) === false) {
				$missing[] = 'version='.ZZZA_VERSION;
			}

			$items[] = array(
				'name' => 'XML 元数据：'.$xml_file,
				'status' => empty($missing) ? 'ok' : 'fail',
				'message' => empty($missing) ? '安装/升级脚本、版本号和模块声明完整。' : '缺失或不匹配：'.implode('，', $missing),
				'suggestion' => empty($missing) ? '' : '请重新导入新版 XML 或覆盖完整包，避免后台模块或前台入口不被 Discuz 识别。',
			);
		}
		return $items;
	}

	private function xml_has_module($xml, $module, $type) {
		$module = preg_quote($module, '/');
		$type = preg_quote($type, '/');
		$pattern = '/<item id="name"><!\[CDATA\['.$module.'\]\]><\/item>.*?<item id="type"><!\[CDATA\['.$type.'\]\]><\/item>/s';
		return preg_match($pattern, $xml) ? true : false;
	}

	private function check_tables() {
		$items = array();
		foreach($this->required_tables as $table => $meta) {
			if(!$this->table_exists($table)) {
				$items[] = array(
					'name' => $meta['label'],
					'status' => 'fail',
					'message' => DB::table($table).' 不存在。',
					'suggestion' => '重新执行插件升级脚本；若仍失败，再考虑重新安装插件。',
				);
				continue;
			}
			$missing_fields = $this->missing_fields($table, $meta['fields']);
			$missing_indexes = $this->missing_indexes($table, $meta['indexes']);
			$status = empty($missing_fields) && empty($missing_indexes) ? 'ok' : 'fail';
			$message = $status === 'ok' ? DB::table($table).' 结构完整。' : '缺失字段：'.implode(',', $missing_fields).'；缺失索引：'.implode(',', $missing_indexes);
			$items[] = array(
				'name' => $meta['label'],
				'status' => $status,
				'message' => $message,
				'suggestion' => $status === 'ok' ? '' : '重新执行 upgrade.php；新版升级脚本会尝试自动补齐缺失主键字段、普通字段和索引。',
			);
		}
		return $items;
	}

	private function check_business_data() {
		$items = array();
		$reward_count = $this->table_exists('yinxingfei_zzza_reward_rule') ? C::t('#yinxingfei_zzza#yinxingfei_zzza_reward_rule')->count_enabled_rules() : 0;
		$items[] = array(
			'name' => '可用奖励规则',
			'status' => $reward_count > 0 ? 'ok' : 'fail',
			'message' => '当前启用且权重大于 0 的奖励规则：'.$reward_count.' 条。',
			'suggestion' => $reward_count > 0 ? '' : '进入“摇奖奖励设置”至少配置一条可用规则。',
		);
		$level_count = $this->table_exists('yinxingfei_zzza_level_rule') ? C::t('#yinxingfei_zzza#yinxingfei_zzza_level_rule')->count_enabled_rules() : 0;
		$items[] = array(
			'name' => '可用等级规则',
			'status' => $level_count > 0 ? 'ok' : 'warn',
			'message' => '当前启用等级规则：'.$level_count.' 条。',
			'suggestion' => $level_count > 0 ? '' : '进入“摇摇乐等级参数”配置等级，否则等级显示会回退为默认文案。',
		);
		$draw_count = $this->table_exists('yinxingfei_zzza_draw') ? intval(DB::result_first('SELECT COUNT(*) FROM %t', array('yinxingfei_zzza_draw'))) : 0;
		$items[] = array(
			'name' => '抽奖流水数据',
			'status' => $draw_count > 0 ? 'ok' : 'warn',
			'message' => '当前抽奖流水：'.$draw_count.' 条。',
			'suggestion' => $draw_count > 0 ? '' : '新安装时没有流水属于正常现象。',
		);
		$stale_processing = $this->table_exists('yinxingfei_zzza_draw') ? C::t('#yinxingfei_zzza#yinxingfei_zzza_draw')->count_stale_processing(zzza_draw_service::processing_timeout_seconds()) : 0;
		$items[] = array(
			'name' => '超时处理中记录',
			'status' => $stale_processing > 0 ? 'warn' : 'ok',
			'message' => '当前超过 '.zzza_draw_service::processing_timeout_seconds().' 秒仍处于处理中的未发放记录：'.$stale_processing.' 条。',
			'suggestion' => $stale_processing > 0 ? '用户再次进入大厅时会自动把自己的超时处理中记录转为失败；管理员也可以在抽奖记录里核对后补偿。' : '',
		);
		$admin_processing = $this->table_exists('yinxingfei_zzza_draw') ? C::t('#yinxingfei_zzza#yinxingfei_zzza_draw')->count_admin_locked() : 0;
		$items[] = array(
			'name' => '后台处理锁定记录',
			'status' => $admin_processing > 0 ? 'warn' : 'ok',
			'message' => '当前处于后台补偿或作废冲回中的锁定记录：'.$admin_processing.' 条。',
			'suggestion' => $admin_processing > 0 ? '这类记录通常表示后台补偿或作废冲回过程中断，请在抽奖记录中核对用户积分后再人工处理。' : '',
		);
		return $items;
	}

	private function check_files() {
		$files = array(
			'hall.inc.php' => '新前台大厅入口',
			'draw.inc.php' => '新 AJAX 抽奖入口',
			'yinxingfei_zzza_hall.inc.php' => '兼容前台大厅入口',
			'yinxingfei_zzza_post.inc.php' => '兼容 AJAX 抽奖入口',
			'mobile.inc.php' => '手机端入口',
			'mobile_hall.inc.php' => '手机端显式前台入口',
			'yinxingfei_zzza_hook.class.php' => 'PC Hook',
			'mobile.class.php' => 'Mobile Hook',
			'template/hall.htm' => 'PC 大厅模板',
			'template/mobile.htm' => '手机大厅模板',
			'static/js/draw.js' => '抽奖前端脚本',
			'static/css/hall.css' => '大厅样式',
			'static/css/reminder.css' => '浮动提醒样式',
			'lib/zzza_debug_logger.php' => '调试日志工具',
			'ZZZA_REWRITE_PLAN_PROGRESS.md' => '开发进度文档',
		);
		$items = array();
		foreach($files as $file => $label) {
			$path = ZZZA_PLUGIN_DIR.'/'.$file;
			$items[] = array(
				'name' => $label,
				'status' => file_exists($path) ? 'ok' : 'fail',
				'message' => $file.(file_exists($path) ? ' 存在。' : ' 缺失。'),
				'suggestion' => file_exists($path) ? '' : '重新覆盖完整插件包。',
			);
		}
		return $items;
	}

	private function table_exists($table) {
		$row = DB::fetch_first("SHOW TABLES LIKE %s", array(DB::table($table)));
		return !empty($row);
	}

	private function missing_fields($table, $required) {
		$exists = array();
		$rows = DB::fetch_all('SHOW COLUMNS FROM %t', array($table));
		foreach((array)$rows as $row) {
			$exists[$row['Field']] = true;
		}
		$missing = array();
		foreach((array)$required as $field) {
			if(empty($exists[$field])) {
				$missing[] = $field;
			}
		}
		return $missing;
	}

	private function missing_indexes($table, $required) {
		$exists = array();
		$rows = DB::fetch_all('SHOW INDEX FROM %t', array($table));
		foreach((array)$rows as $row) {
			$exists[$row['Key_name']] = true;
		}
		$missing = array();
		foreach((array)$required as $index) {
			if(empty($exists[$index])) {
				$missing[] = $index;
			}
		}
		return $missing;
	}


	private function check_legacy_residue() {
		$legacy = array(
			'cron/cron_zzza_jl.php' => '旧版计划任务脚本，仍访问旧 rank/tj/fyb 表',
			'extend/sjbf/sjbf.extend.php' => '旧版备份恢复扩展，仍按旧表结构备份/恢复',
			'zzza_db.php' => '旧版备份扩展表清单',
			'yinxingfei_zzza_css' => '旧版 CSS 目录',
			'yinxingfei_zzza_js' => '旧版 JS 目录',
			'yinxingfei_zzza_img' => '旧版图片资源目录',
			'template/touch' => '旧版手机模板目录',
			'template/list_view' => '旧版排行模板片段目录',
			'template/yinxingfei_zzza_hall.htm' => '旧版 PC 大厅模板',
			'template/yinxingfei_zzza_zp.htm' => '旧版摇奖动画模板',
			'template/yinxingfei_zzza_tixing.htm' => '旧版浮动提醒模板',
		);
		$left = array();
		foreach($legacy as $file => $label) {
			if(file_exists(ZZZA_PLUGIN_DIR.'/'.$file)) {
				$left[] = $file;
			}
		}
		return array(array(
			'name' => '旧版残留文件',
			'status' => empty($left) ? 'ok' : 'warn',
			'message' => empty($left) ? '未检测到旧版运行时残留。' : '仍残留：'.implode('，', $left),
			'suggestion' => empty($left) ? '' : '建议按 removed_legacy_files.txt 删除旧文件，避免后续误触旧表逻辑。',
		));
	}


	private function show_repair_tools() {
		$base = ADMINSCRIPT.'?'.zzza_admin_helper::admin_url('admin_check');
		$actions = array(
			array(
				'title' => '补默认奖励/等级规则',
				'desc' => '仅当启用奖励规则或等级规则为空时补入默认规则；不会覆盖已有可用规则。',
				'op' => 'seed_defaults',
				'confirm' => '确认补入缺失的默认奖励规则和等级规则？',
			),
			array(
				'title' => '清理超时处理中记录',
				'desc' => '把超过处理超时时间且未发放积分的 PROCESSING 记录转为失败，方便后台核对后补偿。',
				'op' => 'fix_timeout_processing',
				'confirm' => '确认将超时处理中且未发放积分的记录转为失败？',
			),
			array(
				'title' => '重建用户统计',
				'desc' => '按成功抽奖流水重建 user_stat，用于修复后台作废/补偿/历史导入后的统计偏差。不会直接改 Discuz extcredits。',
				'op' => 'rebuild_user_stats',
				'confirm' => '确认按成功抽奖流水重建全部用户统计？',
			),
		);

		showtableheader('安全修复工具');
		showsubtitle(array('工具', '说明', '操作'));
		foreach($actions as $action) {
			$url = $base.'&op='.$action['op'].'&formhash='.FORMHASH;
			$link = '<a href="'.$url.'" onclick="return confirm(\''.dhtmlspecialchars($action['confirm']).'\');">执行</a>';
			showtablerow('', array('width="180"', '', 'width="80"'), array(
				dhtmlspecialchars($action['title']),
				dhtmlspecialchars($action['desc']),
				$link,
			));
		}
		showtablefooter();
	}

	private function handle_repair($op) {
		if(!checkformhash()) {
			cpmsg('表单校验失败，请刷新后重试。', '', 'error');
		}
		if($op === 'seed_defaults') {
			$this->repair_seed_defaults();
			return;
		}
		if($op === 'fix_timeout_processing') {
			$this->repair_timeout_processing();
			return;
		}
		if($op === 'rebuild_user_stats') {
			$this->repair_rebuild_user_stats();
			return;
		}
		cpmsg('未知修复操作。', zzza_admin_helper::admin_url('admin_check'), 'error');
	}

	private function repair_seed_defaults() {
		$before = array(
			'reward_enabled' => $this->table_exists('yinxingfei_zzza_reward_rule') ? C::t('#yinxingfei_zzza#yinxingfei_zzza_reward_rule')->count_enabled_rules() : 0,
			'level_enabled' => $this->table_exists('yinxingfei_zzza_level_rule') ? C::t('#yinxingfei_zzza#yinxingfei_zzza_level_rule')->count_enabled_rules() : 0,
		);
		$changed = array();
		$now = TIMESTAMP;
		if($this->table_exists('yinxingfei_zzza_reward_rule') && $before['reward_enabled'] <= 0) {
			DB::insert('yinxingfei_zzza_reward_rule', array('min_points' => 10, 'max_points' => 20, 'weight' => 80, 'enabled' => 1, 'display_order' => 10, 'created_at' => $now, 'updated_at' => $now));
			DB::insert('yinxingfei_zzza_reward_rule', array('min_points' => 20, 'max_points' => 30, 'weight' => 20, 'enabled' => 1, 'display_order' => 20, 'created_at' => $now, 'updated_at' => $now));
			$changed[] = '奖励规则';
		}
		if($this->table_exists('yinxingfei_zzza_level_rule') && $before['level_enabled'] <= 0) {
			DB::insert('yinxingfei_zzza_level_rule', array('level_no' => 1, 'level_name' => '1级', 'min_draw_count' => 0, 'max_draw_count' => 2, 'icon' => '', 'enabled' => 1, 'display_order' => 10));
			DB::insert('yinxingfei_zzza_level_rule', array('level_no' => 2, 'level_name' => '2级', 'min_draw_count' => 2, 'max_draw_count' => 3, 'icon' => '', 'enabled' => 1, 'display_order' => 20));
			DB::insert('yinxingfei_zzza_level_rule', array('level_no' => 3, 'level_name' => '3级', 'min_draw_count' => 3, 'max_draw_count' => 4, 'icon' => '', 'enabled' => 1, 'display_order' => 30));
			DB::insert('yinxingfei_zzza_level_rule', array('level_no' => 4, 'level_name' => '4级', 'min_draw_count' => 4, 'max_draw_count' => 5, 'icon' => '', 'enabled' => 1, 'display_order' => 40));
			DB::insert('yinxingfei_zzza_level_rule', array('level_no' => 5, 'level_name' => '5级', 'min_draw_count' => 5, 'max_draw_count' => 6, 'icon' => '', 'enabled' => 1, 'display_order' => 50));
			DB::insert('yinxingfei_zzza_level_rule', array('level_no' => 6, 'level_name' => '6级', 'min_draw_count' => 6, 'max_draw_count' => 7, 'icon' => '', 'enabled' => 1, 'display_order' => 60));
			DB::insert('yinxingfei_zzza_level_rule', array('level_no' => 7, 'level_name' => '7级', 'min_draw_count' => 7, 'max_draw_count' => 8, 'icon' => '', 'enabled' => 1, 'display_order' => 70));
			DB::insert('yinxingfei_zzza_level_rule', array('level_no' => 8, 'level_name' => '8级', 'min_draw_count' => 8, 'max_draw_count' => 9, 'icon' => '', 'enabled' => 1, 'display_order' => 80));
			DB::insert('yinxingfei_zzza_level_rule', array('level_no' => 9, 'level_name' => '9级', 'min_draw_count' => 9, 'max_draw_count' => 10, 'icon' => '', 'enabled' => 1, 'display_order' => 90));
			DB::insert('yinxingfei_zzza_level_rule', array('level_no' => 10, 'level_name' => '10级', 'min_draw_count' => 10, 'max_draw_count' => 11, 'icon' => '', 'enabled' => 1, 'display_order' => 100));
			DB::insert('yinxingfei_zzza_level_rule', array('level_no' => 11, 'level_name' => '11级', 'min_draw_count' => 11, 'max_draw_count' => 12, 'icon' => '', 'enabled' => 1, 'display_order' => 110));
			DB::insert('yinxingfei_zzza_level_rule', array('level_no' => 12, 'level_name' => '12级', 'min_draw_count' => 12, 'max_draw_count' => 13, 'icon' => '', 'enabled' => 1, 'display_order' => 120));
			DB::insert('yinxingfei_zzza_level_rule', array('level_no' => 13, 'level_name' => '13级', 'min_draw_count' => 13, 'max_draw_count' => 14, 'icon' => '', 'enabled' => 1, 'display_order' => 130));
			DB::insert('yinxingfei_zzza_level_rule', array('level_no' => 14, 'level_name' => '14级', 'min_draw_count' => 14, 'max_draw_count' => 15, 'icon' => '', 'enabled' => 1, 'display_order' => 140));
			DB::insert('yinxingfei_zzza_level_rule', array('level_no' => 15, 'level_name' => '15级', 'min_draw_count' => 15, 'max_draw_count' => 16, 'icon' => '', 'enabled' => 1, 'display_order' => 150));
			DB::insert('yinxingfei_zzza_level_rule', array('level_no' => 16, 'level_name' => '16级', 'min_draw_count' => 16, 'max_draw_count' => 17, 'icon' => '', 'enabled' => 1, 'display_order' => 160));
			DB::insert('yinxingfei_zzza_level_rule', array('level_no' => 17, 'level_name' => '17级', 'min_draw_count' => 17, 'max_draw_count' => 18, 'icon' => '', 'enabled' => 1, 'display_order' => 170));
			DB::insert('yinxingfei_zzza_level_rule', array('level_no' => 18, 'level_name' => '18级', 'min_draw_count' => 18, 'max_draw_count' => 19, 'icon' => '', 'enabled' => 1, 'display_order' => 180));
			DB::insert('yinxingfei_zzza_level_rule', array('level_no' => 19, 'level_name' => '19级', 'min_draw_count' => 19, 'max_draw_count' => 20, 'icon' => '', 'enabled' => 1, 'display_order' => 190));
			DB::insert('yinxingfei_zzza_level_rule', array('level_no' => 20, 'level_name' => '20级', 'min_draw_count' => 20, 'max_draw_count' => 999, 'icon' => '', 'enabled' => 1, 'display_order' => 200));
			$changed[] = '等级规则';
		}
		$after = array(
			'reward_enabled' => $this->table_exists('yinxingfei_zzza_reward_rule') ? C::t('#yinxingfei_zzza#yinxingfei_zzza_reward_rule')->count_enabled_rules() : 0,
			'level_enabled' => $this->table_exists('yinxingfei_zzza_level_rule') ? C::t('#yinxingfei_zzza#yinxingfei_zzza_level_rule')->count_enabled_rules() : 0,
		);
		zzza_admin_operation_service::log('system_repair_defaults', 'system', 'rules', $before, $after);
		zzza_debug_logger::log('admin.repair.seed_defaults', array('changed' => $changed, 'before' => $before, 'after' => $after));
		$message = empty($changed) ? '当前已有可用奖励规则和等级规则，无需补默认规则。' : '已补默认'.implode('、', $changed).'。';
		cpmsg($message, zzza_admin_helper::admin_url('admin_check'), 'succeed');
	}

	private function repair_timeout_processing() {
		if(!$this->table_exists('yinxingfei_zzza_draw')) {
			cpmsg('抽奖流水表不存在，不能清理。', zzza_admin_helper::admin_url('admin_check'), 'error');
		}
		$timeout = zzza_draw_service::processing_timeout_seconds();
		$deadline = max(0, TIMESTAMP - max(60, intval($timeout)));
		$before = C::t('#yinxingfei_zzza#yinxingfei_zzza_draw')->count_stale_processing($timeout);
		DB::query(
			'UPDATE %t SET status=%d, credit_issued=0, error_message=%s, updated_at=%d WHERE status=%d AND credit_issued=0 AND created_at>0 AND created_at<=%d',
			array('yinxingfei_zzza_draw', table_yinxingfei_zzza_draw::STATUS_FAILED, '管理员在系统自检中批量清理：处理超时，转为失败记录。', TIMESTAMP, table_yinxingfei_zzza_draw::STATUS_PROCESSING, $deadline)
		);
		$affected = DB::affected_rows();
		$after = C::t('#yinxingfei_zzza#yinxingfei_zzza_draw')->count_stale_processing($timeout);
		zzza_admin_operation_service::log('system_repair_timeout_processing', 'draw', 'processing', array('stale_before' => $before), array('affected' => $affected, 'stale_after' => $after));
		zzza_debug_logger::log('admin.repair.timeout_processing', array('stale_before' => $before, 'affected' => $affected, 'stale_after' => $after));
		cpmsg('已清理超时处理中记录：'.$affected.' 条。', zzza_admin_helper::admin_url('admin_check'), 'succeed');
	}

	private function repair_rebuild_user_stats() {
		if(!$this->table_exists('yinxingfei_zzza_user_stat') || !$this->table_exists('yinxingfei_zzza_draw')) {
			cpmsg('用户统计表或抽奖流水表不存在，不能重建。', zzza_admin_helper::admin_url('admin_check'), 'error');
		}
		$map = array();
		$stat_rows = DB::fetch_all('SELECT uid, username FROM %t', array('yinxingfei_zzza_user_stat'));
		foreach((array)$stat_rows as $row) {
			$map[intval($row['uid'])] = $row['username'];
		}
		$draw_rows = DB::fetch_all('SELECT uid, MAX(username) AS username FROM %t WHERE status=%d GROUP BY uid', array('yinxingfei_zzza_draw', table_yinxingfei_zzza_draw::STATUS_SUCCESS));
		foreach((array)$draw_rows as $row) {
			$uid = intval($row['uid']);
			if($uid && (!isset($map[$uid]) || $map[$uid] === '')) {
				$map[$uid] = $row['username'];
			}
		}
		$count = 0;
		foreach($map as $uid => $username) {
			if($uid > 0 && zzza_draw_service::rebuild_user_stat($uid, $username)) {
				$count++;
			}
		}
		zzza_admin_operation_service::log('system_rebuild_user_stats', 'user_stat', 'all', array(), array('count' => $count));
		zzza_debug_logger::log('admin.repair.rebuild_user_stats', array('count' => $count));
		cpmsg('已重建用户统计：'.$count.' 个用户。', zzza_admin_helper::admin_url('admin_check'), 'succeed');
	}

	private function summary($checks) {
		$summary = array('ok' => 0, 'warn' => 0, 'fail' => 0);
		foreach($checks as $check) {
			$status = isset($check['status']) ? $check['status'] : 'warn';
			if(!isset($summary[$status])) {
				$summary[$status] = 0;
			}
			$summary[$status]++;
		}
		return $summary;
	}

	private function summary_html($summary) {
		return '<span style="color:#090">正常 '.$summary['ok'].'</span> / <span style="color:#f60">警告 '.$summary['warn'].'</span> / <span style="color:#c00">失败 '.$summary['fail'].'</span>';
	}

	private function status_html($status) {
		if($status === 'ok') {
			return '<span style="color:#090;font-weight:700">正常</span>';
		}
		if($status === 'fail') {
			return '<span style="color:#c00;font-weight:700">失败</span>';
		}
		return '<span style="color:#f60;font-weight:700">警告</span>';
	}
}
?>
