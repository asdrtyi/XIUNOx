<?php exit;
// hook/index_route_case_end.php
// 前台路由注册（switch case 末尾）
// 所有前台请求统一进入 index.php，由 param(1) 区分 action
if ($route == 'xyi_avatar_frame') {
    include _include(APP_PATH.'plugin/xyi_avatar_frame/route/index.php');
}
