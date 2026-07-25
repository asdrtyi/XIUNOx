<?php exit;
// xyi_medal 勋章中心 - 前台路由兜底分派
// 当 model_route_table_end 注册未生效时，此处直接 include 路由文件
$xyi_medal_route = param(0);
if ($xyi_medal_route === 'medal') {
	include _include(APP_PATH.'plugin/xyi_medal/route/medal.php');
} elseif ($xyi_medal_route === 'my-medal') {
	include _include(APP_PATH.'plugin/xyi_medal/route/my-medal.php');
}
