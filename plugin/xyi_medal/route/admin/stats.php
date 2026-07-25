<?php
// xyi_medal 勋章中心 - 数据统计
global $db, $time;

// 取所有勋章
$all_result = MedalService::get_list(1, 1000, array(), array('rank' => 1, 'id' => -1));
$medal_list = $all_result['list'];

$stats = array();
if ($medal_list) {
	foreach ($medal_list as $m) {
		$mid = intval($m['id']);
		$active_count = db_count('xyi_medal_user', array('medal_id' => $mid, 'status' => 1));
		$total_count = db_count('xyi_medal_user', array('medal_id' => $mid));
		$revoked_count = db_count('xyi_medal_user', array('medal_id' => $mid, 'status' => 3));
		$stats[] = array(
			'id' => $mid,
			'name' => isset($m['name']) ? $m['name'] : '',
			'icon' => isset($m['icon']) ? $m['icon'] : '',
			'enable' => isset($m['enable']) ? intval($m['enable']) : 0,
			'active' => intval($active_count),
			'total' => intval($total_count),
			'revoked' => intval($revoked_count),
		);
	}
}

// 近 30 天每日发放趋势
$since = intval($time) - 30 * 86400;
$trend = array();
if (isset($db->tablepre)) {
	// 保留 db_sql_find
	$sql = 'SELECT DATE(FROM_UNIXTIME(granted_at)) AS d, COUNT(*) AS c '
		. 'FROM `' . $db->tablepre . 'xyi_medal_user` '
		. 'WHERE granted_at >= ' . $since . ' '
		. 'GROUP BY d ORDER BY d ASC';
	$rows = db_sql_find($sql);
	$map = array();
	if ($rows) {
		foreach ($rows as $r) {
			$map[$r['d']] = intval($r['c']);
		}
	}
	for ($i = 29; $i >= 0; $i--) {
		$day_start = mktime(0, 0, 0, date('m'), date('d') - $i, date('Y'));
		$day_key = date('Y-m-d', $day_start);
		$trend[] = array(
			'date' => date('m-d', $day_start),
			'count' => isset($map[$day_key]) ? $map[$day_key] : 0,
		);
	}
}

$trend_max = 0;
foreach ($trend as $t) {
	if ($t['count'] > $trend_max) {
		$trend_max = $t['count'];
	}
}

$active = 'stats';
include _include(APP_PATH.'plugin/xyi_medal/view/htm/admin/stats.htm');
