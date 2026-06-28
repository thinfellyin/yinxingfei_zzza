# 每日摇摇乐演示数据工具

## 用途

用于在真实抽奖数据不足时填充 PC 大厅页效果，包括：

- 本月风云榜
- 今日榜 / 累计榜 / 次数榜 / 连续榜 / 风云榜
- 最近摇奖记录
- 本月摇奖日历
- 可选的当前管理员“我的战绩”

## 使用入口

进入 Discuz 后台：

```text
应用 -> 插件 -> 每日摇摇乐 -> 演示数据
```

或者直接访问对应 pmod：

```text
admin.php?action=plugins&operation=config&identifier=yinxingfei_zzza&pmod=admin_demo
```

## 注意

演示数据工具只写插件表：

```text
yinxingfei_zzza_draw
yinxingfei_zzza_user_stat
```

不会创建 Discuz 会员，不会调用 `updatemembercount()`，不会发放真实积分。

正式上线前请点击“清理演示数据”。

## 推荐参数

```text
生成天数：28
演示用户数：18
包含当前管理员战绩：按需开启
```

如果需要查看“我的战绩 / 我的排名”效果，建议勾选“包含当前管理员战绩”。
