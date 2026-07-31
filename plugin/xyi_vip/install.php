<?php
!defined('DEBUG') AND exit('Access Denied');

// xyi_vip_user：用户 VIP 状态
db_exec("
CREATE TABLE IF NOT EXISTS `{$db->tablepre}xyi_vip_user` (
  `uid` INT UNSIGNED NOT NULL DEFAULT 0,
  `level` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `growth` INT UNSIGNED NOT NULL DEFAULT 0,
  `expire` INT UNSIGNED NOT NULL DEFAULT 0,
  `auto_renew` TINYINT NOT NULL DEFAULT 0,
  `create_time` INT UNSIGNED NOT NULL DEFAULT 0,
  `update_time` INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`uid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
");

// xyi_vip_order：订单流水（status: 0待支付 1已支付 2已取消 3已退款）
db_exec("
CREATE TABLE IF NOT EXISTS `{$db->tablepre}xyi_vip_order` (
  `order_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_no` CHAR(20) NOT NULL DEFAULT '',
  `uid` INT UNSIGNED NOT NULL DEFAULT 0,
  `package_id` INT UNSIGNED NOT NULL DEFAULT 0,
  `package_name` VARCHAR(60) NOT NULL DEFAULT '',
  `amount` DECIMAL(10,2) NOT NULL DEFAULT 0,
  `days` INT UNSIGNED NOT NULL DEFAULT 0,
  `growth` INT UNSIGNED NOT NULL DEFAULT 0,
  `pay_method` VARCHAR(20) NOT NULL DEFAULT '',
  `status` TINYINT NOT NULL DEFAULT 0,
  `create_time` INT UNSIGNED NOT NULL DEFAULT 0,
  `pay_time` INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`order_id`),
  UNIQUE KEY `order_no` (`order_no`),
  KEY `uid` (`uid`),
  KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
");

// 默认 6 级 VIP：成长值门槛 0/500/2000/5000/12000/30000，阅读权限 0/5/10/20/40/80，颜色统一 #dc3545
$xyi_vip_levels = array(
    1 => array('name' => 'VIP1', 'icon' => 'ti ti-award', 'growth' => 0, 'color' => '#dc3545', 'read_perm' => 0, 'priv' => array('red_name')),
    2 => array('name' => 'VIP2', 'icon' => 'ti ti-award', 'growth' => 500, 'color' => '#dc3545', 'read_perm' => 5, 'priv' => array('red_name', 'free_download')),
    3 => array('name' => 'VIP3', 'icon' => 'ti ti-award', 'growth' => 2000, 'color' => '#dc3545', 'read_perm' => 10, 'priv' => array('red_name', 'free_download', 'free_view')),
    4 => array('name' => 'VIP4', 'icon' => 'ti ti-award', 'growth' => 5000, 'color' => '#dc3545', 'read_perm' => 20, 'priv' => array('red_name', 'free_download', 'free_view', 'free_reply')),
    5 => array('name' => 'VIP5', 'icon' => 'ti ti-award', 'growth' => 12000, 'color' => '#dc3545', 'read_perm' => 40, 'priv' => array('red_name', 'free_download', 'free_view', 'free_reply')),
    6 => array('name' => 'VIP6', 'icon' => 'ti ti-award', 'growth' => 30000, 'color' => '#dc3545', 'read_perm' => 80, 'priv' => array('red_name', 'free_download', 'free_view', 'free_reply')),
);
setting_set('xyi_vip_levels', $xyi_vip_levels);

// 默认 4 套餐：月付/季付/半年付/年付
$xyi_vip_packages = array(
    1 => array('id' => 1, 'name' => '月付', 'price' => 10, 'days' => 30, 'growth' => 10, 'enabled' => 1),
    2 => array('id' => 2, 'name' => '季付', 'price' => 28, 'days' => 90, 'growth' => 30, 'enabled' => 1),
    3 => array('id' => 3, 'name' => '半年付', 'price' => 50, 'days' => 180, 'growth' => 60, 'enabled' => 1),
    4 => array('id' => 4, 'name' => '年付', 'price' => 98, 'days' => 365, 'growth' => 120, 'enabled' => 1),
);
setting_set('xyi_vip_packages', $xyi_vip_packages);

// 成长规则：每元/每积分成长值、时长叠加、提前提醒 1/3/7 天、可购买用户组、特权叠加
$xyi_vip_rule = array(
    'growth_per_yuan' => 1,
    'growth_per_credit' => 1,
    'duration_mode' => 'stack',
    'remind_days' => array(1, 3, 7),
    'allowed_groups' => array(101),
    'perm_mode' => 'stack',
);
setting_set('xyi_vip_rule', $xyi_vip_rule);

// 支付配置：默认积分支付，credits 字段，兑换比例 10，关闭沙箱
$xyi_vip_pay = array(
    'method' => 'credit',
    'credit_field' => 'credits',
    'credit_ratio' => 10,
    'sandbox' => 0,
);
setting_set('xyi_vip_pay', $xyi_vip_pay);

// 通知模板：开通/续费/到期/等级提升，支持 {username}/{level}/{expire} 变量
$xyi_vip_notify = array(
    'open' => array(
        'title' => 'VIP开通成功',
        'content' => '{username}，您已成功开通 {level}，到期时间 {expire}。',
    ),
    'renew' => array(
        'title' => 'VIP续费成功',
        'content' => '{username}，您已成功续费 {level}，到期时间 {expire}。',
    ),
    'expire' => array(
        'title' => 'VIP即将到期',
        'content' => '{username}，您的 {level} 将于 {expire} 到期，请及时续费。',
    ),
    'upgrade' => array(
        'title' => 'VIP等级提升',
        'content' => '{username}，您的VIP等级已提升至 {level}！',
    ),
);
setting_set('xyi_vip_notify', $xyi_vip_notify);

// 颜色配置：默认色 #dc3545，per_level=0 表示不按等级独立配色
$xyi_vip_color = array(
    'default' => '#dc3545',
    'per_level' => 0,
);
setting_set('xyi_vip_color', $xyi_vip_color);

message(0, '安装成功');
