<?php exit;
// xyi_medal 勋章中心 - 每日定时任务（到期回收 / 即将到期提醒 / 等级达成发放）
// 每步独立 try/catch，单步失败不影响其他步骤
$xyi_medal_set = setting_get('xyi_medal');
if (!empty($xyi_medal_set)) {
    $time = time();

    // ===== Step 1: 到期回收（status 1 -> 2，清佩戴，发通知）=====
    try {
        $xyi_medal_expired_count = 0;
        while (true) {
            // 保留 db_sql_find
            $sql = 'SELECT id, uid, medal_id FROM xyi_medal_user '
                . 'WHERE status = 1 AND expire_at > 0 AND expire_at <= ' . intval($time) . ' '
                . 'ORDER BY id ASC LIMIT 500';
            $rows = db_sql_find($sql);
            if (!$rows) {
                break;
            }
            foreach ($rows as $r) {
                db_update('xyi_medal_user', array('id' => intval($r['id'])), array(
                    'status' => 2,
                    'worn' => 0,
                    'worn_sort' => 0,
                ));
                try {
                    if (class_exists('MedalNotifyService')) {
                        MedalNotifyService::send('on_revoke', intval($r['uid']), intval($r['medal_id']), array('reason' => '勋章已到期'));
                    }
                } catch (Throwable $e) {
                    error_log('[xyi_medal] cron expire notify failed (id=' . intval($r['id']) . '): ' . $e->getMessage());
                }
                $xyi_medal_expired_count++;
            }
            if (count($rows) < 500) {
                break;
            }
        }
        // 清空插件缓存（用户佩戴/勋章列表等）
        if (class_exists('CacheHelper')) {
            CacheHelper::pluginDeletePrefix('xyi_medal');
        }
        error_log('[xyi_medal] cron expire done, count=' . $xyi_medal_expired_count);
    } catch (Throwable $e) {
        error_log('[xyi_medal] cron expire error: ' . $e->getMessage());
    }

    // ===== Step 2: 即将到期提醒（同一勋章同一用户每天最多一次，KV 去重）=====
    try {
        $xyi_medal_remind_count = 0;
        // 保留 db_sql_find
        $xyi_medal_remind_sql = 'SELECT id, remind_days FROM xyi_medal '
            . 'WHERE enable = 1 AND remind_days > 0 ORDER BY id ASC LIMIT 1000';
        $xyi_medal_remind_medals = db_sql_find($xyi_medal_remind_sql);
        if ($xyi_medal_remind_medals) {
            foreach ($xyi_medal_remind_medals as $xyi_medal_m) {
                $xyi_medal_remind_days = intval($xyi_medal_m['remind_days']);
                if ($xyi_medal_remind_days <= 0) {
                    continue;
                }
                $xyi_medal_medal_id = intval($xyi_medal_m['id']);
                $xyi_medal_remind_window = $time + $xyi_medal_remind_days * 86400;
                $xyi_medal_last_id = 0;
                while (true) {
                    // 保留 db_sql_find
                    $sql = 'SELECT id, uid, medal_id, expire_at FROM xyi_medal_user '
                        . 'WHERE medal_id = ' . $xyi_medal_medal_id . ' '
                        . 'AND status = 1 AND expire_at > ' . intval($time) . ' '
                        . 'AND expire_at <= ' . intval($xyi_medal_remind_window) . ' '
                        . 'AND id > ' . intval($xyi_medal_last_id) . ' '
                        . 'ORDER BY id ASC LIMIT 500';
                    $rows = db_sql_find($sql);
                    if (!$rows) {
                        break;
                    }
                    foreach ($rows as $r) {
                        $xyi_medal_last_id = intval($r['id']);
                        $xyi_medal_kv_key = 'xyi_medal_reminded_' . $xyi_medal_last_id;
                        if (kv_get($xyi_medal_kv_key)) {
                            continue; // 今日已提醒，跳过
                        }
                        try {
                            if (class_exists('MedalNotifyService')) {
                                MedalNotifyService::send('on_expire_remind', intval($r['uid']), intval($r['medal_id']), array('expire_date' => date('Y-m-d', intval($r['expire_at']))));
                            }
                        } catch (Throwable $e) {
                            error_log('[xyi_medal] cron remind notify failed (id=' . $xyi_medal_last_id . '): ' . $e->getMessage());
                        }
                        kv_set($xyi_medal_kv_key, 1, 86400);
                        $xyi_medal_remind_count++;
                    }
                    if (count($rows) < 500) {
                        break;
                    }
                }
            }
        }
        error_log('[xyi_medal] cron remind done, count=' . $xyi_medal_remind_count);
    } catch (Throwable $e) {
        error_log('[xyi_medal] cron remind error: ' . $e->getMessage());
    }

    // ===== Step 3: 等级达成自动发放（扫描 level 渠道勋章，给达标且未持有用户发放）=====
    try {
        $xyi_medal_grant_count = 0;
        if (class_exists('MedalService') && class_exists('MedalUserService')) {
            $xyi_medal_level_medals = MedalService::get_by_channels('level');
            if ($xyi_medal_level_medals) {
                global $db;
                $tablepre = isset($db->tablepre) ? $db->tablepre : '';
                foreach ($xyi_medal_level_medals as $xyi_medal_m) {
                    $xyi_medal_level_req = intval($xyi_medal_m['level_req']);
                    if ($xyi_medal_level_req <= 0) {
                        continue;
                    }
                    $xyi_medal_medal_id = intval($xyi_medal_m['id']);
                    $xyi_medal_last_uid = 0;
                    while (true) {
                        // 保留 db_sql_find
                        // 注意：假设 Xiuno X user 表存在 level 字段；若实际项目使用 credits 派生等级或其他字段，需调整此处
                        $sql = 'SELECT u.uid FROM ' . $tablepre . 'user u '
                            . 'WHERE u.level >= ' . $xyi_medal_level_req . ' '
                            . 'AND u.uid > ' . intval($xyi_medal_last_uid) . ' '
                            . 'AND NOT EXISTS (SELECT 1 FROM ' . $tablepre . 'xyi_medal_user m WHERE m.uid = u.uid AND m.medal_id = ' . $xyi_medal_medal_id . ' AND m.status = 1) '
                            . 'ORDER BY u.uid ASC LIMIT 500';
                        $users = db_sql_find($sql);
                        if (!$users) {
                            break;
                        }
                        foreach ($users as $u) {
                            $xyi_medal_last_uid = intval($u['uid']);
                            try {
                                $ret = MedalUserService::grant($xyi_medal_last_uid, $xyi_medal_medal_id, 'level', array(
                                    'operator_uid' => 0,
                                    'reason' => '等级达标自动发放',
                                ));
                                if (is_array($ret) && isset($ret['code']) && $ret['code'] === 0) {
                                    $xyi_medal_grant_count++;
                                }
                            } catch (Throwable $e) {
                                error_log('[xyi_medal] cron level grant failed (uid=' . $xyi_medal_last_uid . ', medal=' . $xyi_medal_medal_id . '): ' . $e->getMessage());
                            }
                        }
                        if (count($users) < 500) {
                            break;
                        }
                    }
                }
            }
        }
        error_log('[xyi_medal] cron level grant done, count=' . $xyi_medal_grant_count);
    } catch (Throwable $e) {
        error_log('[xyi_medal] cron level grant error: ' . $e->getMessage());
    }
}
