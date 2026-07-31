# Checklist

## 插件骨架与规范
- [ ] `conf.json` 含 name/brief/version=1.0.0/bbs_version/type=plugin，hooks_rank 键名含扩展名，overwrites_rank 为 object，不含 id/installed/enable
- [ ] `install.php` 用 `CREATE TABLE IF NOT EXISTS` 幂等建表 `xyi_vip_user`、`xyi_vip_order`，字符集 utf8mb4，含 `Access Denied` 守卫，写入默认配置
- [ ] `uninstall.php` 标准拼写，`DROP TABLE` 删两表，`setting_delete`/`kv_delete` 清配置
- [ ] `upgrade.php` 幂等迁移骨架，递增 version
- [ ] 插件目录名 `xyi_vip` 符合 `作者_功能标识` 两段规范；命名全带 `xyi_vip_` 前缀（表/变量/语言键/JS 全局/setting 键/CSS class）

## 数据模型与 Service
- [ ] `XyiVipService` 提供等级/成长/特权/到期查询与变更，缓存用 `CacheHelper::remember`/`pluginKey`/`pluginDeletePrefix`
- [ ] `XyiVipOrderService` 订单创建/积分支付（事务+`CreditsService`）/完成/查询
- [ ] `hook/model_inc_file.php` 注册两个 Service（逗号结尾）

## 路由
- [ ] 前台路由 `vip` 注册到 `$routes`，后台路由 `vip-*` 注册（等级/套餐/支付/订单/用户/通知/规则）
- [ ] 前台 `route/index.php` 用 `param(1,'list')` 取 action（list/package/pay/callback）

## 后台管理
- [ ] 后台所有页面开头校验 `gid==1||gid==2`，POST 以 `CsrfService::check()` 开头
- [ ] VIP 等级管理：6 级列表可编辑名称/图标/门槛/颜色/阅读权限增加值/特权勾选项
- [ ] 套餐配置：≥4 套餐（月/季/半年/年），价格/天数/成长值/启用
- [ ] 成长规则：每元/每积分成长值、时长叠加/重置、提前提醒 1/3/7 天、可购买用户组、特权叠加/独立
- [ ] 支付配置：积分支付字段+兑换比例，第三方参数占位，沙箱开关
- [ ] 订单管理：列表含用户/套餐/金额/支付方式/状态/时间，支持手动补单
- [ ] 用户 VIP 管理：可修改等级/到期/成长值/赠送天数
- [ ] 通知模板：开通/续费/到期/提升 标题+内容，支持 {username}/{level}/{expire}/{amount} 变量

## 前台 VIP 中心与支付
- [ ] VIP 中心展示当前等级、成长值、距下一级进度条、4 套餐卡片、自动续费开关
- [ ] 支付表单含 `CsrfService::input()`，用 htmx 4 提交
- [ ] 积分支付事务原子性（扣积分+发时长+发成长值+发通知一致）
- [ ] 支付成功后按时长叠加/重置配置生效，发放成长值，触发自动升级检查
- [ ] 支付回调骨架支持第三方支付扩展

## VIP 特权
- [ ] 红名：全站用户名位置（主题列表/帖子/回帖/个人中心/在线列表）显示可配置颜色+等级图标
- [ ] 阅读权限提升：VIP 用户获得 `read_perm_add` 额外阅读权限
- [ ] 免积分下载：VIP 跳过附件下载积分扣除，按钮提示"VIP免积分"
- [ ] 免积分查看：VIP 直接查看售价主题不扣积分，显示"VIP免费"
- [ ] 免回复查看：VIP 免回复查看"回复可见"隐藏内容，显示"VIP免回复"
- [ ] 特权分级配置生效（不同等级享有不同特权组合，非 VIP/到期用户无特权）

## 展示与入口
- [ ] 个人中心侧边栏（PC）+ Tab 栏（移动端）"VIP会员"入口
- [ ] 帖子内容页用户信息栏（头像下方）显示 VIP 等级图标+到期时间
- [ ] 用户名片/悬浮卡显示 VIP 标识+成长值进度
- [ ] PC/移动端双模板 id 加 `-mobile` 后缀，JS 同时处理两端

## 通知与定时任务
- [ ] 开通/续费/到期提醒/等级提升事件触发站内通知
- [ ] 通知内容使用模板并填充变量
- [ ] `model_cron_daily_end.php` 扫描到期用户取消特权并按提醒天数发通知

## 技术规范
- [ ] 前端 Bootstrap 5 + Tabler Icons，无 jQuery/Alpine.js，交互用 htmx 4 + 原生 JS
- [ ] 所有 POST 表单含 `CsrfService::input()`，处理以 `CsrfService::check()` 开头
- [ ] 所有输出用 `esc_html`/`esc_attr`/`esc_js`，无 `esc_textarea`
- [ ] PHP hook 以 `<?php exit;` 开头；`.htm` hook 以 `<?php` 开头；hook 无 `return;`
- [ ] `static/*.js` 无 `<?php` 代码；JS/CSS 放 `static/`，引用用 `$conf['view_url']`
- [ ] 用户信息用 `user_read`/`user_find_by_uids` 取 `display_name`
- [ ] URL 用命名快捷函数或 `url()`，不硬编码 `.htm`/`.html`
- [ ] 不修改任何核心源码（model/lib/route/view/admin/xiunophp）
- [ ] Service 调用核心类前 `include_once` 守卫

## 交付
- [ ] `readme.md` 含使用文档 7 步 + 更新日志 v1.0.0
- [ ] 清 `tmp/` 编译缓存后核心场景验证通过（含 PC+移动端）
- [ ] Grep 审计：`esc_textarea`/jQuery/Alpine/`return;` in hook/`<?php` in static js 均无结果
