<?php
// xyi_medal 勋章中心 - 前台「我的勋章墙」路由
// param(0)=my-medal  param(1)=list|set_worn
user_login_check();
$settings = setting_get('xyi_medal');
if (!is_array($settings)) {
	$settings = array();
}
$action = param(1, 'list');

if ($action === 'set_worn') {
	CsrfService::check();
	$worn_ids = param('worn_ids', array());
	$ret = MedalUserService::set_worn($uid, $worn_ids);
	if (intval($ret['code']) === 0) {
		message(0, '佩戴设置已保存', array('redirect_url' => url('my-medal-list')));
	} else {
		message(1, isset($ret['msg']) ? $ret['msg'] : '保存失败');
	}
} else {
	// list - 我的勋章墙
	$user_medals = MedalUserService::get_user_medals($uid, 1);
	$worn_medals = array();
	$unworn_medals = array();
	if ($user_medals) {
		foreach ($user_medals as $um) {
			if (intval($um['worn']) === 1) {
				$worn_medals[] = $um;
			} else {
				$unworn_medals[] = $um;
			}
		}
	}
	// 佩戴中按 worn_sort ASC, id ASC 排序
	usort($worn_medals, function($a, $b) {
		$sa = intval($a['worn_sort']);
		$sb = intval($b['worn_sort']);
		if ($sa === $sb) return intval($a['id']) - intval($b['id']);
		return $sa - $sb;
	});

	$max_worn = isset($settings['max_worn']) ? intval($settings['max_worn']) : 5;

	// 近期 5 条申请记录
	$recent_applies = array();
	$medal_names = array();
	$apply_result = MedalApplyService::get_user_applies($uid, 1, 5);
	if (!empty($apply_result['list'])) {
		$recent_applies = $apply_result['list'];
		$medal_id_map = array();
		foreach ($recent_applies as $a) {
			$medal_id_map[intval($a['medal_id'])] = 1;
		}
		foreach (array_keys($medal_id_map) as $mid) {
			$m = MedalService::get($mid);
			if ($m) {
				$medal_names[$mid] = $m['name'];
			}
		}
	}

	$header['title'] = '我的勋章';
	include _include(APP_PATH . 'plugin/xyi_medal/view/htm/my_medal.htm');
}
