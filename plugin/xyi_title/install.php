<?php
!defined('DEBUG') AND exit('Access Denied');
global $db, $conf;

// 称号类型表
db_exec("CREATE TABLE IF NOT EXISTS {$db->tablepre}xyi_title_type (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(64) NOT NULL DEFAULT '',
    color_type TINYINT(1) NOT NULL DEFAULT 0,
    color_main VARCHAR(16) NOT NULL DEFAULT '#000000',
    color_end VARCHAR(16) NOT NULL DEFAULT '#FFFFFF',
    gradient_direction VARCHAR(16) NOT NULL DEFAULT '90deg',
    icon VARCHAR(128) NOT NULL DEFAULT '',
    description VARCHAR(255) NOT NULL DEFAULT '',
    enabled TINYINT(1) NOT NULL DEFAULT 1,
    display_order INT NOT NULL DEFAULT 0,
    created INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    KEY enabled (enabled)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// 申请记录表
db_exec("CREATE TABLE IF NOT EXISTS {$db->tablepre}xyi_title_apply (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    uid INT UNSIGNED NOT NULL DEFAULT 0,
    type_id INT UNSIGNED NOT NULL DEFAULT 0,
    reason VARCHAR(255) NOT NULL DEFAULT '',
    status TINYINT(1) NOT NULL DEFAULT 0,
    reviewer_uid INT UNSIGNED NOT NULL DEFAULT 0,
    review_time INT UNSIGNED NOT NULL DEFAULT 0,
    reject_reason VARCHAR(255) NOT NULL DEFAULT '',
    created INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    KEY uid (uid),
    KEY status (status),
    KEY type_id (type_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// 用户当前生效称号表
db_exec("CREATE TABLE IF NOT EXISTS {$db->tablepre}xyi_title_user (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    uid INT UNSIGNED NOT NULL DEFAULT 0,
    type_id INT UNSIGNED NOT NULL DEFAULT 0,
    apply_id INT UNSIGNED NOT NULL DEFAULT 0,
    updated INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    UNIQUE KEY uid (uid)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// 默认设置（setting_set 原生支持数组，无需 JSON 中转）
setting_set('xyi_title', [
    'enabled'      => 1,
    'show_thread'  => 1,
    'show_post'    => 1,
    'position'     => 'after',
    'min_credits'  => 0,
    'allow_gids'   => [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11],
    'tpl_approve'  => '您好，{username}，您申请的称号「{title_name}」已审核通过，已在前台生效。',
    'tpl_reject'   => '您好，{username}，您申请的称号「{title_name}」被拒绝。理由：{reject_reason}',
]);

// 清理 model.min.php 编译缓存，确保本插件 Service 类被加载
if (isset($conf['tmp_path']) && function_exists('xn_unlink')) {
    @xn_unlink($conf['tmp_path'].'model.min.php');
}
