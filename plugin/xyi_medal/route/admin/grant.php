<?php
// xyi_medal 勋章中心 - 手动授予
// param(2) = list|search|do
$action = param(2, 'list');

if ($action === 'search') {
	// AJAX 用户搜索
	$keyword = param('keyword', '', FALSE);
	$keyword = trim($keyword);
	if ($keyword === '') {
		message(0, '', array('list' => array()));
	}
	$users = user_find(array('username' => array('LIKE' => '%'.$keyword.'%')), array('uid' => -1), 1, 20);
	$list = array();
	if ($users) {
		foreach ($users as $u) {
			$list[] = array(
				'uid' => intval($u['uid']),
				'username' => isset($u['username']) ? $u['username'] : '',
				'display_name' => isset($u['display_name']) ? $u['display_name'] : (isset($u['username']) ? $u['username'] : ''),
				'avatar_url' => isset($u['avatar_url']) ? $u['avatar_url'] : '',
			);
		}
	}
	message(0, '', array('list' => $list));
} elseif ($action === 'do') {
	CsrfService::check();
	$uids = param('uids', array());
	$medal_ids = param('medal_ids', array());
	$reason = param('reason', '', FALSE);
	$operator_uid = intval($uid);

	// 强制 int
	$uid_list = array();
	foreach ($uids as $v) {
		$v = intval($v);
		if ($v > 0) {
			$uid_list[$v] = $v;
		}
	}
	$medal_id_list = array();
	foreach ($medal_ids as $v) {
		$v = intval($v);
		if ($v > 0) {
			$medal_id_list[$v] = $v;
		}
	}

	if (empty($uid_list) || empty($medal_id_list)) {
		message(1, '请选择用户和勋章');
	}

	$granted = array();
	$skipped = array();
	foreach ($uid_list as $u) {
		foreach ($medal_id_list as $mid) {
			$ret = MedalUserService::grant($u, $mid, 'manual', array(
				'operator_uid' => $operator_uid,
				'reason' => $reason,
			));
			if (intval($ret['code']) === 0) {
				$granted[] = array('uid' => $u, 'medal_id' => $mid);
			} else {
				$skipped[] = array(
					'uid' => $u,
					'medal_id' => $mid,
					'msg' => isset($ret['msg']) ? $ret['msg'] : '失败',
				);
			}
		}
	}
	message(0, '', array('granted' => $granted, 'skipped' => $skipped));
} else {
	// list - 展示授予表单
	$medals = MedalService::get_enabled();
	$active = 'grant';
	include _include(APP_PATH.'plugin/xyi_medal/view/htm/admin/grant.htm');
}
