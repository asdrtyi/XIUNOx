# Tasks

- [x] Task 1: 创建插件骨架与 conf.json
  - [x] SubTask 1.1: 创建 `plugin/xyi_verify/` 目录结构（conf.json、install.php、uninstall.php、upgrade.php、model/、route/、view/htm/、hook/、static/js/、static/css/、lang/、readme.md）
  - [x] SubTask 1.2: 编写 conf.json（name/brief/version=1.0/bbs_version=1.1/installed=0/enable=0/hooks_rank/dependencies），hooks_rank 键名与 hook 文件名（含扩展名）完全一致
  - [x] SubTask 1.3: 编写 readme.md（使用说明 5 步 + 更新日志 v1.0.0）

- [x] Task 2: 编写 install.php / uninstall.php / upgrade.php
  - [x] SubTask 2.1: install.php 建 4 张表（`xyi_verify_type`/`xyi_verify_apply`/`xyi_verify_user`/`xyi_verify_log`，ENGINE=InnoDB DEFAULT CHARSET=utf8mb4），写入默认配置（setting_set('xyi_verify', [...])，含 open/credits_min/gids/icon_source/templates），末尾清理 `tmp/model.min.php`
  - [x] SubTask 2.2: uninstall.php 删 4 张表 + `kv_delete('xyi_verify')` + 清理 XnEvent 监听（`XnEvent::off(null, 'xyi_verify')`）
  - [x] SubTask 2.3: upgrade.php 幂等结构迁移骨架（SHOW COLUMNS + ALTER TABLE），预留版本号递增机制

- [x] Task 3: 编写 Service 类 `XyiVerifyService`
  - [x] SubTask 3.1: 创建 `model/XyiVerifyService.php`，构造函数调用 `CacheHelper::registerKeys('xyi_verify', ...)` 注册缓存键（type_list、user_status）
  - [x] SubTask 3.2: 认证类型方法：`getTypeList()`（CacheHelper::remember 缓存）、`getType($id)`、`addType($arr)`、`updateType($id, $arr)`、`deleteType($id)`（删除前检查关联认证用户，阻止删除）、`getTypeEnabled()`
  - [x] SubTask 3.3: 申请方法：`checkApplyPermission($uid)`（校验门槛：积分 + 用户组，调用 CreditsService 前先 include_once）、`getUserStatus($uid)`（未申请/审核中/已通过/已拒绝 + 拒绝理由）、`createApply($uid, $typeId, $data)`（防重复：已认证或待审核拒绝）、`getApplyList($cond, $page, $pagesize)`
  - [x] SubTask 3.4: 审核方法：`approve($applyId, $auditorUid)`（事务：更新申请状态 + 写用户认证状态 + 写日志 + 发通知 + 失效缓存）、`reject($applyId, $auditorUid, $reason)`、`batchApprove($ids, $auditorUid)`、`batchReject($ids, $auditorUid, $reason)`、`revoke($uid, $auditorUid, $reason)`
  - [x] SubTask 3.5: 通知方法：`sendNotify($uid, $templateKey, $vars)`（占位符 {username}/{type}/{reason} 替换，调用核心 notification_send）
  - [x] SubTask 3.6: 缓存方法：`getUserVerifyCached($uid)`（静态缓存避免帖子列表 N+1）、`invalidateTypeCache()`、`invalidateUserStatus($uid)`
  - [x] SubTask 3.7: 注册 hook `hook/model_inc_file.php`（`<?php exit;` + APP_PATH.'plugin/xyi_verify/model/XyiVerifyService.php'）

- [x] Task 4: 注册路由与语言包
  - [x] SubTask 4.1: hook `model_route_table_end.php` 注册前台路由（xyi_verify_apply/xyi_verify_status/xyi_verify_apply_page）和后台路由键
  - [x] SubTask 4.2: hook `index_route_case_end.php` 注册前台路由分发（case 'xyi_verify': include route/xyi_verify.php）
  - [x] SubTask 4.3: hook `admin_index_route_case_end.php` 注册后台路由分发（case 'xyi_verify_type' / 'xyi_verify_audit' / 'xyi_verify_setting'）
  - [x] SubTask 4.4: hook `lang_zh_cn_bbs.php` 注册语言键（xyi_verify_title/xyi_verify_apply/xyi_verify_status_* /xyi_verify_audit_* 等所有界面文案）

- [x] Task 5: 前台路由与模板
  - [x] SubTask 5.1: `route/xyi_verify.php` 处理 apply（GET 表单 / POST 提交，含 CSRF 校验、门槛校验、防重复）与 status（展示用户认证状态）
  - [x] SubTask 5.2: `view/htm/xyi_verify_apply.htm` 申请表单（真实姓名/联系方式/认证资料/认证类型选择），门槛不满足时禁用提交并提示
  - [x] SubTask 5.3: `view/htm/xyi_verify_status.htm` 状态展示页（未申请/审核中/已通过/已拒绝 + 拒绝理由 + 重新申请入口）

- [x] Task 6: 后台路由与模板 - 认证类型管理
  - [x] SubTask 6.1: `route/admin/xyi_verify_type.php` 处理 list/add/edit/delete（含权限检查 `$gid != 1 && $gid != 2 AND message(-1, '无权限')`、CSRF 校验、删除前关联检查）
  - [x] SubTask 6.2: `view/htm/admin/xyi_verify_type_list.htm` 列表（ID/名称/图标预览/启用状态/操作），复用 TablerIconPicker 组件
  - [x] SubTask 6.3: `view/htm/admin/xyi_verify_type_form.htm` 添加/编辑表单（名称/图标选择器或图片上传/描述/启用开关），删除二次确认

- [x] Task 7: 后台路由与模板 - 认证审核管理
  - [x] SubTask 7.1: `route/admin/xyi_verify_audit.php` 处理 list（筛选：类型/状态/关键词，分页）、approve/reject/batch_approve/batch_reject/revoke（CSRF 校验 + 事务）
  - [x] SubTask 7.2: `view/htm/admin/xyi_verify_audit_list.htm` 列表（申请人头像/用户名用 user_read 获取 display_name、申请类型、提交时间、资料摘要可展开、操作按钮 通过/拒绝/撤销），顶部筛选表单，批量选择
  - [x] SubTask 7.3: 拒绝理由弹窗 + 二次确认对话框（用 bootstrap.Modal，禁止 jQuery）

- [x] Task 8: 后台配置项 setting.php
  - [x] SubTask 8.1: `setting.php` 处理 POST 保存配置（权限检查 + CSRF + setting_set('xyi_verify', $arr) 数组直存）
  - [x] SubTask 8.2: `view/htm/admin/xyi_verify_setting.htm` 配置表单（开放申请开关/最低积分/用户组多选/图标来源/通知模板三段可编辑占位符）

- [x] Task 9: 前台认证标识 hooks
  - [x] SubTask 9.1: hook `post_user_after.htm` / `post_list_inc_username_after.htm` / `thread_info_end.htm` 注入认证图标（用 XyiVerifyService::getUserVerifyCached 静态缓存，Tabler Icons 或自定义 img，悬浮 tooltip 显示认证名称）
  - [x] SubTask 9.2: hook `user_info_after.htm` 注入个人中心头像旁认证图标 + 状态展示
  - [x] SubTask 9.3: hook `user_nav_end.htm` 与 `header_nav_user_menu_before.htm` 添加「我的认证」入口链接（用 route_url 生成 URL）
  - [x] SubTask 9.4: hook `header_link_after.htm` 注入全局 CSS（`$conf['view_url'] . '../plugin/xyi_verify/static/css/xyi_verify.css'`），hook `footer_js_after.htm` 注入全局 JS（tooltip 初始化）

- [x] Task 10: 静态资源与语言完善
  - [x] SubTask 10.1: `static/css/xyi_verify.css`（认证图标样式、tooltip 样式、x-card 卡片样式复用）
  - [x] SubTask 10.2: `static/js/xyi_verify.js`（tooltip 初始化、资料展开/收起、批量选择、二次确认弹窗，用原生 JS + bootstrap.Modal，禁止 jQuery/Alpine.js）

- [x] Task 11: 自测与规范验证
  - [x] SubTask 11.1: 后台启用插件，确认 4 张表创建、默认配置写入、tmp/model.min.php 已清理
  - [x] SubTask 11.2: 验证前台申请 → 后台审核（通过/拒绝/批量/撤销）→ 通知发送 → 标识展示 全流程
  - [x] SubTask 11.3: 对照 xiuno-plugin-dev 交付检查表逐项核对（CSRF/转义/前缀/缓存/url()/x-card/user_read 等）

# Task Dependencies
- Task 2 依赖 Task 1（需 conf.json 与目录骨架）
- Task 3 依赖 Task 2（Service 操作的表需先建）
- Task 4 依赖 Task 3（路由分发依赖 Service）
- Task 5/6/7/8 依赖 Task 4（路由与语言需先注册）
- Task 9 依赖 Task 3 + Task 4（hooks 调用 Service + 路由入口）
- Task 10 依赖 Task 9（CSS/JS 被 hooks 引用）
- Task 11 依赖 Task 1~10 全部完成
