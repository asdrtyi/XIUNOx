<?php
!defined('DEBUG') AND exit('Access Denied');

/*
 * xyi_medal 勋章中心 - 购买订单 Service
 * 用户积分购买勋章 + 退款（退勋章 + 退积分）
 */

class MedalOrderService {

    protected static $table = 'xyi_medal_order';
    protected static $plugin = 'xyi_medal';

    /**
     * 守卫加载 CreditsService
     */
    protected static function ensure_credits_service() {
        if (!class_exists('CreditsService')) {
            $candidate = APP_PATH . 'lib/CreditsService.php';
            if (is_file($candidate)) {
                include_once $candidate;
            }
        }
    }

    protected static function credits_deduct($uid, $amount, $type, $remark) {
        self::ensure_credits_service();
        if (!class_exists('CreditsService') || !method_exists('CreditsService', 'update')) {
            return false;
        }
        CreditsService::update($uid, -$amount, $type, $remark);
        return true;
    }

    protected static function credits_add($uid, $amount, $type, $remark) {
        self::ensure_credits_service();
        if (!class_exists('CreditsService') || !method_exists('CreditsService', 'update')) {
            return false;
        }
        CreditsService::update($uid, $amount, $type, $remark);
        return true;
    }

    /**
     * 购买勋章
     * @param int $uid
     * @param int $medal_id
     * @return array
     */
    public static function purchase($uid, $medal_id) {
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
        if (empty($medal['enable'])) {
            return array('code' => 1, 'msg' => '勋章未启用');
        }
        $channels_arr = isset($medal['channels_arr']) ? $medal['channels_arr'] : MedalService::parse_channels($medal);
        if (!in_array('purchase', $channels_arr, true)) {
            return array('code' => 1, 'msg' => '该勋章不支持购买');
        }

        // 在售时间校验
        $sell_start = isset($medal['sell_start']) ? intval($medal['sell_start']) : 0;
        $sell_end = isset($medal['sell_end']) ? intval($medal['sell_end']) : 0;
        if ($sell_start > 0 || $sell_end > 0) {
            $now = $time;
            if ($sell_start > 0 && $now < $sell_start) {
                return array('code' => 1, 'msg' => '勋章尚未开售');
            }
            if ($sell_end > 0 && $now > $sell_end) {
                return array('code' => 1, 'msg' => '勋章已结束售卖');
            }
        }

        // 库存
        $stock = isset($medal['stock']) ? intval($medal['stock']) : 0;
        if ($stock <= 0) {
            return array('code' => 1, 'msg' => '勋章库存不足');
        }

        // 限购次数
        $limit_times = isset($medal['limit_times']) ? intval($medal['limit_times']) : 1;
        if ($limit_times > 0) {
            $bought = db_count(self::$table, array('uid' => $uid, 'medal_id' => $medal_id, 'status' => 0));
            if ($bought >= $limit_times) {
                return array('code' => 1, 'msg' => '已达到限购次数');
            }
        }

        // 已持有则拒绝重复购买
        if (MedalUserService::check_held($uid, $medal_id)) {
            return array('code' => 1, 'msg' => '已持有该勋章，无需购买');
        }

        $credits_cost = isset($medal['credits_cost']) ? intval($medal['credits_cost']) : 0;
        if ($credits_cost < 0) {
            $credits_cost = 0;
        }

        db_exec('START TRANSACTION');
        try {
            // 扣积分
            if ($credits_cost > 0) {
                $ok = self::credits_deduct($uid, $credits_cost, 'medal_purchase', '购买勋章：' . (isset($medal['name']) ? $medal['name'] : ''));
                if (!$ok) {
                    db_exec('ROLLBACK');
                    return array('code' => 1, 'msg' => '积分服务不可用，无法扣费');
                }
            }

            // 插入订单（status=0 表示已支付）
            $order_id = db_insert(self::$table, array(
                'uid' => $uid,
                'medal_id' => $medal_id,
                'credits_cost' => $credits_cost,
                'status' => 0,
                'create_time' => $time,
            ));

            // 库存 -1（用增量语法）
            db_update('xyi_medal', array('id' => $medal_id), array('stock-' => 1));

            // 授予勋章
            $grant_ret = MedalUserService::grant($uid, $medal_id, 'purchase', array(
                'operator_uid' => 0,
                'reason' => '积分购买',
                'order_id' => $order_id,
            ));
            if (intval($grant_ret['code']) !== 0) {
                db_exec('ROLLBACK');
                return array('code' => 1, 'msg' => isset($grant_ret['msg']) ? $grant_ret['msg'] : '授予勋章失败');
            }

            db_exec('COMMIT');
            CacheHelper::pluginDeletePrefix(self::$plugin);
            return array('code' => 0, 'order_id' => $order_id);
        } catch (Exception $e) {
            db_exec('ROLLBACK');
            return array('code' => 1, 'msg' => '购买失败：' . $e->getMessage());
        } catch (Throwable $e) {
            db_exec('ROLLBACK');
            return array('code' => 1, 'msg' => '购买异常：' . $e->getMessage());
        }
    }

    /**
     * 退款（退勋章 + 退积分 + 订单状态置为已退款）
     * @param int $order_id
     * @param string $reason
     * @return array
     */
    public static function refund($order_id, $reason = '') {
        $order_id = intval($order_id);
        if ($order_id <= 0) {
            return array('code' => 1, 'msg' => '参数无效');
        }
        $order = db_find_one(self::$table, array('id' => $order_id));
        if (!$order) {
            return array('code' => 1, 'msg' => '订单不存在');
        }
        if (intval($order['status']) !== 0) {
            return array('code' => 1, 'msg' => '订单已退款或状态异常');
        }

        $uid = intval($order['uid']);
        $credits_cost = isset($order['credits_cost']) ? intval($order['credits_cost']) : 0;

        db_exec('START TRANSACTION');
        try {
            // 订单状态置为已退款
            db_update(self::$table, array('id' => $order_id), array('status' => 1));

            // 退积分
            if ($credits_cost > 0) {
                $ok = self::credits_add($uid, $credits_cost, 'medal_purchase_refund', '勋章退款：' . $reason);
                if (!$ok) {
                    db_exec('ROLLBACK');
                    return array('code' => 1, 'msg' => '积分服务不可用，无法退款');
                }
            }

            // 找到该订单关联的用户勋章记录并回收
            $user_medal = db_find_one('xyi_medal_user', array('order_id' => $order_id, 'status' => 1));
            if ($user_medal) {
                // 内部直接更新状态，避免再走 notify 重复触发
                db_update('xyi_medal_user', array('id' => $user_medal['id']), array(
                    'status' => 3,
                    'worn' => 0,
                    'worn_sort' => 0,
                ));
            }

            // 库存 +1
            db_update('xyi_medal', array('id' => intval($order['medal_id'])), array('stock+' => 1));

            db_exec('COMMIT');
            CacheHelper::pluginDeletePrefix(self::$plugin);
            return array('code' => 0);
        } catch (Exception $e) {
            db_exec('ROLLBACK');
            return array('code' => 1, 'msg' => '退款失败：' . $e->getMessage());
        } catch (Throwable $e) {
            db_exec('ROLLBACK');
            return array('code' => 1, 'msg' => '退款异常：' . $e->getMessage());
        }
    }

    /**
     * 后台分页列表
     * @param int $page
     * @param int $pagesize
     * @param array $cond
     * @return array
     */
    public static function get_list($page = 1, $pagesize = 20, $cond = array()) {
        $page = max(1, intval($page));
        $pagesize = max(1, intval($pagesize));
        $total = db_count(self::$table, $cond);
        $list = db_find(self::$table, $cond, array('id' => -1), $page, $pagesize, 'id');
        return array('list' => $list, 'total' => $total);
    }

    /**
     * 用户订单列表
     * @param int $uid
     * @param int $page
     * @param int $pagesize
     * @return array
     */
    public static function get_user_orders($uid, $page = 1, $pagesize = 20) {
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
