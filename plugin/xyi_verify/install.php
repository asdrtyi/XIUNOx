<?php
!defined('DEBUG') AND exit('Access Denied');
global $db, $conf;

// 表1：认证类型
db_exec("CREATE TABLE IF NOT EXISTS {$db->tablepre}xyi_verify_type (
    id int unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name varchar(64) NOT NULL DEFAULT '',
    icon_type tinyint(1) NOT NULL DEFAULT 1,
    icon_value varchar(255) NOT NULL DEFAULT '',
    description text,
    enable tinyint(1) NOT NULL DEFAULT 1,
    create_time int unsigned NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// 表2：认证申请
db_exec("CREATE TABLE IF NOT EXISTS {$db->tablepre}xyi_verify_apply (
    id int unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY,
    uid int unsigned NOT NULL DEFAULT 0,
    type_id int unsigned NOT NULL DEFAULT 0,
    real_name varchar(64) NOT NULL DEFAULT '',
    contact varchar(128) NOT NULL DEFAULT '',
    materials text,
    status tinyint(1) NOT NULL DEFAULT 0,
    reason varchar(255) NOT NULL DEFAULT '',
    apply_time int unsigned NOT NULL DEFAULT 0,
    audit_time int unsigned NOT NULL DEFAULT 0,
    auditor_uid int unsigned NOT NULL DEFAULT 0,
    KEY uid (uid),
    KEY type_id (type_id),
    KEY status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// 表3：用户认证状态
db_exec("CREATE TABLE IF NOT EXISTS {$db->tablepre}xyi_verify_user (
    id int unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY,
    uid int unsigned NOT NULL DEFAULT 0,
    type_id int unsigned NOT NULL DEFAULT 0,
    apply_id int unsigned NOT NULL DEFAULT 0,
    grant_time int unsigned NOT NULL DEFAULT 0,
    revoke_time int unsigned NOT NULL DEFAULT 0,
    status tinyint(1) NOT NULL DEFAULT 1,
    KEY uid (uid)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// 表4：审核日志
db_exec("CREATE TABLE IF NOT EXISTS {$db->tablepre}xyi_verify_log (
    id int unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY,
    apply_id int unsigned NOT NULL DEFAULT 0,
    uid int unsigned NOT NULL DEFAULT 0,
    auditor_uid int unsigned NOT NULL DEFAULT 0,
    action varchar(32) NOT NULL DEFAULT '',
    reason varchar(255) NOT NULL DEFAULT '',
    create_time int unsigned NOT NULL DEFAULT 0,
    KEY apply_id (apply_id),
    KEY uid (uid)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// 写入默认配置（原生数组存取，不用 JSON 中转）
setting_set('xyi_verify', array(
    'open' => 1,
    'credits_min' => 0,
    'gids' => array(),
    'icon_source' => 'tabler',
    'templates' => array(
        'approve' => '尊敬的 {username}，您的 {type} 认证申请已通过，恭喜您获得认证标识！',
        'reject' => '尊敬的 {username}，您的 {type} 认证申请未通过。理由：{reason}',
        'revoke' => '尊敬的 {username}，您的 {type} 认证已被撤销。理由：{reason}',
    ),
));

// 清理 model.min.php 编译缓存
// 场景：插件文件部署后未重新启用，旧 model.min.php 不含本插件 model 会导致 fatal error 白屏
if (isset($conf['tmp_path']) && function_exists('xn_unlink')) {
    @xn_unlink($conf['tmp_path'].'model.min.php');
}
