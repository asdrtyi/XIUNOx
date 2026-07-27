<?php exit;
// hook/model_cron_daily_end.php
// 每日定时任务：处理到期头像框回收 + 发送到期提醒
if (XyiAvatarFrameService::isEnabled()) {
    // 1. 回收已过期头像框
    XyiAvatarFrameService::processExpired();
    // 2. 发送即将到期提醒
    XyiAvatarFrameService::processExpireRemind();
}
