<?php
!defined('DEBUG') AND exit('Access Denied');
global $db;

// upgrade.php：幂等结构迁移骨架
// 当前 v1.0 无结构变更。后续版本新增/修改字段时，参照下方模板在此添加迁移逻辑。
// 每次结构变更必须递增 conf.json 的 version 字段，触发核心层「需升级」提示。
//
// 迁移模板（幂等，可重复执行）：
// $cols = db_sql_find("SHOW COLUMNS FROM {$db->tablepre}xyi_verify_type");
// $col_names = array();
// if ($cols) {
//     foreach ($cols as $col) {
//         $col_names[$col['Field']] = 1;
//     }
// }
// if (!isset($col_names['new_field'])) {
//     db_exec("ALTER TABLE {$db->tablepre}xyi_verify_type ADD COLUMN new_field varchar(255) NOT NULL DEFAULT '' AFTER name");
// }
//
// 清理废弃字段（幂等）：
// if (isset($col_names['deprecated_field'])) {
//     db_exec("ALTER TABLE {$db->tablepre}xyi_verify_type DROP COLUMN deprecated_field");
// }

// 清理 tmp 缓存，确保新代码生效
plugin_clear_tmp_dir();
