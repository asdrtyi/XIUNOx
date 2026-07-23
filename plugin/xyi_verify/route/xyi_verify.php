<?php
!defined('DEBUG') AND exit('Access Denied');

$action = param(1, 'apply');

if ($action == 'apply') {
    user_login_check();
    $uid = intval($GLOBALS['uid']);
    $perm = XyiVerifyService::checkApplyPermission($uid);
    $types = XyiVerifyService::getTypeEnabled();

    if ($method == 'POST') {
        CsrfService::check();
        $typeId = intval(param('type_id', 0));
        $data = array(
            'real_name' => param('real_name', '', FALSE),
            'contact'   => param('contact', '', FALSE),
            'materials' => param('materials', '', FALSE),
        );
        $r = XyiVerifyService::createApply($uid, $typeId, $data);
        $code = intval($r['code']);
        $msg = isset($r['message']) ? $r['message'] : lang('xyi_verify_apply_success');
        $extra = array();
        if ($code === 0) {
            $extra['redirect_url'] = route_url('xyi_verify_status', array());
        }
        message($code === 0 ? 0 : 1, $msg, $extra);
    }

    $header['title'] = lang('xyi_verify_apply_title');
    include _include(APP_PATH.'plugin/xyi_verify/view/htm/xyi_verify_apply.htm');

} elseif ($action == 'status') {
    user_login_check();
    $uid = intval($GLOBALS['uid']);
    $status = XyiVerifyService::getUserStatus($uid);
    $header['title'] = lang('xyi_verify_my_verify');
    include _include(APP_PATH.'plugin/xyi_verify/view/htm/xyi_verify_status.htm');
}
