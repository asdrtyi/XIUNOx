<?php
// xyi_medal 勋章中心 - 勋章列表与编辑
// param(2) = list|edit|save|delete|toggle
// param(3) = id (for edit/save/delete/toggle)
$action = param(2, 'list');

if ($action === 'save') {
	CsrfService::check();
	$id = param(3, 0);

	// datetime-local 字符串转时间戳
	$sell_start_str = param('sell_start_str', '');
	$sell_end_str = param('sell_end_str', '');
	$sell_start = $sell_start_str !== '' ? strtotime($sell_start_str) : 0;
	$sell_end = $sell_end_str !== '' ? strtotime($sell_end_str) : 0;

	$data = array(
		'name' => param('name', '', FALSE),
		'brief' => param('brief', '', FALSE),
		'icon' => param('icon', '', FALSE),
		'icon_type' => param('icon_type', 0),
		'cid' => param('cid', 0),
		'enable' => param('enable', 0),
		'rank' => param('rank', 0),
		'channels' => param('channels', array()),
		'credits_cost' => param('credits_cost', 0),
		'stock' => param('stock', 0),
		'limit_per_user' => param('limit_per_user', 0),
		'limit_times' => param('limit_times', 1),
		'sell_start' => $sell_start,
		'sell_end' => $sell_end,
		'level_req' => param('level_req', 0),
		'valid_type' => param('valid_type', 0),
		'valid_days' => param('valid_days', 0),
		'auto_reclaim' => param('auto_reclaim', 0),
		'remind_days' => param('remind_days', 3),
		'realtime_trigger' => param('realtime_trigger', 0),
		'apply_credits' => param('apply_credits', 0),
		'apply_level_req' => param('apply_level_req', 0),
		'apply_medal_req' => param('apply_medal_req', 0),
		'daily_apply_limit' => param('daily_apply_limit', 0),
	);

	if ($data['name'] === '') {
		message(1, '勋章名称不能为空');
	}

	if ($id > 0) {
		MedalService::update($id, $data);
		message(0, '已保存', array('redirect_url' => url('xyi_medal-medal-list')));
	} else {
		MedalService::create($data);
		message(0, '已创建', array('redirect_url' => url('xyi_medal-medal-list')));
	}
} elseif ($action === 'delete') {
	CsrfService::check();
	$id = param(3, 0);
	if ($id <= 0) {
		message(1, '参数无效');
	}
	$ret = MedalService::delete($id);
	if (intval($ret['code']) === 0) {
		message(0, '已删除');
	} else {
		message(1, isset($ret['msg']) ? $ret['msg'] : '删除失败');
	}
} elseif ($action === 'toggle') {
	CsrfService::check();
	$id = param(3, 0);
	if ($id <= 0) {
		message(1, '参数无效');
	}
	$medal = MedalService::get($id);
	if (!$medal) {
		message(1, '勋章不存在');
	}
	$new_enable = intval($medal['enable']) === 1 ? 0 : 1;
	MedalService::update($id, array('enable' => $new_enable));
	message(0, '已更新');
} elseif ($action === 'edit') {
	$id = param(3, 0);
	$medal = null;
	if ($id > 0) {
		$medal = MedalService::get($id);
	}
	if (!$medal) {
		$medal = array(
			'id' => 0,
			'name' => '',
			'brief' => '',
			'icon' => '',
			'icon_type' => 0,
			'cid' => 0,
			'enable' => 1,
			'rank' => 0,
			'channels' => '',
			'credits_cost' => 0,
			'stock' => 0,
			'limit_per_user' => 0,
			'limit_times' => 1,
			'sell_start' => 0,
			'sell_end' => 0,
			'level_req' => 0,
			'valid_type' => 0,
			'valid_days' => 0,
			'auto_reclaim' => 1,
			'remind_days' => 3,
			'realtime_trigger' => 0,
			'apply_credits' => 0,
			'apply_level_req' => 0,
			'apply_medal_req' => 0,
			'daily_apply_limit' => 0,
		);
	}
	$channels_arr = MedalService::parse_channels($medal);
	$categories = MedalCategoryService::get_options();
	// datetime-local 字符串
	$sell_start_str = intval($medal['sell_start']) > 0 ? date('Y-m-d\TH:i', intval($medal['sell_start'])) : '';
	$sell_end_str = intval($medal['sell_end']) > 0 ? date('Y-m-d\TH:i', intval($medal['sell_end'])) : '';
	$active = 'medal';
	include _include(APP_PATH.'plugin/xyi_medal/view/htm/admin/medal_edit.htm');
} else {
	// list
	$keyword = param('keyword', '', FALSE);
	$cid = param('cid', 0);
	$page = param('page', 1);
	$pagesize = 20;

	$cond = array();
	if ($keyword !== '') {
		$cond['name'] = array('LIKE' => '%'.$keyword.'%');
	}
	if ($cid > 0) {
		$cond['cid'] = $cid;
	}

	$result = MedalService::get_list($page, $pagesize, $cond);
	$medals = $result['list'];
	$total = $result['total'];

	// 分类映射
	$categories = MedalCategoryService::get_options();

	// 分页 URL 保留筛选
	$page_url = url('xyi_medal-medal-list');
	$query = array();
	if ($keyword !== '') {
		$query['keyword'] = $keyword;
	}
	if ($cid > 0) {
		$query['cid'] = $cid;
	}
	if (!empty($query)) {
		$page_url .= '&' . http_build_query($query);
	}
	$page_url .= '&page={page}';
	$pagination = pagination($page_url, $total, $page, $pagesize);

	$active = 'medal';
	include _include(APP_PATH.'plugin/xyi_medal/view/htm/admin/medal_list.htm');
}
