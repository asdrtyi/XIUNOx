<?php exit;
// xyi_medal 勋章中心 - 用户资料更新后实时触发等级勋章发放
// 仅处理 realtime_trigger=1 的 level 渠道勋章，避免每次 update 都全量扫描
$xyi_medal_set = setting_get('xyi_medal');
if (!empty($xyi_medal_set) && isset($uid) && intval($uid) > 0) {
    if (class_exists('MedalService') && class_exists('MedalUserService')) {
        try {
            $xyi_medal_uid = intval($uid);
            // 读取用户当前等级（Xiuno X 假设 user 表存在 level 字段；不存在时按 0 处理，不触发）
            $xyi_medal_user = function_exists('user_read') ? user_read($xyi_medal_uid) : array();
            $xyi_medal_user_level = is_array($xyi_medal_user) && isset($xyi_medal_user['level']) ? intval($xyi_medal_user['level']) : 0;
            if ($xyi_medal_user_level > 0) {
                $xyi_medal_level_medals = MedalService::get_by_channels('level');
                if ($xyi_medal_level_medals) {
                    foreach ($xyi_medal_level_medals as $xyi_medal_m) {
                        $xyi_medal_realtime = !empty($xyi_medal_m['realtime_trigger']) ? 1 : 0;
                        $xyi_medal_level_req = intval($xyi_medal_m['level_req']);
                        if ($xyi_medal_realtime && $xyi_medal_level_req > 0 && $xyi_medal_user_level >= $xyi_medal_level_req) {
                            $xyi_medal_medal_id = intval($xyi_medal_m['id']);
                            if (!MedalUserService::check_held($xyi_medal_uid, $xyi_medal_medal_id)) {
                                try {
                                    MedalUserService::grant($xyi_medal_uid, $xyi_medal_medal_id, 'level', array(
                                        'operator_uid' => 0,
                                        'reason' => '等级达标自动发放',
                                    ));
                                } catch (Throwable $e) {
                                    error_log('[xyi_medal] realtime grant failed (uid=' . $xyi_medal_uid . ', medal=' . $xyi_medal_medal_id . '): ' . $e->getMessage());
                                }
                            }
                        }
                    }
                }
            }
        } catch (Throwable $e) {
            error_log('[xyi_medal] realtime trigger error: ' . $e->getMessage());
        }
    }
}
