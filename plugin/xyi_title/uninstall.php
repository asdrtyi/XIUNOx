<?php
!defined('DEBUG') AND exit('Access Denied');
global $db;

// 镜像清理：删除全部数据表
db_exec("DROP TABLE IF EXISTS {$db->tablepre}xyi_title_user");
db_exec("DROP TABLE IF EXISTS {$db->tablepre}xyi_title_apply");
db_exec("DROP TABLE IF EXISTS {$db->tablepre}xyi_title_type");

// 清理插件配置
setting_delete('xyi_title');
