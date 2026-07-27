<?php
!defined('DEBUG') AND exit('Access Denied');

// 头像框分类表
$sql = "CREATE TABLE IF NOT EXISTS {$db->tablepre}xyi_avatar_frame_category (
    cid int(11) unsigned NOT NULL AUTO_INCREMENT,
    name varchar(64) NOT NULL DEFAULT '',
    sort int(11) NOT NULL DEFAULT 0,
    enable tinyint(1) NOT NULL DEFAULT 1,
    create_date int(11) unsigned NOT NULL DEFAULT 0,
    PRIMARY KEY (cid),
    KEY sort (sort)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
db_exec($sql);

// 头像框主表
$sql = "CREATE TABLE IF NOT EXISTS {$db->tablepre}xyi_avatar_frame_frame (
    frame_id int(11) unsigned NOT NULL AUTO_INCREMENT,
    name varchar(64) NOT NULL DEFAULT '',
    description varchar(255) NOT NULL DEFAULT '',
    preview_url varchar(255) NOT NULL DEFAULT '',
    material_url varchar(255) NOT NULL DEFAULT '',
    cid int(11) unsigned NOT NULL DEFAULT 0,
    obtain_methods varchar(64) NOT NULL DEFAULT '',
    credits_price int(11) NOT NULL DEFAULT 0,
    stock int(11) NOT NULL DEFAULT -1,
    limit_per_user int(11) NOT NULL DEFAULT 0,
    sold_count int(11) NOT NULL DEFAULT 0,
    level_required int(11) NOT NULL DEFAULT 0,
    valid_days int(11) NOT NULL DEFAULT 0,
    auto_reclaim tinyint(1) NOT NULL DEFAULT 1,
    shelf_start int(11) unsigned NOT NULL DEFAULT 0,
    shelf_end int(11) unsigned NOT NULL DEFAULT 0,
    sort int(11) NOT NULL DEFAULT 0,
    enable tinyint(1) NOT NULL DEFAULT 1,
    create_date int(11) unsigned NOT NULL DEFAULT 0,
    PRIMARY KEY (frame_id),
    KEY cid (cid),
    KEY sort (sort),
    KEY enable (enable)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
db_exec($sql);

// 用户拥有头像框记录表
$sql = "CREATE TABLE IF NOT EXISTS {$db->tablepre}xyi_avatar_frame_user (
    id int(11) unsigned NOT NULL AUTO_INCREMENT,
    uid int(11) unsigned NOT NULL DEFAULT 0,
    frame_id int(11) unsigned NOT NULL DEFAULT 0,
    source varchar(16) NOT NULL DEFAULT '',
    reason varchar(255) NOT NULL DEFAULT '',
    grant_time int(11) unsigned NOT NULL DEFAULT 0,
    expire_at int(11) unsigned NOT NULL DEFAULT 0,
    is_worn tinyint(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    KEY uid (uid),
    KEY frame_id (frame_id),
    KEY uid_worn (uid, is_worn),
    KEY expire_at (expire_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
db_exec($sql);

// 用户申请记录表
$sql = "CREATE TABLE IF NOT EXISTS {$db->tablepre}xyi_avatar_frame_application (
    app_id int(11) unsigned NOT NULL AUTO_INCREMENT,
    uid int(11) unsigned NOT NULL DEFAULT 0,
    frame_id int(11) unsigned NOT NULL DEFAULT 0,
    reason varchar(255) NOT NULL DEFAULT '',
    status tinyint(1) NOT NULL DEFAULT 0,
    admin_reason varchar(255) NOT NULL DEFAULT '',
    admin_uid int(11) unsigned NOT NULL DEFAULT 0,
    create_date int(11) unsigned NOT NULL DEFAULT 0,
    review_date int(11) unsigned NOT NULL DEFAULT 0,
    PRIMARY KEY (app_id),
    KEY uid (uid),
    KEY status (status),
    KEY create_date (create_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
db_exec($sql);

// 积分购买订单表
$sql = "CREATE TABLE IF NOT EXISTS {$db->tablepre}xyi_avatar_frame_order (
    order_id int(11) unsigned NOT NULL AUTO_INCREMENT,
    uid int(11) unsigned NOT NULL DEFAULT 0,
    frame_id int(11) unsigned NOT NULL DEFAULT 0,
    credits int(11) NOT NULL DEFAULT 0,
    status tinyint(1) NOT NULL DEFAULT 0,
    create_date int(11) unsigned NOT NULL DEFAULT 0,
    PRIMARY KEY (order_id),
    KEY uid (uid),
    KEY frame_id (frame_id),
    KEY create_date (create_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
db_exec($sql);

// 每日申请次数统计表
$sql = "CREATE TABLE IF NOT EXISTS {$db->tablepre}xyi_avatar_frame_apply_quota (
    id int(11) unsigned NOT NULL AUTO_INCREMENT,
    uid int(11) unsigned NOT NULL DEFAULT 0,
    apply_date int(11) NOT NULL DEFAULT 0,
    cnt int(11) NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    KEY uid_date (uid, apply_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
db_exec($sql);

// 默认配置
setting_set('xyi_avatar_frame', array(
    'enabled' => 1,
    'default_frame' => 0,
    'buy_gids' => array(),
    'apply_gids' => array(),
    'view_gids' => array(),
    'apply_daily_limit' => 3,
    'expire_remind_days' => 3,
    'credits_field' => 'credits',
    'templates' => array(
        'grant' => array(
            'title' => '恭喜获得新头像框',
            'content' => '亲爱的 {username}，您已获得头像框【{frame_name}】，有效期至 {expire_time}。快去个人中心佩戴吧！'
        ),
        'reclaim' => array(
            'title' => '头像框已被回收',
            'content' => '亲爱的 {username}，您的头像框【{frame_name}】已被回收。原因：{reason}'
        ),
        'apply_reject' => array(
            'title' => '头像框申请被拒',
            'content' => '亲爱的 {username}，您申请的头像框【{frame_name}】被拒绝。原因：{reason}'
        ),
        'apply_pass' => array(
            'title' => '头像框申请通过',
            'content' => '亲爱的 {username}，您申请的头像框【{frame_name}】已审核通过，已自动发放至您的账户。'
        ),
        'expire_remind' => array(
            'title' => '头像框即将到期',
            'content' => '亲爱的 {username}，您的头像框【{frame_name}】将在 {days} 天后到期，请及时续期或更换。'
        )
    )
));

// 默认分类
db_insert('xyi_avatar_frame_category', array(
    'name' => '默认分类',
    'sort' => 0,
    'enable' => 1,
    'create_date' => $time
));
