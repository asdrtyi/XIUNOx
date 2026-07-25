<?php
// xyi_medal 勋章中心 - 权限设置
// param(2) = list|save
$action = param(2, 'list');

if ($action === 'save') {
	CsrfService::check();
	$settings = setting_get('xyi_medal');
	if (!is_array($settings)) {
		$settings = array();
	}
	$settings['allow_purchase_gids'] = param('allow_purchase_gids', array());
	$settings['allow_apply_gids'] = param('allow_apply_gids', array());
	$settings['visible_gids'] = param('visible_gids', array());
	// 强制 int
	foreach (array('allow_purchase_gids', 'allow_apply_gids', 'visible_gids') as $k) {
		$clean = array();
		foreach ($settings[$k] as $v) {
			$v = intval($v);
			if ($v > 0) {
				$clean[$v] = $v;
			}
		}
		$settings[$k] = array_values($clean);
	}
	setting_set('xyi_medal', $settings);
	CacheHelper::pluginDeletePrefix('xyi_medal');
	message(0, '已保存', array('redirect_url' => url('xyi_medal-permission-list')));
} else {
	// list
	$settings = setting_get('xyi_medal');
	if (!is_array($settings)) {
		$settings = array();
	}
	$allow_purchase_gids = isset($settings['allow_purchase_gids']) ? $settings['allow_purchase_gids'] : array();
	$allow_apply_gids = isset($settings['allow_apply_gids']) ? $settings['allow_apply_gids'] : array();
	$visible_gids = isset($settings['visible_gids']) ? $settings['visible_gids'] : array();
	$grouplist = group_list_cache();
	$active = 'permission';
	include _include(APP_PATH.'plugin/xyi_medal/view/htm/admin/permission.htm');
}
