<?php exit;
// hook/model_route_table_end.php
// 扩展路由表 $routes
// 前台路由：单一入口 + action 参数
$routes['xyi_avatar_frame.htm']                  = array('xyi_avatar_frame', '');
$routes['xyi_avatar_frame-{action}.htm']         = array('xyi_avatar_frame', 'action');
$routes['xyi_avatar_frame-{action}-{page}.htm']  = array('xyi_avatar_frame', 'action,page');

// 后台路由：单一入口 + 多级参数
$routes['admin-xyi_avatar_frame_admin.htm']                       = array('xyi_avatar_frame_admin', '');
$routes['admin-xyi_avatar_frame_admin-{action}.htm']              = array('xyi_avatar_frame_admin', 'action');
$routes['admin-xyi_avatar_frame_admin-{action}-{do}.htm']         = array('xyi_avatar_frame_admin', 'action,do');
$routes['admin-xyi_avatar_frame_admin-{action}-{do}-{id}.htm']    = array('xyi_avatar_frame_admin', 'action,do,id');
