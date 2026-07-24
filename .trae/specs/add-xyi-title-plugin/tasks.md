# Tasks

- [x] Task 1: 创建插件骨架与 conf.json
  - [x] SubTask 1.1: 创建 `plugin/xyi_title/conf.json`（name/brief/version=1.0.0/bbs_version=1.1/installed=0/enable=0/hooks_rank 占位/dependencies=[]）
  - [x] SubTask 1.2: 创建空目录 `hook/`、`route/`、`view/htm/`、`model/`、`static/js/`、`static/css/`、`lang/`

- [x] Task 2: 编写 install.php / uninstall.php / upgrade.php
  - [x] SubTask 2.1: `install.php` 建表 `xyi_title_type`（id, name, color_type, color_main, color_end, gradient_direction, icon, description, enabled, display_order, created）+ `xyi_title_apply`（id, uid, type_id, reason, status, reviewer_uid, review_time, reject_reason, created）+ `xyi_title_user`（id, uid UNIQUE, type_id, apply_id, updated），全部 `ENGINE=InnoDB DEFAULT CHARSET=utf8mb4`，幂等 `IF NOT EXISTS`
  - [x] SubTask 2.2: `install.php` 写入默认设置（总开关=1、帖子区=1、评论区=1、position=after、min_credits=0、allow_gids=[1,2,3,4,5,6,7,8,9,10,11]、通过模板、拒绝模板）
  - [x] SubTask 2.3: `install.php` 末尾清理 `tmp/model.min.php`
  - [x] SubTask 2.4: `uninstall.php` 删三张表 + `setting_delete('xyi_title')`
  - [x] SubTask 2.5: `upgrade.php` 预留幂等迁移骨架（当前版本无结构变更，仅清 tmp）

- [x] Task 3: 编写 Service 类 `XyiTitleService`
  - [x] SubTask 3.1: 创建 `model/XyiTitleService.php`，构造函数 `CacheHelper::registerKeys('xyi_title', [...])`
  - [x] SubTask 3.2: 设置读写 `getSettings()/saveSettings()`
  - [x] SubTask 3.3: 称号类型 CRUD：`typeList($onlyEnabled)/typeGet($id)/typeCreate()/typeUpdate()/typeDelete()`
  - [x] SubTask 3.4: 申请相关：`applyList($cond,$page,$pagesize)/applyCreate($uid,$typeId,$reason)/applyGet($id)/canApply($uid)`（返回 ['ok'=>bool,'msg'=>...]）
  - [x] SubTask 3.5: 审核操作：`approve($applyId,$reviewerUid)/reject($applyId,$reviewerUid,$rejectReason)`，内部更新 `xyi_title_user` 表，触发通知
  - [x] SubTask 3.6: 用户当前称号批量查询：`getCachedByUids($uids)` 静态缓存 + CacheHelper::remember，返回 uid=>type 数组；`renderHtml($type)` 输出纯色/渐变 span（含图标）
  - [x] SubTask 3.7: 通知发送 `notifyApprove($uid,$typeName)/notifyReject($uid,$typeName,$reason)`，使用 `notification_send`，模板占位符替换
  - [x] SubTask 3.8: 注册到 `hook/model_inc_file.php`

- [x] Task 4: 注册路由与语言
  - [x] SubTask 4.1: `hook/model_route_table_end.php` 注册 `$routes['my_title']='my-title'` 和 `$routes['my_title_apply']='my-title-apply'`
  - [x] SubTask 4.2: `hook/index_route_case_end.php` 分发 `case 'my-title': include APP_PATH.'plugin/xyi_title/route/my_title.php'; break;`
  - [x] SubTask 4.3: `hook/lang_zh_cn_bbs.php` 增加多语言键（`xyi_title_my`、`xyi_title_apply`、`xyi_title_status_pending` 等）

- [x] Task 5: 编写前台路由 `route/my_title.php`
  - [x] SubTask 5.1: `list` action - 显示当前生效称号 + 申请历史（分页）
  - [x] SubTask 5.2: `apply` action（GET）- 显示申请表单（可用称号类型列表）
  - [x] SubTask 5.3: `apply` action（POST）- 校验 CSRF + `canApply()` + 创建申请记录，成功跳回 list
  - [x] SubTask 5.4: 包含 `user_login_check()` 未登录拦截

- [x] Task 6: 编写前台模板 `view/htm/`
  - [x] SubTask 6.1: `my_title_list.htm` - 当前称号卡片 + 申请历史列表 + "申请称号"按钮
  - [x] SubTask 6.2: `my_title_apply.htm` - 申请表单（选择称号、理由 textarea、CSRF）
  - [x] SubTask 6.3: 所有 Card 用 `x-card` class，无 border 工具类，Tabler Icons 渲染

- [x] Task 7: 编写展示 Hook（帖子区/评论区/导航入口）
  - [x] SubTask 7.1: `hook/thread_info_end.htm` - 主题帖用户名旁渲染称号（按 position 配置靠前/靠后，读 `xyi_title_settings` 开关）
  - [x] SubTask 7.2: `hook/post_list_inc_username_after.htm` - 回帖用户名旁渲染称号
  - [x] SubTask 7.3: `hook/post_user_after.htm` - 楼中楼/点评用户名旁渲染称号（如该 hook 不存在则跳过）
  - [x] SubTask 7.4: `hook/user_nav_end.htm` - 个人中心导航"我的称号"入口
  - [x] SubTask 7.5: `hook/header_nav_user_menu_before.htm` - 顶部用户菜单"我的称号"入口
  - [x] SubTask 7.6: 展示 hook 内统一用 `XyiTitleService::getCachedByUids()` 批量取，避免 N+1

- [x] Task 8: 编写后台 setting.php 与后台模板
  - [x] SubTask 8.1: `setting.php` 开头权限检查 `$gid != 1 && $gid != 2 AND message(-1, '无权限');`
  - [x] SubTask 8.2: 处理 4 类 POST：save_type / delete_type / approve / reject / save_settings / save_templates，每类 `CsrfService::check()`
  - [x] SubTask 8.3: 默认加载类型列表、待审核申请分页列表、设置、模板，传给模板
  - [x] SubTask 8.4: `view/htm/setting.htm` - 4 个 Tab（类型管理 / 审核 / 显示设置 / 消息模板），用 Bootstrap 5 nav-tabs
  - [x] SubTask 8.5: 类型管理 Tab：列表 + 添加/编辑表单（颜色选择器 input[type=color]×2、方向 select、图标输入、启用开关）+ 删除按钮（二次确认 `XN.confirm`）
  - [x] SubTask 8.6: 审核 Tab：分页表格（申请人 display_name、称号、申请时间、状态、操作），通过/拒绝按钮 + 拒绝理由弹窗
  - [x] SubTask 8.7: 显示设置 Tab：总开关、帖子区开关、评论区开关、position 单选、min_credits 数字、allow_gids 多选
  - [x] SubTask 8.8: 消息模板 Tab：通过/拒绝两个 textarea，下方列出占位符说明

- [x] Task 9: 编写 readme.md
  - [x] SubTask 9.1: 使用说明 5 步（安装/添加类型/调整设置/前台申请/后台审核）
  - [x] SubTask 9.2: 更新日志 v1.0.0 (2026-07-24) 条目

- [x] Task 10: 本地校验与交付前自查
  - [x] SubTask 10.1: PHP 语法检查所有 .php 文件（`php -l`）
  - [x] SubTask 10.2: 确认 hook 文件名（含扩展名）与源码标记一致
  - [x] SubTask 10.3: 确认 conf.json hooks_rank 键名与 hook 文件名完全一致
  - [x] SubTask 10.4: 确认无 jQuery/Alpine、无硬编码 `.htm` 后缀、无 `border` 工具类
  - [x] SubTask 10.5: 确认所有 POST 有 `CsrfService::input()` + `CsrfService::check()`

# Task Dependencies
- Task 2 依赖 Task 1
- Task 3 依赖 Task 2
- Task 4 依赖 Task 1
- Task 5 依赖 Task 3、Task 4
- Task 6 依赖 Task 5
- Task 7 依赖 Task 3
- Task 8 依赖 Task 3
- Task 9 独立（可与 Task 5-8 并行）
- Task 10 依赖所有其它任务
