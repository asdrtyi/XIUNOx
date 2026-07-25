<?php
// xyi_medal 勋章中心 - 申请审核
// param(2) = list|approve|reject
$action = param(2, 'list');

if ($action === 'approve') {
	CsrfService::check();
	$id = param(3, 0);
	$reason = param('reason', '', FALSE);
	if ($id <= 0) {
		message(1, '参数无效');
	}
	$ret = MedalApplyService::approve($id, $uid, $reason);
	if (intval($ret['code']) === 0) {
		message(0, '已通过');
	} else {
		message(1, isset($ret['msg']) ? $ret['msg'] : '操作失败');
	}
} elseif ($action === 'reject') {
	CsrfService::check();
	$id = param(3, 0);
	$reason = param('reason', '', FALSE);
	if ($id <= 0) {
		message(1, '参数无效');
	}
	$ret = MedalApplyService::reject($id, $uid, $reason);
	if (intval($ret['code']) === 0) {
		message(0, '已拒绝');
	} else {
		message(1, isset($ret['msg']) ? $ret['msg'] : '操作失败');
	}
} else {
	// list
	$status_param = param('status', '');
	$page = param('page', 1);
	$pagesize = 20;
	$status = null;
	if ($status_param !== '') {
		$status = intval($status_param);
	}
	$result = MedalApplyService::get_list($page, $pagesize, $status);
	$applies = $result['list'];
	$total = $result['total'];

	// 批量取用户名与勋章名
	$uid_map = array();
	$medal_id_map = array();
	if ($applies) {
		foreach ($applies as $a) {
			$uid_map[intval($a['uid'])] = 1;
			$medal_id_map[intval($a['medal_id'])] = 1;
		}
	}
	$users = array();
	if ($uid_map) {
		$users_arr = user_find_by_uids(implode(',', array_keys($uid_map)));
		if ($users_arr) {
			foreach ($users_arr as $u) {
				$users[intval($u['uid'])] = $u;
			}
		}
	}
	$medals = array();
	if ($medal_id_map) {
		foreach (array_keys($medal_id_map) as $mid) {
			$m = MedalService::get($mid);
			if ($m) {
				$medals[$mid] = $m;
			}
		}
	}

	// 分页
	$page_url = url('xyi_medal-apply-list');
	if ($status_param !== '') {
		$page_url .= '&status=' . intval($status_param);
	}
	$page_url .= '&page={page}';
	$pagination = pagination($page_url, $total, $page, $pagesize);

	$active = 'apply';
	include _include(APP_PATH.'plugin/xyi_medal/view/htm/admin/apply_list.htm');
}
