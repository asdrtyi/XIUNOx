<?php
!defined('DEBUG') AND exit('Access Denied');

// upgrade.php —— 幂等迁移骨架，可重复执行
// 每次结构变更在此追加迁移块，并递增 conf.json 的 version（version: 1.0.0）

$table_user = $db->tablepre.'xyi_vip_user';
$table_order = $db->tablepre.'xyi_vip_order';

// 示例占位：检查 xyi_vip_user 是否缺少字段，缺少则 ALTER（当前 install 已含全部字段，此处不会触发）
$cols_user = db_sql_find("SHOW COLUMNS FROM `{$table_user}`");
$col_names_user = array();
if (is_array($cols_user)) {
    foreach ($cols_user as $c) {
        $col_names_user[$c['Field']] = 1;
    }
}
if (!isset($col_names_user['auto_renew'])) {
    db_exec("ALTER TABLE `{$table_user}` ADD COLUMN `auto_renew` TINYINT NOT NULL DEFAULT 0 AFTER `expire`");
}

// 示例占位：检查 xyi_vip_order 是否缺少字段，缺少则 ALTER（当前 install 已含全部字段，此处不会触发）
$cols_order = db_sql_find("SHOW COLUMNS FROM `{$table_order}`");
$col_names_order = array();
if (is_array($cols_order)) {
    foreach ($cols_order as $c) {
        $col_names_order[$c['Field']] = 1;
    }
}
if (!isset($col_names_order['pay_time'])) {
    db_exec("ALTER TABLE `{$table_order}` ADD COLUMN `pay_time` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `create_time`");
}

// 迁移完成。version 递增由 conf.json 管理，后续版本在此追加迁移块并提升 version。
