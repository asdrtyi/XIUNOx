<?php
// xyi_medal 勋章中心 - 订单管理
// param(2) = list|refund
$action = param(2, 'list');

if ($action === 'refund') {
	CsrfService::check();
	$id = param(3, 0);
	$reason = param('reason', '', FALSE);
	if ($id <= 0) {
		message(1, '参数无效');
	}
	$ret = MedalOrderService::refund($id, $reason);
	if (intval($ret['code']) === 0) {
		message(0, '已退款');
	} else {
		message(1, isset($ret['msg']) ? $ret['msg'] : '退款失败');
	}
} else {
	// list
	$page = param('page', 1);
	$pagesize = 20;
	$result = MedalOrderService::get_list($page, $pagesize);
	$orders = $result['list'];
	$total = $result['total'];

	// 批量取用户名与勋章名
	$uid_map = array();
	$medal_id_map = array();
	if ($orders) {
		foreach ($orders as $o) {
			$uid_map[intval($o['uid'])] = 1;
			$medal_id_map[intval($o['medal_id'])] = 1;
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

	$page_url = url('xyi_medal-order-list') . '&page={page}';
	$pagination = pagination($page_url, $total, $page, $pagesize);

	$active = 'order';
	include _include(APP_PATH.'plugin/xyi_medal/view/htm/admin/order_list.htm');
}
