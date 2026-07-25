# Checklist

## 插件骨架与 conf.json
- [x] `conf.json` 含 name/brief/version(1.0.0)/bbs_version/type，不含 id/installed/enable
- [x] `conf.json.hooks_rank` 键名与 hook 文件名（含扩展名）完全一致
- [x] `conf.json.overwrites_rank` 为 object 类型（非 array）
- [x] 插件目录名 `xyi_medal` 符合两段格式
- [ ] `upload/` 目录存在且可写

## install / uninstall / upgrade
- [x] `install.php` 用 `CREATE TABLE IF NOT EXISTS` 幂等
- [x] `install.php` 开头 `!defined('DEBUG') AND exit('Access Denied');`
- [x] 5 张表均 `DEFAULT CHARSET=utf8mb4`
- [x] 表前缀用 `$db->tablepre`，db_* 函数传表名不含前缀
- [x] `install.php` 通过 `setting_set()` 写入默认配置（max_worn、通知模板、用户组权限）
- [x] `uninstall.php` 标准拼写（非 unstall.php），DROP 全部 5 张表 + kv_delete + setting_delete
- [x] `upgrade.php` 存在（v1.0.0 可为空函数体）

## Service 层
- [x] 6 个 Service 类（MedalCategoryService/MedalService/MedalUserService/MedalApplyService/MedalOrderService/MedalNotifyService）通过 `hook/model_inc_file.php` 注册
- [x] Service 静态方法模式，构造函数调 `CacheHelper::registerKeys()`
- [x] 缓存用 `CacheHelper::remember()` + `pluginKey()`，写后 `pluginDeletePrefix()`
- [x] `MedalOrderService::purchase` 与 `MedalApplyService::submit/approve/reject` 使用事务保证原子性
- [x] 积分操作调用 `CreditsService`，调用前 `include_once` 守卫
- [x] `MedalUserService::grant` 正确计算 `expire_at`（永久=NULL，限时=granted_at+valid_days*86400）
- [x] `MedalUserService::revoke` 处理级联：清佩戴、置 status、发通知
- [x] `MedalNotifyService::render_template` 正确替换 `{username}`/`{medal_name}`/`{reason}`/`{expire_date}`/`{operator}` 变量

## 后台管理
- [x] 后台每个页面首尾 include `ADMIN_PATH . 'view/htm/header.inc.htm'` 与 `footer.inc.htm`
- [x] `setting.php` 开头权限检查 `$gid != 1 && $gid != 2 AND message(-1, '无权限');`
- [x] 后台勋章列表支持分页、搜索、分类筛选、启用/禁用快捷操作
- [x] 后台勋章编辑表单含全部字段（名称、图标上传/外链、描述、分类、获得途径多选、购买设置、等级要求、有效期、自动回收、排序、启用）
- [x] 图标上传接口 CSRF 校验，文件存入 `plugin/xyi_medal/upload/`
- [x] 删除勋章时级联回收所有用户持有记录并发通知
- [x] 手动授予支持用户搜索 + 批量勾选 + 原因填写
- [x] 申请审核列表支持 pending/approved/rejected 筛选
- [x] 审核通过自动发勋章 + 通知；拒绝退积分 + 通知
- [x] 订单管理页可查看购买记录与异常退款
- [x] 通知模板设置含四套场景（获得/回收/申请被拒/到期提醒）标题与内容编辑
- [x] 权限设置支持用户组勾选（购买/申请/可见）
- [x] 数据统计展示每个勋章持有数、累计发放、已回收数 + 近 30 天趋势

## 前台用户界面
- [x] 勋章中心首页按分类分组展示启用勋章，入口按用户组权限判断可见性
- [x] 勋章详情页支持购买（htmx POST）与申请（表单提交）
- [x] 我的勋章墙展示持有勋章（佩戴/未佩戴分组）
- [x] 佩戴管理支持勾选 + 拖拽排序，前后端双校验最大佩戴数
- [x] 个人中心 PC 侧边栏「我的勋章」菜单 hook 注入
- [x] 移动端个人中心 Tab「勋章」入口 hook 注入

## 展示 hook
- [x] 帖子详情楼主展示 hook（PC `thread_subject_badge_after.htm` + 移动 `*_mobile.htm`）
- [x] 回帖楼层用户名后展示 hook（PC `post_list_inc_username_after.htm` + 移动 `*_mobile.htm`）
- [x] 用户主页用户名后展示 hook
- [x] 个人中心资料页用户名后展示 hook
- [x] 移动端 hook 文件 id 加 `-mobile` 后缀
- [x] 勋章图标 hover 显示浮层（名称、描述、获得时间、有效期）
- [x] 用户信息显示用 `user_find_by_uids`/`user_read`，模板取 `display_name`

## 全局资源与前端规范
- [x] `static/css/xyi_medal.css` 与 `static/js/xyi_medal.js` 放 `static/` 目录
- [x] 静态资源引用用 `$conf['view_url'] . '../plugin/xyi_medal/static/...'`（非 APP_PATH/相对路径）
- [x] `static/*.js` 中无 `<?php` 代码
- [x] 翻译串通过 hook 模板注入 `window.XYI_MEDAL_I18N`，JS 用 `window.XYI_MEDAL_I18N || {fallback}` 读取
- [x] 全局 CSS 通过 `hook/header_link_after.htm` 引入
- [x] 全局 JS 通过 `hook/footer_js_after.htm` 引入
- [x] 拖拽排序用原生 JS（无 jQuery/Alpine.js）
- [x] Card 组件加 `x-card` class，无裸 `border`

## 定时任务与通知
- [x] `hook/model_cron_daily_end.php` 注册每日任务
- [x] 到期回收扫描正确（`expire_at <= now` 且 status=active）
- [x] 即将到期提醒扫描正确（`expire_at <= now+remind_days*86400`），同一勋章同一用户每天最多提醒一次
- [x] 等级达成发放扫描正确（channels 含 level 且未持有的达标用户）
- [x] 通知通过 Xiuno X 内置通知系统发送
- [x] 四套通知模板均能正确触发（获得/回收/申请被拒/到期提醒）

## CSRF 与安全
- [x] 所有 POST 表单含 `CsrfService::input()`
- [x] 所有 POST 处理以 `CsrfService::check()` 开头
- [x] 所有输出用 `esc_html()`/`esc_attr()`/`esc_js()`，无 `esc_textarea()`
- [x] 后台权限检查到位（`$gid != 1 && $gid != 2`）
- [x] 前台用户组权限校验到位（购买/申请/可见）

## hook 规范
- [x] PHP hook 以 `<?php exit;` 开头
- [x] `.htm` hook 以 `<?php` 开头（非 `<?php exit;`）
- [x] hook 文件名（含扩展名）与源码标记完全一致
- [x] hook 文件无 `return;`（路由层 + model 层 + view 层全适用）
- [x] hook 内逻辑用 `if (条件) { ...全部逻辑... }` 包裹

## 命名与缓存
- [x] 表/变量/语言键/JS 全局/setting 键/CSS class 全部带 `xyi_medal_` 前缀
- [x] 缓存键用 `CacheHelper::pluginKey()`
- [x] 写操作后用 `CacheHelper::pluginDeletePrefix()` 清插件缓存
- [x] 无 `xn_`/`xnx_` 前缀（官方预留）

## 语言与文档
- [x] `hook/lang_zh_cn_bbs.php` 中文语言键完整
- [x] `readme.md` 含使用文档与更新日志 v1.0.0

## 测试与审计
- [ ] 清 `tmp/` 编译缓存后插件功能正常
- [ ] 递增 `conf/conf.php` 的 `static_version`
- [ ] PC + 移动端双模板展示均正常
- [x] Grep 审计 `jQuery`/`$.ajax`/`$.fn` 应无结果
- [x] Grep 审计 `Alpine`/`x-data`/`x-show` 应无结果
- [x] Grep 审计 `hook/` 目录无 `return;`
- [x] Grep 审计 `static/*.js` 无 `<?php`
- [x] Grep 审计 `esc_textarea` 全局无结果
- [x] `conf.json` 不含 `id`/`installed`/`enable` 字段
- [ ] 核心场景验证通过：后台 CRUD/授予/审核/订单/模板/权限/统计 + 前台商城/详情/购买/申请/勋章墙/佩戴 + 定时任务到期回收/提醒/等级发放
