<?php
!defined('DEBUG') AND exit('Access Denied');
$gid != 1 && $gid != 2 AND message(-1, lang('xyi_verify_no_permission'));

// 顶部导航标签（配置 / 认证类型 / 认证审核 三个子页面入口）
// 配置项是当前页，类型和审核链接到对应 admin 路由

if ($method == 'POST' && !empty($_POST)) {
    CsrfService::check();
    $action = param('xyi_verify_action', '');
    if ($action == 'save_settings') {
        // 用户组多选：核心 param() 默认对字符串做 htmlspecialchars，多选数组从 $_POST 直接取并逐个 intval
        $gidsRaw = isset($_POST['gids']) && is_array($_POST['gids']) ? $_POST['gids'] : array();
        $gids = array();
        foreach ($gidsRaw as $g) {
            $gids[] = intval($g);
        }

        $settings = array(
            'open'        => intval(param('open', 0)),
            'credits_min' => intval(param('credits_min', 0)),
            'gids'        => $gids,
            'icon_source' => param('icon_source', 'tabler'),
            // 通知模板含占位符 {username}/{type}/{reason}，第 3 参数 FALSE 关闭 htmlspecialchars
            'templates'   => array(
                'approve' => param('template_approve', '', FALSE),
                'reject'  => param('template_reject', '', FALSE),
                'revoke'  => param('template_revoke', '', FALSE),
            ),
        );
        XyiVerifyService::saveSettings($settings);
        message(0, lang('xyi_verify_save_success'), array('redirect_url' => admin_plugin_setting_url('xyi_verify')));
    }
}

$settings = XyiVerifyService::getSettings();

// 用户组列表：核心 group 表，传给模板供多选
$grouplist = db_find('group', array(), array('gid' => 1), 1, 100, 'gid');
if (!is_array($grouplist)) {
    $grouplist = array();
}

$header['title'] = lang('xyi_verify_setting_title');
include _include(APP_PATH.'plugin/xyi_verify/view/htm/admin/xyi_verify_setting.htm');
