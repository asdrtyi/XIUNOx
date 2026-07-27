<?php
!defined('DEBUG') AND exit('Access Denied');

db_exec("DROP TABLE IF EXISTS {$db->tablepre}xyi_avatar_frame_category");
db_exec("DROP TABLE IF EXISTS {$db->tablepre}xyi_avatar_frame_frame");
db_exec("DROP TABLE IF EXISTS {$db->tablepre}xyi_avatar_frame_user");
db_exec("DROP TABLE IF EXISTS {$db->tablepre}xyi_avatar_frame_application");
db_exec("DROP TABLE IF EXISTS {$db->tablepre}xyi_avatar_frame_order");
db_exec("DROP TABLE IF EXISTS {$db->tablepre}xyi_avatar_frame_apply_quota");

kv_delete('xyi_avatar_frame');
setting_delete('xyi_avatar_frame');

if (!class_exists('CacheHelper')) {
    include_once APP_PATH.'lib/CacheHelper.php';
}
CacheHelper::pluginDeletePrefix('xyi_avatar_frame');
