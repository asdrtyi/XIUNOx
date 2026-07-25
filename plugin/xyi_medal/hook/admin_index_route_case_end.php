<?php exit;
// xyi_medal 勋章中心 - 注册后台路由
// 在 admin switch 末尾注入：URL ?xyi_medal-medal-list.htm 解析为
// param(0)='xyi_medal' param(1)='medal' param(2)='list'
if (param(0) === 'xyi_medal') {
	$section = param(1, 'medal');
	$sections = array('medal', 'category', 'grant', 'apply', 'order', 'template', 'permission', 'stats', 'upload');
	if (in_array($section, $sections, true)) {
		include _include(APP_PATH.'plugin/xyi_medal/route/admin/'.$section.'.php');
	} else {
		http_404();
	}
}
