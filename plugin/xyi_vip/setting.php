<?php
!defined('DEBUG') AND exit('Access Denied');

$gid != 1 && $gid != 2 AND message(-1, '无权限');

if ($method == 'POST') {
    CsrfService::check();
    // 本概览页无保存逻辑，仅展示各管理子页入口
}

// 后台各管理子页入口（路由由 admin_index_route_case_end.php 注册）
$xyi_vip_admin_links = array(
    array('url' => url('admin/vip-level'), 'icon' => 'ti ti-award', 'title' => lang('xyi_vip_level_manage'), 'desc' => '配置 6 级 VIP 名称、图标、成长值门槛、特权组合、颜色与阅读权限增加值'),
    array('url' => url('admin/vip-package'), 'icon' => 'ti ti-package', 'title' => lang('xyi_vip_package_manage'), 'desc' => '配置月 / 季 / 半年 / 年套餐的价格、天数、赠送成长值与启用状态'),
    array('url' => url('admin/vip-rule'), 'icon' => 'ti ti-adjustments', 'title' => lang('xyi_vip_rule_manage'), 'desc' => '配置每元 / 每积分成长值、时长叠加 / 重置、提前提醒天数、可购买用户组、特权叠加模式'),
    array('url' => url('admin/vip-pay'), 'icon' => 'ti ti-credit-card', 'title' => lang('xyi_vip_pay_config'), 'desc' => '配置积分支付字段、兑换比例、第三方参数与沙箱开关'),
    array('url' => url('admin/vip-order'), 'icon' => 'ti ti-receipt', 'title' => lang('xyi_vip_order_manage'), 'desc' => '查看订单流水，支持手动补单与退款操作'),
    array('url' => url('admin/vip-user'), 'icon' => 'ti ti-users', 'title' => lang('xyi_vip_user_manage'), 'desc' => '按 UID 搜索用户，修改等级、到期时间、成长值并赠送天数'),
    array('url' => url('admin/vip-notify'), 'icon' => 'ti ti-bell', 'title' => lang('xyi_vip_notify_manage'), 'desc' => '编辑开通 / 续费 / 到期 / 提升通知模板，支持 {username} / {level} / {expire} 变量'),
);

include _include(ADMIN_PATH.'view/htm/header.inc.htm');
?>
<div class="row">
    <div class="col-12">
        <div class="card x-card mb-3">
            <div class="card-body">
                <h5 class="card-title mb-1"><i class="ti ti-crown"></i> <?php echo esc_html(lang('xyi_vip_name')); ?></h5>
                <p class="card-text text-muted mb-0"><?php echo esc_html(lang('xyi_vip_brief')); ?></p>
            </div>
        </div>
    </div>
    <?php foreach ($xyi_vip_admin_links as $xyi_vip_link): ?>
    <div class="col-md-6 col-xl-4 mb-3">
        <div class="card x-card h-100">
            <div class="card-body d-flex flex-column">
                <h6 class="card-title">
                    <i class="<?php echo esc_attr($xyi_vip_link['icon']); ?>"></i>
                    <?php echo esc_html($xyi_vip_link['title']); ?>
                </h6>
                <p class="card-text text-muted small flex-grow-1"><?php echo esc_html($xyi_vip_link['desc']); ?></p>
                <a href="<?php echo esc_attr($xyi_vip_link['url']); ?>" class="btn btn-primary btn-sm mt-2">
                    <i class="ti ti-arrow-right"></i> <?php echo esc_html(lang('xyi_vip_enter')); ?>
                </a>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php
include _include(ADMIN_PATH.'view/htm/footer.inc.htm');
