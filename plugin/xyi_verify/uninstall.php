<?php
!defined('DEBUG') AND exit('Access Denied');
global $db;

// 镜像删除 4 张表
db_exec("DROP TABLE IF EXISTS {$db->tablepre}xyi_verify_type");
db_exec("DROP TABLE IF EXISTS {$db->tablepre}xyi_verify_apply");
db_exec("DROP TABLE IF EXISTS {$db->tablepre}xyi_verify_user");
db_exec("DROP TABLE IF EXISTS {$db->tablepre}xyi_verify_log");

// 清理 KV 存储
kv_delete('xyi_verify');

// 清理 XnEvent 监听器（防止卸载后回调仍被触发）
if (class_exists('XnEvent', false)) {
    XnEvent::off(null, 'xyi_verify');
}
