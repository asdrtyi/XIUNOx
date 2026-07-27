<?php
!defined('DEBUG') AND exit('Access Denied');

/**
 * 头像框主服务
 * 提供头像框 CRUD、用户授予/回收、佩戴管理、积分购买、申请审核、到期处理
 */
class XyiAvatarFrameService {

    public function __construct() {
        if (!class_exists('CacheHelper')) {
            include_once APP_PATH.'lib/CacheHelper.php';
        }
        CacheHelper::registerKeys(array(
            'frame_list'   => array('ttl' => 3600),
            'frame_one'    => array('ttl' => 3600),
            'user_frame'   => array('ttl' => 600),
            'user_own'     => array('ttl' => 300),
            'category'     => array('ttl' => 3600),
        ), 'xyi_avatar_frame');
    }

    /* ============ 基础配置 ============ */

    public static function getSettings() {
        $s = setting_get('xyi_avatar_frame');
        if (!is_array($s)) {
            $s = array(
                'enabled' => 1,
                'default_frame' => 0,
                'buy_gids' => array(),
                'apply_gids' => array(),
                'view_gids' => array(),
                'apply_daily_limit' => 3,
                'expire_remind_days' => 3,
                'credits_field' => 'credits',
                'templates' => array()
            );
        }
        return $s;
    }

    public static function saveSettings($arr) {
        setting_set('xyi_avatar_frame', $arr);
        CacheHelper::pluginDeletePrefix('xyi_avatar_frame');
    }

    public static function isEnabled() {
        $s = self::getSettings();
        return !empty($s['enabled']);
    }

    /* ============ 分类 ============ */

    public static function categoryList($enableOnly = FALSE) {
        $cond = $enableOnly ? array('enable' => 1) : array();
        return db_find('xyi_avatar_frame_category', $cond, array('sort' => -1, 'cid' => 1), 1, 100, 'cid');
    }

    public static function categoryCreate($name, $sort = 0, $enable = 1) {
        $cid = db_insert('xyi_avatar_frame_category', array(
            'name' => trim($name),
            'sort' => intval($sort),
            'enable' => $enable ? 1 : 0,
            'create_date' => time()
        ));
        CacheHelper::pluginDeletePrefix('xyi_avatar_frame');
        return $cid;
    }

    public static function categoryUpdate($cid, $arr) {
        db_update('xyi_avatar_frame_category', array('cid' => intval($cid)), $arr);
        CacheHelper::pluginDeletePrefix('xyi_avatar_frame');
    }

    public static function categoryDelete($cid) {
        $cid = intval($cid);
        // 检查是否有头像框引用
        $count = db_count('xyi_avatar_frame_frame', array('cid' => $cid));
        if ($count > 0) {
            return FALSE;
        }
        db_delete('xyi_avatar_frame_category', array('cid' => $cid));
        CacheHelper::pluginDeletePrefix('xyi_avatar_frame');
        return TRUE;
    }

    /* ============ 头像框 CRUD ============ */

    public static function frameList($cond = array(), $page = 1, $pagesize = 20, $orderby = array('sort' => -1, 'frame_id' => -1)) {
        return db_find('xyi_avatar_frame_frame', $cond, $orderby, $page, $pagesize, 'frame_id');
    }

    public static function frameCount($cond = array()) {
        return db_count('xyi_avatar_frame_frame', $cond);
    }

    public static function frameGet($frame_id) {
        $frame_id = intval($frame_id);
        if ($frame_id <= 0) return array();
        return CacheHelper::remember('frame_one_'.$frame_id, 3600, function() use ($frame_id) {
            return db_find_one('xyi_avatar_frame_frame', array('frame_id' => $frame_id));
        }, 'xyi_avatar_frame');
    }

    public static function frameCreate($arr) {
        $arr['create_date'] = time();
        $arr['obtain_methods'] = is_array($arr['obtain_methods']) ? implode(',', $arr['obtain_methods']) : $arr['obtain_methods'];
        $frame_id = db_insert('xyi_avatar_frame_frame', $arr);
        CacheHelper::pluginDeletePrefix('xyi_avatar_frame');
        return $frame_id;
    }

    public static function frameUpdate($frame_id, $arr) {
        if (isset($arr['obtain_methods']) && is_array($arr['obtain_methods'])) {
            $arr['obtain_methods'] = implode(',', $arr['obtain_methods']);
        }
        db_update('xyi_avatar_frame_frame', array('frame_id' => intval($frame_id)), $arr);
        CacheHelper::pluginDeletePrefix('xyi_avatar_frame');
    }

    public static function frameDelete($frame_id) {
        $frame_id = intval($frame_id);
        // 同时删除用户拥有记录
        db_delete('xyi_avatar_frame_user', array('frame_id' => $frame_id));
        db_delete('xyi_avatar_frame_application', array('frame_id' => $frame_id));
        db_delete('xyi_avatar_frame_frame', array('frame_id' => $frame_id));
        CacheHelper::pluginDeletePrefix('xyi_avatar_frame');
    }

    public static function frameToggle($frame_id, $enable) {
        db_update('xyi_avatar_frame_frame', array('frame_id' => intval($frame_id)), array('enable' => $enable ? 1 : 0));
        CacheHelper::pluginDeletePrefix('xyi_avatar_frame');
    }

    // 解析获得途径为数组
    public static function parseMethods($str) {
        if (is_array($str)) return $str;
        $str = trim($str);
        if ($str === '') return array();
        return explode(',', $str);
    }

    public static function hasMethod($frame, $method) {
        $methods = self::parseMethods($frame['obtain_methods']);
        return in_array($method, $methods);
    }

    /* ============ 用户拥有记录 ============ */

    // 获取用户当前佩戴的头像框
    public static function getWornFrame($uid) {
        $uid = intval($uid);
        if ($uid <= 0) return array();
        return CacheHelper::remember('user_frame_'.$uid, 600, function() use ($uid) {
            $row = db_find_one('xyi_avatar_frame_user', array('uid' => $uid, 'is_worn' => 1));
            if (!$row) return array();
            // 检查是否过期
            if (!empty($row['expire_at']) && $row['expire_at'] < time()) {
                return array();
            }
            return $row;
        }, 'xyi_avatar_frame');
    }

    // 获取用户拥有的所有头像框
    public static function getUserFrames($uid, $includeExpired = FALSE) {
        $uid = intval($uid);
        $cond = array('uid' => $uid);
        $list = db_find('xyi_avatar_frame_user', $cond, array('grant_time' => -1), 1, 200, 'id');
        $result = array();
        $time = time();
        foreach ($list as $row) {
            if (!$includeExpired && !empty($row['expire_at']) && $row['expire_at'] < $time) {
                continue;
            }
            $frame = self::frameGet($row['frame_id']);
            if (empty($frame)) continue;
            $row['frame'] = $frame;
            $result[] = $row;
        }
        return $result;
    }

    // 检查用户是否已拥有某头像框（未过期）
    public static function userOwnsFrame($uid, $frame_id) {
        $rows = db_find('xyi_avatar_frame_user', array('uid' => intval($uid), 'frame_id' => intval($frame_id)));
        $time = time();
        foreach ($rows as $row) {
            if (empty($row['expire_at']) || $row['expire_at'] >= $time) {
                return $row;
            }
        }
        return FALSE;
    }

    // 用户购买次数（已成功订单数）
    public static function userBuyCount($uid, $frame_id) {
        return db_count('xyi_avatar_frame_order', array(
            'uid' => intval($uid),
            'frame_id' => intval($frame_id),
            'status' => 1
        ));
    }

    /**
     * 授予用户头像框
     * @param int $uid
     * @param int $frame_id
     * @param string $source manual/buy/level/apply
     * @param string $reason
     * @param int $validDays 0=永久
     * @return array ['code'=>0/消息码, 'message'=>错误信息, 'userframe_id'=>记录ID]
     */
    public static function grantFrame($uid, $frame_id, $source = 'manual', $reason = '', $validDays = 0) {
        $uid = intval($uid);
        $frame_id = intval($frame_id);
        if ($uid <= 0 || $frame_id <= 0) {
            return array('code' => -1, 'message' => '参数错误');
        }
        $frame = self::frameGet($frame_id);
        if (empty($frame) || empty($frame['enable'])) {
            return array('code' => -1, 'message' => '头像框不存在或已下架');
        }
        $time = time();
        // 检查是否已拥有
        $existing = self::userOwnsFrame($uid, $frame_id);
        if ($existing) {
            return array('code' => -1, 'message' => '用户已拥有此头像框');
        }
        $expire_at = $validDays > 0 ? $time + $validDays * 86400 : 0;
        $userframe_id = db_insert('xyi_avatar_frame_user', array(
            'uid' => $uid,
            'frame_id' => $frame_id,
            'source' => $source,
            'reason' => $reason,
            'grant_time' => $time,
            'expire_at' => $expire_at,
            'is_worn' => 0
        ));
        CacheHelper::pluginDeletePrefix('xyi_avatar_frame');
        return array('code' => 0, 'userframe_id' => $userframe_id, 'expire_at' => $expire_at);
    }

    /**
     * 回收用户头像框
     */
    public static function reclaimFrame($uid, $frame_id, $reason = '') {
        $uid = intval($uid);
        $frame_id = intval($frame_id);
        // 如果是当前佩戴的，先取消佩戴
        $worn = self::getWornFrame($uid);
        if ($worn && $worn['frame_id'] == $frame_id) {
            db_update('xyi_avatar_frame_user', array('id' => $worn['id']), array('is_worn' => 0));
        }
        db_delete('xyi_avatar_frame_user', array('uid' => $uid, 'frame_id' => $frame_id));
        CacheHelper::pluginDeletePrefix('xyi_avatar_frame');
        return TRUE;
    }

    /**
     * 佩戴/切换头像框（每人最多1个）
     */
    public static function wearFrame($uid, $frame_id) {
        $uid = intval($uid);
        $frame_id = intval($frame_id);
        $owned = self::userOwnsFrame($uid, $frame_id);
        if (!$owned) {
            return array('code' => -1, 'message' => '您未拥有此头像框或已过期');
        }
        // 取消其他佩戴
        db_update('xyi_avatar_frame_user', array('uid' => $uid, 'is_worn' => 1), array('is_worn' => 0));
        // 设置当前佩戴
        db_update('xyi_avatar_frame_user', array('id' => $owned['id']), array('is_worn' => 1));
        CacheHelper::pluginDeletePrefix('xyi_avatar_frame');
        return array('code' => 0);
    }

    /**
     * 取消佩戴
     */
    public static function unwearFrame($uid) {
        $uid = intval($uid);
        db_update('xyi_avatar_frame_user', array('uid' => $uid, 'is_worn' => 1), array('is_worn' => 0));
        CacheHelper::pluginDeletePrefix('xyi_avatar_frame');
        return TRUE;
    }

    /* ============ 积分购买 ============ */

    /**
     * 用户购买头像框
     */
    public static function buyFrame($uid, $frame_id) {
        $uid = intval($uid);
        $frame_id = intval($frame_id);
        $frame = self::frameGet($frame_id);
        if (empty($frame) || empty($frame['enable'])) {
            return array('code' => -1, 'message' => '头像框不存在或已下架');
        }
        if (!self::hasMethod($frame, 'buy')) {
            return array('code' => -1, 'message' => '此头像框不支持购买');
        }
        $time = time();
        // 上架时间检查
        if (!empty($frame['shelf_start']) && $time < $frame['shelf_start']) {
            return array('code' => -1, 'message' => '头像框尚未开售');
        }
        if (!empty($frame['shelf_end']) && $time > $frame['shelf_end']) {
            return array('code' => -1, 'message' => '头像框已结束销售');
        }
        // 库存检查
        if ($frame['stock'] >= 0 && $frame['sold_count'] >= $frame['stock']) {
            return array('code' => -1, 'message' => '头像框已售罄');
        }
        // 限购检查
        if ($frame['limit_per_user'] > 0) {
            $bought = self::userBuyCount($uid, $frame_id);
            if ($bought >= $frame['limit_per_user']) {
                return array('code' => -1, 'message' => '已达限购次数');
            }
        }
        // 已拥有检查
        if (self::userOwnsFrame($uid, $frame_id)) {
            return array('code' => -1, 'message' => '您已拥有此头像框');
        }
        $price = intval($frame['credits_price']);
        if ($price > 0) {
            // 扣积分（通过 CreditsService）
            if (!class_exists('CreditsService')) {
                include_once APP_PATH.'lib/CreditsService.php';
            }
            $user = user_read($uid);
            $field = self::getSettings()['credits_field'];
            if (empty($field)) $field = 'credits';
            $current = isset($user[$field]) ? intval($user[$field]) : 0;
            if ($current < $price) {
                return array('code' => -1, 'message' => '积分不足');
            }
            $deductRes = CreditsService::deduct($uid, $price, '购买头像框: '.$frame['name']);
            if (!$deductRes) {
                return array('code' => -1, 'message' => '积分扣除失败');
            }
        }
        // 创建订单
        $order_id = db_insert('xyi_avatar_frame_order', array(
            'uid' => $uid,
            'frame_id' => $frame_id,
            'credits' => $price,
            'status' => 1,
            'create_date' => $time
        ));
        // 增加销量
        db_update('xyi_avatar_frame_frame', array('frame_id' => $frame_id), array('sold_count+' => 1));
        // 授予头像框
        $validDays = intval($frame['valid_days']);
        $grantRes = self::grantFrame($uid, $frame_id, 'buy', '积分购买', $validDays);
        if ($grantRes['code'] != 0) {
            // 回滚：退还积分
            if ($price > 0 && class_exists('CreditsService')) {
                CreditsService::add($uid, $price, '头像框购买失败退款');
            }
            db_update('xyi_avatar_frame_order', array('order_id' => $order_id), array('status' => 0));
            db_update('xyi_avatar_frame_frame', array('frame_id' => $frame_id), array('sold_count-' => 1));
            return array('code' => -1, 'message' => $grantRes['message']);
        }
        CacheHelper::pluginDeletePrefix('xyi_avatar_frame');
        return array('code' => 0, 'order_id' => $order_id, 'expire_at' => $grantRes['expire_at']);
    }

    /* ============ 申请审核 ============ */

    public static function applicationList($cond = array(), $page = 1, $pagesize = 20) {
        return db_find('xyi_avatar_frame_application', $cond, array('app_id' => -1), $page, $pagesize, 'app_id');
    }

    public static function applicationCount($cond = array()) {
        return db_count('xyi_avatar_frame_application', $cond);
    }

    public static function applicationCreate($uid, $frame_id, $reason = '') {
        $uid = intval($uid);
        $frame_id = intval($frame_id);
        $frame = self::frameGet($frame_id);
        if (empty($frame) || empty($frame['enable'])) {
            return array('code' => -1, 'message' => '头像框不存在');
        }
        if (!self::hasMethod($frame, 'apply')) {
            return array('code' => -1, 'message' => '此头像框不支持申请');
        }
        $settings = self::getSettings();
        // 每日申请次数限制
        $today = strtotime(date('Y-m-d'));
        $quota = db_find_one('xyi_avatar_frame_apply_quota', array('uid' => $uid, 'apply_date' => $today));
        $usedToday = $quota ? intval($quota['cnt']) : 0;
        if ($settings['apply_daily_limit'] > 0 && $usedToday >= $settings['apply_daily_limit']) {
            return array('code' => -1, 'message' => '今日申请次数已达上限');
        }
        // 已拥有检查
        if (self::userOwnsFrame($uid, $frame_id)) {
            return array('code' => -1, 'message' => '您已拥有此头像框');
        }
        // 是否有待审核的申请
        $pending = db_find_one('xyi_avatar_frame_application', array(
            'uid' => $uid, 'frame_id' => $frame_id, 'status' => 0
        ));
        if ($pending) {
            return array('code' => -1, 'message' => '您已提交过此头像框的申请，请等待审核');
        }
        $time = time();
        $app_id = db_insert('xyi_avatar_frame_application', array(
            'uid' => $uid,
            'frame_id' => $frame_id,
            'reason' => $reason,
            'status' => 0,
            'create_date' => $time
        ));
        // 累加今日申请次数
        if ($quota) {
            db_update('xyi_avatar_frame_apply_quota', array('id' => $quota['id']), array('cnt+' => 1));
        } else {
            db_insert('xyi_avatar_frame_apply_quota', array(
                'uid' => $uid, 'apply_date' => $today, 'cnt' => 1
            ));
        }
        return array('code' => 0, 'app_id' => $app_id);
    }

    /**
     * 审核申请
     * @param int $app_id
     * @param bool $pass
     * @param string $admin_reason
     * @param int $admin_uid
     */
    public static function applicationReview($app_id, $pass, $admin_reason, $admin_uid) {
        $app_id = intval($app_id);
        $app = db_find_one('xyi_avatar_frame_application', array('app_id' => $app_id));
        if (!$app || $app['status'] != 0) {
            return array('code' => -1, 'message' => '申请不存在或已处理');
        }
        $time = time();
        $newStatus = $pass ? 1 : 2;
        db_update('xyi_avatar_frame_application', array('app_id' => $app_id), array(
            'status' => $newStatus,
            'admin_reason' => $admin_reason,
            'admin_uid' => intval($admin_uid),
            'review_date' => $time
        ));
        $frame = self::frameGet($app['frame_id']);
        $frameName = $frame ? $frame['name'] : '';
        $grantExpire = 0;
        if ($pass) {
            $validDays = $frame ? intval($frame['valid_days']) : 0;
            $grantRes = self::grantFrame($app['uid'], $app['frame_id'], 'apply', '申请审核通过', $validDays);
            if ($grantRes['code'] == 0) {
                $grantExpire = $grantRes['expire_at'];
            }
            // 通知：审核通过
            XyiAvatarFrameNotifyService::notifyApplyPass($app['uid'], $frameName, $app['frame_id']);
        } else {
            // 通知：申请被拒
            XyiAvatarFrameNotifyService::notifyApplyReject($app['uid'], $frameName, $app['frame_id'], $admin_reason);
        }
        return array('code' => 0, 'grant_expire' => $grantExpire);
    }

    /* ============ 订单 ============ */

    public static function orderList($cond = array(), $page = 1, $pagesize = 20) {
        return db_find('xyi_avatar_frame_order', $cond, array('order_id' => -1), $page, $pagesize, 'order_id');
    }

    public static function orderCount($cond = array()) {
        return db_count('xyi_avatar_frame_order', $cond);
    }

    /* ============ 等级自动获取 ============ */

    /**
     * 检查用户等级是否满足任何头像框的自动获取条件
     */
    public static function checkLevelGrant($uid) {
        $uid = intval($uid);
        if ($uid <= 0) return;
        $user = user_read($uid);
        if (empty($user)) return;
        $userLevel = isset($user['level']) ? intval($user['level']) : 0;
        // 获取所有启用且支持 level 方式的头像框
        $frames = db_find('xyi_avatar_frame_frame', array('enable' => 1));
        $time = time();
        foreach ($frames as $frame) {
            if (!self::hasMethod($frame, 'level')) continue;
            if (intval($frame['level_required']) <= 0) continue;
            if ($userLevel < intval($frame['level_required'])) continue;
            // 未拥有则发放
            if (!self::userOwnsFrame($uid, $frame['frame_id'])) {
                $validDays = intval($frame['valid_days']);
                $res = self::grantFrame($uid, $frame['frame_id'], 'level', '等级达到 '.$userLevel.' 自动发放', $validDays);
                if ($res['code'] == 0) {
                    XyiAvatarFrameNotifyService::notifyGrant($uid, $frame['name'], $frame['frame_id'], $res['expire_at']);
                }
            }
        }
    }

    /* ============ 到期处理 ============ */

    /**
     * 每日执行：回收到期头像框
     */
    public static function processExpired() {
        $time = time();
        $expired = db_find('xyi_avatar_frame_user', array(
            'expire_at' => array('>' => 0, '<' => $time)
        ), array(), 1, 500);
        foreach ($expired as $row) {
            // 发送到期回收通知
            $frame = self::frameGet($row['frame_id']);
            if ($frame) {
                XyiAvatarFrameNotifyService::notifyReclaim($row['uid'], $frame['name'], $row['frame_id'], '头像框已到期');
            }
            db_delete('xyi_avatar_frame_user', array('id' => $row['id']));
        }
        CacheHelper::pluginDeletePrefix('xyi_avatar_frame');
    }

    /**
     * 每日执行：发送到期提醒
     */
    public static function processExpireRemind() {
        $settings = self::getSettings();
        $remindDays = intval($settings['expire_remind_days']);
        if ($remindDays <= 0) return;
        $time = time();
        $threshold = $time + $remindDays * 86400;
        // 即将到期（expire_at 在 threshold 之前但还未过期）
        $soon = db_find('xyi_avatar_frame_user', array(
            'expire_at' => array('>' => $time, '<' => $threshold)
        ), array(), 1, 500);
        foreach ($soon as $row) {
            $frame = self::frameGet($row['frame_id']);
            if (!$frame) continue;
            $days = max(1, intval(ceil(($row['expire_at'] - $time) / 86400)));
            XyiAvatarFrameNotifyService::notifyExpireRemind($row['uid'], $frame['name'], $row['frame_id'], $days);
        }
    }

    /* ============ 统计 ============ */

    public static function stats() {
        global $db;
        // 保留 db_sql_find
        $orderCreditsRow = db_sql_find("SELECT SUM(credits) AS s FROM {$db->tablepre}xyi_avatar_frame_order WHERE status=1");
        $orderCredits = isset($orderCreditsRow[0]['s']) ? intval($orderCreditsRow[0]['s']) : 0;
        return array(
            'frame_total' => db_count('xyi_avatar_frame_frame'),
            'frame_enabled' => db_count('xyi_avatar_frame_frame', array('enable' => 1)),
            'user_hold' => db_count('xyi_avatar_frame_user'),
            'worn_count' => db_count('xyi_avatar_frame_user', array('is_worn' => 1)),
            'apply_pending' => db_count('xyi_avatar_frame_application', array('status' => 0)),
            'apply_total' => db_count('xyi_avatar_frame_application'),
            'order_total' => db_count('xyi_avatar_frame_order', array('status' => 1)),
            'order_credits' => $orderCredits,
        );
    }

    /**
     * 佩戴率排行（按头像框维度）
     */
    public static function wearRank($top = 10) {
        global $db;
        $sql = "SELECT f.frame_id, f.name, COUNT(u.id) AS worn_cnt
                FROM {$db->tablepre}xyi_avatar_frame_frame f
                LEFT JOIN {$db->tablepre}xyi_avatar_frame_user u ON u.frame_id=f.frame_id AND u.is_worn=1
                GROUP BY f.frame_id
                ORDER BY worn_cnt DESC
                LIMIT ".intval($top);
        // 保留 db_sql_find
        return db_sql_find($sql);
    }
}
