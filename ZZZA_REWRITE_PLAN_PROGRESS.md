# yinxingfei_zzza 每日摇摇乐插件重写方案与开发进度

> 项目：Discuz-X3.5 插件 `yinxingfei_zzza`  
> 文档用途：记录最终重写方案、阶段任务、每轮开发进度、验收状态，防止后续开发遗漏。  
> 当前原则：允许推翻旧目录、旧代码、旧数据库；只保留“每日摇摇乐”的玩法功能与 Discuz-X3.5 插件运行机制。

---

## 0. 当前状态

| 项目 | 状态 |
|---|---|
| 最终方案确认 | 已确认 |
| 是否兼容旧代码 | 不兼容，允许重写 |
| 是否兼容旧表结构 | 不兼容，允许新建表 |
| 是否迁移旧数据 | 暂不迁移 |
| 是否保留玩法 | 保留 |
| 是否保留 Discuz 插件机制 | 必须保留 |
| 当前代码改动 | 已推进至 P5 第十五步：Discuz 积分日志 operation 长度修复，发布候选继续加固 |

---

## 1. 最终架构结论

最终采用：

```text
Discuz-X3.5 原生插件机制
+ 全新每日摇摇乐业务内核
+ 4 张核心数据表
+ Discuz table 层
+ 少量 Service 层
+ AJAX 抽奖
+ 唯一索引防重复领取
+ 统计数据可从抽奖流水重建
```

不采用：

```text
不在旧代码上修修补补；
不做独立 PHP 系统再嵌入 Discuz；
不引入 Composer；
不引入复杂 MVC 框架；
不做前后端完全分离；
不保留旧 time/rank/tj/fyb/fw/dj/kuozhan 表结构。
```

---

## 2. Discuz-X3.5 不能推翻的硬约束

即使全新重写，也必须遵守 Discuz 插件机制：

| 机制 | 要求 |
|---|---|
| 插件目录 | 必须在 `source/plugin/yinxingfei_zzza/` 下运行 |
| 插件 XML | 必须提供 `discuz_plugin_yinxingfei_zzza_SC_UTF8.xml` 等安装元数据 |
| 安装脚本 | 必须有 `install.php` |
| 卸载脚本 | 必须有 `uninstall.php` |
| 前台入口 | 通过 `plugin.php?id=yinxingfei_zzza:模块名` 访问 |
| Hook 类 | 使用 Discuz 插件类机制，如 `plugin_yinxingfei_zzza`、`mobileplugin_yinxingfei_zzza` |
| 模板 | 使用 Discuz 插件模板编译机制 |
| 配置 | 基础配置走 `$_G['cache']['plugin']['yinxingfei_zzza']` |
| 积分 | 继续走 Discuz 原生 `updatemembercount()` |
| 用户/版块/帖子 | 继续读取 Discuz 原有用户、用户组、版块、帖子数据 |

---

## 3. 保留的玩法功能清单

重写后必须保留这些玩法：

- 登录用户每日摇奖；
- 每人每天最多摇一次；
- 指定用户组允许参与；
- 指定用户组免发帖/回帖任务；
- 发主题任务；
- 回帖任务；
- 发主题或回帖任务；
- 指定版块统计任务；
- 积分类型可配置；
- 奖励区间可配置；
- 奖励概率/权重可配置；
- 摇奖成功后发放 Discuz 积分；
- 累计获得积分；
- 累计摇奖次数；
- 连续摇奖天数；
- 最高连续摇奖天数；
- 今日榜；
- 累计榜；
- 连续榜；
- 风云榜；
- 个人排名；
- PC 顶部入口；
- PC 浮动提醒；
- 手机端浮动提醒；
- 手机端页面；
- 未登录提醒开关；
- SEO 配置；
- 后台奖励规则管理；
- 后台等级规则管理；
- 后台用户数据查看/修正；
- 后台抽奖记录查看；
- 异常发放记录可追踪。

可以废弃或重做的旧功能：

- 旧扩展系统；
- 旧备份恢复扩展；
- 旧 jQuery 1.7.2 动画链路；
- 旧图片强绑定转盘结构；
- 旧进入大厅预生成积分逻辑；
- 旧 `MyISAM TYPE=` 表结构；
- 旧 SQL 到处拼接写法；
- 旧 `time/rank/tj/fyb` 多表交叉状态设计。

---

## 4. 新目录结构方案

建议最终目录：

```text
source/plugin/yinxingfei_zzza/
│
├── discuz_plugin_yinxingfei_zzza_SC_UTF8.xml
├── discuz_plugin_yinxingfei_zzza_SC_GBK.xml
├── discuz_plugin_yinxingfei_zzza_TC_UTF8.xml
├── discuz_plugin_yinxingfei_zzza_TC_BIG5.xml
├── install.php
├── uninstall.php
├── upgrade.php
├── index.htm
│
├── hall.inc.php
├── draw.inc.php
├── mobile.inc.php
├── yinxingfei_zzza.class.php
├── mobile.class.php
│
├── table/
│   ├── table_yinxingfei_zzza_draw.php
│   ├── table_yinxingfei_zzza_user_stat.php
│   ├── table_yinxingfei_zzza_reward_rule.php
│   └── table_yinxingfei_zzza_level_rule.php
│
├── lib/
│   ├── zzza_bootstrap.php
│   ├── zzza_config.php
│   ├── zzza_security.php
│   ├── zzza_date.php
│   ├── zzza_task_service.php
│   ├── zzza_reward_service.php
│   ├── zzza_draw_service.php
│   ├── zzza_leaderboard_service.php
│   ├── zzza_level_service.php
│   └── zzza_reminder_service.php
│
├── controller/
│   ├── zzza_hall_controller.php
│   ├── zzza_draw_controller.php
│   ├── zzza_mobile_controller.php
│   └── admin/
│       ├── zzza_admin_reward_controller.php
│       ├── zzza_admin_level_controller.php
│       ├── zzza_admin_user_controller.php
│       └── zzza_admin_log_controller.php
│
├── template/
│   ├── hall.htm
│   ├── mobile.htm
│   ├── reminder.htm
│   └── admin/
│       ├── reward.htm
│       ├── level.htm
│       ├── user.htm
│       └── log.htm
│
├── static/
│   ├── css/
│   │   ├── hall.css
│   │   ├── mobile.css
│   │   └── admin.css
│   ├── js/
│   │   ├── hall.js
│   │   ├── draw.js
│   │   └── admin.js
│   └── img/
│
└── lang/
    ├── SC_UTF8.php
    ├── SC_GBK.php
    ├── TC_UTF8.php
    └── TC_BIG5.php
```

说明：

- `hall.inc.php`：大厅入口；
- `draw.inc.php`：AJAX 摇奖提交入口；
- `mobile.inc.php`：手机端入口；
- `table/`：Discuz 原生 table 层；
- `lib/`：轻量服务层；
- `controller/`：入口控制层；
- `template/`：Discuz 模板；
- `static/`：新 CSS / JS / 图片；
- `lang/`：语言包。

---

## 5. 新数据库设计

### 5.1 抽奖流水表：`pre_yinxingfei_zzza_draw`

这是唯一事实来源。每个用户每天最多一条记录。

```sql
CREATE TABLE pre_yinxingfei_zzza_draw (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  uid MEDIUMINT(8) UNSIGNED NOT NULL,
  username VARCHAR(80) NOT NULL DEFAULT '',
  draw_date INT UNSIGNED NOT NULL,
  award_points INT UNSIGNED NOT NULL DEFAULT 0,
  credit_type TINYINT UNSIGNED NOT NULL DEFAULT 0,
  credit_name VARCHAR(50) NOT NULL DEFAULT '',
  status TINYINT UNSIGNED NOT NULL DEFAULT 0,
  credit_issued TINYINT UNSIGNED NOT NULL DEFAULT 0,
  task_type TINYINT UNSIGNED NOT NULL DEFAULT 0,
  task_required INT UNSIGNED NOT NULL DEFAULT 0,
  task_finished INT UNSIGNED NOT NULL DEFAULT 0,
  rule_id INT UNSIGNED NOT NULL DEFAULT 0,
  error_message VARCHAR(255) NOT NULL DEFAULT '',
  ip VARCHAR(45) NOT NULL DEFAULT '',
  user_agent VARCHAR(255) NOT NULL DEFAULT '',
  created_at INT UNSIGNED NOT NULL DEFAULT 0,
  updated_at INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uk_uid_date (uid, draw_date),
  KEY idx_date_status (draw_date, status),
  KEY idx_uid_status (uid, status),
  KEY idx_award_points (award_points)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
```

状态说明：

| status | 含义 |
|---:|---|
| 0 | 处理中 |
| 1 | 成功 |
| 2 | 失败 |
| 3 | 后台作废 |

关键约束：

```text
UNIQUE KEY uk_uid_date (uid, draw_date)
```

这条唯一索引负责从数据库层防止每日重复摇奖。

---

### 5.2 用户统计表：`pre_yinxingfei_zzza_user_stat`

统计表是可重建投影，可以从抽奖流水表重新生成。

```sql
CREATE TABLE pre_yinxingfei_zzza_user_stat (
  uid MEDIUMINT(8) UNSIGNED NOT NULL,
  username VARCHAR(80) NOT NULL DEFAULT '',
  total_points INT UNSIGNED NOT NULL DEFAULT 0,
  draw_count INT UNSIGNED NOT NULL DEFAULT 0,
  streak_days INT UNSIGNED NOT NULL DEFAULT 0,
  max_streak_days INT UNSIGNED NOT NULL DEFAULT 0,
  last_draw_date INT UNSIGNED NOT NULL DEFAULT 0,
  last_draw_at INT UNSIGNED NOT NULL DEFAULT 0,
  updated_at INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (uid),
  KEY idx_total_points (total_points),
  KEY idx_draw_count (draw_count),
  KEY idx_streak_days (streak_days)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
```

---

### 5.3 奖励规则表：`pre_yinxingfei_zzza_reward_rule`

```sql
CREATE TABLE pre_yinxingfei_zzza_reward_rule (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  min_points INT UNSIGNED NOT NULL DEFAULT 0,
  max_points INT UNSIGNED NOT NULL DEFAULT 0,
  weight INT UNSIGNED NOT NULL DEFAULT 0,
  enabled TINYINT UNSIGNED NOT NULL DEFAULT 1,
  display_order INT UNSIGNED NOT NULL DEFAULT 0,
  created_at INT UNSIGNED NOT NULL DEFAULT 0,
  updated_at INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_enabled_order (enabled, display_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
```

规则含义：

- 每条规则配置一个积分区间；
- `weight` 是抽中该区间的权重；
- 抽中区间后，再从 `min_points ~ max_points` 中随机一个积分值；
- 权重不要求总和等于 100，按总权重归一化处理。

---

### 5.4 等级规则表：`pre_yinxingfei_zzza_level_rule`

```sql
CREATE TABLE pre_yinxingfei_zzza_level_rule (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  level_no INT UNSIGNED NOT NULL,
  level_name VARCHAR(50) NOT NULL DEFAULT '',
  min_draw_count INT UNSIGNED NOT NULL DEFAULT 0,
  max_draw_count INT UNSIGNED NOT NULL DEFAULT 0,
  icon VARCHAR(100) NOT NULL DEFAULT '',
  enabled TINYINT UNSIGNED NOT NULL DEFAULT 1,
  display_order INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uk_level_no (level_no),
  KEY idx_draw_range (min_draw_count, max_draw_count)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
```

---

## 6. 核心业务流程

### 6.1 大厅访问流程

```text
用户访问 plugin.php?id=yinxingfei_zzza:hall
  ↓
检查登录状态
  ↓
检查用户组权限
  ↓
检查今日任务完成情况
  ↓
检查今日是否已摇
  ↓
查询用户统计
  ↓
查询排行榜
  ↓
渲染大厅页面
```

注意：

```text
进入大厅不再预生成中奖积分。
只有用户点击摇奖按钮时，才生成奖励并写入抽奖流水。
```

---

### 6.2 摇奖提交流程

```text
用户点击摇奖按钮
  ↓
AJAX POST plugin.php?id=yinxingfei_zzza:draw
  ↓
校验 FORMHASH
  ↓
检查登录状态
  ↓
检查用户组权限
  ↓
检查今日任务是否完成
  ↓
检查今天是否已有 draw 记录
  ↓
根据奖励规则生成中奖积分
  ↓
插入 draw 记录，依靠 uk_uid_date 防重复
  ↓
调用 updatemembercount() 发放 Discuz 积分
  ↓
更新 draw.status = 成功，credit_issued = 1
  ↓
更新 user_stat 累计积分、次数、连续天数
  ↓
返回 JSON
  ↓
前端播放动画并展示结果
```

---

### 6.3 防重复领取机制

防重复不靠 PHP 的 `if` 判断，靠数据库约束和状态机。

关键原则：

```text
1. 插入 draw 记录前，先完成权限和任务校验；
2. 每个 uid + draw_date 只能插入一条记录；
3. 插入成功才发积分；
4. 插入失败说明今日已摇过；
5. 发积分成功后才标记 credit_issued = 1；
6. 发积分失败则记录 status = 2 和 error_message。
```

---

## 7. 服务层分工

第一版只保留必要服务，不做过度工程化。

| 服务 | 文件 | 职责 |
|---|---|---|
| 配置服务 | `lib/zzza_config.php` | 读取 `$_G['cache']['plugin']` 配置，统一默认值 |
| 安全工具 | `lib/zzza_security.php` | formhash、intval、字符串过滤、权限辅助 |
| 日期工具 | `lib/zzza_date.php` | 今天、昨天、日期整型、连续天数判断 |
| 任务服务 | `lib/zzza_task_service.php` | 判断发主题/回帖任务完成情况 |
| 奖励服务 | `lib/zzza_reward_service.php` | 根据奖励规则生成中奖积分 |
| 抽奖服务 | `lib/zzza_draw_service.php` | 摇奖主流程、防重复、发积分、更新统计 |
| 榜单服务 | `lib/zzza_leaderboard_service.php` | 今日榜、累计榜、连续榜、风云榜、个人排名 |
| 等级服务 | `lib/zzza_level_service.php` | 根据累计摇奖次数匹配等级 |
| 提醒服务 | `lib/zzza_reminder_service.php` | PC / 手机浮动提醒判断和输出 |

---

## 8. Discuz table 层分工

使用 Discuz 原生 table 层，不自建复杂 Repository。

| Table 类 | 对应表 | 主要方法 |
|---|---|---|
| `table_yinxingfei_zzza_draw` | `yinxingfei_zzza_draw` | `fetch_by_uid_date()`、`insert_draw()`、`mark_success()`、`mark_failed()`、`fetch_today_top()`、`fetch_recent_fyb()` |
| `table_yinxingfei_zzza_user_stat` | `yinxingfei_zzza_user_stat` | `fetch_by_uid()`、`create_if_missing()`、`increase_after_draw()`、`fetch_total_top()`、`fetch_streak_top()` |
| `table_yinxingfei_zzza_reward_rule` | `yinxingfei_zzza_reward_rule` | `fetch_enabled_rules()`、`replace_rules()`、`validate_rules()` |
| `table_yinxingfei_zzza_level_rule` | `yinxingfei_zzza_level_rule` | `fetch_enabled_rules()`、`match_by_draw_count()`、`replace_rules()` |

---

## 9. 配置分工

### 9.1 继续走 Discuz pluginvar 的基础配置

这些配置保留在 XML / pluginvar：

- 允许参与用户组；
- 免任务用户组；
- 任务类型；
- 任务数量；
- 任务版块；
- 发放积分类型；
- 风云榜统计天数；
- PC 浮动提醒开关；
- 手机浮动提醒开关；
- 未登录是否显示提醒；
- SEO title；
- SEO keywords；
- SEO description；
- 大厅链接；
- 公告文案；
- 广告位开关/内容。

### 9.2 走自建表的复杂规则

这些不放 pluginvar：

- 奖励区间；
- 奖励权重；
- 等级规则；
- 抽奖流水；
- 用户统计。

---

## 10. 前端方案

### 10.1 大厅页面

保留玩法表达，重写页面结构：

- 用户信息卡；
- 今日任务卡；
- 摇奖主卡片；
- 今日结果区；
- 排行榜区；
- 我的统计区；
- 公告 / 广告区。

### 10.2 抽奖交互

采用 AJAX：

```text
点击摇奖按钮
  ↓
请求 draw.inc.php
  ↓
服务端返回中奖结果
  ↓
前端播放动画
  ↓
展示结果
```

要求：

- 不再使用老 `jQuery 1.7.2`；
- 尽量使用原生 JS；
- PC / 手机端样式响应式；
- 保留普通 POST 降级空间；
- 不在前端提前暴露中奖结果。

---

## 11. 后台方案

后台保留 4 个核心模块：

| 模块 | 作用 |
|---|---|
| 奖励规则 | 配置积分区间、权重、启用状态、排序 |
| 等级规则 | 配置等级名称、摇奖次数区间、图标 |
| 用户数据 | 查询用户统计、修正异常统计、查看用户记录 |
| 抽奖记录 | 查看每日流水、失败记录、发放状态、异常信息 |

基础配置继续使用 Discuz 插件变量页面，不单独做重复后台。

---

## 12. 开发阶段计划

### P0：新插件骨架与数据库

| 任务 | 状态 |
|---|---|
| 建立新目录结构 | 已完成 |
| 编写 `install.php` 新建 4 张核心表 | 已完成 |
| 编写 `uninstall.php` 删除新表 | 已完成 |
| 编写 XML 模块定义 | 暂缓 |
| 编写 bootstrap | 已完成 |
| 编写 4 个 table 类 | 已完成 |
| 保留/新增入口文件 | 已完成 |

验收标准：

```text
插件能在 Discuz-X3.5 后台安装；
新表创建成功；
前台入口能打开空白/占位页面；
无 PHP fatal error。
```

---

### P1：大厅、任务校验、抽奖主链

| 任务 | 状态 |
|---|---|
| 实现配置读取 | 未开始 |
| 实现用户组权限判断 | 未开始 |
| 实现任务校验 | 未开始 |
| 实现奖励生成 | 未开始 |
| 实现 AJAX draw 接口 | 未开始 |
| 实现 `updatemembercount()` 发积分 | 未开始 |
| 实现唯一索引防重复摇奖 | 未开始 |
| 实现抽奖成功/失败状态记录 | 未开始 |
| 实现大厅基础模板 | 未开始 |

验收标准：

```text
登录用户能打开大厅；
不符合用户组不能参与；
任务未完成不能摇奖；
任务完成后可摇奖；
摇奖成功能增加 Discuz 积分；
同一用户同一天重复点击不会重复发积分。
```

---

### P2：统计、连续天数、排行榜

| 任务 | 状态 |
|---|---|
| 更新用户累计积分 | 未开始 |
| 更新累计摇奖次数 | 未开始 |
| 更新连续摇奖天数 | 未开始 |
| 更新最高连续天数 | 未开始 |
| 今日榜 | 未开始 |
| 累计榜 | 未开始 |
| 连续榜 | 未开始 |
| 风云榜 | 未开始 |
| 个人排名 | 未开始 |
| 统计可重建逻辑预留 | 未开始 |

验收标准：

```text
摇奖后统计同步更新；
隔天连续摇奖能增加连续天数；
断签后连续天数重置；
排行榜数据正确；
风云榜按配置天数统计。
```

---

### P3：后台管理

| 任务 | 状态 |
|---|---|
| 奖励规则后台 | 未开始 |
| 奖励规则校验 | 未开始 |
| 等级规则后台 | 未开始 |
| 等级规则校验 | 未开始 |
| 用户数据查询 | 未开始 |
| 用户数据修正 | 未开始 |
| 抽奖记录查询 | 未开始 |
| 失败记录查看 | 未开始 |
| 后台 formhash 校验 | 未开始 |

验收标准：

```text
后台能新增/编辑/删除奖励规则；
后台能新增/编辑/删除等级规则；
后台能查询用户统计；
后台能查看抽奖流水；
后台提交均有 formhash 校验。
```

---

### P4：Hook、手机端、自适应 UI

| 任务 | 状态 |
|---|---|
| PC 顶部入口 hook | 未开始 |
| PC 浮动提醒 | 未开始 |
| 手机端 hook | 未开始 |
| 手机端大厅 | 未开始 |
| 响应式 CSS | 未开始 |
| 原生 JS 抽奖动画 | 未开始 |
| 未登录提醒 | 未开始 |
| 已摇过提醒 | 未开始 |
| 任务未完成提醒 | 未开始 |

验收标准：

```text
PC 端能看到入口和提醒；
手机端能看到入口和提醒；
大厅页面 PC / 手机显示正常；
抽奖动画可用；
不同状态提示正确。
```

---

### P5：异常处理、补偿、清理、打包

| 任务 | 状态 |
|---|---|
| 发积分失败记录 | 未开始 |
| 后台失败记录处理方案 | 未开始 |
| 重复提交测试 | 未开始 |
| 权限绕过测试 | 未开始 |
| SQL 注入风险自查 | 未开始 |
| 模板缓存测试 | 未开始 |
| 插件安装/卸载测试 | 未开始 |
| 旧文件清理 | 未开始 |
| 打包发布 | 未开始 |

验收标准：

```text
无明显安全风险；
无重复发积分；
安装、卸载、重新安装正常；
PC 和手机端主流程正常；
后台配置和前台表现一致。
```

---

## 13. 每轮开发完成后必须同步更新本文件

每完成一步，都必须在本文档追加一段：

```text
## 进度记录 - YYYY-MM-DD HH:mm

### 本轮目标
- ...

### 本轮完成
- ...

### 修改文件
- ...

### 验证结果
- ...

### 已知问题
- ...

### 下一步
- ...
```

同时更新对应阶段任务表的状态：

```text
未开始 / 进行中 / 已完成 / 暂缓 / 需复查
```

---

## 14. 开发纪律

1. 每轮改动都要说明属于 P0/P1/P2/P3/P4/P5 哪个阶段；
2. 不允许边做边悄悄改变玩法；
3. 不允许在前端提前暴露中奖结果；
4. 不允许绕过 `FORMHASH`；
5. 不允许只靠 PHP 判断防重复，必须依赖唯一索引；
6. 不允许把 SQL 散落在模板和入口文件里；
7. 不允许 PC 和 mobile 各写一套任务判断；
8. 不允许后台直接信任 `$_GET` / `$_POST`；
9. 不允许引入外部依赖导致 Discuz 插件安装复杂化；
10. 每轮开发完成后必须更新本文档。

---

## 15. 当前第一条进度记录

## 进度记录 - 2026-05-28

### 本轮目标

- 先把最终重写方案写入插件根目录 `.md` 文档；
- 作为后续开发进度同步记录文件；
- 暂不修改业务代码。

### 本轮完成

- 新增 `ZZZA_REWRITE_PLAN_PROGRESS.md`；
- 文档记录最终架构方案；
- 文档记录数据库设计；
- 文档记录开发阶段 P0-P5；
- 文档记录每轮开发更新格式；
- 文档记录开发纪律和不可遗漏清单。

### 修改文件

- `ZZZA_REWRITE_PLAN_PROGRESS.md`

### 验证结果

- 仅新增 Markdown 文档；
- 不影响现有插件运行；
- 不涉及数据库；
- 不涉及 PHP 业务逻辑。

### 已知问题

- 尚未开始重写代码；
- 尚未创建新表结构；
- 尚未改 XML、入口、table、service、template。

### 下一步

- 开始 P0：新插件骨架与数据库设计落地。


---

## 进度记录 - 2026-05-28 P0-第一步

### 本轮目标

- 开始 P0：落地全新插件骨架与数据库基础设施；
- 创建新的 4 张核心表安装/卸载脚本；
- 新增 Discuz 原生 table 层；
- 新增轻量 lib 服务骨架；
- 新增 hall / draw / mobile 新入口，并让旧入口壳转发到新入口；
- 暂时停止旧 hook 读取旧表，避免新表结构下触发 fatal；
- 同步更新本文档进度。

### 本轮完成

- `install.php` 已改为全新安装脚本：删除旧表并创建 `draw / user_stat / reward_rule / level_rule` 4 张核心表；
- `uninstall.php` 已改为清理新表，同时兼容清理旧废弃表；
- 新增 `upgrade.php` 占位，后续字段升级走幂等 SQL；
- 新增 `table/` 目录和 4 个 Discuz table 类；
- 新增 `lib/` 目录和配置、安全、日期、任务、奖励、抽奖、榜单、等级、提醒服务骨架；
- 新增 `controller/` 目录和大厅、抽奖、手机端控制器占位；
- 新增 `hall.inc.php`、`draw.inc.php` 新入口；
- 旧 `yinxingfei_zzza_hall.inc.php`、`yinxingfei_zzza_post.inc.php` 已改成兼容壳，分别转发到新 `hall.inc.php`、`draw.inc.php`；
- `mobile.inc.php` 已改为新手机端控制器入口；
- `yinxingfei_zzza_hook.class.php`、`mobile.class.php` 已改为安全占位，暂不再读取旧 `rank/time` 表；
- 新增 `template/hall.htm`、`template/mobile.htm` P0 占位模板；
- 新增 `static/`、`lang/`、`controller/admin/` 等目录占位。

### 修改文件

- `install.php`
- `uninstall.php`
- `upgrade.php`
- `zzza_version.php`
- `hall.inc.php`
- `draw.inc.php`
- `mobile.inc.php`
- `yinxingfei_zzza_hall.inc.php`
- `yinxingfei_zzza_post.inc.php`
- `yinxingfei_zzza_hook.class.php`
- `mobile.class.php`
- `table/table_yinxingfei_zzza_draw.php`
- `table/table_yinxingfei_zzza_user_stat.php`
- `table/table_yinxingfei_zzza_reward_rule.php`
- `table/table_yinxingfei_zzza_level_rule.php`
- `lib/zzza_bootstrap.php`
- `lib/zzza_config.php`
- `lib/zzza_security.php`
- `lib/zzza_date.php`
- `lib/zzza_task_service.php`
- `lib/zzza_reward_service.php`
- `lib/zzza_draw_service.php`
- `lib/zzza_leaderboard_service.php`
- `lib/zzza_level_service.php`
- `lib/zzza_reminder_service.php`
- `controller/zzza_hall_controller.php`
- `controller/zzza_draw_controller.php`
- `controller/zzza_mobile_controller.php`
- `template/hall.htm`
- `template/mobile.htm`
- `static/css/hall.css`
- `static/js/draw.js`
- `ZZZA_REWRITE_PLAN_PROGRESS.md`

### 验证结果

- 已对新增/修改的 PHP 文件做语法检查；
- 当前阶段只保证 P0 骨架无语法错误；
- 当前大厅和手机入口为占位页面；
- 当前抽奖接口返回 P0 未实现 JSON；
- 当前 hook 暂不输出浮动提醒，避免旧 SQL 访问已废弃表。

### 已知问题

- XML 模块定义本轮暂未大改，仍主要依靠旧模块名兼容壳运行；
- 正式抽奖、发积分、统计、排行榜、后台管理尚未接入；
- 当前包属于开发中 P0 快照，不建议作为生产可用版本直接上线。

### 下一步

- 进入 P1：实现配置读取、权限判断、任务校验、奖励生成、AJAX 抽奖、`updatemembercount()` 发积分、唯一索引防重复摇奖、成功/失败状态记录。

---

## 进度记录 - 2026-05-28 P1-第一步

### 本轮目标

- 进入 P1 主链第一段；
- 接入大厅页正式状态展示；
- 接入今日任务状态、今日是否已摇、我的累计统计；
- 接入奖励规则读取与兜底随机奖励；
- 接入 AJAX 抽奖入口；
- 接入 `FORMHASH` 校验、登录校验、用户组校验、任务校验；
- 接入 `updatemembercount()` 发放 Discuz 积分；
- 使用 `draw.uid + draw_date` 唯一索引防重复领取；
- 同步更新本文档进度。

### 本轮完成

- `zzza_draw_service::draw_today()` 已实现正式抽奖主流程；
- `zzza_draw_service::can_draw_today()` 已统一判断登录、用户组、今日记录、任务完成、积分类型；
- 今日抽奖采用“点击时生成奖励”，不再进入大厅预生成奖励；
- 抽奖前先插入 `yinxingfei_zzza_draw`，依赖 `uk_uid_date(uid, draw_date)` 防重复；
- 插入成功后调用 `updatemembercount()` 发放积分；
- 发放成功后更新 `draw.status=SUCCESS`、`credit_issued=1`；
- 发放失败时更新 `draw.status=FAILED` 并记录错误信息；
- 发放成功后更新 `yinxingfei_zzza_user_stat` 的累计积分、累计次数、连续天数、最高连续天数；
- `zzza_draw_controller` 已从 P0 占位 JSON 改为正式 AJAX 抽奖处理；
- `zzza_hall_controller` 已组装大厅所需变量：用户、任务、今日记录、我的统计、今日榜、累计榜、连续榜；
- `zzza_mobile_controller` 已同步接入同一套抽奖状态变量；
- `template/hall.htm` 已从 P0 占位页改为可操作大厅页；
- `template/mobile.htm` 已从 P0 占位页改为移动端基础可操作页；
- 新增 `static/js/draw.js` 处理 AJAX 抽奖、按钮禁用、成功/失败提示；
- 新增 `static/css/hall.css` 提供大厅基础视觉样式；
- `zzza_version.php` 更新为 `7.0.0-p1-step1`。

### 修改文件

- `lib/zzza_draw_service.php`
- `controller/zzza_draw_controller.php`
- `controller/zzza_hall_controller.php`
- `controller/zzza_mobile_controller.php`
- `template/hall.htm`
- `template/mobile.htm`
- `static/js/draw.js`
- `static/css/hall.css`
- `zzza_version.php`
- `ZZZA_REWRITE_PLAN_PROGRESS.md`

### 验证结果

- 已对 PHP 文件执行语法检查；
- 当前抽奖主链已具备基本闭环：校验 → 生成奖励 → 插入流水 → 发积分 → 更新统计 → 返回 JSON；
- 当前大厅可以展示任务状态、今日摇奖状态、我的统计和基础排行榜；
- 当前 AJAX 使用旧兼容入口 `plugin.php?id=yinxingfei_zzza:yinxingfei_zzza_post`，避免 XML 模块未完全重写时新 `draw` 模块不可访问。

### 已知问题

- 当前后台奖励规则、等级规则、用户数据、抽奖记录管理尚未重写；
- 当前 PC / 手机 hook 浮动提醒仍是占位，暂未恢复输出；
- 当前排行榜是基础查询版，尚未补充个人排名、风云榜和日历历史；
- 当前 UI 是基础可用版，后续还需要继续美化和贴近旧玩法视觉；
- 当前 `credit_issued` 与 `status` 的异常补偿需要后续后台记录页支持处理。

### 下一步

- 继续 P1/P2：补齐风云榜、个人排名、摇奖历史/日历、等级展示；
- 或进入 P3：先重写后台奖励规则和等级规则，方便运营配置奖励概率。

---

## 13. 开发进度记录：P1 第二步

### 时间

2026-05-28

### 本轮目标

在 P1 第一步“抽奖主链基础闭环”之上，继续补齐前台数据展示层：风云榜、个人排名、最近记录、本月日历、等级展示，并保持数据库仍为 4 张核心表，不新增排行榜缓存表。

### 本轮完成

- `zzza_leaderboard_service` 增加风云榜查询与个人排名计算：
  - 今日榜个人排名；
  - 累计榜个人排名；
  - 连续榜个人排名；
  - 近 N 天风云榜个人排名；
  - 近 N 天风云榜列表。
- 新增 `zzza_history_service`：
  - 最近摇奖记录；
  - 本月摇奖日历数据；
  - 本月已摇天数统计。
- `zzza_date` 增加日期格式化、日期增减、本月边界、近 N 天起始日期等工具方法。
- `table_yinxingfei_zzza_draw` 增加：
  - 按月读取用户成功摇奖记录；
  - 计算今日榜排名；
  - 计算风云榜排名；
  - 查询用户在风云榜统计周期内的数据。
- `table_yinxingfei_zzza_user_stat` 增加累计榜、连续榜个人排名计算方法。
- PC 大厅模板增加：
  - 我的排名；
  - 风云榜；
  - 最近摇奖记录；
  - 本月摇奖日历；
  - 当前等级展示。
- 手机端模板增加：
  - 当前等级；
  - 累计排名 / 连续排名；
  - 最近记录。
- `draw.js` 增强：抽奖成功后即时更新累计积分、累计次数、连续天数，并提示刷新后更新榜单和日历。
- `hall.css` 增强：补充风云榜、排名卡片、历史记录、本月日历、移动端排名展示样式。

### 本轮未做

- 后台奖励规则管理；
- 后台等级规则管理；
- 后台用户数据管理；
- 后台抽奖记录管理；
- PC / 手机浮动提醒 hook 正式接入；
- XML 模块定义深度清理。

### 验收重点

- 未摇奖用户进入大厅时，不应出现 PHP fatal；
- 已摇奖用户应显示今日中奖积分；
- 抽奖成功后用户统计应即时更新；
- 刷新后应能看到最近记录、本月日历、个人排名和榜单数据；
- 风云榜不依赖缓存表，直接从 `draw` 流水统计。


---

## 14. 开发进度记录：P3 第一步

### 时间

2026-05-28

### 本轮目标

进入后台管理第一轮，在不大改前台抽奖主链的前提下，重写旧后台模块，让运营可以开始维护新表体系下的奖励规则、等级规则、用户统计和抽奖流水。

### 本轮完成

- 新增 `zzza_admin_helper`：统一后台请求读取、日期格式化、状态文案、后台链接生成。
- 重写 `yinxingfei_zzza_range.inc.php`：改为薄入口，转发到 `zzza_admin_reward_controller`。
- 新增 `zzza_admin_reward_controller`：
  - 查看全部奖励规则；
  - 修改积分区间、权重、排序、启用状态；
  - 删除旧规则；
  - 添加新规则；
  - 保存时校验最高积分不能小于最低积分；
  - 保存时保证至少保留一条启用且权重大于 0 的规则。
- 重写 `yinxingfei_zzza_dengji.inc.php`：改为薄入口，转发到 `zzza_admin_level_controller`。
- 新增 `zzza_admin_level_controller`：
  - 查看全部等级规则；
  - 修改等级序号、名称、次数区间、图标、排序、启用状态；
  - 删除旧等级；
  - 添加新等级；
  - 保存时校验最大次数不能小于最小次数；
  - 保存时校验等级序号不能重复。
- 重写 `yinxingfei_zzza_user.inc.php`：改为薄入口，转发到 `zzza_admin_user_controller`。
- 新增 `zzza_admin_user_controller`：
  - 按用户名查询用户；
  - 自动初始化缺失的用户统计记录；
  - 查看当前等级；
  - 查看最近 10 条成功摇奖记录；
  - 修正累计积分、累计次数、连续天数、最高连续天数、最后摇奖日期和最后摇奖时间；
  - 保存时按“新累计积分 - 旧累计积分”同步调整 Discuz 积分。
- 重写 `extend.inc.php`：旧扩展系统在全新方案中废弃，本轮改为抽奖记录后台入口。
- 新增 `zzza_admin_log_controller`：
  - 支持按用户名筛选；
  - 支持按日期筛选；
  - 支持按状态筛选；
  - 分页展示抽奖流水；
  - 展示奖励积分、积分类型、任务完成数、命中规则、IP、时间、错误信息。
- `table_yinxingfei_zzza_draw` 增加后台流水统计和分页查询方法。
- `table_yinxingfei_zzza_user_stat` 增加后台统计修正方法。
- XML 中原“插件扩展”菜单调整为“抽奖记录”，配合 `extend.inc.php` 的新用途。

### 本轮未做

- 抽奖失败记录的后台补偿/重试；
- 单条抽奖记录作废并冲回积分；
- 后台操作日志表；
- PC / 手机浮动提醒 hook 正式接入；
- 后台页面进一步美化。

### 验收重点

- 后台“摇奖奖励设置”可以维护 `yinxingfei_zzza_reward_rule` 新表，不再访问旧 `yinxingfei_zzza_fw` 表；
- 后台“摇摇乐等级参数”可以维护 `yinxingfei_zzza_level_rule` 新表，不再访问旧 `yinxingfei_zzza_dj` 表；
- 后台“用户数据编辑”可以查询并修正新 `user_stat` 数据，不再访问旧 `rank` 表；
- 后台“抽奖记录”可以查看新 `draw` 流水，不再进入旧扩展系统；
- 所有后台入口均必须先经过 Discuz `IN_ADMINCP` 判断。

### 下一步

建议继续 P3 第二步：补充抽奖记录异常处理能力，包括失败记录补偿、作废成功记录并冲回积分、后台操作日志记录，避免运营时只能看不能处理异常。

---

## 15. 开发进度记录：P3 第二步

### 时间

2026-05-28

### 本轮目标

补齐后台异常处理闭环，让运营不只是查看抽奖流水，还能处理异常记录：失败记录可补偿发放，成功记录可作废并冲回积分，同时记录后台操作日志，便于后续追踪问题。

### 本轮完成

- 新增后台操作日志表 `yinxingfei_zzza_admin_log`：
  - 记录管理员 UID、用户名、动作、对象类型、对象 ID、变更前数据、变更后数据、IP、时间；
  - `install.php` 新装时创建；
  - `upgrade.php` 增加幂等创建 SQL，便于从上一轮包升级；
  - `uninstall.php` 卸载时同步清理。
- 新增 Discuz table 层 `table_yinxingfei_zzza_admin_log`：
  - 支持写入后台操作日志；
  - 支持分页/最近日志查询。
- 新增 `zzza_admin_operation_service`：
  - 统一写入后台操作日志；
  - 统一后台动作中文展示。
- `zzza_draw_service` 新增后台异常处理能力：
  - `admin_compensate_failed()`：对失败且未发放积分的记录执行补偿发放；
  - `admin_void_success()`：对已成功发放积分的记录执行作废并冲回积分；
  - `rebuild_user_stat()`：按成功抽奖流水重建用户统计投影，保证作废/补偿后累计积分、累计次数、连续天数、最高连续天数、最后摇奖时间重新一致。
- `table_yinxingfei_zzza_draw` 补充：
  - 按 ID 查询记录；
  - 按用户正序读取成功流水；
  - 作废记录时同步将 `credit_issued` 置回 0 并写入作废说明。
- `table_yinxingfei_zzza_user_stat` 补充：
  - `replace_rebuilt_stat()`，支持根据流水重建用户统计投影。
- 后台“抽奖记录”页面补充操作按钮：
  - 失败且未发放积分的记录显示“补偿发放”；
  - 成功且已发放积分的记录显示“作废冲回”；
  - 操作均校验 `formhash`。
- 后台“抽奖记录”页面底部新增最近 20 条后台操作日志。
- 后台保存奖励规则、等级规则、用户统计修正时同步写入后台操作日志。
- 修正抽奖发放逻辑对 0 积分奖励的处理：0 积分记录不调用 Discuz 积分接口，但仍可正常标记为成功并进入统计。

### 本轮未做

- PC / 手机浮动提醒 hook 正式接入；
- 后台操作日志独立筛选页；
- 后台操作日志详情展开查看；
- 前台 UI 深度美化；
- XML 菜单和语言包进一步整理。

### 验收重点

- 失败记录补偿发放后：
  - `draw.status` 应从失败变为成功；
  - `credit_issued` 应变为 1；
  - Discuz 用户积分应增加对应奖励积分；
  - 用户统计应按成功流水重建；
  - 后台操作日志应记录本次补偿。
- 成功记录作废冲回后：
  - `draw.status` 应变为作废；
  - `credit_issued` 应变为 0；
  - Discuz 用户积分应扣回对应奖励积分；
  - 用户统计应按剩余成功流水重建；
  - 后台操作日志应记录本次作废。
- 后台保存奖励规则、等级规则、用户统计修正时，应能在“最近 20 条后台操作日志”中看到记录。
- 从 P3 第一步包升级时，应执行 `upgrade.php`，确保新增的 `yinxingfei_zzza_admin_log` 表存在。

### 下一步

建议继续 P4：正式接入 PC / 手机浮动提醒 hook，并补齐移动端提醒和未登录/未完成任务/今日未摇的提醒状态，让插件入口提醒从安全占位恢复为可用状态。

---

## 16. 开发进度记录：P4 第一步

### 时间

2026-05-28

### 本轮目标

正式恢复 PC / 手机端 hook 浮动提醒能力，让插件不只是在大厅页可用，也能在站点公共页面自然露出入口，并根据登录、权限、任务、今日是否已摇显示不同提醒状态。

### 本轮完成

- 重写 `zzza_reminder_service`：
  - 顶部导航入口 `global_usernav_extra1~4` 继续按 `zzza_dbwz` 配置位置输出；
  - 修正顶部文字颜色配置读取，不再把颜色值错误当成完整 style 片段；
  - PC 端 `global_footer()` 正式输出浮动提醒；
  - 手机端 `global_footer_mobile()` 正式输出底部圆角浮动入口。
- PC 浮动提醒支持配置：
  - `zzza_txwz = 1` 左下角；
  - `zzza_txwz = 2` 右下角；
  - `zzza_txwz = 3` 不显示。
- 手机浮动提醒支持配置：
  - `zzza_txwzsj = 1` 左下角；
  - `zzza_txwzsj = 2` 右下角；
  - `zzza_txwzsj = 3` 不显示；
  - `zzza_wdlxs = 2` 时，未登录用户手机端不显示提醒。
- 提醒状态按新业务主链统一判断：
  - 未登录：提示登录后可参与；
  - 用户组无权限：提示当前用户组暂不能参与；
  - 今日任务未完成：提示剩余主题 / 回复 / 帖子数量；
  - 今日可摇奖：提示立即摇奖；
  - 今日已摇过：提示今日奖励、连续天数、累计积分。
- 新增 `static/css/reminder.css`：
  - PC 浮动卡片；
  - 手机端紧凑浮动按钮；
  - 已摇、未完成任务、未登录、无权限等状态分别使用不同视觉状态。
- 浮动提醒在插件自身页面自动隐藏，避免大厅页内重复出现浮层。
- 更新 `zzza_version.php` 到 `7.0.0-p4-step1`。

### 本轮未做

- 手机端大厅深度美化；
- PC 大厅 UI 深度美化；
- XML 菜单标题、模块名、语言包系统性整理；
- 顶部导航入口图标化；
- 提醒关闭状态持久化到 cookie/localStorage。

### 验收重点

- PC 页面底部应按配置显示左下角或右下角浮动提醒；
- 手机端页面底部应按配置显示左下角或右下角紧凑入口；
- 未登录、无权限、任务未完成、可摇奖、已摇过 5 种状态应有不同文案；
- 已摇过状态应显示今日中奖积分、连续天数、累计积分；
- 任务未完成状态应显示剩余数量；
- 插件大厅页自身不应再额外叠加浮动提醒；
- `zzza_txwz = 3` 或 `zzza_txwzsj = 3` 时对应端不显示提醒。

### 下一步

建议继续 P4 第二步：整理 XML 模块命名、旧入口兼容说明、语言包和前台模板细节，减少“旧模块名 + 新架构”混用造成的后续维护歧义。

---

## 17. 开发进度记录：P4 第二步 / P5 预备收口

### 时间

2026-05-28

### 本轮目标

整理插件发布与后台安装可见性，补齐系统自检入口，降低后续覆盖安装、升级、后台配置和排查问题时的断点风险。

### 本轮完成

- 新增后台模块入口：
  - `admin_check.inc.php`。
- 新增后台系统自检控制器：
  - `controller/admin/zzza_admin_check_controller.php`。
- 系统自检覆盖：
  - Discuz 运行入口常量；
  - 插件目录常量；
  - Discuz 积分接口 `updatemembercount()`；
  - 插件配置缓存；
  - 奖励积分类型；
  - 允许参与用户组；
  - 5 张核心表是否存在；
  - 核心字段是否完整；
  - 核心索引是否完整；
  - 可用奖励规则数量；
  - 可用等级规则数量；
  - 当前抽奖流水数量；
  - 前台入口、抽奖入口、手机入口、hook、模板、JS、CSS、开发进度文档等关键文件是否存在。
- 奖励规则 table 层新增：
  - `count_enabled_rules()`。
- 等级规则 table 层新增：
  - `count_enabled_rules()`。
- XML 元数据整理：
  - 四份 XML 版本号更新到 `7.0.0-p5-step1`；
  - 插件兼容版本标注更新为 X3~X3.5；
  - `datatables` 写入新架构 5 张表；
  - 后台模块新增“系统自检”；
  - 插件说明改为重写版能力描述。
- 更新 `zzza_version.php` 到 `7.0.0-p5-step1`。

### 本轮未做

- 暂未删除旧图片、旧 CSS、旧 JS、旧模板残留文件；
- 暂未把四份 XML 做完整语言本地化，只同步了元数据和模块；
- 暂未做提醒关闭 cookie/localStorage；
- 暂未做前台 UI 深度美化。

### 验收重点

- Discuz 后台插件配置页应出现“系统自检”模块；
- 点击系统自检后应能看到正常 / 警告 / 失败的汇总和明细；
- 新安装时没有抽奖流水显示“警告”属于正常；
- 若核心表、字段或索引缺失，应显示“失败”并提示重新执行安装/升级脚本；
- XML 中插件版本应显示为 `7.0.0-p5-step1`；
- PHP 语法检查应全部通过。

### 下一步

建议进入 P5 正式收口：清理旧资源残留、统一前台/手机端模板命名、补充最终验收清单，并准备一版可安装测试包。

---

## 18. 开发进度记录：P5 第二步 / 旧版残留清理与升级脚本加固

### 时间

2026-05-28

### 本轮目标

清理重写版已经不再使用的旧版运行时文件，避免旧计划任务、旧备份扩展、旧模板或旧静态资源在后续维护时误触旧表结构；同时增强升级脚本和系统自检，让覆盖升级后能及时发现旧残留。

### 本轮完成

- 删除旧版计划任务脚本：
  - `cron/cron_zzza_jl.php`。
- 删除旧版备份恢复扩展：
  - `extend/sjbf/`。
- 删除旧版备份表清单：
  - `zzza_db.php`。
- 删除旧版静态资源目录：
  - `yinxingfei_zzza_css/`；
  - `yinxingfei_zzza_js/`；
  - `yinxingfei_zzza_img/`。
- 删除旧版模板残留：
  - `template/touch/`；
  - `template/list_view/`；
  - `template/yinxingfei_zzza_hall.htm`；
  - `template/yinxingfei_zzza_rili_nav.htm`；
  - `template/yinxingfei_zzza_tixing.htm`；
  - `template/yinxingfei_zzza_zp.htm`。
- 新增删除清单：
  - `removed_legacy_files.txt`。
- 系统自检新增“旧版残留文件”检测：
  - 检测旧 cron、旧备份扩展、旧表清单、旧模板、旧静态资源目录；
  - 若增量覆盖后旧文件仍存在，自检显示警告并提示按 `removed_legacy_files.txt` 删除。
- `upgrade.php` 加固：
  - 幂等创建 5 张新核心表；
  - 在奖励规则表为空时补默认奖励规则；
  - 在等级规则表为空时补默认等级规则；
  - 清理旧计划任务记录 `cron_zzza_jl.php`。
- `install.php` 增加旧计划任务记录清理。
- 四份 XML 版本号更新到 `7.0.0-p5-step2`。
- `zzza_version.php` 更新到 `7.0.0-p5-step2`。

### 本轮未做

- 暂未清理 XML 内旧语言项，原因是这类旧语言项不参与运行，删除四种编码 XML 的收益小于风险；后续可在发布前单独做 XML 语言项精简。
- 暂未做前台 UI 深度美化。
- 暂未做提醒关闭 cookie/localStorage。

### 验收重点

- 完整包中不应再存在旧版 `cron/`、`extend/sjbf/`、`yinxingfei_zzza_css/`、`yinxingfei_zzza_js/`、`yinxingfei_zzza_img/`、`template/touch/` 等旧目录；
- 增量覆盖旧目录时，需要按 `removed_legacy_files.txt` 手动删除旧文件；
- 后台系统自检应新增“旧版残留文件”检查项；
- 如果旧残留仍存在，自检应显示警告而不是静默通过；
- `upgrade.php` 从任意前序重写快照升级时，应能补齐缺失的新表和默认规则；
- PHP 语法检查应全部通过。

### 下一步

建议继续 P5 第三步：最终验收清单、安装测试说明、发布前自检说明、前台/手机端细节微调，准备第一版可安装测试包。


---

## 19. 开发进度记录：P5 第三步 / 升级脚本幂等修复与安装验收文档

### 时间

2026-05-28

### 本轮目标

补强覆盖升级场景：当用户从中间重写快照或旧目录增量覆盖后，若核心表已经存在但缺字段、缺索引，升级脚本应能尽量自动修复，而不是只依赖系统自检提示失败。同时补充一份安装与验收清单，方便后续部署测试不遗漏。

### 本轮完成

- `upgrade.php` 进一步加固：
  - 保留“表不存在时创建”的幂等逻辑；
  - 新增表存在时的字段检测与字段补齐；
  - 新增索引检测与索引补齐；
  - 覆盖 5 张核心表：
    - `yinxingfei_zzza_draw`；
    - `yinxingfei_zzza_user_stat`；
    - `yinxingfei_zzza_reward_rule`；
    - `yinxingfei_zzza_level_rule`；
    - `yinxingfei_zzza_admin_log`。
- 系统自检提示文案更新：
  - 字段/索引缺失时，提示先执行新版 `upgrade.php`；
  - 明确新版升级脚本会尝试自动补齐缺失字段和索引。
- 新增安装与验收文档：
  - `ZZZA_INSTALL_TEST_CHECKLIST.md`。
- 四份 XML 版本号更新到 `7.0.0-p5-step3`。
- `zzza_version.php` 更新到 `7.0.0-p5-step3`。

### 本轮未做

- 未做旧数据迁移，仍按全新系统原则处理；
- 未做前台 UI 深度美化；
- 未做提醒关闭 cookie/localStorage。

### 验收重点

- 从前序重写包覆盖升级后，执行插件升级脚本应能补齐核心缺字段/缺索引；
- 后台系统自检若仍提示表结构失败，应优先检查数据库账号是否允许 `ALTER TABLE`；
- 根目录应存在 `ZZZA_INSTALL_TEST_CHECKLIST.md`；
- PHP 语法检查应全部通过。

### 下一步

建议继续 P5 第四步：发布前最终全量复查，重点检查 XML 配置项是否仍有无用旧项、前台 JS 是否需要兼容非 AJAX 场景、提醒是否需要支持用户手动关闭。


---

## 20. 开发进度记录：P5 第四步 / 发布前后台表单地址修复与发布说明补齐

### 时间

2026-05-28

### 本轮目标

进行发布前最终复查，重点检查后台模块在 Discuz AdminCP 下的表单提交、跳转链接、分页链接和操作链接是否符合 Discuz 原生后台函数要求，避免后台页面能打开但保存/筛选时提交到错误地址。

### 本轮发现

复查发现上一轮后台控制器统一调用 `showformheader(zzza_admin_helper::admin_url(...))`，而 `showformheader()` 内部会自动拼接 `ADMINSCRIPT.'?action='`。

旧 helper 返回的是 `action=plugins&operation=config...`，最终会变成：

```text
admin.php?action=action=plugins&operation=config...
```

这会导致后台奖励规则、等级规则、用户查询、抽奖记录筛选等表单提交地址错误。

### 本轮完成

- `lib/zzza_admin_helper.php` 新增：
  - `admin_action($pmod, $extra = '')`：用于 `showformheader()`；
  - `admin_url($pmod, $extra = '')`：继续用于 `cpmsg()`、分页、操作链接。
- 修复以下后台控制器的 `showformheader()` 调用：
  - `controller/admin/zzza_admin_reward_controller.php`；
  - `controller/admin/zzza_admin_level_controller.php`；
  - `controller/admin/zzza_admin_user_controller.php`；
  - `controller/admin/zzza_admin_log_controller.php`。
- 新增发布说明文档：
  - `ZZZA_RELEASE_NOTES.md`。
- 四份 XML 版本号更新到 `7.0.0-p5-step4`。
- `zzza_version.php` 更新到 `7.0.0-p5-step4`。
- `ZZZA_INSTALL_TEST_CHECKLIST.md` 版本号同步更新到 `7.0.0-p5-step4`。

### 本轮未做

- 未做旧数据迁移；
- 未做前台 UI 深度美化；
- 未做提醒关闭 cookie/localStorage。

### 验收重点

- 后台“摇奖奖励设置”保存后应回到正确后台模块；
- 后台“摇摇乐等级参数”保存后应回到正确后台模块；
- 后台“用户数据编辑”搜索和保存不应跳错地址；
- 后台“抽奖记录”筛选、分页、补偿发放、作废冲回应保持正确地址；
- PHP 语法检查应全部通过。

### 下一步

建议进入安装实测反馈阶段：将完整包部署到 Discuz-X3.5 测试站，按 `ZZZA_INSTALL_TEST_CHECKLIST.md` 完整走一遍安装、配置、前台摇奖、后台管理、系统自检。


---

## 21. 开发进度记录：P5 第五步 / XML 升级入口补齐与发布前复查

### 时间

2026-05-28

### 本轮目标

继续进行发布前复查，重点检查 Discuz 插件 XML 元数据、安装/升级/卸载脚本声明、版本号一致性和覆盖升级路径是否闭环。

### 本轮发现

复查发现上一轮虽然已经实现 `upgrade.php` 幂等升级脚本，但四份插件 XML 中只声明了 `installfile` 与 `uninstallfile`，未声明 `upgradefile`。

在 Discuz 后台执行插件升级时，XML 未声明升级脚本可能导致后台无法识别并调用新版 `upgrade.php`，从而影响覆盖升级时自动补表、补字段、补索引。

### 本轮完成

- 四份 XML 增加：
  - `upgradefile = upgrade.php`。
- 四份 XML 版本号更新到 `7.0.0-p5-step6`。
- `zzza_version.php` 更新到 `7.0.0-p5-step6`。
- `install.php` 顶部说明从“4 张核心表 + 日志表”修正为“5 张核心表”。
- `ZZZA_RELEASE_NOTES.md` 增加本轮发布说明。
- `ZZZA_INSTALL_TEST_CHECKLIST.md` 增加 XML 升级脚本声明验收项。

### 本轮未做

- 未做旧数据迁移；
- 未做前台 UI 深度美化；
- 未做提醒关闭 cookie/localStorage。

### 验收重点

- 四份 XML 均应包含 `installfile`、`uninstallfile`、`upgradefile`；
- Discuz 后台覆盖升级时应能识别并执行 `upgrade.php`；
- 安装脚本、升级脚本、卸载脚本应保持声明一致；
- PHP 语法检查应全部通过。

### 下一步

建议进入真实 Discuz-X3.5 测试站安装验证。如果实测出现后台安装、升级、自检或前台摇奖问题，再按测试反馈继续修复。


---

## 2026-05-28 P5 第六步：XML 基础配置项收敛与默认值加固

### 本轮目标

发布前继续复查插件安装后的可配置性，清理 XML 中已不再被新版运行时使用的旧变量，避免后台基础设置页继续显示旧转盘、旧广告、旧模板相关配置，降低误操作和维护噪音。

### 已完成

- 四份插件 XML 的版本号更新为 `7.0.0-p5-step6`。
- 四份插件 XML 的 `var` 配置块已收敛为新版运行时实际使用的基础配置项：
  - 允许参与用户组；
  - 奖励积分类型；
  - 今日任务类型 / 今日任务数量 / 任务版块 / 免任务用户组；
  - 无可用奖励规则时的兜底摇奖范围；
  - 顶部入口位置、文字、颜色；
  - 大厅链接；
  - 风云榜统计天数；
  - PC / 手机浮动提醒位置；
  - 手机未登录提醒。
- 清理 XML 中旧版前端不再使用的配置项，例如旧转盘字体、旧广告代码、旧大厅宽度/背景等，避免后台配置页误导。
- `zzza_config` 新增 `has()` 方法，用于区分“未导入配置项”和“管理员故意清空配置值”。
- `zzza_config::credit_type()` 默认兜底从 0 调整为 2，避免插件配置缓存尚未完整时直接判定为无效积分类型。
- `zzza_config::allowed_groups()` 在配置项不存在时兜底常见用户组 1~20；若后台已存在 `zzza_group` 且被管理员清空，则继续按“无用户组可参与”处理。
- 系统自检新增“基础配置项”检查，发现关键配置未进入插件缓存时给出升级 XML / 保存基础设置提示。

### 验证

- `php -l` 全部 PHP 文件通过。
- 四份 XML 均通过 XML 结构解析。
- 四份 XML 均包含 `installfile`、`uninstallfile`、`upgradefile`。

### 下一步建议

进入最终发布验收：按 `ZZZA_INSTALL_TEST_CHECKLIST.md` 在真实 Discuz-X3.5 UTF-8 环境执行安装、后台保存设置、前台摇奖、后台补偿/作废、卸载重装测试。

---

## 2026-05-28 / P5 第七步：升级脚本主键字段修复能力补强

### 本轮目标

继续做发布前稳定性复查，重点检查覆盖升级场景下的数据库结构自动修复能力。

### 本轮完成

- 加固 `upgrade.php`：
  - 新增主键存在性检测；
  - 新增主键字段缺失时的自动补字段逻辑；
  - 对 `draw / user_stat / reward_rule / level_rule / admin_log` 5 张核心表补齐主键字段修复入口；
  - 在表存在但主键字段缺失的极端覆盖升级场景下，升级脚本会尝试自动补齐基础结构。
- 后台“系统自检”提示更新：字段/索引缺失时明确提示新版 `upgrade.php` 会尝试补齐“主键字段、普通字段和索引”。
- 版本号更新为 `7.0.0-p5-step7`。

### 自检结果

- `php -l` 全部 PHP 文件通过。
- 4 份 XML 均可解析，且版本号、安装/卸载/升级脚本声明一致。

### 下一步建议

如继续推进，建议进行最终打包前的完整清单验收：核对 zip 内容、增量文件清单、旧残留删除清单、安装验收文档和发布说明一致性。

---

## 2026-05-28 / P5 第八步：任务版块空配置口径修复

### 本轮目标

继续进行发布前实质复查，重点检查管理员基础配置组合是否会导致前台主链被错误锁死。

### 本轮发现

上一版任务统计逻辑中，如果后台设置了“今日任务数量”但没有选择“任务版块”，`zzza_task_service` 会因为版块列表为空而直接返回 0。这样管理员只启用任务数量、未限定版块时，普通用户会永远无法完成任务，也就无法摇奖。

这个口径不合理。新版应定义为：

- 任务数量为 0：关闭任务门槛；
- 任务数量大于 0 且选择了任务版块：只统计所选版块；
- 任务数量大于 0 但未选择任务版块：按全站可见帖子统计。

### 本轮完成

- 修改 `lib/zzza_task_service.php`：
  - 未选择任务版块时，不再直接返回 0；
  - 改为统计全站 `forum_post` 中当前用户当天可见帖子；
  - 仍保留主题 / 回复 / 主题+回复三种任务类型口径。
- 修改后台“系统自检”：
  - 新增“任务版块口径”检查项；
  - 明确显示当前任务是关闭、限定版块统计，还是全站统计。
- 修改四份插件 XML：
  - “任务版块选择”说明改为“不选择版块时按全站可见帖子统计”。
- 版本号更新为 `7.0.0-p5-step8`。

### 自检结果

- `php -l` 全部 PHP 文件通过。
- 4 份 XML 均可解析，且版本号、安装/卸载/升级脚本声明一致。

### 下一步建议

建议进入真实 Discuz-X3.5 测试站安装验证：分别测试“任务数量为 0”、“任务数量 > 0 且不选版块”、“任务数量 > 0 且选择指定版块”三种口径。


## 2026-05-28 P5-step9：抽奖处理中超时保护

### 状态

已完成。

### 本轮目标

修复抽奖请求在 `PROCESSING` 阶段异常中断后，用户今天长期被“处理中”状态锁住的问题。

### 本轮完成

- `zzza_draw_service` 新增 600 秒处理中超时口径。
- 今日状态检查时，若发现当前用户今日记录仍为 `PROCESSING` 且超过超时阈值，会自动转为失败。
- 不在用户端自动重试发放，避免潜在重复发放积分。
- `table_yinxingfei_zzza_draw` 新增超时转失败和超时记录统计方法。
- 系统自检新增“超时处理中记录”检查项。
- 发布说明和安装验收清单已同步更新。

### 设计取舍

采用“自动转失败 + 后台补偿”的保守策略，而不是用户端自动重试。原因是异常中断可能发生在 Discuz 积分接口执行之后、状态写回之前，直接自动重试存在重复发放积分风险。

---

## 2026-05-28 P5-step10：后台补偿/作废并发保护

### 状态

已完成。

### 本轮目标

继续做发布前运行稳定性补强，重点处理后台抽奖记录操作在多管理员、重复点击或网络重试场景下的重复补偿、重复冲回风险。

### 本轮发现

上一版后台“补偿发放”和“作废冲回”在执行前会读取当前记录状态，但没有先把记录状态原子锁定。极端情况下，两个管理员同时点击同一条失败记录的“补偿发放”，可能出现两次调用 Discuz 积分接口的风险；同理，成功记录作废也存在重复冲回或状态互相覆盖的边界。

### 本轮完成

- `table_yinxingfei_zzza_draw` 新增两个后台处理中状态：
  - `STATUS_COMPENSATING = 4`：补偿发放处理中；
  - `STATUS_VOIDING = 5`：作废冲回处理中。
- `admin_compensate_failed()` 改为先执行条件更新锁定：
  - 只有 `status=FAILED && credit_issued=0` 的记录才能进入补偿处理中；
  - 锁定成功后才调用 Discuz 积分接口；
  - 锁定失败则提示记录已被其他管理员处理。
- `admin_void_success()` 改为先执行条件更新锁定：
  - 只有 `status=SUCCESS && credit_issued=1` 的记录才能进入作废处理中；
  - 冲回失败时自动恢复为成功状态，避免记录卡死。
- 后台抽奖记录筛选支持查看：
  - 补偿处理中；
  - 作废处理中。
- 后台状态文案增加：
  - 补偿处理中；
  - 作废处理中。
- 系统自检新增“后台处理锁定记录”检查，用于发现后台补偿/作废过程中断导致的锁定残留。
- 版本号更新为 `7.0.0-p5-step13`。

### 自检结果

- `php -l` 全部 PHP 文件通过。
- 4 份 XML 均可解析，且版本号、安装/卸载/升级脚本声明一致。

### 下一步建议

建议进入真实 Discuz-X3.5 测试站做后台并发操作验证：同一条失败记录连续点击两次“补偿发放”，应只允许第一次进入积分发放；同一条成功记录连续点击两次“作废冲回”，应只允许第一次进入冲回。


## 2026-05-28 P5 第十一步：发布候选入口模块显式化

### 本轮结论

发布前复查发现：新版前台同时保留 `hall/draw` 新入口与 `yinxingfei_zzza_hall/yinxingfei_zzza_post` 旧兼容入口，但 XML 里只显式声明了旧大厅入口，未显式声明抽奖提交兼容入口和新入口。Discuz `plugin.php` 在部分场景可按文件兜底加载，但发布候选版本不应依赖兜底行为。

### 已完成

- 四份 XML 新增显式前台模块：
  - `yinxingfei_zzza_post`：旧 AJAX 抽奖兼容入口；
  - `hall`：新大厅入口；
  - `draw`：新 AJAX 抽奖入口。
- 后台系统自检增加兼容入口文件检查：
  - `yinxingfei_zzza_hall.inc.php`；
  - `yinxingfei_zzza_post.inc.php`。
- 版本号更新为 `7.0.0-p5-step13`。
- 继续保留页面内默认抽奖地址 `plugin.php?id=yinxingfei_zzza:yinxingfei_zzza_post`，保证旧地址和已缓存页面兼容。

### 验收重点

- 后台重新导入/升级 XML 后，确认 `plugin.php?id=yinxingfei_zzza:yinxingfei_zzza_hall` 可打开大厅；
- 点击“开始摇奖”时，确认请求 `plugin.php?id=yinxingfei_zzza:yinxingfei_zzza_post` 不再依赖兜底模块加载；
- 可选验证新入口 `plugin.php?id=yinxingfei_zzza:hall` 与 `plugin.php?id=yinxingfei_zzza:draw` 也能被识别。


## P5 Step12 - XML 元数据自检补强

- 版本更新为：`7.0.0-p5-step13`。
- 后台“系统自检”新增四份 XML 元数据检查。
- 检查范围包括：`installfile`、`uninstallfile`、`upgradefile`、版本号、PC/手机 hook、后台模块、前台新旧入口模块。
- 目的：防止发布包中 XML 声明与实际入口文件不一致，导致 Discuz 后台模块或前台入口依赖兜底加载。
- 复检：PHP 语法检查全部通过；四份 XML 解析通过；模块文件静态映射检查通过。


## P5 第十三步：手机端显式前台入口补齐

- 版本更新为 `7.0.0-p5-step13`。
- 新增 `mobile_hall.inc.php`，作为手机端大厅的显式前台模块入口，转发到现有 `mobile.inc.php`。
- 四份 XML 新增 `mobile_hall` 前台模块，避免 `mobile.inc.php` 只有文件但没有可安装模块映射。
- 手机端浮动提醒默认跳转到 `plugin.php?id=yinxingfei_zzza:mobile_hall`；若管理员配置了自定义大厅链接，则继续尊重自定义链接。
- 系统自检新增 `mobile_hall` XML 模块检查和 `mobile_hall.inc.php` 文件检查。
- 已执行 PHP 语法检查和 XML 结构检查。


## P5 第十四步：Discuz 积分字段 key 口径修复

### 本轮发现

复查 Discuz-X3.5 源码后确认：`updatemembercount()` 的积分数组 key 必须是 `extcredits1`、`extcredits2` 这类字段名，而不是数字 `1`、`2`。上一版抽奖、后台补偿、作废冲回、用户统计修正虽然会进入成功流程，但传参为数字 key 时，Discuz 核心积分更新函数不会把它识别为有效扩展积分字段，存在“业务流水成功但用户积分未实际变化”的严重风险。

### 本轮完成

- `zzza_draw_service` 新增 `credit_field($credit_type)`，统一把配置里的积分编号转换为 `extcreditsN` 字段名。
- `zzza_draw_service` 新增 `update_discuz_credit()`，统一封装 Discuz 积分发放、冲回、后台修正。
- 抽奖成功发放积分、失败记录补偿发放、成功记录作废冲回全部改为使用 `extcreditsN` 字段名。
- 后台“用户数据编辑”里累计积分修正同步 Discuz 积分，也改为调用统一封装，避免再次传数字 key。
- 系统自检新增“积分发放字段”检查，显示当前实际使用的 `extcreditsN` 字段。
- 版本号更新为 `7.0.0-p5-step14`。

### 验收重点

- 完成一次真实摇奖后，确认用户对应 `common_member_count.extcreditsN` 实际增加。
- 对失败记录执行“补偿发放”后，确认同一字段实际增加。
- 对成功记录执行“作废冲回”后，确认同一字段实际扣回。
- 在“用户数据编辑”里修改累计积分后，确认 Discuz 积分同步变化。


## P5 第十五步：Discuz 积分日志 operation 长度修复

### 本轮发现

复查 Discuz-X3.5 `common_credit_log` 表结构后确认：`operation` 字段是 `char(3)`。上一版统一封装了 `updatemembercount()`，但传入的操作码仍存在长字符串，例如 `yinxingfei_zzza_draw`、`yinxingfei_zzza_admin_adjust`。在部分 MySQL 严格模式或日志写入场景下，可能造成积分日志写入失败，进而影响积分发放链路稳定性。

### 本轮完成

- `zzza_draw_service` 新增 4 个三位操作码常量：
  - `ZZD`：正常摇奖发放；
  - `ZZC`：后台失败记录补偿；
  - `ZZV`：后台成功记录作废冲回；
  - `ZZA`：后台用户统计修正。
- `update_discuz_credit()` 新增操作码归一化，强制控制为 1~3 位大写字母/数字。
- 正常抽奖、后台补偿、后台作废、后台用户积分修正均改为使用三位操作码。
- 后台系统自检新增“积分日志操作码”检查，确保不超过 `common_credit_log.operation char(3)` 限制。
- 版本号更新为 `7.0.0-p5-step18`。

### 验收重点

- 完成一次真实抽奖后，确认 `common_credit_log.operation` 写入 `ZZD`，且积分日志无 SQL 报错。
- 后台补偿失败记录后，确认操作码为 `ZZC`。
- 后台作废成功记录后，确认操作码为 `ZZV`。
- 后台用户数据编辑修正积分后，确认操作码为 `ZZA`。


## P5 第十六步：后台用户统计修正一致性保护

### 本轮发现

发布前复查发现：后台“用户数据编辑”中修正累计积分时，旧流程先保存插件统计，再尝试调用 Discuz 积分接口同步差额，并且没有处理积分接口失败结果。极端情况下，如果 Discuz 积分同步失败，插件 `user_stat.total_points` 会变成新值，但用户真实 `common_member_count.extcreditsN` 不变，形成统计与真实积分不一致。

### 本轮完成

- 调整 `zzza_admin_user_controller::save()` 保存顺序：
  - 先计算新旧累计积分差额；
  - 如果差额不为 0，先校验奖励积分类型；
  - 先调用统一封装 `zzza_draw_service::update_discuz_credit()` 同步 Discuz 用户积分；
  - 积分同步成功后，才保存插件用户统计；
  - 如果积分同步失败，直接提示错误，不保存插件统计。
- 避免后台人工修正造成“插件累计积分已变、Discuz 用户积分未变”的数据不一致。
- 版本号更新为 `7.0.0-p5-step18`。

### 验收重点

- 在“用户数据编辑”中修改累计积分，确认 Discuz 对应 `extcreditsN` 先发生差额变动，然后插件统计保存成功。
- 模拟无效积分类型或积分接口失败时，插件统计不应被保存为新值。
- 修改非积分字段且累计积分不变时，应正常保存统计，不调用积分同步。

---

## P5 第十七步：Discuz 积分真实变动校验

### 触发原因

发布前继续复查 Discuz-X3.5 源码后确认，`updatemembercount()` 本身不是稳定的布尔成功/失败接口，调用结果不能直接代表积分已经真实写入 `common_member_count`。

### 本轮修复

- 修改 `lib/zzza_draw_service.php`：
  - `update_discuz_credit()` 在调用前读取用户当前 `extcreditsN`；
  - 调用 `updatemembercount()` 后再次读取 `extcreditsN`；
  - 只有后置值等于前置值加本次积分变动值时，才返回成功；
  - 新增 `fetch_member_credit_value()`，统一读取 `common_member_count.extcreditsN`，并限制字段名只能是 `extcredits1~extcredits8`。
- 修改 `controller/admin/zzza_admin_check_controller.php`：
  - 系统自检新增“积分结果校验”。
- 更新版本号到 `7.0.0-p5-step18`。

### 验收重点

- 正常摇奖后，Discuz 用户真实积分必须增加；
- 后台补偿后，Discuz 用户真实积分必须增加；
- 后台作废冲回后，Discuz 用户真实积分必须扣回；
- 后台用户统计修正后，插件统计和 Discuz 用户真实积分必须一致；
- 如果积分真实值未变化，插件抽奖/补偿/修正流程不得继续标记为成功。

---

## P5 第十八步：系统自检修复工具 + 调试日志 + RC1 发布准备

### 本轮目标

进入 RC1 前最后一类“可定位、可修复、可验收”能力补齐。重点不是新增玩法，而是让真实 Discuz 环境安装后，管理员可以通过后台系统自检快速定位问题，并通过安全修复工具处理常见可恢复异常。

### 本轮完成

- 新增 `lib/zzza_debug_logger.php` 调试日志工具。
- XML 新增基础配置项 `zzza_debug_log`：
  - `0`：关闭，生产环境默认；
  - `1`：开启，排查问题时临时使用。
- 调试日志默认写入：`data/log/yinxingfei_zzza.log`。
- `lib/zzza_config.php` 新增 `debug_enabled()`。
- `lib/zzza_bootstrap.php` 引入调试日志工具。
- 抽奖主链新增关键日志：
  - 抽奖请求开始；
  - 权限/任务拒绝；
  - 奖励生成；
  - 抽奖流水插入；
  - 积分发放前后真实值；
  - 积分结果不匹配；
  - 抽奖成功/失败。
- 后台补偿、作废、用户统计修正新增关键日志。
- 后台“系统自检”新增：
  - 调试日志开关检查；
  - 日志路径与可写性检查；
  - 调试日志工具文件检查。
- 后台“系统自检”新增安全修复工具：
  - 补默认奖励/等级规则；
  - 清理超时处理中记录；
  - 按成功抽奖流水重建用户统计。
- 安全修复工具均要求 `FORMHASH`，且会写入后台操作日志和调试日志。
- 版本号更新为 `7.0.0-p5-step18`。

### 验收重点

- 后台基础设置中应出现“调试日志开关”。
- 调试日志关闭时，不应写入日志。
- 开启调试日志后，执行一次抽奖，应在 `data/log/yinxingfei_zzza.log` 看到 `draw.*` 和 `credit.*` 记录。
- 系统自检应显示调试日志状态和日志路径。
- 点击“补默认奖励/等级规则”时，只在缺少可用规则时补默认规则，不覆盖已有规则。
- 点击“清理超时处理中记录”时，只处理超时且未发放积分的 PROCESSING 记录。
- 点击“重建用户统计”时，只按成功抽奖流水重建插件统计，不直接改 Discuz 用户积分。

### 下一步

下一步建议进入 `7.0.0-rc1-fix1` 发布候选包整理：冻结功能，按 `ZZZA_INSTALL_TEST_CHECKLIST.md` 做真实 Discuz 环境验收。


---

## P5 第十九步：生成 7.0.0-rc1-fix1 发布候选包

### 本轮目标

冻结功能，生成第一版 RC1 发布候选包，用于真实 Discuz-X3.5 环境完整验收。

### 本轮完成

- 版本号从 `7.0.0-p5-step18` 更新为 `7.0.0-rc1-fix1`；
- 四份 XML 版本号同步更新；
- `zzza_version.php` 同步更新；
- `ZZZA_RELEASE_NOTES.md` 新增 RC1 发布候选说明；
- `ZZZA_INSTALL_TEST_CHECKLIST.md` 新增 RC1 发布候选附加验收清单；
- 新增 `ZZZA_RC1_ACCEPTANCE_REPORT.md`，用于记录真实环境验收结果；
- 生成 RC1 完整包和 RC1 增量包。

### 验收重点

- 全新安装、覆盖升级、后台系统自检、前台真实抽奖、Discuz 积分真实变动、手机端入口、后台补偿/作废、卸载清理。

### 当前状态

`7.0.0-rc1-fix1` 已进入发布候选状态。后续不再新增玩法能力，只针对真实环境验收发现的阻断级问题修复。

## RC1 热修复 1：风云榜排名 SQL safecheck 修复

### 触发问题

真实 Discuz 环境报错：

```text
(0) It is not safe to do this query
SELECT COUNT(*) FROM (SELECT uid, SUM(award_points) AS total_points, COUNT(*) AS draw_count FROM yinxingfei_zzza_draw ... GROUP BY uid HAVING ...) zzza_rank_count
```

### 修复结果

- 已移除 `SELECT COUNT(*) FROM (SELECT ...)` 派生表计数写法；
- 改为 `SELECT uid FROM ... GROUP BY uid HAVING SUM(...) ...` 后用 PHP `count($rows)` 统计；
- 风云榜排名规则保持不变；
- 版本更新为 `7.0.0-rc1-fix1`。


---

## RC1 热修复 2：全量命名扫描与命名规范化

### 本轮目标

在不改变 Discuz 外部入口、插件标识、XML 配置键、数据表名和玩法逻辑的前提下，对重写版插件做一次全量命名扫描，统一运行时代码命名，降低后续维护成本。

### 本轮完成

- 新增 `ZZZA_NAMING_CONVENTIONS.md`；
- 新增 `ZZZA_NAMING_AUDIT.md`；
- 将运行时代码中的风云榜主命名从旧缩写 `fyb` 规范为 `fengyun`；
- 保留 `fyb` 兼容 wrapper 和别名，不破坏旧配置键 `zzza_fyb`；
- 后台抽奖记录作废操作方法统一为 `void_success()`；
- 新写入操作日志 action 改为 `draw_void`，旧 `draw_void_refund` 仅保留展示兼容；
- 版本号更新为 `7.0.0-rc1-fix2`。

### 改动边界

本轮没有修改：

- 数据库表结构；
- 插件入口；
- XML 配置键；
- 抽奖、发积分、防重复领取、补偿、作废主链；
- 前台显示文案和玩法流程。

### 验收重点

- 大厅页风云榜仍正常显示；
- 我的排名里的风云榜仍正常显示；
- 后台抽奖记录“作废冲回”仍正常执行；
- 后台操作日志可正确显示新旧作废 action；
- 四份 XML 版本号均为 `7.0.0-rc1-fix2`。


### 2026-05-28 - 7.0.0-rc1-fix3：玩法一致性修复

本轮针对旧版插件进行玩法回归：

1. 恢复 `zzza_yjfwsz` 奖励模式开关。
2. 默认奖励概率回归旧版：10~20 权重 80，20~30 权重 20。
3. `zzza_ftyj` 默认值回归旧版 1。
4. 等级算法回归旧版：`(累计积分 + 累计摇奖次数) / 10`。
5. 默认等级规则回归旧版 1~20 级。
6. 新增累计次数榜和个人次数排名。
7. 前台和手机端补充三位数字滚动摇奖动画。

说明：本轮不恢复旧扩展系统、旧备份扩展、旧 jQuery 1.7.2 和旧表结构，仅恢复核心玩法口径和用户感知。


### 2026-05-28 - 7.0.0-rc1-fix4-pc-ui：PC 端 UI 美化第一轮

本轮目标：在不改变玩法和业务逻辑的前提下，先美化 PC 端大厅页和 PC 浮动提醒。

已完成：

- PC 大厅页模板结构美化：Hero、任务卡、摇奖数字区、我的数据、我的排名、排行榜、历史和日历区域重新组织。
- PC 大厅 CSS 全量重写：统一科技蓝视觉、卡片层级、渐变、圆角、阴影、间距和响应式规则。
- 摇奖 JS 状态优化：增加统一滚动定时器清理，避免重复动画叠加。
- PC 浮动提醒样式美化：卡片更精致，保留原位置和状态逻辑。
- 未改动数据库、抽奖主链、积分发放、后台管理、XML 模块和数据表。

验证：

- 全部 PHP 文件 `php -l` 通过。
- 四份 XML 解析通过。
- 本轮属于 UI 第一轮，真实视觉效果仍需在 Discuz PC 页面中截图复核。


### 2026-05-28 - 7.0.0-rc1-fix11-demo-ui15-html-podium：PC 端 UI 美化第二轮

- 基于用户实测截图继续精修 PC 大厅页。
- 今日摇奖卡片改为更紧凑的任务、摇奖机、结果、按钮组合，减少大面积空白。
- 我的排名区域改为真正的五宫格数据卡，避免显示成普通文本列表。
- 榜单区使用 CSS counter 自动生成排名序号，并强化前三名视觉。
- 日历、历史记录、任务状态、用户信息条继续压缩间距并统一圆角、边框、阴影。
- PC 浮动提醒卡片继续细化尺寸、阴影和按钮质感。
- 玩法逻辑未变；数据库未变；后台未变。


### 进度更新：7.0.0-rc1-fix11-demo-ui15-html-podium
- 继续进行 PC 端大厅页 UI 第三轮美化。
- 优化 Hero 区、今日摇奖卡片、我的数据卡片、我的排名卡片、排行榜卡片、历史与日历卡片。
- 增加日历星期栏，优化空状态展示与整体高级感。
