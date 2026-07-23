<?php
!defined('DEBUG') AND exit('Access Denied');
$gid != 1 && $gid != 2 AND message(-1, lang('xyi_verify_no_permission'));

$action = param(2, 'list');
$adminUid = intval($uid);

if ($action == 'list') {
    $page = intval(param(3, 1));
    if ($page < 1) { $page = 1; }
    $pagesize = 20;

    $cond = array();
    $cond['type_id'] = param('type_id', '');
    $cond['status']  = param('status', '');
    $cond['keyword'] = trim(param('keyword', ''));

    $result = XyiVerifyService::getApplyList($cond, $page, $pagesize);
    $list = $result['list'];
    $total = $result['total'];

    // 批量获取申请人 + 审核人信息（避免 N+1，user_find_by_uids 自动生成 display_name）
    $uids = array();
    foreach ($list as $row) {
        $uids[intval($row['uid'])] = intval($row['uid']);
        if (!empty($row['auditor_uid'])) {
            $uids[intval($row['auditor_uid'])] = intval($row['auditor_uid']);
        }
    }
    $users = array();
    if (!empty($uids)) {
        $users = user_find_by_uids(implode(',', $uids));
        if (!is_array($users)) { $users = array(); }
    }

    $types = XyiVerifyService::getTypeList();

    // 分页 URL 保留筛选条件
    $paginationUrl = url('admin-xyi_verify_audit-list-{page}');
    $paginationQuery = array();
    if ($cond['type_id'] !== '') { $paginationQuery['type_id'] = $cond['type_id']; }
    if ($cond['status'] !== '')  { $paginationQuery['status']  = $cond['status']; }
    if ($cond['keyword'] !== '') { $paginationQuery['keyword'] = $cond['keyword']; }
    if (!empty($paginationQuery)) {
        $sep = (strpos($paginationUrl, '?') !== false) ? '&' : '?';
        $paginationUrl .= $sep . http_build_query($paginationQuery);
    }
    $pagination = pagination($paginationUrl, $total, $page, $pagesize);

    // 当前筛选值（供模板下拉回显）
    $filterTypeId = $cond['type_id'];
    $filterStatus = $cond['status'];
    $filterKeyword = $cond['keyword'];

    $header['title'] = lang('xyi_verify_audit_title');
    include _include(APP_PATH.'plugin/xyi_verify/view/htm/admin/xyi_verify_audit_list.htm');

} elseif ($action == 'approve') {
    CsrfService::check();
    $applyId = intval(param('apply_id', 0));
    $r = XyiVerifyService::approve($applyId, $adminUid);
    if (intval($r['code']) !== 0) {
        message(-1, isset($r['message']) ? $r['message'] : lang('xyi_verify_operation'));
    }
    message(0, lang('xyi_verify_save_success'));

} elseif ($action == 'reject') {
    CsrfService::check();
    $applyId = intval(param('apply_id', 0));
    $reason = trim(param('reason', '', FALSE));
    $r = XyiVerifyService::reject($applyId, $adminUid, $reason);
    if (intval($r['code']) !== 0) {
        message(-1, isset($r['message']) ? $r['message'] : lang('xyi_verify_operation'));
    }
    message(0, lang('xyi_verify_save_success'));

} elseif ($action == 'batch_approve') {
    CsrfService::check();
    $rawIds = isset($_POST['ids']) && is_array($_POST['ids']) ? $_POST['ids'] : array();
    $ids = array();
    foreach ($rawIds as $id) {
        $id = intval($id);
        if ($id > 0) { $ids[$id] = $id; }
    }
    $ids = array_values($ids);
    $success = XyiVerifyService::batchApprove($ids, $adminUid);
    message(0, lang('xyi_verify_save_success') . ' (' . intval($success) . ')');

} elseif ($action == 'batch_reject') {
    CsrfService::check();
    $rawIds = isset($_POST['ids']) && is_array($_POST['ids']) ? $_POST['ids'] : array();
    $ids = array();
    foreach ($rawIds as $id) {
        $id = intval($id);
        if ($id > 0) { $ids[$id] = $id; }
    }
    $ids = array_values($ids);
    $reason = trim(param('reason', '', FALSE));
    $success = XyiVerifyService::batchReject($ids, $adminUid, $reason);
    message(0, lang('xyi_verify_save_success') . ' (' . intval($success) . ')');

} elseif ($action == 'revoke') {
    CsrfService::check();
    $targetUid = intval(param('uid', 0));
    $reason = trim(param('reason', '', FALSE));
    $r = XyiVerifyService::revoke($targetUid, $adminUid, $reason);
    if (intval($r['code']) !== 0) {
        message(-1, isset($r['message']) ? $r['message'] : lang('xyi_verify_operation'));
    }
    message(0, lang('xyi_verify_save_success'));

} else {
    message(-1, lang('xyi_verify_operation'));
}
