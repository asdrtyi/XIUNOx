<?php
!defined('DEBUG') AND exit('Access Denied');
$gid != 1 && $gid != 2 AND message(-1, lang('xyi_verify_no_permission'));

$action = param(2, 'list');

if ($action == 'list') {
    $types = XyiVerifyService::getTypeList();
    $header['title'] = lang('xyi_verify_type_manage');
    include _include(APP_PATH.'plugin/xyi_verify/view/htm/admin/xyi_verify_type_list.htm');

} elseif ($action == 'add') {
    if ($method == 'POST') {
        CsrfService::check();
        $name        = trim(param('name', ''));
        $iconType    = intval(param('icon_type', 1));
        $iconValue   = trim(param('icon_value', ''));
        $description = param('description', '', FALSE);
        $enable      = intval(param('enable', 1));
        if (empty($name)) {
            message(1, lang('xyi_verify_type_name_required'));
        }
        if (empty($iconValue)) {
            message(1, lang('xyi_verify_type_icon_required'));
        }
        $r = XyiVerifyService::addType(array(
            'name'        => $name,
            'icon_type'   => $iconType,
            'icon_value'  => $iconValue,
            'description' => $description,
            'enable'      => $enable,
            'create_time' => time(),
        ));
        if (empty($r)) {
            message(1, '保存失败');
        }
        message(0, lang('xyi_verify_save_success'), array('redirect_url' => url('admin-xyi_verify_type')));
    }
    $type = array('id' => 0, 'name' => '', 'icon_type' => 1, 'icon_value' => '', 'description' => '', 'enable' => 1);
    $header['title'] = lang('xyi_verify_type_add');
    include _include(APP_PATH.'plugin/xyi_verify/view/htm/admin/xyi_verify_type_form.htm');

} elseif ($action == 'edit') {
    $id = intval(param(3, 0));
    $type = XyiVerifyService::getType($id);
    if (empty($type)) {
        message(1, lang('xyi_verify_none'));
    }
    if ($method == 'POST') {
        CsrfService::check();
        $name        = trim(param('name', ''));
        $iconType    = intval(param('icon_type', 1));
        $iconValue   = trim(param('icon_value', ''));
        $description = param('description', '', FALSE);
        $enable      = intval(param('enable', 1));
        if (empty($name)) {
            message(1, lang('xyi_verify_type_name_required'));
        }
        if (empty($iconValue)) {
            message(1, lang('xyi_verify_type_icon_required'));
        }
        XyiVerifyService::updateType($id, array(
            'name'        => $name,
            'icon_type'   => $iconType,
            'icon_value'  => $iconValue,
            'description' => $description,
            'enable'      => $enable,
        ));
        message(0, lang('xyi_verify_save_success'), array('redirect_url' => url('admin-xyi_verify_type')));
    }
    $header['title'] = lang('xyi_verify_type_edit');
    include _include(APP_PATH.'plugin/xyi_verify/view/htm/admin/xyi_verify_type_form.htm');

} elseif ($action == 'delete') {
    if ($method != 'POST') {
        message(-1, 'method error');
    }
    CsrfService::check();
    $id = intval(param('id', 0));
    $r = XyiVerifyService::deleteType($id);
    $code = isset($r['code']) ? intval($r['code']) : 1;
    $msg = isset($r['message']) ? $r['message'] : '';
    if ($code === 0) {
        message(0, $msg, array('redirect_url' => url('admin-xyi_verify_type')));
    }
    message(1, $msg);
}
