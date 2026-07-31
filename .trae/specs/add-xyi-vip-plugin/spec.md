# VIP会员插件 (xyi_vip) Spec

## Why
Xiuno BBS X 目前缺少完整的会员增值运营能力。站长无法通过付费会员体系进行商业化变现，也无法向付费用户提供差异化特权（红名、免积分下载/查看/回复、阅读权限提升等）。本插件提供一套开箱即用的 6 级 VIP 成长体系 + 套餐续费 + 分级特权 + 后台运营管理，填补该能力空白。

## What Changes
- 新增插件 `xyi_vip`（目录名遵循 `作者_功能标识` 两段规范），实现完整 VIP 会员中心。
- 新增数据表 `bbs_xyi_vip_user`（用户 VIP 状态）、`bbs_xyi_vip_order`（订单流水）。
- 新增 Service 类：`XyiVipService`（等级/成长/特权/到期）、`XyiVipOrderService`（订单/支付）。
- 新增前台路由 `vip`（VIP 中心、套餐选择、订单支付、支付回调），后台路由 `vip-*`（等级/套餐/支付/订单/用户/模板管理）。
- 新增 hook 注入：个人中心入口、帖子用户名红名、楼层用户信息 VIP 图标、头像悬浮卡、附件下载/主题查看/回复可见特权绕过、每日定时到期检查与提醒、全局 CSS、语言键。
- 新增配置项（`setting`）：6 级等级定义、4 套套餐、成长值规则、支付配置、通知模板、颜色配置、时长叠加/重置模式、提前提醒天数、可购买用户组、特权叠加模式。
- 新增 `readme.md`（使用文档 + 更新日志）。
- **BREAKING**：无（全新插件，不修改任何核心文件，全部通过 hook/Service 扩展）。

## Impact
- Affected specs: 无（首个插件 spec）。
- Affected code:
  - 新增目录：`plugin/xyi_vip/`（含 `conf.json`、`install.php`、`uninstall.php`、`upgrade.php`、`setting.php`、`model/`、`hook/`、`route/`、`view/htm/`、`static/`、`readme.md`）。
  - 依赖核心 Service：`CreditsService`（积分扣减/事务）、`CacheHelper`（缓存）、`CsrfService`（CSRF）、`NoticeService`/`UserNoticeService`（站内通知）、`SendMailService`（可选邮件）。
  - 依赖核心 hook 点：`model_inc_file.php`、`model_route_table_end.php`、`index_route_case_end.php`、`admin_index_route_case_end.php`、`header_link_after.htm`、`post_list_inc_username_after.htm`(+mobile)、`thread_list_inc_subject_after.htm`(+mobile)、`my_sidebar_nav_item_after.htm`(+mobile)、`model_cron_daily_end.php`、附件下载/主题查看/回复可见相关 hook（实现期核对精确 hook 名）、`user_read_end.php`、`lang_zh_cn_bbs.php`。
- 不修改 `model/`、`lib/`、`route/`、`view/`、`admin/`、`xiunophp/` 任何核心源码，全部通过 hook/overwrite 机制扩展。

## ADDED Requirements

### Requirement: VIP 等级与成长体系
系统 SHALL 预设 6 级 VIP（VIP1~VIP6），每级对应成长值门槛；后台 SHALL 可自定义每级名称、图标、成长值门槛、特权组合、昵称颜色。成长值通过充值/续费获得（兑换比例可配置），只增不减。用户达到门槛 SHALL 自动升级；VIP 到期后成长值保留但不享受特权，续费后 SHALL 恢复对应等级特权。

#### Scenario: 自动升级
- **WHEN** 用户通过支付获得成长值使其累计成长值达到 VIP3 门槛
- **THEN** 系统自动将其等级提升为 VIP3，立即享受 VIP3 特权组合，且不扣除成长值

#### Scenario: 到期后续费恢复
- **WHEN** 用户 VIP 已到期（成长值保留为 5000，对应 VIP3），用户续费月付套餐
- **THEN** 系统按成长值 5000 恢复 VIP3 等级特权并叠加新时长，发送续费成功通知

### Requirement: 充值续费
前端 VIP 中心 SHALL 展示当前等级、成长值、距离下一级进度条，并提供月/季/半年/年四种套餐（价格、时长、赠送成长值可配置）。点击开通/续费 SHALL 生成订单并对接支付方式（至少站内积分支付，可扩展第三方）。系统 SHALL 支持自动续费开关。支付成功 SHALL 按配置叠加或重置时长、发放成长值、发送通知。到期后 SHALL 自动取消特权并提前 N 天发送提醒。

#### Scenario: 积分支付开通
- **WHEN** 用户在 VIP 中心选择月付套餐并用站内积分支付成功
- **THEN** 系统以事务扣减对应积分，VIP 时长按配置叠加/重置，赠送对应成长值，触发等级检查，发送"开通成功"通知

#### Scenario: 到期提醒
- **WHEN** 距用户 VIP 到期剩余天数等于后台配置的提醒天数（1/3/7 天）
- **THEN** 系统发送到期提醒站内通知，通知内容使用对应模板并填充变量

### Requirement: VIP 特权实现
特权 SHALL 通过 hook 机制低侵入实现，并分级配置（不同等级享有不同特权组合）：
- **红名标识**：全站任意显示用户名位置（主题列表、帖子内容、回帖、个人中心、在线列表）VIP 用户昵称显示为可配置颜色并附等级图标。
- **提升阅读权限**：VIP 用户获得后台设定的额外阅读权限增加值。
- **积分下载附件**：VIP 用户下载附件自动跳过积分扣除，下载按钮提示"VIP免积分"。
- **积分查看主题**：VIP 用户可直接查看售价主题不扣积分，显示"VIP免费"标识。
- **回帖看隐藏内容**：VIP 用户无需回复即可查看"回复可见"隐藏内容，显示"VIP免回复"提示。

#### Scenario: VIP 免积分下载
- **WHEN** VIP2（已配置免下载特权）用户下载一个需扣除 10 积分的附件
- **THEN** 系统跳过积分扣减直接提供下载，下载按钮处显示"VIP免积分"提示

#### Scenario: 非VIP 无特权
- **WHEN** 普通用户（无 VIP 或 VIP 已到期）下载需积分附件
- **THEN** 系统按原逻辑扣减积分，不显示 VIP 特权提示

### Requirement: VIP 展示与入口
用户个人中心侧边栏（PC）和 Tab 栏（移动端）SHALL 增加"VIP会员"入口进入 VIP 中心。帖子内容页用户信息栏（头像下方）SHALL 显示 VIP 等级图标及到期时间。用户名片/悬浮卡 SHALL 显示 VIP 标识和成长值进度。

#### Scenario: 个人中心入口
- **WHEN** 已登录用户访问个人中心
- **THEN** 侧边栏（PC）/ Tab 栏（移动端）出现"VIP会员"入口，点击跳转 VIP 中心

### Requirement: 通知与消息
系统 SHALL 在开通成功、续费成功、VIP 到期提醒、等级提升事件触发站内通知/私信。后台 SHALL 可自定义通知模板，支持变量（用户名、等级、到期时间、充值金额等）。

#### Scenario: 等级提升通知
- **WHEN** 用户成长值跨过 VIP3 门槛自动升级
- **THEN** 系统发送"等级提升"通知，内容使用模板并填充用户名、新等级、新等级特权

### Requirement: 后台管理
后台 SHALL 提供：VIP 等级管理（6 级列表，编辑名称/图标/门槛/特权勾选项/颜色/阅读权限增加值）；套餐配置（≥4 套餐，价格/天数/成长值/启用）；支付配置（积分支付字段+兑换比例，第三方参数，沙箱）；成长值规则；颜色配置；订单管理（查看/手动补单/退款）；用户 VIP 管理（修改等级/到期/成长值/赠送天数）；通知模板（开通/续费/到期 1·3·7 天/提升）；权限设置（可购买用户组、特权叠加/独立模式）。所有后台操作 SHALL 校验 `gid==1||gid==2` 权限，POST SHALL 经 CSRF 校验。

#### Scenario: 手动调整用户 VIP
- **WHEN** 管理员在后台用户 VIP 管理页将某用户等级改为 VIP5 并赠送 30 天
- **THEN** 系统更新该用户等级与到期时间（在现有基础上叠加 30 天），清缓存，特权立即生效

### Requirement: 技术规范遵循
插件 SHALL 遵循 Xiuno X 插件规范：前端 Bootstrap 5 + Tabler Icons，无 jQuery/Alpine.js，交互用 htmx 4 + 原生 JS；POST 带 `CsrfService::input()` 并以 `CsrfService::check()` 开头；积分操作用 `CreditsService` 并保证事务原子性；VIP 到期检查通过 `model_cron_daily_end.php` 定时任务处理；特权通过 hook 修改权限验证/下载/显示逻辑；红名通过 hook 注入 CSS 类，不修改核心文件；命名全带 `xyi_vip_` 前缀；表用 `utf8mb4`；用户信息用 `user_read`/`user_find_by_uids` 取 `display_name`。

#### Scenario: CSRF 防护
- **WHEN** 用户在 VIP 中心提交支付表单
- **THEN** 表单包含 `CsrfService::input()`，后端 `CsrfService::check()` 校验通过后才处理订单

## MODIFIED Requirements
无（全新插件，不修改既有需求）。

## REMOVED Requirements
无。
