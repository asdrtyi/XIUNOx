# 勋章中心（xyi_medal）插件 Spec

## Why
Xiuno BBS X 缺少完整的勋章激励体系，站长无法通过勋章对用户进行可视化激励（积分购买、等级达成、申请审核、手动授予等多种获取途径），用户主页/帖子/楼层/个人中心均无法展示佩戴勋章。本插件补齐这一能力，提供后台勋章管理与多渠道发放、前台勋章中心与佩戴管理、多位置展示、站内通知模板等完整闭环。

## What Changes
- 新增插件目录 `plugin/xyi_medal/`，遵循 Xiuno X 插件规范（目录名两段格式 `xyi_medal`）。
- 新增 5 张数据表（utf8mb4）：勋章分类、勋章、用户-勋章关系、勋章申请、勋章购买订单。
- 新增 Service 层：`MedalService`/`MedalCategoryService`/`MedalUserService`/`MedalApplyService`/`MedalOrderService`/`MedalNotifyService`，通过 `hook/model_inc_file.php` 注册。
- 新增后台路由与视图：勋章列表/编辑、分类管理、手动授予、申请审核、订单管理、通知模板、权限设置、数据统计。
- 新增前台路由与视图：勋章中心首页、勋章详情、我的勋章墙、佩戴管理、购买、申请。
- 新增 hook 注入点：个人中心侧边栏（PC+移动）、帖子标题后（PC+移动）、楼层用户名后（PC+移动）、用户主页、个人中心资料页、全局 CSS/JS、Service 注册、路由表、语言扩展、定时任务。
- 新增通知模板系统：获得勋章 / 回收 / 申请被拒 / 即将到期 四套模板，支持变量插值。
- 新增定时任务：到期勋章自动回收（每日）、等级达成自动发放（每日）、即将到期提前 N 天提醒（每日）。
- 新增 readme.md 使用文档与更新日志。

## Impact
- Affected specs: 无（新插件，无前置 spec）。
- Affected code:
  - 新增：`plugin/xyi_medal/` 全目录（conf.json、install.php、uninstall.php、upgrade.php、setting.php、model/、hook/、route/、view/、static/、lang/、readme.md）。
  - 不修改核心代码（`model/`、`lib/`、`route/`、`xiunophp/`），全部通过 hook/overwrite 机制扩展。
  - 依赖核心 Service：`CreditsService`、`CacheHelper`、`CsrfService`、`EscapeService`、`NotifyService`（Xiuno X 内置通知）、`user_read`/`user_find_by_uids`。

## ADDED Requirements

### Requirement: 勋章分类管理
系统 SHALL 支持后台对勋章分类进行增删改查，每个勋章归属一个分类，分类支持排序权重与启用状态。

#### Scenario: 创建分类
- **WHEN** 管理员在后台「勋章中心 → 分类管理」提交分类名称、排序、启用状态
- **THEN** 系统创建分类记录并清空分类缓存，列表立即显示新分类

#### Scenario: 删除分类
- **WHEN** 管理员删除一个仍被勋章引用的分类
- **THEN** 系统提示「该分类下仍有勋章，请先迁移或删除勋章」并阻止删除

### Requirement: 勋章管理（CRUD）
系统 SHALL 支持后台创建、编辑、删除勋章，每个勋章包含：名称、描述、图标（上传或外链）、所属分类、是否启用、排序权重、获得途径多选（手动/购买/等级/申请）、有效期（永久或限时天数）、是否到期自动回收、到期提醒提前天数。

#### Scenario: 创建勋章
- **WHEN** 管理员填写勋章表单并提交
- **THEN** 系统校验必填字段（名称、图标、分类），创建勋章记录，清空勋章列表缓存

#### Scenario: 上传图标
- **WHEN** 管理员在编辑页选择本地文件上传图标
- **THEN** 系统将图标存入 `plugin/xyi_medal/upload/`，返回相对 URL 写入 `icon` 字段；同时支持外链 URL 直接填写

#### Scenario: 删除勋章
- **WHEN** 管理员删除一个已被用户持有的勋章
- **THEN** 系统级联回收所有用户的该勋章记录，发送「勋章被回收」通知，再删除勋章本体

### Requirement: 手动授予勋章
系统 SHALL 支持管理员在后台按用户名搜索用户，单个或批量授予勋章并填写授予原因，授予时记录来源 `manual`、操作人 UID、原因、授予时间。

#### Scenario: 批量授予
- **WHEN** 管理员勾选多个用户 + 多个勋章并提交
- **THEN** 系统对每个（用户, 勋章）对检查是否已持有且允许再次获得，对新增的写入关系记录并发送「获得勋章」通知；已持有且不允许重复的跳过并在结果中列出

#### Scenario: 越权拦截
- **WHEN** 非 `gid=1`/`gid=2` 用户访问手动授予页面
- **THEN** 系统返回「无权限」并终止

### Requirement: 积分购买勋章
系统 SHALL 支持勋章配置积分购买：购买所需积分、库存、每人限购数量、每人限购次数、上架时间范围（开始/结束）。用户在前台勋章商城点击购买时使用 `CreditsService` 原子扣减积分并写入订单与勋章关系。

#### Scenario: 正常购买
- **WHEN** 用户在勋章商城点击购买一个上架中、库存>0、未达限购的勋章
- **THEN** 系统在事务内：校验条件 → 扣减积分 → 库存 -1 → 写入 `xyi_medal_order`（status=paid）→ 写入 `xyi_medal_user` → 提交事务 → 发送「获得勋章」通知

#### Scenario: 库存不足
- **WHEN** 用户购买库存为 0 的勋章
- **THEN** 系统回滚事务，返回「库存不足」错误，不扣积分

#### Scenario: 限购次数超限
- **WHEN** 用户购买次数已达该勋章限购上限
- **THEN** 系统返回「已达限购上限」错误，不扣积分

#### Scenario: 未上架
- **WHEN** 当前时间不在上架时间范围内
- **THEN** 勋章商城不展示购买按钮，且直接请求购买接口返回「勋章未上架」

### Requirement: 等级自动获取勋章
系统 SHALL 支持勋章配置等级要求，当用户等级 ≥ 设定值时自动发放勋章。通过每日定时任务扫描全站用户等级触发，可后台开关「实时触发」选项。

#### Scenario: 定时任务扫描
- **WHEN** 每日定时任务执行
- **THEN** 系统扫描所有「等级途径」启用且未持有该勋章的用户，对等级达标的批量发放，发送「获得勋章」通知

#### Scenario: 实时触发
- **WHEN** 用户等级提升且该勋章开启实时触发
- **THEN** 系统在等级更新 hook 中即时发放勋章（若未持有且等级达标）

### Requirement: 用户申请与审核
系统 SHALL 支持用户对开启「申请审核」途径的勋章提交申请，可配置申请是否消耗积分或需满足前置条件（等级/已持有某勋章）。后台审核列表支持待审核/已通过/已拒绝筛选，审核通过自动发勋章，拒绝发送通知。支持每日申请次数限制。

#### Scenario: 提交申请
- **WHEN** 用户对支持申请的勋章提交申请理由
- **THEN** 系统校验每日申请次数限制、前置条件，写入 `xyi_medal_apply`（status=pending），不立即发勋章

#### Scenario: 申请消耗积分
- **WHEN** 勋章配置「申请消耗积分」且用户提交申请
- **THEN** 系统在事务内扣减积分并写入申请记录（status=pending，paid_credits=数量）；审核拒绝时退还积分

#### Scenario: 审核通过
- **WHEN** 管理员在审核列表点击通过并填写理由
- **THEN** 系统写入 `xyi_medal_user`，更新申请记录 status=approved，发送「获得勋章」通知

#### Scenario: 审核拒绝并退分
- **WHEN** 管理员点击拒绝并填写理由
- **THEN** 系统更新申请记录 status=rejected，若有扣积分则退还，发送「申请被拒」通知

#### Scenario: 每日申请次数限制
- **WHEN** 用户当日申请次数已达上限
- **THEN** 系统返回「今日申请次数已达上限」并阻止提交

### Requirement: 勋章多位置展示
系统 SHALL 在以下位置展示用户佩戴的勋章：用户主页用户名后、帖子详情页楼主信息、回帖楼层用户名后、个人中心资料页用户名后。勋章图标 hover 显示浮层（名称、描述、获得时间、有效期）。

#### Scenario: 帖子详情楼主展示
- **WHEN** 用户访问帖子详情页
- **THEN** 楼主用户名后渲染其佩戴中的勋章图标（按佩戴排序），hover 显示浮层

#### Scenario: 回帖楼层展示
- **WHEN** 用户访问帖子详情页回帖列表
- **THEN** 每楼层用户名后渲染该楼层作者佩戴中的勋章图标

#### Scenario: 双模板渲染
- **WHEN** PC 端与移动端访问
- **THEN** PC hook 与移动 hook 各渲染一份 HTML，移动端 id 加 `-mobile` 后缀，CSS 控制显隐

### Requirement: 佩戴管理
系统 SHALL 允许用户在「我的勋章墙」选择佩戴哪些勋章，设置最大佩戴数（后台可配），支持拖拽排序，未佩戴的勋章仅在勋章墙显示。

#### Scenario: 设置佩戴
- **WHEN** 用户勾选 N 个勋章为佩戴并拖拽排序后提交
- **THEN** 系统校验 N ≤ 最大佩戴数，更新 `xyi_medal_user.worn` 与 `worn_sort`，清空该用户佩戴缓存

#### Scenario: 超出最大佩戴数
- **WHEN** 用户勾选数量超过后台设置的最大佩戴数
- **THEN** 系统返回「最多佩戴 N 个」错误并阻止提交

### Requirement: 个人中心入口
系统 SHALL 在 PC 端个人中心侧边栏增加「我的勋章」菜单项，移动端个人中心 Tab 增加「勋章」入口。

#### Scenario: PC 端入口
- **WHEN** 用户访问个人中心
- **THEN** 侧边栏显示「我的勋章」菜单，点击跳转 `/my-medal.htm`

#### Scenario: 移动端入口
- **WHEN** 用户访问移动端个人中心
- **THEN** Tab 栏显示「勋章」入口，点击进入移动端勋章墙

### Requirement: 通知与消息模板
系统 SHALL 在以下事件触发站内通知/私信：获得勋章、勋章被回收、申请被拒、勋章即将到期。后台提供四套模板编辑（标题+内容），支持变量插值（用户名、勋章名、原因、到期时间等）。用户可在通知设置中选择是否接收此类消息。

#### Scenario: 获得勋章通知
- **WHEN** 用户通过任意途径获得勋章
- **THEN** 系统按「获得勋章」模板渲染并调用 Xiuno X 内置通知系统发送站内通知

#### Scenario: 即将到期提醒
- **WHEN** 每日定时任务发现某用户勋章将在 N 天内到期
- **THEN** 系统按「即将到期」模板发送提醒通知，同一勋章同一用户每天最多提醒一次

#### Scenario: 模板变量插值
- **WHEN** 管理员编辑模板内容含 `{username}`/`{medal_name}`/`{reason}`/`{expire_date}`
- **THEN** 系统在发送时将变量替换为实际值

### Requirement: 到期自动回收
系统 SHALL 支持限时勋章到期自动回收，通过每日定时任务扫描到期记录，回收并发送「勋章被回收」通知。

#### Scenario: 到期回收
- **WHEN** 每日定时任务发现某用户勋章 `expire_at <= 当前时间`
- **THEN** 系统将该记录 `status` 置为 expired，清空佩戴状态，发送「勋章被回收」通知

### Requirement: 后台数据统计
系统 SHALL 在后台提供勋章持有数统计与发放趋势（近 30 天每日发放数）。

#### Scenario: 持有数统计
- **WHEN** 管理员访问数据统计页
- **THEN** 系统展示每个勋章的当前持有用户数、累计发放数、已回收数

### Requirement: 权限设置
系统 SHALL 支持后台配置哪些用户组可以购买勋章、申请勋章、可见勋章中心入口。

#### Scenario: 用户组权限
- **WHEN** 管理员在权限设置页勾选允许购买/申请/可见的用户组
- **THEN** 系统将配置写入 `setting`，前台对应入口按用户组判断可见性与可操作性

### Requirement: CSRF 与安全
所有 POST 操作 SHALL 包含 `CsrfService::input()`，处理逻辑开头校验 `CsrfService::check()`。所有输出使用 `esc_html()`/`esc_attr()`/`esc_js()`。

#### Scenario: 缺少 CSRF token
- **WHEN** POST 请求未携带 CSRF token
- **THEN** 系统返回 CSRF 校验失败错误并终止

### Requirement: 定时任务
系统 SHALL 注册每日定时任务处理：到期回收、即将到期提醒、等级达成发放。通过 `hook/model_cron_daily_end.php` 实现。

#### Scenario: 每日任务执行
- **WHEN** Xiuno X 每日定时任务触发
- **THEN** 系统按顺序执行：到期回收 → 即将到期提醒 → 等级达成发放，每步记录日志

## 技术约束
- 遵循 Xiuno X 插件规范，目录名 `xyi_medal`（两段格式）。
- 前端：Bootstrap 5.3 + Tabler Icons + htmx 4，禁止 jQuery/Alpine.js。
- 所有 POST 含 CSRF token。
- 积分操作使用 `CreditsService`，事务保证原子性（`db_sql_find` 保留复杂 SQL 时加注释）。
- 缓存使用 `CacheHelper::remember()`/`pluginKey()`/`pluginDeletePrefix()`。
- 数据库表 `DEFAULT CHARSET=utf8mb4`，`db_*` 函数传表名不含前缀。
- 用户信息显示用 `user_find_by_uids`/`user_read`，模板取 `display_name`。
- Service 调用核心类前 `include_once` 守卫。
- 后台模板 include `ADMIN_PATH` 的 header/footer；前台用 `APP_PATH`。
- PC/移动端双模板 id 加 `-mobile` 后缀。
- 命名前缀：表/变量/语言键/JS 全局/setting 键/CSS class 全部带 `xyi_medal_` 前缀。
