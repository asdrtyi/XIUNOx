<?php
// xyi_medal 勋章中心 - 前台勋章中心路由
// param(0)=medal  param(1)=list|detail|buy|apply  param(2)=medal_id
$action = param(1, 'list');
$settings = setting_get('xyi_medal');
if (!is_array($settings)) {
	$settings = array();
}

// 渠道标签（视图与路由共享）
$xyi_medal_channel_labels = array(
	'manual'   => array('手动', 'primary'),
	'purchase' => array('购买', 'success'),
	'level'    => array('等级', 'info'),
	'apply'    => array('申请', 'warning'),
);

// 可见性检查（list/detail 均需）
$xyi_medal_visible = !empty($settings['enable_medal_center'])
	&& (empty($settings['visible_gids']) || in_array($gid, $settings['visible_gids'], true));

if ($action === 'buy') {
	CsrfService::check();
	user_login_check();
	if (empty($settings['enable_purchase'])) {
		message(1, '勋章购买已关闭');
	}
	if (!empty($settings['allow_purchase_gids']) && !in_array($gid, $settings['allow_purchase_gids'], true)) {
		message(1, '您所在的用户组无法购买勋章');
	}
	$medal_id = param(2, 0);
	if ($medal_id <= 0) {
		message(1, '参数无效');
	}
	$ret = MedalOrderService::purchase($uid, $medal_id);
	if (intval($ret['code']) === 0) {
		message(0, '购买成功');
	} else {
		message(1, isset($ret['msg']) ? $ret['msg'] : '购买失败');
	}
} elseif ($action === 'apply') {
	CsrfService::check();
	user_login_check();
	if (empty($settings['enable_apply'])) {
		message(1, '勋章申请已关闭');
	}
	if (!empty($settings['allow_apply_gids']) && !in_array($gid, $settings['allow_apply_gids'], true)) {
		message(1, '您所在的用户组无法申请勋章');
	}
	$medal_id = param(2, 0);
	if ($medal_id <= 0) {
		message(1, '参数无效');
	}
	$reason = param('reason', '', FALSE);
	$ret = MedalApplyService::submit($uid, $medal_id, $reason);
	if (intval($ret['code']) === 0) {
		message(0, '申请已提交，请等待审核', array('redirect_url' => url('my-medal-list')));
	} else {
		message(1, isset($ret['msg']) ? $ret['msg'] : '提交失败');
	}
} elseif ($action === 'detail') {
	if (!$xyi_medal_visible) {
		message(-1, '勋章中心未开放');
	}
	$medal_id = param(2, 0);
	if ($medal_id <= 0) {
		http_404();
	}
	$medal = MedalService::get($medal_id);
	if (!$medal || empty($medal['enable'])) {
		http_404();
	}
	$channels_arr = isset($medal['channels_arr']) ? $medal['channels_arr'] : MedalService::parse_channels($medal);

	// 持有状态
	$is_held = $uid > 0 ? MedalUserService::check_held($uid, $medal_id) : false;
	$user_medal = null;
	if ($is_held && $uid > 0) {
		$_user_medals = MedalUserService::get_user_medals($uid, 1);
		if ($_user_medals) {
			foreach ($_user_medals as $_um) {
				if (intval($_um['medal_id']) === intval($medal_id)) {
					$user_medal = $_um;
					break;
				}
			}
		}
	}

	// 持有人数
	$holders_count = db_count('xyi_medal_user', array('medal_id' => $medal_id, 'status' => 1));

	// 分类
	$category = MedalCategoryService::get(intval($medal['cid']));

	// 权限标志
	$can_purchase = !empty($settings['enable_purchase'])
		&& (empty($settings['allow_purchase_gids']) || in_array($gid, $settings['allow_purchase_gids'], true))
		&& in_array('purchase', $channels_arr, true)
		&& !$is_held;
	$can_apply = !empty($settings['enable_apply'])
		&& (empty($settings['allow_apply_gids']) || in_array($gid, $settings['allow_apply_gids'], true))
		&& in_array('apply', $channels_arr, true)
		&& !$is_held;
	$can_level = in_array('level', $channels_arr, true) && !$is_held;

	// 用户等级
	$user_level = 0;
	if ($uid > 0 && isset($user['level'])) {
		$user_level = intval($user['level']);
	}

	// 在售时间判断
	$now = isset($time) ? intval($time) : time();
	$sell_start = intval(isset($medal['sell_start']) ? $medal['sell_start'] : 0);
	$sell_end = intval(isset($medal['sell_end']) ? $medal['sell_end'] : 0);
	$on_sale = true;
	if ($sell_start > 0 && $now < $sell_start) $on_sale = false;
	if ($sell_end > 0 && $now > $sell_end) $on_sale = false;

	$header['title'] = '勋章详情 - ' . $medal['name'];
	include _include(APP_PATH . 'plugin/xyi_medal/view/htm/medal_detail.htm');
} else {
	// list - 勋章中心首页
	if (!$xyi_medal_visible) {
		message(-1, '勋章中心未开放');
	}

	$all_categories = MedalCategoryService::get_all();
	$enabled_categories = array();
	if ($all_categories) {
		foreach ($all_categories as $c) {
			if (empty($c['enable'])) continue;
			$enabled_categories[] = $c;
		}
	}

	// 按分类分组
	$medals_by_cat = array();
	$all_medals = MedalService::get_enabled();
	if ($all_medals) {
		foreach ($all_medals as $m) {
			$cid = intval($m['cid']);
			if (!isset($medals_by_cat[$cid])) {
				$medals_by_cat[$cid] = array();
			}
			$medals_by_cat[$cid][] = $m;
		}
	}

	$header['title'] = '勋章中心';
	include _include(APP_PATH . 'plugin/xyi_medal/view/htm/medal_list.htm');
}
