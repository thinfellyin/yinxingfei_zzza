# yinxingfei_zzza 全量命名扫描报告

## 扫描目标

本轮扫描目标是规范重写版插件命名，避免旧插件缩写、运行时代码命名、Discuz 外部兼容名互相混杂。

## 扫描范围

- 根目录入口文件
- `controller/`
- `controller/admin/`
- `lib/`
- `table/`
- `template/`
- `static/js/`
- 四份 `discuz_plugin_yinxingfei_zzza_*.xml`
- 主要交付文档

## 处理原则

- Discuz 必需外部名不改；
- 数据表、XML 配置键、旧前台入口保持兼容；
- 运行时代码优先使用清晰英文全称；
- 旧缩写只作为兼容 wrapper 保留；
- 不为命名规范破坏旧链接、旧配置和后台 pmod。

## 本轮发现的问题

### 1. `fyb` 缩写混入运行时代码

旧版中 `fyb` 表示“风云榜”，但该缩写对后续维护不直观。此前运行时代码中存在：

- `zzza_leaderboard_service::fyb_top()`
- `zzza_leaderboard_service::fyb_days()`
- `table_yinxingfei_zzza_draw::fetch_recent_fyb()`
- `table_yinxingfei_zzza_draw::count_fyb_better_than()`
- `table_yinxingfei_zzza_draw::fetch_fyb_stat_by_uid()`
- 模板变量 `$zzza_fyb_days`、`$zzza_fyb_top`
- 排名数组键 `fyb`

### 2. 后台作废操作命名不够统一

后台抽奖记录控制器中方法名为 `void_refund()`，服务层为 `admin_void_success()`，含义接近但命名不统一。

### 3. 缺少命名规范文档

此前只有开发进度和验收文档，没有明确约束后续新增文件、类、方法、变量、日志事件、操作日志 action 的命名规则。

## 本轮规范结果

### 1. 风云榜命名规范化

新增并改用：

- `zzza_leaderboard_service::fengyun_top()`
- `zzza_leaderboard_service::fengyun_days()`
- `table_yinxingfei_zzza_draw::fetch_recent_fengyun()`
- `table_yinxingfei_zzza_draw::count_fengyun_better_than()`
- `table_yinxingfei_zzza_draw::fetch_fengyun_stat_by_uid()`
- 模板变量 `$zzza_fengyun_days`、`$zzza_fengyun_top`
- 排名数组键 `fengyun`

保留兼容 wrapper：

- `fyb_top()` → `fengyun_top()`
- `fyb_days()` → `fengyun_days()`
- `fetch_recent_fyb()` → `fetch_recent_fengyun()`
- `count_fyb_better_than()` → `count_fengyun_better_than()`
- `fetch_fyb_stat_by_uid()` → `fetch_fengyun_stat_by_uid()`

保留兼容变量别名：

- `$zzza_fyb_days = $zzza_fengyun_days`
- `$zzza_fyb_top = $zzza_fengyun_top`
- `$ranks['fyb'] = $ranks['fengyun']`

### 2. 后台作废操作命名统一

- 控制器方法从 `void_refund()` 改为 `void_success()`；
- 新写入操作日志 action 从 `draw_void_refund` 改为 `draw_void`；
- `draw_void_refund` 仍在 action 文案映射中保留，用于展示旧日志。

### 3. 新增命名规范文档

新增：

- `ZZZA_NAMING_CONVENTIONS.md`
- `ZZZA_NAMING_AUDIT.md`

后续开发必须按命名规范执行。

## 未修改的名称

以下名称虽不是最现代，但属于外部兼容或 Discuz 机制，不能随意改：

- `yinxingfei_zzza`
- `yinxingfei_zzza_hall`
- `yinxingfei_zzza_post`
- `yinxingfei_zzza_range`
- `yinxingfei_zzza_dengji`
- `zzza_fyb`
- `yinxingfei_zzza_fyb`
- `plugin_yinxingfei_zzza`
- `mobileplugin_yinxingfei_zzza`
- `table_yinxingfei_zzza_*`

## 当前版本

本轮命名规范化版本：`7.0.0-rc1-fix2`。
