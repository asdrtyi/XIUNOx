<?php
// xyi_medal 勋章中心 - 分类管理
// param(2) = list|save|delete
$action = param(2, 'list');

if ($action === 'save') {
	CsrfService::check();
	$id = param(3, 0);
	$data = array(
		'name' => param('name', '', FALSE),
		'brief' => param('brief', '', FALSE),
		'enable' => param('enable', 0),
		'rank' => param('rank', 0),
	);
	if ($data['name'] === '') {
		message(1, '分类名称不能为空');
	}
	if ($id > 0) {
		MedalCategoryService::update($id, $data);
		message(0, '已更新', array('redirect_url' => url('xyi_medal-category-list')));
	} else {
		MedalCategoryService::create($data);
		message(0, '已创建', array('redirect_url' => url('xyi_medal-category-list')));
	}
} elseif ($action === 'delete') {
	CsrfService::check();
	$id = param(3, 0);
	if ($id <= 0) {
		message(1, '参数无效');
	}
	$ret = MedalCategoryService::delete($id);
	if (intval($ret['code']) === 0) {
		message(0, '已删除');
	} else {
		message(1, isset($ret['msg']) ? $ret['msg'] : '删除失败');
	}
} else {
	// list
	$categories = MedalCategoryService::get_all();
	$active = 'category';
	include _include(APP_PATH.'plugin/xyi_medal/view/htm/admin/category_list.htm');
}
