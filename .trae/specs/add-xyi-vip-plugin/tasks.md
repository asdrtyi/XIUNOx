# Tasks

- [ ] Task 1: 搭建插件骨架与配置
  - [ ] SubTask 1.1: 创建 `plugin/xyi_vip/conf.json`（name/brief/version=1.0.0/bbs_version 对齐当前 XIUNOX_VERSION/type=plugin，hooks_rank 含扩展名键，overwrites_rank 为 object，dependencies 为空）
  - [ ] SubTask 1.2: 创建 `install.php`（`CREATE TABLE IF NOT EXISTS` 建表 `xyi_vip_user`、`xyi_vip_order`，utf8mb4；`setting_set()` 写入默认 6 级等级、4 套餐、成长规则、支付、通知模板、颜色、模式等默认配置；`Access Denied` 守卫）
  - [ ] SubTask 1.3: 创建 `uninstall.php`（标准拼写，`DROP TABLE` 删两表，`setting_delete()`/`kv_delete()` 清配置）
  - [ ] SubTask 1.4: 创建 `upgrade.php`（幂等迁移骨架，`SHOW COLUMNS`+`ALTER TABLE`，递增 version）
  - [ ] SubTask 1.5: 创建 `setting.php`（开头 `gid!=1 && gid!=2` 权限检查 + POST 走 `CsrfService::check()`，加载后台设置首页模板）

- [ ] Task 2: 数据模型与 Service 类
  - [ ] SubTask 2.1: 创建 `model/XyiVipService.php`（静态方法：`get_vip($uid)`、`set_vip`、`add_growth`、`check_upgrade`、`refresh_expire`、`has_privilege($uid,$key)`、`get_level_config($level)`、缓存用 `CacheHelper::remember`/`pluginKey`/`pluginDeletePrefix`）
  - [ ] SubTask 2.2: 创建 `model/XyiVipOrderService.php`（静态方法：`create_order`、`pay_with_credits`（事务+`CreditsService`）、`complete_order`、`get_order`、`list_orders`、订单号生成）
  - [ ] SubTask 2.3: 创建 `hook/model_inc_file.php`（注册两个 Service 到 model 加载列表，逗号结尾）

- [ ] Task 3: 路由注册
  - [ ] SubTask 3.1: 创建 `hook/model_route_table_end.php`（注册前台路由 `vip` 到 `$routes`，指向插件 route 文件）
  - [ ] SubTask 3.2: 创建 `hook/admin_index_route_case_end.php`（注册后台路由 `vip-level`/`vip-package`/`vip-pay`/`vip-order`/`vip-user`/`vip-notify`/`vip-rule`）
  - [ ] SubTask 3.3: 创建 `route/index.php`（前台 VIP 中心入口，`param(1,'list')` 取 action：list/package/pay/callback）

- [ ] Task 4: 后台 - VIP 等级管理
  - [ ] SubTask 4.1: 创建后台路由与模板 `view/htm/admin/vip_level.htm`（6 级列表，编辑名称/图标/门槛/颜色/阅读权限增加值/特权勾选项：红名·免下载·免查看·免回复）
  - [ ] SubTask 4.2: 实现保存逻辑（POST+CSRF，`setting_set('xyi_vip_levels', ...)`，清缓存）

- [ ] Task 5: 后台 - 套餐与成长规则与支付配置
  - [ ] SubTask 5.1: 创建 `vip_package.htm`（≥4 套餐：名称/价格/天数/赠送成长值/启用开关）
  - [ ] SubTask 5.2: 创建 `vip_rule.htm`（每元/每积分成长值、额外赠送规则、时长叠加/重置模式、提前提醒天数 1/3/7、可购买用户组、特权叠加/独立模式）
  - [ ] SubTask 5.3: 创建 `vip_pay.htm`（支付方式选择：积分支付字段+兑换比例；第三方参数占位；沙箱开关）

- [ ] Task 6: 后台 - 订单管理与用户 VIP 管理
  - [ ] SubTask 6.1: 创建 `vip_order.htm`（订单列表：用户/套餐/金额/支付方式/状态/时间，手动补单按钮）
  - [ ] SubTask 6.2: 创建 `vip_user.htm`（按 uid 搜索用户，修改等级/到期/成长值，赠送天数，保存+CSRF）

- [ ] Task 7: 后台 - 通知模板管理
  - [ ] SubTask 7.1: 创建 `vip_notify.htm`（开通成功/续费成功/到期提醒/等级提升 标题+内容编辑，变量说明：{username}/{level}/{expire}/{amount}）

- [ ] Task 8: 前台 - VIP 中心页面
  - [ ] SubTask 8.1: 创建 `view/htm/vip_index.htm`（展示当前等级、成长值、距下一级进度条、4 套餐卡片、自动续费开关）
  - [ ] SubTask 8.2: 创建 `view/htm/vip_pay.htm`（套餐确认+支付方式选择+提交表单，含 `CsrfService::input()`，htmx 4 提交）
  - [ ] SubTask 8.3: 创建 `static/css/vip.css`（等级图标、进度条、套餐卡片样式，`x-card` 用法）
  - [ ] SubTask 8.4: 创建 `static/js/vip.js`（原生 JS，套餐选择/支付交互，PC+移动端双 id 处理）

- [ ] Task 9: 支付流程与积分支付实现
  - [ ] SubTask 9.1: 实现 `route/index.php` 的 pay action：生成订单 → 积分支付（`XyiVipOrderService::pay_with_credits` 事务）→ 成功后 `add_growth`+`check_upgrade`+发通知 → 跳转/htmx 局部刷新
  - [ ] SubTask 9.2: 实现支付回调 action 骨架（第三方支付扩展点，校验签名后调 `complete_order`）

- [ ] Task 10: 特权 - 红名标识
  - [ ] SubTask 10.1: 创建 `hook/header_link_after.htm`（注入全局 CSS，VIP 用户昵称颜色，按等级颜色 class）
  - [ ] SubTask 10.2: 创建 `hook/post_list_inc_username_after.htm` + `_mobile.htm`（楼层用户名后追加等级图标，JS/CSS 标记该用户名为 VIP 颜色）
  - [ ] SubTask 10.3: 创建 `hook/thread_list_inc_subject_after.htm` + `_mobile.htm`（主题列表作者红名+图标）
  - [ ] SubTask 10.4: 创建 `hook/user_read_end.php`（给 user 数据注入 `xyi_vip_level`/`xyi_vip_color` 供模板与 JS 识别）

- [ ] Task 11: 特权 - 阅读权限提升
  - [ ] SubTask 11.1: 实现 hook 拦截阅读权限校验（核对精确 hook 名），VIP 用户在原权限基础上加 `read_perm_add`，使其可访问更高权限版块/帖子

- [ ] Task 12: 特权 - 免积分下载/查看/回复
  - [ ] SubTask 12.1: 实现附件下载 hook（VIP 免积分下载，下载按钮处显示"VIP免积分"提示）
  - [ ] SubTask 12.2: 实现售价主题查看 hook（VIP 直接查看不扣积分，显示"VIP免费"标识）
  - [ ] SubTask 12.3: 实现"回复可见" hook（VIP 免回复查看隐藏内容，显示"VIP免回复"提示）

- [ ] Task 13: VIP 展示入口
  - [ ] SubTask 13.1: 创建 `hook/my_sidebar_nav_item_after.htm` + `_mobile.htm`（个人中心"VIP会员"入口）
  - [ ] SubTask 13.2: 创建楼层用户信息栏 hook（头像下方显示 VIP 等级图标+到期时间）
  - [ ] SubTask 13.3: 创建用户名片/悬浮卡 hook（显示 VIP 标识+成长值进度）

- [ ] Task 14: 通知触发
  - [ ] SubTask 14.1: 实现 `XyiVipService::send_notify($uid,$type,$vars)`（按模板填充变量，调 `NoticeService`/`UserNoticeService` 发站内通知）
  - [ ] SubTask 14.2: 在开通/续费/升级/到期事件接入 `send_notify`

- [ ] Task 15: 定时任务 - 到期检查与提醒
  - [ ] SubTask 15.1: 创建 `hook/model_cron_daily_end.php`（扫描到期用户：取消特权、按提醒天数发到期提醒通知、记录日志）

- [ ] Task 16: 语言包与 readme
  - [ ] SubTask 16.1: 创建 `hook/lang_zh_cn_bbs.php`（及 zh-tw/en-us 占位）注入语言键 `xyi_vip_*`
  - [ ] SubTask 16.2: 创建 `readme.md`（使用文档 7 步 + 更新日志 v1.0.0）

- [ ] Task 17: 测试与交付审计
  - [ ] SubTask 17.1: 清 `tmp/` 编译缓存，启用插件，验证核心场景（开通/续费/到期/各特权/PC+移动端）
  - [ ] SubTask 17.2: Grep 审计（`esc_textarea`/jQuery/Alpine/`return;` in hook/`<?php` in static js 应无结果；`conf.json` 不含 id/installed/enable）

# Task Dependencies
- Task 2 依赖 Task 1（Service 需 conf/install 表结构）
- Task 3 依赖 Task 1
- Task 4~7 依赖 Task 2、Task 3（后台管理用 Service+路由）
- Task 8、Task 9 依赖 Task 2、Task 3（前台用 Service+路由+套餐配置）
- Task 10~13 依赖 Task 2（特权/展示用 `has_privilege`/`get_vip`）
- Task 14 依赖 Task 2、Task 7（通知用 Service+模板配置）
- Task 15 依赖 Task 2、Task 14
- Task 16 可与 Task 4~15 并行
- Task 17 依赖全部前置任务完成
