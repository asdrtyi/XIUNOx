<?php
// xyi_medal 勋章中心 - 通知模板
// param(2) = list|save
$action = param(2, 'list');

if ($action === 'save') {
	CsrfService::check();
	$events = array('on_grant', 'on_revoke', 'on_apply_rejected', 'on_expire_remind');
	$templates = array();
	foreach ($events as $ev) {
		$templates[$ev] = array(
			'title' => param($ev . '_title', '', FALSE),
			'content' => param($ev . '_content', '', FALSE),
		);
	}
	MedalNotifyService::save_templates($templates);
	message(0, '已保存', array('redirect_url' => url('xyi_medal-template-list')));
} else {
	// list
	$templates = MedalNotifyService::get_templates();
	$active = 'template';
	include _include(APP_PATH.'plugin/xyi_medal/view/htm/admin/template.htm');
}
