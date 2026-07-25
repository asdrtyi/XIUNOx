# Tasks

## 阶段一：插件骨架与数据基础

- [x] Task 1: 创建插件骨架与 conf.json
  - [x] SubTask 1.1: 创建 `plugin/xyi_medal/conf.json`，含 name/brief/version(1.0.0)/bbs_version/type/hooks_rank（键名含扩展名）/overwrites_rank（object）
  - [x] SubTask 1.2: 创建 `plugin/xyi_medal/upload/` 目录与 `.gitkeep`（图标上传目录）
  - [x] SubTask 1.3: 创建空的 `readme.md` 占位（阶段五补全内容）
- [x] Task 2: 创建 install.php 建表脚本
  - [x] SubTask 2.1: 创建 `xyi_medal_category` 表（id, name, brief, enable, rank, create_time）
  - [x] SubTask 2.2: 创建 `xyi_medal` 表（id, name, brief, icon, icon_type[upload/url], cid, enable, rank, channels[set], credits_cost, stock, limit_per_user, limit_times, sell_start, sell_end, level_req, valid_type[permanent/days], valid_days, auto_reclaim, remind_days, realtime_trigger, apply_credits, apply_level_req, apply_medal_req, daily_apply_limit, create_time）
  - [x] SubTask 2.3: 创建 `xyi_medal_user` 表（id, uid, medal_id, source[manual/purchase/level/apply], operator_uid, reason, order_id, apply_id, granted_at, expire_at, status[active/expired/revoked], worn, worn_sort）
  - [x] SubTask 2.4: 创建 `xyi_medal_apply` 表（id, uid, medal_id, reason, status[pending/approved/rejected], paid_credits, reviewer_uid, review_reason, reviewed_at, create_time）
  - [x] SubTask 2.5: 创建 `xyi_medal_order` 表（id, uid, medal_id, credits_cost, status[paid/refunded], create_time）
  - [x] SubTask 2.6: `setting_set()` 写入默认配置（max_worn=5、各事件通知模板、允许购买/申请/可见的用户组默认值）
  - [x] SubTask 2.7: 文件开头 `!defined('DEBUG') AND exit('Access Denied');`，表前缀用 `$db->tablepre`，`DEFAULT CHARSET=utf8mb4`
- [x] Task 3: 创建 uninstall.php 与 upgrade.php
  - [x] SubTask 3.1: `uninstall.php` 标准拼写，DROP 全部 5 张表 + `kv_delete('xyi_medal_*')` + `setting_delete('xyi_medal_*')`
  - [x] SubTask 3.2: `upgrade.php` 占位（v1.0.0 无需迁移，留空函数体）

## 阶段二：Service 层与基础设施

- [x] Task 4: 创建 MedalCategoryService（分类 CRUD + 缓存）
  - [x] SubTask 4.1: `model/MedalCategoryService.php`，静态方法 `create`/`update`/`delete`/`get`/`get_all`/`get_list`
  - [x] SubTask 4.2: 删除前校验是否被勋章引用（`db_count('xyi_medal', ['cid'=>$id])`）
  - [x] SubTask 4.3: 缓存用 `CacheHelper::remember()` + `pluginKey()`，写后 `pluginDeletePrefix`
- [x] Task 5: 创建 MedalService（勋章 CRUD + 缓存）
  - [x] SubTask 5.1: `model/MedalService.php`，静态方法 `create`/`update`/`delete`/`get`/`get_list`/`get_enabled`
  - [x] SubTask 5.2: 删除时级联回收所有用户持有记录（调用 `MedalUserService::revoke_by_medal`）
  - [x] SubTask 5.3: 图标上传方法 `upload_icon($file)` 存入 `plugin/xyi_medal/upload/`
  - [x] SubTask 5.4: 缓存策略同上
- [x] Task 6: 创建 MedalUserService（用户-勋章关系核心）
  - [x] SubTask 6.1: `model/MedalUserService.php`，静态方法 `grant`/`revoke`/`revoke_by_medal`/`get_user_medals`/`get_worn_medals`/`set_worn`
  - [x] SubTask 6.2: `grant` 方法计算 `expire_at`（永久=NULL，限时=granted_at+valid_days*86400）
  - [x] SubTask 6.3: `get_worn_medals` 缓存（key 含 uid），`set_worn` 后清缓存
  - [x] SubTask 6.4: `revoke` 方法处理级联：清佩戴、置 status、发通知（委托 NotifyService）
- [x] Task 7: 创建 MedalApplyService（申请审核）
  - [x] SubTask 7.1: `model/MedalApplyService.php`，静态方法 `submit`/`approve`/`reject`/`get_list`/`check_daily_limit`
  - [x] SubTask 7.2: `submit` 事务：扣申请积分（如有）+ 写申请记录
  - [x] SubTask 7.3: `approve` 事务：写 `xyi_medal_user` + 更新申请状态 + 发通知
  - [x] SubTask 7.4: `reject` 事务：退积分（如有）+ 更新申请状态 + 发通知
- [x] Task 8: 创建 MedalOrderService（积分购买）
  - [x] SubTask 8.1: `model/MedalOrderService.php`，静态方法 `purchase`/`refund`/`get_list`/`get_user_orders`
  - [x] SubTask 8.2: `purchase` 事务：校验上架/库存/限购 → 扣积分（CreditsService）→ 库存-1 → 写订单 → 写 `xyi_medal_user` → 发通知
  - [x] SubTask 8.3: 限购校验：`db_count('xyi_medal_order', ['uid'=>$uid,'medal_id'=>$mid])` ≤ limit_times
- [x] Task 9: 创建 MedalNotifyService（通知模板渲染）
  - [x] SubTask 9.1: `model/MedalNotifyService.php`，静态方法 `send`/`render_template`
  - [x] SubTask 9.2: `render_template` 替换变量 `{username}`/`{medal_name}`/`{reason}`/`{expire_date}`/`{operator}`
  - [x] SubTask 9.3: 调用 Xiuno X 内置通知系统（`NotifyService::send` 或等效），支持站内通知与私信
  - [x] SubTask 9.4: 四套事件 `on_grant`/`on_revoke`/`on_apply_rejected`/`on_expire_remind` 入口
- [x] Task 10: 注册 Service 与路由表
  - [x] SubTask 10.1: `hook/model_inc_file.php` 注册全部 6 个 Service 文件路径
  - [x] SubTask 10.2: `hook/model_route_table_end.php` 注册前台路由 `medal`、`my-medal`
  - [x] SubTask 10.3: `hook/admin_index_route_case_end.php` 注册后台路由 `xyi_medal` 前缀

## 阶段三：后台管理

- [x] Task 11: 后台公共模板与导航
  - [x] SubTask 11.1: `view/htm/admin/header.inc.htm` 片段（后台导航 Tab：勋章列表/分类/手动授予/审核/订单/模板/权限/统计）
  - [x] SubTask 11.2: 后台每个页面首尾 include `ADMIN_PATH . 'view/htm/header.inc.htm'` 与 `footer.inc.htm`
- [x] Task 12: 后台勋章列表与编辑
  - [x] SubTask 12.1: `route/admin/medal.php` 列表（分页、搜索、分类筛选、启用/禁用快捷操作）
  - [x] SubTask 12.2: `route/admin/medal.php` 编辑/新增表单（所有字段含获得途径多选、购买设置、等级要求、有效期、自动回收、排序、启用）
  - [x] SubTask 12.3: 图标上传接口（POST，CSRF，存入 upload/ 目录，返回 URL）
  - [x] SubTask 12.4: 删除接口（级联回收）
- [x] Task 13: 后台分类管理
  - [x] SubTask 13.1: `route/admin/category.php` 列表 + 增删改（CSRF）
- [x] Task 14: 后台手动授予
  - [x] SubTask 14.1: `route/admin/grant.php` 用户搜索接口（按用户名）
  - [x] SubTask 14.2: 批量授予表单（勾选用户+勋章+原因）+ 处理逻辑（调用 `MedalUserService::grant`）
  - [x] SubTask 14.3: 结果页展示已授予/跳过列表
- [x] Task 15: 后台申请审核
  - [x] SubTask 15.1: `route/admin/apply.php` 列表（按状态筛选：pending/approved/rejected）
  - [x] SubTask 15.2: 通过/拒绝接口（填写理由，调用 `MedalApplyService::approve/reject`）
- [x] Task 16: 后台订单管理
  - [x] SubTask 16.1: `route/admin/order.php` 订单列表（uid/medal/金额/状态/时间）
  - [x] SubTask 16.2: 异常订单退款接口（调用 `MedalOrderService::refund`，退积分+回收勋章）
- [x] Task 17: 后台通知模板设置
  - [x] SubTask 17.1: `route/admin/template.php` 四套模板编辑（标题+内容，变量插入帮助提示）
  - [x] SubTask 17.2: 保存到 `setting`（CSRF）
- [x] Task 18: 后台权限设置
  - [x] SubTask 18.1: `route/admin/permission.php` 用户组勾选（购买/申请/可见）
  - [x] SubTask 18.2: 保存到 `setting`（CSRF）
- [x] Task 19: 后台数据统计
  - [x] SubTask 19.1: `route/admin/stats.php` 每个勋章持有数/累计发放/已回收数
  - [x] SubTask 19.2: 近 30 天每日发放趋势（`db_find_group` 按日期分组）
- [x] Task 20: 后台插件设置入口（setting.php）
  - [x] SubTask 20.1: `setting.php` 开头权限检查 `$gid != 1 && $gid != 2 AND message(-1, '无权限');`
  - [x] SubTask 20.2: 跳转到后台管理首页（重定向至 `medal` 列表）

## 阶段四：前台用户界面

- [x] Task 21: 前台勋章中心首页
  - [x] SubTask 21.1: `route/medal.php` action=list 展示所有启用勋章（按分类分组）
  - [x] SubTask 21.2: `view/htm/medal_list.htm` 卡片展示（图标+名称+描述+获取途径标签）
  - [x] SubTask 21.3: 入口可见性按用户组权限判断
- [x] Task 22: 前台勋章详情与购买/申请
  - [x] SubTask 22.1: `route/medal.php` action=detail 展示单个勋章详情
  - [x] SubTask 22.2: 购买按钮（htmx POST 调用 `MedalOrderService::purchase`）
  - [x] SubTask 22.3: 申请表单（理由输入，提交调用 `MedalApplyService::submit`）
- [x] Task 23: 前台我的勋章墙
  - [x] SubTask 23.1: `route/my-medal.php` 展示当前用户所有持有勋章（按佩戴/未佩戴分组）
  - [x] SubTask 23.2: 佩戴管理界面（勾选佩戴+拖拽排序，htmx POST 调用 `MedalUserService::set_worn`）
  - [x] SubTask 23.3: 校验最大佩戴数（前端+后端双校验）
- [x] Task 24: 前台个人中心入口 hook
  - [x] SubTask 24.1: `hook/my_sidebar_nav_item_after.htm` PC 端侧边栏「我的勋章」菜单
  - [x] SubTask 24.2: 移动端个人中心 Tab「勋章」入口（对应移动 hook）

## 阶段五：展示 hook 与全局资源

- [x] Task 25: 帖子详情楼主展示 hook
  - [x] SubTask 25.1: `hook/thread_subject_badge_after.htm` PC 端楼主勋章展示
  - [x] SubTask 25.2: `hook/thread_subject_badge_after_mobile.htm` 移动端同位置
- [x] Task 26: 回帖楼层用户名后展示 hook
  - [x] SubTask 26.1: `hook/post_list_inc_username_after.htm` PC 端楼层用户名后
  - [x] SubTask 26.2: `hook/post_list_inc_username_after_mobile.htm` 移动端同位置
- [x] Task 27: 用户主页与个人中心资料页展示 hook
  - [x] SubTask 27.1: `hook/user_profile_username_after.htm` 用户主页用户名后
  - [x] SubTask 27.2: `hook/my_profile_username_after.htm` 个人中心资料页用户名后
- [x] Task 28: 勋章 hover 浮层与全局资源
  - [x] SubTask 28.1: `static/css/xyi_medal.css` 勋章图标样式、hover 浮层、佩戴排序拖拽样式
  - [x] SubTask 28.2: `static/js/xyi_medal.js` hover 浮层逻辑、拖拽排序逻辑（原生 JS，无 jQuery）
  - [x] SubTask 28.3: `hook/header_link_after.htm` 全局 CSS 引入
  - [x] SubTask 28.4: `hook/footer_js_after.htm` 全局 JS 引入
  - [x] SubTask 28.5: JS 翻译串通过 `hook/lang_zh_cn_bbs.php` 注入 `window.XYI_MEDAL_I18N`

## 阶段六：定时任务与通知

- [x] Task 29: 每日定时任务
  - [x] SubTask 29.1: `hook/model_cron_daily_end.php` 注册每日任务
  - [x] SubTask 29.2: 到期回收扫描（`xyi_medal_user.expire_at <= now` 且 status=active）→ 调用 `MedalUserService::revoke` + 发通知
  - [x] SubTask 29.3: 即将到期提醒扫描（`expire_at <= now+remind_days*86400` 且未提醒过当日）→ 调用 `MedalNotifyService::send('on_expire_remind')`
  - [x] SubTask 29.4: 等级达成发放扫描（所有 channels 含 level 的勋章 → 扫描达标用户 → 调用 `MedalUserService::grant`）
- [x] Task 30: 等级实时触发 hook（可选，按后台开关）
  - [x] SubTask 30.1: `hook/model_user_update_end.php` 用户等级更新后检查实时触发勋章

## 阶段七：语言与文档

- [x] Task 31: 语言文件
  - [x] SubTask 31.1: `hook/lang_zh_cn_bbs.php` 中文语言键
  - [x] SubTask 31.2: `hook/lang_zh_tw_bbs.php` 繁体（如有）
  - [x] SubTask 31.3: `hook/lang_en_us_bbs.php` 英文（如有）
- [x] Task 32: readme.md 文档
  - [x] SubTask 32.1: 使用文档（安装、配置、使用流程）
  - [x] SubTask 32.2: 更新日志 v1.0.0

## 阶段八：测试与审计

- [x] Task 33: 清缓存与功能验证
  - [x] SubTask 33.1: 清 `tmp/` 编译缓存（route_*/model_*.func.php/view_htm_*.htm/lang_*_bbs.php）
  - [x] SubTask 33.2: 递增 `conf/conf.php` 的 `static_version`
  - [x] SubTask 33.3: 验证核心场景：后台 CRUD/授予/审核/订单/模板/权限/统计 + 前台商城/详情/购买/申请/勋章墙/佩戴
  - [x] SubTask 33.4: 验证 PC + 移动端双模板展示
  - [x] SubTask 33.5: 验证定时任务执行（到期回收/提醒/等级发放）
- [x] Task 34: Grep 审计违规项
  - [x] SubTask 34.1: `Grep "jQuery\|\\$.ajax\|\\$.fn"` 应无结果
  - [x] SubTask 34.2: `Grep "Alpine\|x-data\|x-show"` 应无结果
  - [x] SubTask 34.3: `Grep "return;"` 在 `hook/` 目录应无结果
  - [x] SubTask 34.4: `Grep "<\\?php" plugin/xyi_medal/static/*.js` 应无结果
  - [x] SubTask 34.5: `Grep "esc_textarea"` 应无结果
  - [x] SubTask 34.6: 确认 `conf.json` 不含 `id`/`installed`/`enable` 字段

# Task Dependencies
- Task 2 (install.php) 依赖 Task 1（conf.json）
- Task 3 (uninstall/upgrade) 依赖 Task 2
- Task 4-9（Service 层）依赖 Task 2（表结构）
- Task 10（注册）依赖 Task 4-9
- Task 11-20（后台）依赖 Task 10
- Task 21-24（前台）依赖 Task 10
- Task 25-28（hook）依赖 Task 6（MedalUserService 提供 `get_worn_medals`）
- Task 29-30（定时任务）依赖 Task 6/9
- Task 31（语言）可与 Task 11-28 并行
- Task 32（文档）可在最后
- Task 33-34（测试审计）依赖全部完成

# 可并行工作
- 阶段二 Service 层 Task 4-9 互相独立，可并行
- 阶段三后台 Task 11-20 中各页面互相独立，可并行（依赖公共导航 Task 11）
- 阶段四前台 Task 21-24 互相独立，可并行
- 阶段五 hook Task 25-28 互相独立，可并行
