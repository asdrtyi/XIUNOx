<?php exit;
// hook/model_cron_5_minutes_end.php
// 5分钟定时任务：处理等级自动获取（轻量级扫描）
// 为避免性能问题，每次最多处理 50 个最近活跃用户
if (XyiAvatarFrameService::isEnabled()) {
    // 使用 user_find 业务层（含派生字段处理），按最后活跃时间倒序
    $recentUsers = user_find(array(), array('last_date' => -1), 1, 50);
    foreach ($recentUsers as $u) {
        XyiAvatarFrameService::checkLevelGrant($u['uid']);
    }
}
