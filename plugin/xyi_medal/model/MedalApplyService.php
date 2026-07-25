<?php
!defined('DEBUG') AND exit('Access Denied');

/*
 * xyi_medal 勋章中心 - 申请审核 Service
 * 用户提交申请 → 管理员审批通过/拒绝（含积分扣费/退还）
 */

class MedalApplyService {

    protected static $table = 'xyi_medal_apply';
    protected static $plugin = 'xyi_medal';

    /**
     * 守卫加载 CreditsService（积分服务由核心或其他插件提供）
     */
    protected static function ensure_credits_service() {
        if (!class_exists('CreditsService')) {
            $candidate = APP_PATH . 'lib/CreditsService.php';
            if (is_file($candidate)) {
                include_once $candidate;
            }
        }
    }

    /**
     * 扣减积分（返回 true=成功；false=服务不可用或失败）
     */
    protected static function credits_deduct($uid, $amount, $type, $remark) {
        self::ensure_credits_service();
        if (!class_exists('CreditsService')) {
            return false;
        }
        if (!method_exists('CreditsService', 'update')) {
            return false;
        }
        // 假设 API：CreditsService::update($uid, $amount, $type, $remark)
        // 正数为加，负数为扣
        CreditsService::update($uid, -$amount, $type, $remark);
        return true;
    }

    /**
     * 增加积分（退还）
     */
    protected static function credits_add($uid, $amount, $type, $remark) {
        self::ensure_credits_service();
        if (!class_exists('CreditsService') || !method_exists('CreditsService', 'update')) {
            return false;
        }
        CreditsService::update($uid, $amount, $type, $remark);
        return true;
    }

    /**
     * 提交申请
     * @param int $uid
     * @param int $medal_id
     * @param string $reason
     * @return array
     */
    public static function submit($uid, $medal_id, $reason) {
        global $time;
        $uid = intval($uid);
        $medal_id = intval($medal_id);
        if ($uid <= 0 || $medal_id <= 0) {
            return array('code' => 1, 'msg' => '参数无效');
        }
        $reason = (string)$reason;

        $medal = MedalService::get($medal_id);
        if (!$medal) {
            return array('code' => 1, 'msg' => '勋章不存在');
        }
        if (empty($medal['enable'])) {
            return array('code' => 1, 'msg' => '勋章未启用');
        }
        $channels_arr = isset($medal['channels_arr']) ? $medal['channels_arr'] : MedalService::parse_channels($medal);
        if (!in_array('apply', $channels_arr, true)) {
            return array('code' => 1, 'msg' => '该勋章不支持申请');
        }

        // 等级要求
        $apply_level_req = isset($medal['apply_level_req']) ? intval($medal['apply_level_req']) : 0;
        if ($apply_level_req > 0) {
            $user_level = 0;
            try {
                if (function_exists('user_read')) {
                    $u = user_read($uid);
                    $user_level = isset($u['level']) ? intval($u['level']) : 0;
                }
            } catch (Exception $e) {
                // 忽略，按 0 处理
            }
            if ($user_level < $apply_level_req) {
                return array('code' => 1, 'msg' => '用户等级不满足申请条件');
            }
        }

        // 已持有则拒绝重复申请
        if (MedalUserService::check_held($uid, $medal_id)) {
            return array('code' => 1, 'msg' => '已持有该勋章，无需再次申请');
        }

        // 每日申请次数限制
        $daily_limit = isset($medal['daily_apply_limit']) ? intval($medal['daily_apply_limit']) : 0;
        if ($daily_limit > 0) {
            $today_count = self::check_daily_limit($uid, $medal_id);
            if ($today_count >= $daily_limit) {
                return array('code' => 1, 'msg' => '今日申请次数已达上限');
            }
        }

        $apply_credits = isset($medal['apply_credits']) ? intval($medal['apply_credits']) : 0;

        // 申请扣费走事务
        if ($apply_credits > 0) {
            db_exec('START TRANSACTION');
            try {
                $ok = self::credits_deduct($uid, $apply_credits, 'medal_apply', '申请勋章：' . (isset($medal['name']) ? $medal['name'] : ''));
                if (!$ok) {
                    db_exec('ROLLBACK');
                    return array('code' => 1, 'msg' => '积分服务不可用，无法扣费');
                }
                $insert = array(
                    'uid' => $uid,
                    'medal_id' => $medal_id,
                    'reason' => $reason,
                    'status' => 0,
                    'paid_credits' => $apply_credits,
                    'reviewer_uid' => 0,
                    'review_reason' => '',
                    'reviewed_at' => 0,
                    'create_time' => $time,
                );
                $id = db_insert(self::$table, $insert);
                db_exec('COMMIT');
                CacheHelper::pluginDeletePrefix(self::$plugin);
                return array('code' => 0, 'id' => $id);
            } catch (Exception $e) {
                db_exec('ROLLBACK');
                return array('code' => 1, 'msg' => '提交失败：' . $e->getMessage());
            }
        }

        // 无需扣费，直接插入
        $insert = array(
            'uid' => $uid,
            'medal_id' => $medal_id,
            'reason' => $reason,
            'status' => 0,
            'paid_credits' => 0,
            'reviewer_uid' => 0,
            'review_reason' => '',
            'reviewed_at' => 0,
            'create_time' => $time,
        );
        $id = db_insert(self::$table, $insert);
        CacheHelper::pluginDeletePrefix(self::$plugin);
        return array('code' => 0, 'id' => $id);
    }

    /**
     * 审批通过
     * @param int $id apply id
     * @param int $reviewer_uid
     * @param string $review_reason
     * @return array
     */
    public static function approve($id, $reviewer_uid, $review_reason = '') {
        global $time;
        $id = intval($id);
        $reviewer_uid = intval($reviewer_uid);
        if ($id <= 0) {
            return array('code' => 1, 'msg' => '参数无效');
        }
        $apply = db_find_one(self::$table, array('id' => $id));
        if (!$apply) {
            return array('code' => 1, 'msg' => '申请记录不存在');
        }
        if (intval($apply['status']) !== 0) {
            return array('code' => 1, 'msg' => '该申请已处理');
        }

        db_exec('START TRANSACTION');
        try {
            db_update(self::$table, array('id' => $id), array(
                'status' => 1,
                'reviewer_uid' => $reviewer_uid,
                'review_reason' => (string)$review_reason,
                'reviewed_at' => $time,
            ));
            $grant_ret = MedalUserService::grant(intval($apply['uid']), intval($apply['medal_id']), 'apply', array(
                'operator_uid' => $reviewer_uid,
                'reason' => '申请通过',
                'apply_id' => $id,
            ));
            if (intval($grant_ret['code']) !== 0) {
                db_exec('ROLLBACK');
                return array('code' => 1, 'msg' => isset($grant_ret['msg']) ? $grant_ret['msg'] : '授予勋章失败');
            }
            db_exec('COMMIT');
            CacheHelper::pluginDeletePrefix(self::$plugin);
            return array('code' => 0);
        } catch (Exception $e) {
            db_exec('ROLLBACK');
            return array('code' => 1, 'msg' => '审批失败：' . $e->getMessage());
        }
    }

    /**
     * 审批拒绝（退还积分）
     * @param int $id
     * @param int $reviewer_uid
     * @param string $review_reason
     * @return array
     */
    public static function reject($id, $reviewer_uid, $review_reason = '') {
        global $time;
        $id = intval($id);
        $reviewer_uid = intval($reviewer_uid);
        if ($id <= 0) {
            return array('code' => 1, 'msg' => '参数无效');
        }
        $apply = db_find_one(self::$table, array('id' => $id));
        if (!$apply) {
            return array('code' => 1, 'msg' => '申请记录不存在');
        }
        if (intval($apply['status']) !== 0) {
            return array('code' => 1, 'msg' => '该申请已处理');
        }

        $paid_credits = isset($apply['paid_credits']) ? intval($apply['paid_credits']) : 0;

        db_exec('START TRANSACTION');
        try {
            db_update(self::$table, array('id' => $id), array(
                'status' => 2,
                'reviewer_uid' => $reviewer_uid,
                'review_reason' => (string)$review_reason,
                'reviewed_at' => $time,
            ));
            if ($paid_credits > 0) {
                $ok = self::credits_add(intval($apply['uid']), $paid_credits, 'medal_apply_refund', '申请被拒退还积分');
                if (!$ok) {
                    db_exec('ROLLBACK');
                    return array('code' => 1, 'msg' => '积分服务不可用，无法退还');
                }
            }
            db_exec('COMMIT');
            CacheHelper::pluginDeletePrefix(self::$plugin);
        } catch (Exception $e) {
            db_exec('ROLLBACK');
            return array('code' => 1, 'msg' => '拒绝失败：' . $e->getMessage());
        }

        // 通知（事务外）
        try {
            MedalNotifyService::send('on_apply_rejected', intval($apply['uid']), intval($apply['medal_id']), array(
                'reason' => (string)$review_reason,
            ));
        } catch (Exception $e) {
            error_log('[xyi_medal] apply rejected notify failed: ' . $e->getMessage());
        }
        return array('code' => 0);
    }

    /**
     * 当日该用户对该勋章的申请次数
     * @param int $uid
     * @param int $medal_id
     * @return int
     */
    public static function check_daily_limit($uid, $medal_id) {
        $uid = intval($uid);
        $medal_id = intval($medal_id);
        if ($uid <= 0) {
            return 0;
        }
        $today_start = mktime(0, 0, 0, date('m'), date('d'), date('Y'));
        $cond = array(
            'uid' => $uid,
            'create_time' => array('>=' => $today_start),
        );
        if ($medal_id > 0) {
            $cond['medal_id'] = $medal_id;
        }
        return db_count(self::$table, $cond);
    }

    /**
     * 后台分页列表（JOIN 用户 + 勋章）
     * @param int $page
     * @param int $pagesize
     * @param int|null $status 0/1/2 或 null 全部
     * @return array
     */
    public static function get_list($page = 1, $pagesize = 20, $status = null) {
        $page = max(1, intval($page));
        $pagesize = max(1, intval($pagesize));
        $cond = array();
        if ($status !== null) {
            $cond['status'] = intval($status);
        }
        $total = db_count(self::$table, $cond);
        $list = db_find(self::$table, $cond, array('id' => -1), $page, $pagesize, 'id');
        return array('list' => $list, 'total' => $total);
    }

    /**
     * 用户自己的申请历史
     * @param int $uid
     * @param int $page
     * @param int $pagesize
     * @return array
     */
    public static function get_user_applies($uid, $page = 1, $pagesize = 20) {
        $uid = intval($uid);
        $page = max(1, intval($page));
        $pagesize = max(1, intval($pagesize));
        if ($uid <= 0) {
            return array('list' => array(), 'total' => 0);
        }
        $cond = array('uid' => $uid);
        $total = db_count(self::$table, $cond);
        $list = db_find(self::$table, $cond, array('id' => -1), $page, $pagesize, 'id');
        return array('list' => $list, 'total' => $total);
    }
}
