# yinxingfei_zzza 命名规范

本文档用于约束 `yinxingfei_zzza` 重写版后续开发命名，避免旧版缩写、运行时代码命名、Discuz 外部入口名混杂。

## 1. 不允许随意修改的外部兼容名

以下名称属于 Discuz-X3.5 插件机制或已安装配置的一部分，必须保持兼容：

- 插件标识：`yinxingfei_zzza`
- 旧前台入口模块：`yinxingfei_zzza_hall`、`yinxingfei_zzza_post`
- 新前台入口模块：`hall`、`draw`、`mobile_hall`
- 后台 pmod：`yinxingfei_zzza_range`、`yinxingfei_zzza_dengji`、`yinxingfei_zzza_user`、`extend`、`admin_check`
- Discuz hook 类名：`plugin_yinxingfei_zzza`、`mobileplugin_yinxingfei_zzza`
- Discuz table 类名：`table_yinxingfei_zzza_*`
- 已进入 XML / 插件缓存的配置键：例如 `zzza_group`、`zzza_jifen`、`zzza_fyb`、`zzza_debug_log`
- 数据表名：`yinxingfei_zzza_draw`、`yinxingfei_zzza_user_stat`、`yinxingfei_zzza_reward_rule`、`yinxingfei_zzza_level_rule`、`yinxingfei_zzza_admin_log`

这些名称可以在内部封装，但不能直接重命名，否则会破坏 Discuz 插件安装、升级、后台配置或旧链接访问。

## 2. PHP 文件命名

运行时代码统一使用小写 snake_case：

- 服务类：`lib/zzza_draw_service.php`
- 工具类：`lib/zzza_date.php`
- 控制器：`controller/zzza_hall_controller.php`
- 后台控制器：`controller/admin/zzza_admin_reward_controller.php`
- Discuz table：`table/table_yinxingfei_zzza_draw.php`

不新增驼峰文件名，不新增拼音缩写文件名。

## 3. PHP 类命名

为了兼容 Discuz 老环境，不使用 namespace。内部类统一使用小写 snake_case 类名：

- `zzza_draw_service`
- `zzza_leaderboard_service`
- `zzza_admin_check_controller`
- `table_yinxingfei_zzza_draw`

不得新增无前缀类名，避免和 Discuz / 其它插件冲突。

## 4. 方法命名

方法统一使用 snake_case，并按“动作 + 对象 / 状态”表达：

- 查询：`fetch_by_uid_date()`、`fetch_fengyun_stat_by_uid()`
- 统计：`count_fengyun_better_than()`、`count_stale_processing()`
- 状态变更：`mark_success()`、`mark_failed()`、`mark_void()`
- 锁定：`lock_failed_for_compensation()`、`lock_success_for_void()`
- 服务动作：`draw_today()`、`admin_compensate_failed()`、`admin_void_success()`

旧缩写方法可以保留 wrapper，但新代码不得继续调用旧缩写方法。

## 5. 变量命名

模板变量统一使用 `zzza_` 前缀，业务含义使用英文全称：

- 推荐：`$zzza_fengyun_days`、`$zzza_fengyun_top`
- 不推荐：`$zzza_fyb_days`、`$zzza_fyb_top`

为了兼容旧模板或外部引用，可以保留 `$zzza_fyb_days` / `$zzza_fyb_top` 作为别名，但新模板应使用 `fengyun` 命名。

## 6. 业务缩写使用规则

- `zzza`：插件短前缀，允许使用。
- `uid`：Discuz 标准用户 ID，允许使用。
- `ip`：标准网络缩写，允许使用。
- `fyb`：旧版“风云榜”缩写，运行时代码中不再作为主命名使用，仅允许出现在：
  - 外部配置键 `zzza_fyb`
  - 旧表清理 `yinxingfei_zzza_fyb`
  - 兼容 wrapper，如 `fyb_top()` 调用 `fengyun_top()`
  - 历史文档描述旧版时

## 7. 状态命名

抽奖流水状态统一使用 `STATUS_*` 常量：

- `STATUS_PROCESSING`
- `STATUS_SUCCESS`
- `STATUS_FAILED`
- `STATUS_VOID`
- `STATUS_COMPENSATING`
- `STATUS_VOIDING`

数据库保存数字状态，页面展示由 `zzza_admin_helper::status_text()` 统一转换。

## 8. 操作日志命名

后台操作日志 action 使用小写 snake_case：

- `reward_rule_save`
- `level_rule_save`
- `user_stat_adjust`
- `draw_compensate`
- `draw_void`

旧 action `draw_void_refund` 仅保留展示兼容，不再作为新代码写入。

## 9. 调试日志事件命名

调试日志事件使用点分层级：

- `draw.request.start`
- `draw.request.rejected`
- `draw.award.generated`
- `draw.credit.failed`
- `credit.update.before`
- `credit.update.after`
- `admin.compensate.start`
- `admin.void.success`

不得使用中文事件名或随意拼音缩写。

## 10. 后续开发要求

每轮修改后必须：

1. 更新 `changed_files.txt`；
2. 更新 `ZZZA_REWRITE_PLAN_PROGRESS.md`；
3. 如涉及发布候选状态，更新 `ZZZA_RELEASE_NOTES.md`；
4. 执行 `php -l` 语法检查；
5. 确认四份 XML 版本号一致；
6. 不把内部命名优化扩散为外部入口破坏。
