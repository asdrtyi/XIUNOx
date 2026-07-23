# xyi_verify 用户认证系统插件 Spec

## Why
XIUNOX 站点缺少官方身份认证机制，无法区分真实身份用户（个人/企业/名人），导致社区信任度不足、内容可信度低。本插件提供完整的认证类型管理、前台申请、后台审核、认证标识展示与通知闭环，提升社区身份可信度。

## What Changes
- 新增插件 `xyi_verify`（目录 `plugin/xyi_verify/`），遵循 Xiuno X 插件规范
- 新增 4 张数据表（前缀 `xyi_verify_`）：认证类型、认证申请、用户认证状态、审核日志
- 新增前台路由：认证申请页、我的认证状态页
- 新增后台路由：认证类型管理、认证审核管理、配置项
- 新增 Service 类 `XyiVerifyService`（认证类型/申请/审核/撤销业务逻辑）
- 新增 hooks：注入认证标识到帖子/回帖/个人中心/用户菜单，注册路由、Service、语言包、静态资源
- 新增通知模板（通过/拒绝/撤销），调用 Xiuno X 内置 `notification` 机制
- 新增申请门槛校验（最低积分 + 用户组白名单），积分操作走 `CreditsService` 事务
- 新增 readme.md 使用说明与更新日志

## Impact
- Affected specs: 无（全新插件，无既有 spec 受影响）
- Affected code:
  - 新增：`plugin/xyi_verify/` 整个插件目录（conf.json、install/uninstall/upgrade、model、route、view、hook、static、lang、readme.md）
  - 注入点（hooks，不修改核心源码，仅编译期合并）：
    - `model_route_table_end.php`（注册路由）
    - `model_inc_file.php`（注册 Service）
    - `lang_zh_cn_bbs.php`（语言键）
    - `header_link_after.htm`（全局 CSS）
    - `footer_js_after.htm`（全局 JS，悬浮提示初始化）
    - `user_nav_end.htm`（个人中心导航入口）
    - `header_nav_user_menu_before.htm`（顶部用户菜单入口）
    - `post_user_after.htm` / `post_list_inc_username_after.htm` / `thread_info_end.htm`（楼层/回帖/主题用户名旁认证标识）
    - `user_info_after.htm`（个人中心头像旁认证标识与状态）
    - `admin_index_route_case_end.php`（后台路由）
- 数据库：新增 4 张 `xyi_verify_*` 表（utf8mb4）
- 缓存：注册 `xyi_verify` 命名空间缓存键（认证类型列表、用户认证状态）
- 通知：调用核心 `notification_send()` 发送站内通知

## ADDED Requirements

### Requirement: 认证类型管理
系统 SHALL 提供后台认证类型 CRUD 能力，每个类型包含：名称、图标（Tabler Icons 图标名或自定义图片 URL）、描述、启用状态。

#### Scenario: 新增认证类型
- **WHEN** 管理员在「认证类型管理」页面填写名称（必填）、选择图标（必填）、填写描述、设置启用状态并提交
- **THEN** 系统创建一条认证类型记录，返回成功提示并刷新列表

#### Scenario: 删除认证类型被阻止
- **WHEN** 管理员尝试删除一个已有认证用户关联的认证类型
- **THEN** 系统阻止删除并提示「该类型已有认证用户，无法删除」

#### Scenario: 编辑认证类型
- **WHEN** 管理员编辑已有认证类型的名称/图标/描述/启用状态并提交
- **THEN** 系统更新记录，已通过认证用户的展示样式立即同步（缓存失效）

### Requirement: 前台认证申请
系统 SHALL 提供前台认证申请页，登录用户可填写真实姓名、联系方式、认证资料并选择认证类型提交申请。

#### Scenario: 成功提交申请
- **WHEN** 已登录用户满足申请门槛（积分 ≥ 最低积分 且 用户组在白名单内 或 白名单为空）、当前未认证、无待审核申请，填写完整资料并选择已启用认证类型后提交
- **THEN** 系统创建一条状态为「待审核」的申请记录，返回成功提示并跳转至我的认证状态页

#### Scenario: 不满足申请门槛
- **WHEN** 用户积分低于配置的最低积分，或用户组不在白名单内（白名单非空时）
- **THEN** 申请页显示门槛提示且提交按钮禁用，无法提交

#### Scenario: 防重复申请
- **WHEN** 已认证用户或已有待审核申请的用户尝试再次提交申请
- **THEN** 系统阻止提交并提示当前状态（已认证/审核中）

### Requirement: 认证状态展示
系统 SHALL 在用户个人中心展示认证状态（未申请/审核中/已通过/已拒绝），已通过认证的用户头像旁显示认证图标，鼠标悬浮显示认证名称。

#### Scenario: 已通过认证用户查看个人中心
- **WHEN** 已通过认证用户访问个人中心
- **THEN** 头像旁显示对应认证类型的图标，悬浮显示认证名称，状态区显示「已通过」及认证类型名称

#### Scenario: 被拒绝用户查看个人中心
- **WHEN** 申请被拒绝的用户访问个人中心
- **THEN** 状态区显示「已拒绝」及拒绝理由（如有），并提供重新申请入口

### Requirement: 认证标识展示
系统 SHALL 在发帖、回帖、私信等场景的用户名旁展示认证图标及认证名称，样式与后台配置一致。

#### Scenario: 认证用户发帖
- **WHEN** 已通过认证用户在帖子主题/回帖中显示用户名
- **THEN** 用户名旁渲染认证图标（Tabler Icons 或自定义图片），鼠标悬浮显示认证名称 tooltip

#### Scenario: 未认证用户发帖
- **WHEN** 未认证用户在帖子中显示用户名
- **THEN** 用户名旁不渲染任何认证标识

### Requirement: 认证审核管理
系统 SHALL 提供后台审核列表，支持按认证类型、状态、关键词筛选，分页展示申请人、申请类型、提交时间、资料摘要。

#### Scenario: 筛选待审核申请
- **WHEN** 管理员选择状态筛选「待审核」并提交
- **THEN** 列表仅展示 status=待审核 的申请记录

#### Scenario: 查看完整资料
- **WHEN** 管理员点击某条申请的资料摘要
- **THEN** 展开显示完整认证资料（真实姓名、联系方式、所有提交内容）

### Requirement: 审核操作
系统 SHALL 支持对每条申请执行「通过」或「拒绝」，拒绝时可填写理由（选填），通过后用户立即获得认证标识。

#### Scenario: 通过申请
- **WHEN** 管理员对待审核申请点击「通过」并在二次确认对话框确认
- **THEN** 申请状态置为「已通过」，用户认证状态表写入认证记录，认证类型缓存与用户认证状态缓存失效，系统发送「审核通过」站内通知给申请人

#### Scenario: 拒绝申请并填写理由
- **WHEN** 管理员点击「拒绝」，在弹窗中填写拒绝理由并确认
- **THEN** 申请状态置为「已拒绝」，记录拒绝理由，系统发送「审核拒绝」站内通知给申请人（附带理由）

### Requirement: 批量审核
系统 SHALL 支持批量通过/拒绝选中的待审核申请。

#### Scenario: 批量通过
- **WHEN** 管理员勾选多条待审核申请并点击「批量通过」确认
- **THEN** 所选申请状态全部置为「已通过」，对应用户获得认证标识，每条记录写入审核日志，每个申请人收到通过通知

### Requirement: 认证记录日志
系统 SHALL 记录每次审核操作的操作人、操作时间、结果及备注，便于追溯。

#### Scenario: 审核操作产生日志
- **WHEN** 任意审核操作（通过/拒绝/撤销）执行成功
- **THEN** 在审核日志表写入一条记录，包含 apply_id、uid、auditor_uid、action、reason、create_time

### Requirement: 审核结果通知
系统 SHALL 在认证申请通过、拒绝或撤销时自动发送站内通知给申请人，拒绝/撤销时附带理由。

#### Scenario: 通知内容使用模板
- **WHEN** 发送通知
- **THEN** 通知内容使用后台配置的模板，占位符 `{username}`/`{type}`/`{reason}` 被实际值替换

### Requirement: 认证撤销
系统 SHALL 支持后台手动撤销用户认证，撤销后用户恢复为未认证状态并发送通知。

#### Scenario: 撤销认证
- **WHEN** 管理员在用户认证记录或审核列表中对已通过用户执行「撤销」
- **THEN** 用户认证状态记录标记为已撤销，认证状态缓存失效，用户名旁不再显示认证标识，系统发送「认证撤销」通知

### Requirement: 申请条件限制配置
系统 SHALL 在后台配置项中设置申请所需最低积分（0 表示不限）与允许申请的用户组（多选，空表示全部），不满足条件时申请页给出提示且无法提交。

#### Scenario: 积分门槛为 0 不限制
- **WHEN** 配置最低积分为 0
- **THEN** 任意积分的用户均可提交申请（仍受用户组白名单约束）

### Requirement: 配置项管理
系统 SHALL 提供配置项：是否开放认证申请（开关）、申请最低积分、允许申请用户组、图标默认来源（Tabler Icons/自定义图片）、通知模板（通过/拒绝/撤销）。

#### Scenario: 关闭认证申请
- **WHEN** 管理员将「是否开放认证申请」设为关闭
- **THEN** 前台申请页显示「认证申请暂未开放」提示，提交接口拒绝提交

### Requirement: 插件安装与卸载
系统 SHALL 提供 install.php（建表 + 默认配置 + 清理 tmp/model.min.php）、uninstall.php（镜像删表 + 删 KV + 清理 XnEvent 监听）、upgrade.php（幂等结构迁移）。

#### Scenario: 首次安装
- **WHEN** 管理员在后台启用插件
- **THEN** 创建 4 张 `xyi_verify_*` 表（utf8mb4），写入默认配置（开放申请=1、最低积分=0、用户组=空、图标来源=tabler、默认通知模板），清理 `tmp/model.min.php`

#### Scenario: 卸载清理
- **WHEN** 管理员卸载插件
- **THEN** 删除 4 张 `xyi_verify_*` 表，删除 `kv` 中 `xyi_verify` 相关键，清理 XnEvent 监听器

### Requirement: readme 使用说明
系统 SHALL 提供 readme.md 包含使用说明与更新日志（v1.0.0 初始版本）。
