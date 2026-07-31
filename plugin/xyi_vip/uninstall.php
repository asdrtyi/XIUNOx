<?php
!defined('DEBUG') AND exit('Access Denied');

// 删除数据表
db_exec("DROP TABLE IF EXISTS `{$db->tablepre}xyi_vip_user`");
db_exec("DROP TABLE IF EXISTS `{$db->tablepre}xyi_vip_order`");

// 删除 setting 配置
setting_delete('xyi_vip_levels');
setting_delete('xyi_vip_packages');
setting_delete('xyi_vip_rule');
setting_delete('xyi_vip_pay');
setting_delete('xyi_vip_notify');
setting_delete('xyi_vip_color');

// 删除插件 KV 缓存
kv_delete('xyi_vip');
