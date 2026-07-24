<?php
!defined('DEBUG') AND exit('Access Denied');
$gid != 1 && $gid != 2 AND message(-1, '无权限');

$method = $method ?? '';

if ($method == 'POST' && !empty($_POST)) {
    CsrfService::check();
    $action = param('xyi_title_action', '');

    if ($action == 'save_type') {
        $id = intval(param('id', 0));
        $name = param('name', '');
        if ($name === '') {
            message(-1, lang('xyi_title_type_name') . '必填');
        }
        $data = [
            'name'               => param('name', ''),
            'color_type'         => intval(param('color_type', 0)),
            'color_main'         => param('color_main', '#000000'),
            'color_end'          => param('color_end', '#FFFFFF'),
            'gradient_direction' => param('gradient_direction', '90deg'),
            'icon'               => param('icon', ''),
            'description'        => param('description', ''),
            'enabled'            => intval(param('enabled', 0)),
            'display_order'      => intval(param('display_order', 0)),
        ];
        if ($id == 0) {
            XyiTitleService::typeCreate($data);
        } else {
            XyiTitleService::typeUpdate($id, $data);
        }
        message(0, lang('xyi_title_admin_save_ok'), ['redirect_url' => admin_plugin_setting_url('xyi_title')]);
    } elseif ($action == 'delete_type') {
        $id = intval(param('id', 0));
        XyiTitleService::typeDelete($id);
        message(0, lang('xyi_title_admin_save_ok'), ['redirect_url' => admin_plugin_setting_url('xyi_title')]);
    } elseif ($action == 'approve') {
        $id = intval(param('id', 0));
        XyiTitleService::approve($id, $uid);
        message(0, lang('xyi_title_admin_save_ok'), ['redirect_url' => admin_plugin_setting_url('xyi_title')]);
    } elseif ($action == 'reject') {
        $id = intval(param('id', 0));
        $reason = param('reject_reason', '');
        XyiTitleService::reject($id, $uid, $reason);
        message(0, lang('xyi_title_admin_save_ok'), ['redirect_url' => admin_plugin_setting_url('xyi_title')]);
    } elseif ($action == 'save_settings') {
        $settings = XyiTitleService::getSettings();
        $settings['enabled'] = intval(param('enabled', 0));
        $settings['show_thread'] = intval(param('show_thread', 0));
        $settings['show_post'] = intval(param('show_post', 0));
        $settings['position'] = param('position', 'after') == 'before' ? 'before' : 'after';
        $settings['min_credits'] = max(0, intval(param('min_credits', 0)));
        $gids = param('allow_gids', []);
        $settings['allow_gids'] = is_array($gids) ? array_map('intval', $gids) : [];
        XyiTitleService::saveSettings($settings);
        message(0, lang('xyi_title_admin_save_ok'), ['redirect_url' => admin_plugin_setting_url('xyi_title')]);
    } elseif ($action == 'save_templates') {
        $settings = XyiTitleService::getSettings();
        $settings['tpl_approve'] = param('tpl_approve', '', FALSE);
        $settings['tpl_reject'] = param('tpl_reject', '', FALSE);
        XyiTitleService::saveSettings($settings);
        message(0, lang('xyi_title_admin_save_ok'), ['redirect_url' => admin_plugin_setting_url('xyi_title')]);
    }
}

// Load all types
$xyi_title_types = XyiTitleService::typeList(false);

// Load apply list with filters
$xyi_title_status_filter = intval(param('status', -1)); // -1 = all
$xyi_title_type_filter = intval(param('type_filter', 0)); // 0 = all
$xyi_title_apply_page = max(1, intval(param('apply_page', 1)));
$xyi_title_apply_pagesize = 20;
$xyi_title_apply_cond = [];
if ($xyi_title_status_filter >= 0) $xyi_title_apply_cond['status'] = $xyi_title_status_filter;
if ($xyi_title_type_filter > 0) $xyi_title_apply_cond['type_id'] = $xyi_title_type_filter;
$xyi_title_apply_result = XyiTitleService::applyList($xyi_title_apply_cond, $xyi_title_apply_page, $xyi_title_apply_pagesize);
$xyi_title_apply_list = $xyi_title_apply_result['list'];
$xyi_title_apply_total = $xyi_title_apply_result['total'];

// Load applicant display_names (batch)
$xyi_title_applicant_uids = array_unique(array_filter(array_map(function($r){return intval($r['uid']);}, $xyi_title_apply_list)));
$xyi_title_applicants = [];
if ($xyi_title_applicant_uids) {
    $xyi_title_applicant_users = function_exists('user_find_by_uids') ? user_find_by_uids(implode(',', $xyi_title_applicant_uids)) : [];
    foreach ($xyi_title_applicant_users as $u) {
        $xyi_title_applicants[intval($u['uid'])] = isset($u['display_name']) ? $u['display_name'] : (isset($u['username']) ? $u['username'] : 'UID:'.$u['uid']);
    }
}

// Load reviewers (batch)
$xyi_title_reviewer_uids = array_unique(array_filter(array_map(function($r){return intval($r['reviewer_uid']);}, $xyi_title_apply_list)));
$xyi_title_reviewers = [];
if ($xyi_title_reviewer_uids) {
    $xyi_title_reviewer_users = function_exists('user_find_by_uids') ? user_find_by_uids(implode(',', $xyi_title_reviewer_uids)) : [];
    foreach ($xyi_title_reviewer_users as $u) {
        $xyi_title_reviewers[intval($u['uid'])] = isset($u['display_name']) ? $u['display_name'] : (isset($u['username']) ? $u['username'] : 'UID:'.$u['uid']);
    }
}

// Pagination for apply list (admin uses url() with page placeholder)
$xyi_title_apply_pagination = pagination(
    admin_plugin_setting_url('xyi_title') . '?apply_page={page}' . ($xyi_title_status_filter >= 0 ? '&status='.$xyi_title_status_filter : '') . ($xyi_title_type_filter > 0 ? '&type_filter='.$xyi_title_type_filter : ''),
    $xyi_title_apply_total,
    $xyi_title_apply_page,
    $xyi_title_apply_pagesize
);

// Settings
$xyi_title_settings = XyiTitleService::getSettings();

// Available user groups for the multiselect (XIUNOX has $groups global in admin)
global $groups;
$xyi_title_groups = isset($groups) ? $groups : [];

// Edit target (for the type edit form)
$xyi_title_edit_type = null;
$xyi_title_edit_id = intval(param('edit_id', 0));
if ($xyi_title_edit_id > 0) {
    $xyi_title_edit_type = XyiTitleService::typeGet($xyi_title_edit_id);
}

include _include(APP_PATH.'plugin/xyi_title/view/htm/setting.htm');
