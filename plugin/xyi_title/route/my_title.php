<?php
!defined('DEBUG') AND exit('Access Denied');

user_login_check();

$action = param(1, 'list');

if ($action === 'apply') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        CsrfService::check();
        $typeId = intval(param('type_id', 0));
        $reason = param('reason', '');

        $check = XyiTitleService::canApply($uid);
        if (!$check['ok']) {
            message(-1, $check['msg']);
        }

        if ($typeId <= 0) {
            message(-1, lang('xyi_title_apply_fail'));
        }
        $type = XyiTitleService::typeGet($typeId);
        if (!$type || empty($type['enabled'])) {
            message(-1, lang('xyi_title_apply_fail'));
        }

        $applyId = XyiTitleService::applyCreate($uid, $typeId, $reason);
        if ($applyId) {
            message(0, lang('xyi_title_apply_ok'), ['redirect_url' => route_url('my_title', [])]);
        } else {
            message(-1, lang('xyi_title_apply_fail'));
        }
    } else {
        $check = XyiTitleService::canApply($uid);
        if (!$check['ok']) {
            message(-1, $check['msg']);
        }
        $types = XyiTitleService::typeList(true);
        if (empty($types)) {
            message(-1, lang('xyi_title_no_types'));
        }
        include _include(APP_PATH.'plugin/xyi_title/view/htm/my_title_apply.htm');
    }
} else {
    $current = XyiTitleService::getCachedByUid($uid);
    $page = max(1, intval(param('page', 1)));
    $pagesize = 20;
    $result = XyiTitleService::applyList(['uid' => intval($uid)], $page, $pagesize);
    $list = $result['list'];
    $total = $result['total'];
    $pagination = pagination(route_url('my_title', []) . '?page={page}', $total, $page, $pagesize);
    $types = XyiTitleService::typeList(false);
    include _include(APP_PATH.'plugin/xyi_title/view/htm/my_title_list.htm');
}
