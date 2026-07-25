<?php
!defined('DEBUG') AND exit('Access Denied');

/*
 * xyi_medal 勋章中心 - 卸载脚本
 * 删除 5 张表 + 清理设置 + 清理 KV
 */

$tablepre = $db->tablepre;

db_exec("DROP TABLE IF EXISTS `{$tablepre}xyi_medal_category`;");
db_exec("DROP TABLE IF EXISTS `{$tablepre}xyi_medal`;");
db_exec("DROP TABLE IF EXISTS `{$tablepre}xyi_medal_user`;");
db_exec("DROP TABLE IF EXISTS `{$tablepre}xyi_medal_apply`;");
db_exec("DROP TABLE IF EXISTS `{$tablepre}xyi_medal_order`;");

setting_delete('xyi_medal');

// 防御性清理统计缓存
kv_delete('xyi_medal_stats');
