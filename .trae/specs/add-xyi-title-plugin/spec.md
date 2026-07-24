# 用户称号系统 (xyi_title) Spec

## Why
XIUNOX 论坛当前缺少对用户的"称号"激励展示能力，管理员无法给用户授予可视化、可分类的徽章式称号，用户也缺乏一个自助申请渠道。新增 `xyi_title` 插件，提供后台定义称号类型、前台申请、后台审核、站内消息通知、帖子区/评论区展示等端到端能力，增强社区归属感与活跃度。

## What Changes
- 新增插件目录 `plugin/xyi_title/`（含 conf.json / install.php / uninstall.php / upgrade.php）
- 新增数据表（前缀 `xyi_title_`）：
  - `xyi_title_type`：称号类型（名称、纯色/渐变色、图标、描述、启用状态、排序）
  - `xyi_title_apply`：申请记录（申请人、称号类型、理由、状态、审核人、审核时间、拒绝理由）
  - `xyi_title_user`：用户当前生效称号（uid 唯一，便于批量查询展示）
- 新增 Service 类 `XyiTitleService`：称号类型 CRUD、申请提交、审核处理、用户当前称号批量查询（带静态缓存）、消息通知、申请资格校验
- 新增前台路由 `my-title`（我的称号页：列表 + 申请表单 + 申请历史）
- 新增后台 setting.php 多 Tab 管理页：称号类型管理 / 审核管理 / 显示设置 / 消息模板
- 新增 Hook 注册：
  - `model_inc_file.php`：注册 Service
  - `model_route_table_end.php`：注册 `my_title` / `my_title_apply` 路由
  - `index_route_case_end.php`：分发前台路由
  - `lang_zh_cn_bbs.php`：多语言键
  - `thread_info_end.htm`：主题帖用户名后展示称号
  - `post_list_inc_username_after.htm`：回帖用户名后展示称号
  - `post_user_after.htm`：楼中楼/点评用户名后展示称号（若存在该 hook）
  - `user_nav_end.htm`：个人中心导航"我的称号"入口
  - `header_nav_user_menu_before.htm`：顶部用户菜单"我的称号"入口
- 称号渲染：纯色用 `color: <hex>`；渐变用 `background: linear-gradient(...); -webkit-background-clip: text; color: transparent;`
- 称号位置可配置（用户名靠前 / 靠后，默认靠后）
- 申请资格校验：最低积分门槛 + 允许用户组多选
- 站内消息：使用 Xiuno X 内置 notification 机制（`notification_send`），模板可编辑，支持占位符 `{username}` `{title_name}` `{reject_reason}`
- 每个用户同时仅一个生效称号；新申请通过后自动覆盖旧生效称号（旧记录保留在 apply 表）

## Impact
- 受影响代码：新增 `plugin/xyi_title/` 全部文件，不修改核心代码（纯 hook 注入）
- 依赖核心 API：`db_find/db_find_one/db_insert/db_update/db_delete/db_count`、`setting_get/set`、`CacheHelper::remember/pluginDeletePrefix/pluginKey/registerKeys`、`CsrfService::input/check`、`user_read_cache/user_find_by_uids`、`notification_send`、`pagination`、`route_url/url`、`lang`
- 依赖核心 hook 点：见上方 Hook 列表
- 无 **BREAKING** 变更（纯新增插件，未启用不影响系统）

## ADDED Requirements

### Requirement: 称号类型管理
系统 SHALL 支持管理员后台创建/编辑/删除称号类型，每个类型可配置名称、纯色或渐变色（含方向）、Tabler Icons 图标、描述、启用状态、排序。

#### Scenario: 创建渐变色称号
- **WHEN** 管理员在后台"称号类型管理"填写名称=大神、color_type=渐变、起始色=#FFD700、结束色=#FF8C00、方向=90deg、图标=ti-trophy、描述=贡献卓越
- **THEN** 该类型保存成功，列表显示一条启用状态的"大神"类型

#### Scenario: 禁用称号类型
- **WHEN** 管理员将某类型设为禁用
- **THEN** 前台不再展示该类型称号，用户申请页不展示该类型选项

### Requirement: 前台称号申请
系统 SHALL 在用户中心提供"我的称号"入口，已登录用户可查看自己当前生效称号、申请历史（待审核/已通过/已拒绝），并提交新申请。

#### Scenario: 符合条件用户申请
- **WHEN** 已登录用户积分≥后台最低积分门槛且用户组在允许列表内，提交申请选择称号 A 并填写理由
- **THEN** 创建一条 status=待审核 的申请记录，跳转回列表显示"待审核"

#### Scenario: 不符合条件用户申请
- **WHEN** 用户积分低于门槛或用户组不在允许列表
- **THEN** 申请被拒绝，提示具体原因（积分不足 / 用户组不允许）

#### Scenario: 新申请覆盖旧生效称号
- **WHEN** 已有生效称号 X 的用户申请称号 Y 并审核通过
- **THEN** `xyi_title_user` 表中该 uid 的 type_id 更新为 Y，apply 表保留 X 的历史审核记录，前台立即展示 Y

### Requirement: 后台审核
系统 SHALL 在后台"审核管理"列表展示所有申请记录（分页），支持按状态和称号类型筛选，管理员可对每条申请执行通过/拒绝操作，拒绝可填写理由，操作需二次确认。

#### Scenario: 审核通过
- **WHEN** 管理员对待审核申请点击"通过"并确认
- **THEN** 申请状态变为已通过，记录审核人 uid 和审核时间，`xyi_title_user` 更新为该用户+该称号类型，系统向申请人发送通过通知

#### Scenario: 审核拒绝
- **WHEN** 管理员点击"拒绝"并填写拒绝理由后确认
- **THEN** 申请状态变为已拒绝，记录审核人 uid、审核时间、拒绝理由，系统向申请人发送拒绝通知（含拒绝理由）

### Requirement: 前台展示
系统 SHALL 在主题帖用户名旁、回帖用户名旁、楼中楼/点评用户名旁展示该用户当前生效称号，称号样式按类型配置渲染（纯色或渐变）。

#### Scenario: 用户有生效称号且全局开关开启
- **WHEN** 帖子区开关开启、用户有 type_id 对应的启用类型
- **THEN** 用户名旁显示带样式的称号文本（含图标）

#### Scenario: 全局开关关闭或子开关关闭
- **WHEN** 总开关关闭，或帖子区/评论区对应子开关关闭
- **THEN** 对应区域不显示任何称号

#### Scenario: 用户无称号或称号类型已禁用
- **WHEN** 用户在 `xyi_title_user` 表无记录，或对应 type_id 已被禁用
- **THEN** 不显示称号标识

### Requirement: 显示设置
系统 SHALL 在后台"显示设置"提供：总开关、帖子区开关、评论区开关、称号位置（靠前/靠后，默认靠后）、最低积分门槛（0=不限）、允许用户组多选。

#### Scenario: 配置生效
- **WHEN** 管理员保存显示设置
- **THEN** 前台立即按新配置渲染（缓存清理后）

### Requirement: 站内消息通知
系统 SHALL 在申请通过或拒绝时，使用 Xiuno X notification 机制向申请人发送站内消息，消息内容来自后台"消息模板"，支持 `{username}`、`{title_name}`、`{reject_reason}` 占位符。

#### Scenario: 通过通知
- **WHEN** 申请通过
- **THEN** 申请人收到通知，内容为通过模板（`{username}`、`{title_name}` 已替换）

#### Scenario: 拒绝通知
- **WHEN** 申请被拒绝
- **THEN** 申请人收到通知，内容为拒绝模板（`{username}`、`{title_name}`、`{reject_reason}` 已替换）

### Requirement: 安全与规范
系统 SHALL 遵循 XIUNOX 插件规范：所有 POST 带 CSRF token、所有输出 `esc_html/esc_attr`、无 jQuery/Alpine、表前缀 `xyi_title_`、数据库 utf8mb4、URL 用 `route_url/url` 命名函数、Service 缓存用 `CacheHelper`、用户信息用 `user_read_cache/user_find_by_uids`。

#### Scenario: CSRF 保护
- **WHEN** 用户提交申请或管理员执行审核但未带有效 CSRF token
- **THEN** 请求被 `CsrfService::check()` 拒绝

#### Scenario: 批量查询不产生 N+1
- **WHEN** 帖子列表页渲染多个用户称号
- **THEN** 一次性批量查询所有 uid 的称号（同一请求内静态缓存命中），不产生 N 次查库

## MODIFIED Requirements
（无，纯新增插件）

## REMOVED Requirements
（无）
