<?php
!defined('DEBUG') AND exit('Access Denied');

/*
 * xyi_medal 勋章中心 - 安装脚本
 * 创建 5 张表 + 写入默认设置 + 插入默认分类
 */

$tablepre = $db->tablepre;
$time = time();

// ============ 1. 勋章分类表 ============
db_exec("CREATE TABLE IF NOT EXISTS `{$tablepre}xyi_medal_category` (
	`id` int(11) unsigned NOT NULL AUTO_INCREMENT,
	`name` varchar(64) NOT NULL DEFAULT '',
	`brief` varchar(255) NOT NULL DEFAULT '',
	`enable` tinyint(1) NOT NULL DEFAULT 1,
	`rank` int(11) NOT NULL DEFAULT 0,
	`create_time` int(11) unsigned NOT NULL DEFAULT 0,
	PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

// ============ 2. 勋章表 ============
db_exec("CREATE TABLE IF NOT EXISTS `{$tablepre}xyi_medal` (
	`id` int(11) unsigned NOT NULL AUTO_INCREMENT,
	`name` varchar(64) NOT NULL DEFAULT '',
	`brief` text,
	`icon` varchar(255) NOT NULL DEFAULT '',
	`icon_type` tinyint(1) NOT NULL DEFAULT 0,
	`cid` int(11) unsigned NOT NULL DEFAULT 0,
	`enable` tinyint(1) NOT NULL DEFAULT 1,
	`rank` int(11) NOT NULL DEFAULT 0,
	`channels` varchar(64) NOT NULL DEFAULT '',
	`credits_cost` int(11) NOT NULL DEFAULT 0,
	`stock` int(11) NOT NULL DEFAULT 0,
	`limit_per_user` int(11) NOT NULL DEFAULT 0,
	`limit_times` int(11) NOT NULL DEFAULT 1,
	`sell_start` int(11) unsigned NOT NULL DEFAULT 0,
	`sell_end` int(11) unsigned NOT NULL DEFAULT 0,
	`level_req` int(11) NOT NULL DEFAULT 0,
	`valid_type` tinyint(1) NOT NULL DEFAULT 0,
	`valid_days` int(11) NOT NULL DEFAULT 0,
	`auto_reclaim` tinyint(1) NOT NULL DEFAULT 1,
	`remind_days` int(11) NOT NULL DEFAULT 3,
	`realtime_trigger` tinyint(1) NOT NULL DEFAULT 0,
	`apply_credits` int(11) NOT NULL DEFAULT 0,
	`apply_level_req` int(11) NOT NULL DEFAULT 0,
	`apply_medal_req` int(11) unsigned NOT NULL DEFAULT 0,
	`daily_apply_limit` int(11) NOT NULL DEFAULT 0,
	`create_time` int(11) unsigned NOT NULL DEFAULT 0,
	PRIMARY KEY (`id`),
	KEY `cid` (`cid`),
	KEY `enable_rank` (`enable`,`rank`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

// ============ 3. 用户-勋章关系表 ============
db_exec("CREATE TABLE IF NOT EXISTS `{$tablepre}xyi_medal_user` (
	`id` int(11) unsigned NOT NULL AUTO_INCREMENT,
	`uid` int(11) unsigned NOT NULL DEFAULT 0,
	`medal_id` int(11) unsigned NOT NULL DEFAULT 0,
	`source` varchar(16) NOT NULL DEFAULT '',
	`operator_uid` int(11) unsigned NOT NULL DEFAULT 0,
	`reason` varchar(255) NOT NULL DEFAULT '',
	`order_id` int(11) unsigned NOT NULL DEFAULT 0,
	`apply_id` int(11) unsigned NOT NULL DEFAULT 0,
	`granted_at` int(11) unsigned NOT NULL DEFAULT 0,
	`expire_at` int(11) unsigned NOT NULL DEFAULT 0,
	`status` tinyint(1) NOT NULL DEFAULT 1,
	`worn` tinyint(1) NOT NULL DEFAULT 0,
	`worn_sort` int(11) NOT NULL DEFAULT 0,
	PRIMARY KEY (`id`),
	KEY `uid_status` (`uid`,`status`),
	KEY `medal_id` (`medal_id`),
	KEY `expire_at` (`expire_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

// ============ 4. 勋章申请表 ============
db_exec("CREATE TABLE IF NOT EXISTS `{$tablepre}xyi_medal_apply` (
	`id` int(11) unsigned NOT NULL AUTO_INCREMENT,
	`uid` int(11) unsigned NOT NULL DEFAULT 0,
	`medal_id` int(11) unsigned NOT NULL DEFAULT 0,
	`reason` text,
	`status` tinyint(1) NOT NULL DEFAULT 0,
	`paid_credits` int(11) NOT NULL DEFAULT 0,
	`reviewer_uid` int(11) unsigned NOT NULL DEFAULT 0,
	`review_reason` varchar(255) NOT NULL DEFAULT '',
	`reviewed_at` int(11) unsigned NOT NULL DEFAULT 0,
	`create_time` int(11) unsigned NOT NULL DEFAULT 0,
	PRIMARY KEY (`id`),
	KEY `uid_create` (`uid`,`create_time`),
	KEY `status_create` (`status`,`create_time`),
	KEY `medal_id` (`medal_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

// ============ 5. 勋章购买订单表 ============
db_exec("CREATE TABLE IF NOT EXISTS `{$tablepre}xyi_medal_order` (
	`id` int(11) unsigned NOT NULL AUTO_INCREMENT,
	`uid` int(11) unsigned NOT NULL DEFAULT 0,
	`medal_id` int(11) unsigned NOT NULL DEFAULT 0,
	`credits_cost` int(11) NOT NULL DEFAULT 0,
	`status` tinyint(1) NOT NULL DEFAULT 0,
	`create_time` int(11) unsigned NOT NULL DEFAULT 0,
	PRIMARY KEY (`id`),
	KEY `uid_create` (`uid`,`create_time`),
	KEY `medal_id` (`medal_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

// ============ 默认设置 ============
$settings = array(
	'max_worn' => 5,
	'enable_purchase' => 1,
	'enable_apply' => 1,
	'enable_medal_center' => 1,
	'allow_purchase_gids' => array(3, 4, 101, 102, 103, 104),
	'allow_apply_gids' => array(3, 4, 101, 102, 103, 104),
	'visible_gids' => array(1, 2, 3, 4, 101, 102, 103, 104),
	'notify_templates' => array(
		'on_grant' => array(
			'title' => '恭喜获得勋章',
			'content' => '亲爱的 {username}，您已获得勋章「{medal_name}」。{reason}',
		),
		'on_revoke' => array(
			'title' => '勋章被回收',
			'content' => '亲爱的 {username}，您的勋章「{medal_name}」已被回收。原因：{reason}',
		),
		'on_apply_rejected' => array(
			'title' => '勋章申请被拒',
			'content' => '亲爱的 {username}，您申请的勋章「{medal_name}」未通过审核。原因：{reason}',
		),
		'on_expire_remind' => array(
			'title' => '勋章即将到期',
			'content' => '亲爱的 {username}，您的勋章「{medal_name}」将于 {expire_date} 到期，请知悉。',
		),
	),
);
setting_set('xyi_medal', $settings);

// ============ 插入默认分类 ============
db_insert('xyi_medal_category', array(
	'name' => '默认分类',
	'brief' => '系统默认分类',
	'enable' => 1,
	'rank' => 0,
	'create_time' => $time,
));
