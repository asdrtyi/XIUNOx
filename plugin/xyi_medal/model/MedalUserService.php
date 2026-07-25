<?php
!defined('DEBUG') AND exit('Access Denied');

/*
 * xyi_medal 勋章中心 - 用户-勋章关系 Service
 * 负责授予/回收/佩戴管理，以及 JOIN 查询用户已获勋章
 */

class MedalUserService {

    protected static $table = 'xyi_medal_user';
    protected static $plugin = 'xyi_medal';

    /**
     * 清空指定用户的所有勋章缓存
     * @param int $uid
     */
    protected static function clear_user_cache($uid) {
        $uid = intval($uid);
        CacheHelper::delete('user_medals_' . $uid . '_1', self::$plugin);
        CacheHelper::delete('user_medals_' . $uid . '_2', self::$plugin);
        CacheHelper::delete('user_medals_' . $uid . '_3', self::$plugin);
        CacheHelper::delete('worn_' . $uid, self::$plugin);
        // 批量缓存键不固定，整插件清空更稳妥
        CacheHelper::pluginDeletePrefix(self::$plugin);
    }

    /**
     * 授予勋章
     * @param int $uid
     * @param int $medal_id
     * @param string $source manual/purchase/apply/level
     * @param array $options operator_uid, reason, order_id, apply_id, granted_at
     * @return array ['code'=>0, 'id'=>$id] 或 ['code'=>1, 'msg'=>...]
     */
    public static function grant($uid, $medal_id, $source, $options = array()) {
        global $time;
        $uid = intval($uid);
        $medal_id = intval($medal_id);
        if ($uid <= 0 || $medal_id <= 0) {
            return array('code' => 1, 'msg' => '参数无效');
        }
        $medal = MedalService::get($medal_id);
        if (!$medal) {
            return array('code' => 1, 'msg' => '勋章不存在');
        }

        // 已持有该有效勋章 → 不重复发放
        if (self::check_held($uid, $medal_id)) {
            return array('code' => 1, 'msg' => '已持有该勋章');
        }

        $operator_uid = isset($options['operator_uid']) ? intval($options['operator_uid']) : 0;
        $reason = isset($options['reason']) ? (string)$options['reason'] : '';
        $order_id = isset($options['order_id']) ? intval($options['order_id']) : 0;
        $apply_id = isset($options['apply_id']) ? intval($options['apply_id']) : 0;
        $granted_at = isset($options['granted_at']) ? intval($options['granted_at']) : $time;

        // 计算过期时间
        $expire_at = 0;
        if (intval($medal['valid_type']) !== 0) {
            $valid_days = intval($medal['valid_days']);
            if ($valid_days > 0) {
                $expire_at = $granted_at + $valid_days * 86400;
            }
        }

        $insert = array(
            'uid' => $uid,
            'medal_id' => $medal_id,
            'source' => $source,
            'operator_uid' => $operator_uid,
            'reason' => $reason,
            'order_id' => $order_id,
            'apply_id' => $apply_id,
            'granted_at' => $granted_at,
            'expire_at' => $expire_at,
            'status' => 1,
            'worn' => 0,
            'worn_sort' => 0,
        );
        $id = db_insert(self::$table, $insert);

        self::clear_user_cache($uid);

        // 触发通知（失败不影响业务）
        try {
            if (class_exists('MedalNotifyService')) {
                MedalNotifyService::send('on_grant', $uid, $medal_id, array(
                    'reason' => $reason,
                    'operator' => $operator_uid,
                ));
            }
        } catch (Exception $e) {
            error_log('[xyi_medal] grant notify failed: ' . $e->getMessage());
        }

        return array('code' => 0, 'id' => $id);
    }

    /**
     * 回收单条用户勋章
     * @param int $id xyi_medal_user.id
     * @param string $reason
     * @return bool
     */
    public static function revoke($id, $reason = '') {
        global $time;
        $id = intval($id);
        if ($id <= 0) {
            return false;
        }
        $row = db_find_one(self::$table, array('id' => $id));
        if (!$row) {
            return false;
        }
        if (intval($row['status']) === 3) {
            return true; // 已回收，幂等
        }
        db_update(self::$table, array('id' => $id), array(
            'status' => 3,
            'worn' => 0,
            'worn_sort' => 0,
        ));
        self::clear_user_cache($row['uid']);

        try {
            if (class_exists('MedalNotifyService')) {
                MedalNotifyService::send('on_revoke', $row['uid'], $row['medal_id'], array(
                    'reason' => $reason,
                ));
            }
        } catch (Exception $e) {
            error_log('[xyi_medal] revoke notify failed: ' . $e->getMessage());
        }
        return true;
    }

    /**
     * 按勋章回收所有用户记录
     * @param int $medal_id
     * @param string $reason
     * @return int 回收数量
     */
    public static function revoke_by_medal($medal_id, $reason = '') {
        $medal_id = intval($medal_id);
        if ($medal_id <= 0) {
            return 0;
        }
        $rows = db_find(self::$table, array('medal_id' => $medal_id, 'status' => 1), array(), 1, 100000, 'id');
        if (!$rows) {
            return 0;
        }
        $count = 0;
        foreach ($rows as $r) {
            if (self::revoke($r['id'], $reason)) {
                $count++;
            }
        }
        return $count;
    }

    /**
     * 按用户回收所有勋章
     * @param int $uid
     * @param string $reason
     * @return int
     */
    public static function revoke_by_user($uid, $reason = '') {
        $uid = intval($uid);
        if ($uid <= 0) {
            return 0;
        }
        $rows = db_find(self::$table, array('uid' => $uid, 'status' => 1), array(), 1, 100000, 'id');
        if (!$rows) {
            return 0;
        }
        $count = 0;
        foreach ($rows as $r) {
            if (self::revoke($r['id'], $reason)) {
                $count++;
            }
        }
        return $count;
    }

    /**
     * 获取用户的勋章列表（JOIN 勋章表）
     * @param int $uid
     * @param int $status 1=active 2=expired 3=revoked
     * @return array
     */
    public static function get_user_medals($uid, $status = 1) {
        $uid = intval($uid);
        $status = intval($status);
        if ($uid <= 0) {
            return array();
        }
        $cache_key = 'user_medals_' . $uid . '_' . $status;
        return CacheHelper::remember($cache_key, 600, function () use ($uid, $status) {
            // 保留 db_sql_find
            $sql = 'SELECT um.*, m.name AS medal_name, m.icon, m.icon_type, m.brief AS medal_brief, '
                . 'm.cid, m.valid_type, m.valid_days, m.rank AS medal_rank '
                . 'FROM ' . 'xyi_medal_user' . ' um '
                . 'LEFT JOIN ' . 'xyi_medal' . ' m ON um.medal_id = m.id '
                . 'WHERE um.uid = ' . $uid . ' AND um.status = ' . $status . ' '
                . 'ORDER BY um.granted_at DESC, um.id DESC';
            return db_sql_find($sql, 'id');
        }, self::$plugin);
    }

    /**
     * 获取用户已佩戴勋章（含勋章信息）
     * @param int $uid
     * @return array
     */
    public static function get_worn_medals($uid) {
        $uid = intval($uid);
        if ($uid <= 0) {
            return array();
        }
        return CacheHelper::remember('worn_' . $uid, 600, function () use ($uid) {
            // 保留 db_sql_find
            $sql = 'SELECT um.*, m.name AS medal_name, m.icon, m.icon_type, m.brief AS medal_brief, '
                . 'm.cid, m.rank AS medal_rank '
                . 'FROM ' . 'xyi_medal_user' . ' um '
                . 'LEFT JOIN ' . 'xyi_medal' . ' m ON um.medal_id = m.id '
                . 'WHERE um.uid = ' . $uid . ' AND um.worn = 1 AND um.status = 1 '
                . 'ORDER BY um.worn_sort ASC, um.id ASC';
            return db_sql_find($sql);
        }, self::$plugin);
    }

    /**
     * 批量获取多用户的已佩戴勋章
     * @param array|string $uids
     * @return array [uid => [medal, ...]]
     */
    public static function get_worn_medals_batch($uids) {
        if (is_array($uids)) {
            $uid_list = array_map('intval', $uids);
        } else {
            $uid_list = array_map('intval', explode(',', (string)$uids));
        }
        $uid_list = array_filter($uid_list, function ($v) { return $v > 0; });
        $uid_list = array_unique($uid_list);
        if (empty($uid_list)) {
            return array();
        }
        sort($uid_list, SORT_NUMERIC);
        $uid_string = implode(',', $uid_list);

        $cache_key = 'worn_batch_' . $uid_string;
        $cached = CacheHelper::get($cache_key, self::$plugin);
        if ($cached !== null) {
            return $cached;
        }

        // 单查询 + IN 子句
        // 保留 db_sql_find
        $sql = 'SELECT um.uid, um.medal_id, um.worn_sort, m.name AS medal_name, m.icon, m.icon_type, '
            . 'm.brief AS medal_brief, m.cid, m.rank AS medal_rank '
            . 'FROM ' . 'xyi_medal_user' . ' um '
            . 'LEFT JOIN ' . 'xyi_medal' . ' m ON um.medal_id = m.id '
            . 'WHERE um.uid IN (' . $uid_string . ') AND um.worn = 1 AND um.status = 1 '
            . 'ORDER BY um.uid ASC, um.worn_sort ASC, um.id ASC';
        $rows = db_sql_find($sql);

        $result = array();
        foreach ($uid_list as $u) {
            $result[$u] = array();
        }
        if ($rows) {
            foreach ($rows as $r) {
                $u = intval($r['uid']);
                if (!isset($result[$u])) {
                    $result[$u] = array();
                }
                $result[$u][] = $r;
            }
        }
        CacheHelper::set($cache_key, $result, 600, self::$plugin);
        return $result;
    }

    /**
     * 设置用户佩戴的勋章及顺序
     * @param int $uid
     * @param array $worn_list xyi_medal_user.id 数组（按显示顺序）
     * @return array
     */
    public static function set_worn($uid, $worn_list) {
        $uid = intval($uid);
        if ($uid <= 0) {
            return array('code' => 1, 'msg' => '参数无效');
        }
        if (!is_array($worn_list)) {
            $worn_list = array();
        }
        $worn_list = array_values($worn_list);
        $ids = array();
        foreach ($worn_list as $v) {
            $v = intval($v);
            if ($v > 0) {
                $ids[] = $v;
            }
        }
        $ids = array_unique($ids);

        $settings = setting_get('xyi_medal');
        $max_worn = isset($settings['max_worn']) ? intval($settings['max_worn']) : 5;
        if ($max_worn > 0 && count($ids) > $max_worn) {
            return array('code' => 1, 'msg' => '最多只能佩戴 ' . $max_worn . ' 枚勋章');
        }

        // 全部重置为未佩戴
        db_update(self::$table, array('uid' => $uid), array('worn' => 0, 'worn_sort' => 0));

        // 按顺序设置已佩戴
        $sort = 0;
        foreach ($ids as $mid) {
            // 仅可佩戴本人 active 状态的记录
            db_update(self::$table, array('id' => $mid, 'uid' => $uid, 'status' => 1), array(
                'worn' => 1,
                'worn_sort' => $sort,
            ));
            $sort++;
        }

        self::clear_user_cache($uid);
        return array('code' => 0);
    }

    /**
     * 是否已持有指定勋章（active）
     * @param int $uid
     * @param int $medal_id
     * @return bool
     */
    public static function check_held($uid, $medal_id) {
        $uid = intval($uid);
        $medal_id = intval($medal_id);
        if ($uid <= 0 || $medal_id <= 0) {
            return false;
        }
        return db_count(self::$table, array('uid' => $uid, 'medal_id' => $medal_id, 'status' => 1)) > 0;
    }

    /**
     * 格式化过期时间
     * @param array $record
     * @return string
     */
    public static function format_expire($record) {
        if (!is_array($record)) {
            return '永久';
        }
        $expire_at = isset($record['expire_at']) ? intval($record['expire_at']) : 0;
        if ($expire_at <= 0) {
            return '永久';
        }
        return date('Y-m-d', $expire_at);
    }
}
