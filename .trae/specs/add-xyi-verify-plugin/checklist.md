# xyi_verify 验收检查清单

## 插件规范
- [x] conf.json 必填字段完整（name/brief/version/bbs_version/installed/enable/hooks_rank/overwrites_rank/dependencies）
- [x] conf.json 的 hooks_rank 键名与 hook 文件名（含扩展名）完全一致
- [x] 插件目录结构完整（conf.json、install.php、uninstall.php、upgrade.php、model/、route/、view/htm/、hook/、static/js/、static/css/、lang/）
- [x] 所有命名带 `xyi_verify` 前缀（表/变量/语言键/JS/CSS/setting key）

## 数据库
- [x] 4 张表均使用 `xyi_verify_` 前缀且 ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
- [x] install.php 建表用 `IF NOT EXISTS` 幂等
- [x] install.php 末尾清理 `tmp/model.min.php`
- [x] uninstall.php 删 4 张表 + kv_delete + XnEvent::off 清理监听
- [x] uninstall.php 文件名是 `uninstall.php`（非 `unstall.php`）
- [x] upgrade.php 用 SHOW COLUMNS + ALTER TABLE 幂等逻辑

## 安全
- [x] 所有 POST 表单含 `CsrfService::input()` + `CsrfService::check()`
- [x] setting.php 与后台路由开头有 `$gid != 1 && $gid != 2 AND message(-1, '无权限')` 权限检查
- [x] 所有输出用 `esc_html()` / `esc_attr()` / `esc_js()`
- [x] SQL 用户输入已 `intval()` 转义，优先用 `db_find`/`db_find_one`/`db_count`（非裸 db_sql_find）
- [x] 保留的复杂 SQL（如有 JOIN）加 `// 保留 db_sql_find` 注释

## Hook 规范
- [x] PHP hook 文件以 `<?php exit;` 开头
- [x] HTM hook 文件以 `<?php` 开头（非 `<?php exit;`，防白屏）
- [x] hook 文件扩展名与源码标记一致（.php / .htm）
- [x] 路由通过 `hook/model_route_table_end.php` 注册到 `$routes` 数组

## 前端规范
- [x] 无 jQuery（`$()`、`.on()`、`.ajax`）
- [x] 无 Alpine.js（x-data/x-show 等）
- [x] 用 Bootstrap 5.3 + Tabler Icons（`<i class="ti ti-xxx"></i>`）
- [x] Card 组件加 `x-card` class，无裸 `border`/`border-bottom` 分隔
- [x] JS/CSS 放在 `static/js/`、`static/css/`（非 view/htm/）
- [x] 引用插件静态资源用 `$conf['view_url'] . '../plugin/xyi_verify/static/js/xxx.js'`

## URL 与路由
- [x] 所有 URL 用 `url()`/`route_url()`/命名快捷函数生成，无硬编码 `.htm` 后缀
- [x] 分页 URL 用 `route_url('xxx_page', [])` 保留 `{page}` 占位符
- [x] 缓存刷新/跳转用 `$site_url . url("xxx")` 而非 `$site_url . '/xxx.htm'`

## 缓存与 Service
- [x] Service 类构造函数调用 `CacheHelper::registerKeys('xyi_verify', ...)` 注册缓存键
- [x] 数据缓存用 `CacheHelper::remember()` 而非裸 cache_get/cache_set
- [x] 清除缓存用 `CacheHelper::pluginDeletePrefix('xyi_verify')`
- [x] 帖子列表 hook 用静态缓存（`getUserVerifyCached($uid)`）避免 N+1
- [x] 调用 CreditsService 前 `include_once APP_PATH . 'lib/CreditsService.php'`（生产环境 min.php 类加载顺序不可预测）

## 用户信息
- [x] 获取用户信息用 `user_read()`/`user_read_cache()`/`user_find_by_uids()`（自动生成 display_name），禁止 `db_find('user')` 后直接取 username
- [x] 模板显示用户名统一取 `$user['display_name']`

## 功能验收 - 前台
- [x] 认证申请页可正常展示，门槛不满足时禁用提交并提示
- [x] 满足条件用户可提交申请，状态为待审核，跳转状态页
- [x] 已认证/待审核用户无法重复提交
- [x] 个人中心展示认证状态（未申请/审核中/已通过/已拒绝 + 拒绝理由）
- [x] 已通过认证用户头像旁显示认证图标，悬浮显示认证名称
- [x] 关闭认证申请时前台显示「暂未开放」提示

## 功能验收 - 认证标识展示
- [x] 认证用户在帖子主题用户名旁显示认证图标
- [x] 认证用户在回帖用户名旁显示认证图标
- [x] 未认证用户不显示认证标识
- [x] Tabler Icons 图标与自定义图片两种来源均正常显示

## 功能验收 - 后台认证类型管理
- [x] 列表展示所有认证类型（ID/名称/图标预览/启用状态/操作）
- [x] 添加/编辑表单含名称（必填）、图标选择器、描述、启用开关
- [x] 删除已有认证用户的类型被阻止并提示
- [x] 删除无关联用户的类型成功（二次确认）
- [x] 编辑后已通过认证用户展示样式立即同步（缓存失效）

## 功能验收 - 后台认证审核管理
- [x] 顶部筛选（类型/状态/关键词）正常工作
- [x] 列表展示申请人头像/用户名、申请类型、提交时间、资料摘要
- [x] 资料摘要点击可展开查看完整资料
- [x] 通过操作：二次确认 → 状态置为已通过 → 用户获认证标识 → 发送通知
- [x] 拒绝操作：弹窗填理由 → 状态置为已拒绝 → 发送通知（附理由）
- [x] 撤销操作：已通过用户可撤销 → 恢复未认证 → 发送通知
- [x] 批量通过/拒绝选中待审核申请正常
- [x] 已审核记录显示审核人、审核时间、结果标签

## 功能验收 - 配置项
- [x] 开放认证申请开关生效
- [x] 申请最低积分配置生效（0 表示不限）
- [x] 允许申请用户组多选配置生效（空表示全部）
- [x] 图标默认来源配置生效（Tabler Icons / 自定义图片）
- [x] 通知模板可编辑，占位符 {username}/{type}/{reason} 正确替换

## 功能验收 - 通知与日志
- [x] 通过/拒绝/撤销均发送站内通知
- [x] 通知内容使用配置模板，占位符替换正确
- [x] 每次审核操作写入审核日志（操作人/时间/结果/备注）

## 交付物
- [x] readme.md 含使用说明 5 步 + 更新日志 v1.0.0 (2026-07-23)
- [x] 全流程自测通过（申请→审核→通知→标识展示）
- [x] 对照 xiuno-plugin-dev 交付检查表全部通过
