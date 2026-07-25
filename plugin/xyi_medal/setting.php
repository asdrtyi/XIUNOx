<?php
// xyi_medal 勋章中心 - 后台插件设置入口
// 后台插件列表点击"设置"时被调用，仅作权限校验后重定向到管理首页
$gid != 1 && $gid != 2 AND message(-1, '无权限');
http_location(url('xyi_medal-medal-list'));
