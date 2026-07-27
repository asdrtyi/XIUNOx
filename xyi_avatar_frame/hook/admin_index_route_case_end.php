<?php exit;
// hook/admin_index_route_case_end.php
// 后台路由注册（admin switch 末尾）
// 所有后台请求统一进入 admin/route/index.php，由 param(1) 区分 action
if ($route == 'xyi_avatar_frame_admin') {
    include _include(APP_PATH.'plugin/xyi_avatar_frame/admin/route/index.php');
}
