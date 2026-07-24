<?php
!defined('DEBUG') AND exit('Access Denied');
global $db, $conf;

// upgrade.php：数据库结构幂等迁移
// 当前版本 1.0.0 暂无结构变更，保留骨架供后续版本递增字段使用。
// 新增字段示例（注释保留，后续启用）：
/*
$cols = db_sql_find("SHOW COLUMNS FROM {$db->tablepre}xyi_title_type");
if ($cols) {
    $col_names = array();
    foreach ($cols as $col) {
        $col_names[$col['Field']] = 1;
    }
    if (!isset($col_names['new_field'])) {
        db_exec("ALTER TABLE {$db->tablepre}xyi_title_type ADD COLUMN new_field VARCHAR(255) NOT NULL DEFAULT '' AFTER description");
    }
}
*/

// 清理 tmp/model.min.php 编译缓存，确保升级后新代码生效
if (isset($conf['tmp_path']) && function_exists('xn_unlink')) {
    @xn_unlink($conf['tmp_path'].'model.min.php');
}
