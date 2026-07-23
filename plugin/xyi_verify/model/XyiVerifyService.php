<?php
!defined('DEBUG') AND exit('Access Denied');

class XyiVerifyService {

    // 缓存键清单：[ttl, 描述]，由 registerKeysIfNeeded 注册到 CacheHelper
    private static $cacheKeys = array(
        'type_list'    => array(3600, '认证类型列表'),
        'type_enabled' => array(3600, '启用认证类型'),
        'user_status'  => array(3600, '用户认证状态'),
    );

    // 帖子列表静态缓存（同一请求内避免 N+1）
    private static $verifyCache = array();

    // 防止重复注册缓存键
    private static $keysRegistered = false;

    private static function registerKeysIfNeeded() {
        if (self::$keysRegistered) {
            return;
        }
        if (class_exists('CacheHelper', false)) {
            CacheHelper::registerKeys('xyi_verify', self::$cacheKeys);
        }
        self::$keysRegistered = true;
    }

    // ===== 配置 =====

    public static function getSettings() {
        self::registerKeysIfNeeded();
        $defaults = array(
            'open'         => 1,
            'credits_min'  => 0,
            'gids'         => array(),
            'icon_source'  => 'tabler',
            'templates'    => array(
                'approve' => '尊敬的 {username}，您的 {type} 认证申请已通过审核。',
                'reject'  => '尊敬的 {username}，您的 {type} 认证申请未通过审核。理由：{reason}',
                'revoke'  => '尊敬的 {username}，您的 {type} 认证已被撤销。理由：{reason}',
            ),
        );
        $saved = setting_get('xyi_verify');
        if (!is_array($saved)) {
            $saved = array();
        }
        $merged = $defaults;
        foreach ($saved as $k => $v) {
            $merged[$k] = $v;
        }
        // 保证 templates 三键齐全，避免老配置缺失某键
        if (!isset($merged['templates']) || !is_array($merged['templates'])) {
            $merged['templates'] = $defaults['templates'];
        } else {
            foreach ($defaults['templates'] as $tk => $tv) {
                if (!isset($merged['templates'][$tk])) {
                    $merged['templates'][$tk] = $tv;
                }
            }
        }
        return $merged;
    }

    public static function saveSettings($arr) {
        self::registerKeysIfNeeded();
        if (!is_array($arr)) {
            $arr = array();
        }
        setting_set('xyi_verify', $arr);
    }

    // ===== 认证类型 =====

    public static function getTypeList() {
        self::registerKeysIfNeeded();
        return CacheHelper::remember('type_list', 3600, function() {
            $rows = db_find('xyi_verify_type', array(), array('id' => 1), 1, 1000, 'id');
            if (!is_array($rows)) {
                $rows = array();
            }
            return $rows;
        }, 'xyi_verify');
    }

    public static function getTypeEnabled() {
        self::registerKeysIfNeeded();
        return CacheHelper::remember('type_enabled', 3600, function() {
            $all = self::getTypeList();
            $enabled = array();
            if (is_array($all)) {
                foreach ($all as $row) {
                    if (!empty($row['enable'])) {
                        $enabled[$row['id']] = $row;
                    }
                }
            }
            return $enabled;
        }, 'xyi_verify');
    }

    public static function getType($id) {
        self::registerKeysIfNeeded();
        $id = intval($id);
        if ($id <= 0) {
            return array();
        }
        return db_find_one('xyi_verify_type', array('id' => $id));
    }

    public static function addType($arr) {
        self::registerKeysIfNeeded();
        if (!is_array($arr) || empty($arr)) {
            return false;
        }
        $newId = db_insert('xyi_verify_type', $arr);
        if (empty($newId)) {
            return false;
        }
        self::invalidateTypeCache();
        return $newId;
    }

    public static function updateType($id, $arr) {
        self::registerKeysIfNeeded();
        $id = intval($id);
        if ($id <= 0 || !is_array($arr) || empty($arr)) {
            return false;
        }
        $r = db_update('xyi_verify_type', array('id' => $id), $arr);
        self::invalidateTypeCache();
        return $r;
    }

    public static function deleteType($id) {
        self::registerKeysIfNeeded();
        $id = intval($id);
        if ($id <= 0) {
            return array('code' => 1, 'message' => '参数错误');
        }
        // 删除前检查是否有有效认证用户
        $count = db_count('xyi_verify_user', array('type_id' => $id, 'status' => 1));
        if ($count > 0) {
            return array('code' => 1, 'message' => '该类型已有认证用户，无法删除');
        }
        $r = db_delete('xyi_verify_type', array('id' => $id));
        self::invalidateTypeCache();
        return array('code' => 0);
    }

    // ===== 申请 =====

    public static function checkApplyPermission($uid) {
        self::registerKeysIfNeeded();
        $uid = intval($uid);
        if ($uid <= 0) {
            return array('allowed' => false, 'message' => '参数错误');
        }
        $settings = self::getSettings();

        if (empty($settings['open'])) {
            return array('allowed' => false, 'message' => '认证申请暂未开放');
        }

        // 取用户信息（user_read_cache 自动生成 display_name，禁止 db_find('user')）
        $user = user_read_cache($uid);
        if (empty($user)) {
            return array('allowed' => false, 'message' => '用户信息获取失败');
        }

        // 用户组白名单（空数组 = 不限制）
        if (!empty($settings['gids']) && is_array($settings['gids'])) {
            $gid = isset($user['gid']) ? intval($user['gid']) : 0;
            if (!in_array($gid, $settings['gids'], true)) {
                return array('allowed' => false, 'message' => '当前用户组不在允许申请范围');
            }
        }

        // 积分门槛（0 = 不限制）
        // 本插件申请不扣分，仅校验门槛，所以不 include CreditsService，直接读 user credits 字段
        $creditsMin = intval($settings['credits_min']);
        if ($creditsMin > 0) {
            $credits = isset($user['credits']) ? intval($user['credits']) : 0;
            if ($credits < $creditsMin) {
                return array('allowed' => false, 'message' => '积分不足，需达到 ' . $creditsMin . ' 积分');
            }
        }

        return array('allowed' => true, 'message' => '');
    }

    public static function getUserStatus($uid) {
        self::registerKeysIfNeeded();
        $uid = intval($uid);
        if ($uid <= 0) {
            return array(
                'status'     => 'none',
                'reason'      => '',
                'type_name'   => '',
                'apply'       => array(),
                'type'        => array(),
            );
        }

        // 最新一条申请记录
        $apply = db_find_one('xyi_verify_apply', array('uid' => $uid), array('apply_time' => -1));
        // 有效认证记录
        $userVerify = db_find_one('xyi_verify_user', array('uid' => $uid, 'status' => 1));

        $status    = 'none';
        $reason     = '';
        $type_name  = '';
        $type       = array();

        if (!empty($userVerify)) {
            $status = 'approved';
            $type = self::getType(intval($userVerify['type_id']));
            if (!empty($type['name'])) {
                $type_name = $type['name'];
            }
        } elseif (!empty($apply)) {
            switch (intval($apply['status'])) {
                case 0:
                    $status = 'pending';
                    break;
                case 1:
                    $status = 'approved';
                    break;
                case 2:
                    $status = 'rejected';
                    $reason = isset($apply['reason']) ? $apply['reason'] : '';
                    break;
            }
            $type = self::getType(intval($apply['type_id']));
            if (!empty($type['name'])) {
                $type_name = $type['name'];
            }
        }

        return array(
            'status'     => $status,
            'reason'      => $reason,
            'type_name'   => $type_name,
            'apply'       => $apply ? $apply : array(),
            'type'        => $type,
        );
    }

    public static function getUserVerifyCached($uid) {
        self::registerKeysIfNeeded();
        $uid = intval($uid);
        if ($uid <= 0) {
            return null;
        }
        // 帖子列表静态缓存，同一请求内多次查询同一 uid 不查库
        if (array_key_exists($uid, self::$verifyCache)) {
            return self::$verifyCache[$uid];
        }
        $userVerify = db_find_one('xyi_verify_user', array('uid' => $uid, 'status' => 1));
        if (empty($userVerify)) {
            self::$verifyCache[$uid] = null;
            return null;
        }
        $type = self::getType(intval($userVerify['type_id']));
        $result = array(
            'uid'      => $uid,
            'type_id'  => intval($userVerify['type_id']),
            'type'     => $type,
        );
        self::$verifyCache[$uid] = $result;
        return $result;
    }

    public static function createApply($uid, $typeId, $data) {
        self::registerKeysIfNeeded();
        $uid    = intval($uid);
        $typeId = intval($typeId);
        if ($uid <= 0 || $typeId <= 0) {
            return array('code' => 1, 'message' => '参数错误');
        }
        if (!is_array($data)) {
            $data = array();
        }

        $type = self::getType($typeId);
        if (empty($type)) {
            return array('code' => 1, 'message' => '认证类型不存在');
        }
        if (empty($type['enable'])) {
            return array('code' => 1, 'message' => '该认证类型已关闭');
        }

        // 防重复：已有 status=0 待审核申请
        $pending = db_find_one('xyi_verify_apply', array('uid' => $uid, 'status' => 0));
        if (!empty($pending)) {
            return array('code' => 1, 'message' => '您已有待审核的认证申请');
        }
        // 防重复：已有有效认证记录
        $active = db_find_one('xyi_verify_user', array('uid' => $uid, 'status' => 1));
        if (!empty($active)) {
            return array('code' => 1, 'message' => '您已通过认证，无法重复申请');
        }

        $now = time();
        $applyData = array(
            'uid'         => $uid,
            'type_id'     => $typeId,
            'real_name'   => isset($data['real_name']) ? $data['real_name'] : '',
            'contact'     => isset($data['contact']) ? $data['contact'] : '',
            'materials'   => isset($data['materials']) ? $data['materials'] : '',
            'status'      => 0,
            'reason'      => '',
            'apply_time'  => $now,
            'audit_time'  => 0,
            'auditor_uid' => 0,
        );
        $newId = db_insert('xyi_verify_apply', $applyData);
        if (empty($newId)) {
            return array('code' => 1, 'message' => '申请提交失败');
        }
        return array('code' => 0, 'message' => '申请已提交');
    }

    public static function getApplyList($cond, $page, $pagesize) {
        self::registerKeysIfNeeded();
        $page     = max(1, intval($page));
        $pagesize = max(1, intval($pagesize));
        if (!is_array($cond)) {
            $cond = array();
        }

        // 基础等值条件
        $where = array();
        if (isset($cond['type_id']) && $cond['type_id'] !== '' && $cond['type_id'] !== null) {
            $where['type_id'] = intval($cond['type_id']);
        }
        if (isset($cond['status']) && $cond['status'] !== '' && $cond['status'] !== null) {
            $where['status'] = intval($cond['status']);
        }

        // 关键词需对 real_name / contact 做 OR LIKE，db_find 不支持跨字段 OR，保留 db_sql_find
        if (!empty($cond['keyword'])) {
            global $db;
            $kwEsc  = addslashes($cond['keyword']);
            $kwLike = "'%" . $kwEsc . "%'";

            $sqlWhere = " WHERE 1=1";
            foreach ($where as $k => $v) {
                $sqlWhere .= " AND " . $k . "=" . intval($v);
            }
            $sqlWhere .= " AND (real_name LIKE " . $kwLike . " OR contact LIKE " . $kwLike . ")";

            // 计数同样需要跨字段 OR，保留 db_sql_find_one
            $countSql = "SELECT COUNT(*) AS cnt FROM " . $db->tablepre . "xyi_verify_apply" . $sqlWhere;
            $cntRow   = db_sql_find_one($countSql);
            $total    = $cntRow ? intval($cntRow['cnt']) : 0;

            $offset  = ($page - 1) * $pagesize;
            $listSql = "SELECT * FROM " . $db->tablepre . "xyi_verify_apply" . $sqlWhere;
            $listSql .= " ORDER BY apply_time DESC";
            $listSql .= " LIMIT " . $offset . ", " . $pagesize;
            $list = db_sql_find($listSql);
            if (!is_array($list)) {
                $list = array();
            }
            return array('list' => $list, 'total' => $total);
        }

        $total = db_count('xyi_verify_apply', $where);
        $list  = db_find('xyi_verify_apply', $where, array('apply_time' => -1), $page, $pagesize, 'id');
        if (!is_array($list)) {
            $list = array();
        }
        return array('list' => $list, 'total' => $total);
    }

    public static function getApply($id) {
        self::registerKeysIfNeeded();
        $id = intval($id);
        if ($id <= 0) {
            return array();
        }
        return db_find_one('xyi_verify_apply', array('id' => $id));
    }

    // ===== 审核 =====

    public static function approve($applyId, $auditorUid) {
        self::registerKeysIfNeeded();
        $applyId   = intval($applyId);
        $auditorUid = intval($auditorUid);
        if ($applyId <= 0) {
            return array('code' => 1, 'message' => '参数错误');
        }

        $apply = self::getApply($applyId);
        if (empty($apply)) {
            return array('code' => 1, 'message' => '申请记录不存在');
        }
        if (intval($apply['status']) !== 0) {
            return array('code' => 1, 'message' => '该申请已处理');
        }

        $now = time();
        $applyUid = intval($apply['uid']);
        $typeId   = intval($apply['type_id']);

        // 更新申请状态
        $rApply = db_update('xyi_verify_apply', array('id' => $applyId), array(
            'status'      => 1,
            'audit_time'  => $now,
            'auditor_uid' => $auditorUid,
        ));
        if ($rApply === false) {
            return array('code' => 1, 'message' => '审核操作失败');
        }

        // 写入用户认证状态（status=1 有效）
        $newVerifyId = db_insert('xyi_verify_user', array(
            'uid'         => $applyUid,
            'type_id'     => $typeId,
            'apply_id'    => $applyId,
            'grant_time'  => $now,
            'revoke_time' => 0,
            'status'      => 1,
        ));
        if (empty($newVerifyId)) {
            return array('code' => 1, 'message' => '认证状态写入失败');
        }

        // 写审核日志
        db_insert('xyi_verify_log', array(
            'apply_id'    => $applyId,
            'uid'         => $applyUid,
            'auditor_uid' => $auditorUid,
            'action'      => 'approve',
            'reason'      => '',
            'create_time' => $now,
        ));

        self::invalidateUserStatus($applyUid);

        // 发送通知
        $type     = self::getType($typeId);
        $typeName = !empty($type['name']) ? $type['name'] : '';
        self::sendNotify($applyUid, 'approve', array(
            'type'   => $typeName,
            'reason' => '',
        ));

        return array('code' => 0);
    }

    public static function reject($applyId, $auditorUid, $reason) {
        self::registerKeysIfNeeded();
        $applyId   = intval($applyId);
        $auditorUid = intval($auditorUid);
        if ($applyId <= 0) {
            return array('code' => 1, 'message' => '参数错误');
        }
        $reason = is_string($reason) ? $reason : '';

        $apply = self::getApply($applyId);
        if (empty($apply)) {
            return array('code' => 1, 'message' => '申请记录不存在');
        }
        if (intval($apply['status']) !== 0) {
            return array('code' => 1, 'message' => '该申请已处理');
        }

        $now = time();
        $applyUid = intval($apply['uid']);
        $typeId   = intval($apply['type_id']);

        $rApply = db_update('xyi_verify_apply', array('id' => $applyId), array(
            'status'      => 2,
            'audit_time'  => $now,
            'auditor_uid' => $auditorUid,
            'reason'      => $reason,
        ));
        if ($rApply === false) {
            return array('code' => 1, 'message' => '审核操作失败');
        }

        db_insert('xyi_verify_log', array(
            'apply_id'    => $applyId,
            'uid'         => $applyUid,
            'auditor_uid' => $auditorUid,
            'action'      => 'reject',
            'reason'      => $reason,
            'create_time' => $now,
        ));

        self::invalidateUserStatus($applyUid);

        $type     = self::getType($typeId);
        $typeName = !empty($type['name']) ? $type['name'] : '';
        self::sendNotify($applyUid, 'reject', array(
            'type'   => $typeName,
            'reason' => $reason,
        ));

        return array('code' => 0);
    }

    public static function batchApprove($ids, $auditorUid) {
        if (!is_array($ids)) {
            return 0;
        }
        $success = 0;
        foreach ($ids as $id) {
            $r = self::approve($id, $auditorUid);
            if (isset($r['code']) && intval($r['code']) === 0) {
                $success++;
            }
        }
        return $success;
    }

    public static function batchReject($ids, $auditorUid, $reason) {
        if (!is_array($ids)) {
            return 0;
        }
        $success = 0;
        foreach ($ids as $id) {
            $r = self::reject($id, $auditorUid, $reason);
            if (isset($r['code']) && intval($r['code']) === 0) {
                $success++;
            }
        }
        return $success;
    }

    public static function revoke($uid, $auditorUid, $reason) {
        self::registerKeysIfNeeded();
        $uid        = intval($uid);
        $auditorUid = intval($auditorUid);
        if ($uid <= 0) {
            return array('code' => 1, 'message' => '参数错误');
        }
        $reason = is_string($reason) ? $reason : '';

        $userVerify = db_find_one('xyi_verify_user', array('uid' => $uid, 'status' => 1));
        if (empty($userVerify)) {
            return array('code' => 1, 'message' => '该用户未通过认证');
        }

        $now    = time();
        $typeId = intval($userVerify['type_id']);

        $r = db_update('xyi_verify_user', array('id' => intval($userVerify['id'])), array(
            'status'      => 0,
            'revoke_time' => $now,
        ));
        if ($r === false) {
            return array('code' => 1, 'message' => '撤销操作失败');
        }

        db_insert('xyi_verify_log', array(
            'apply_id'    => intval($userVerify['apply_id']),
            'uid'         => $uid,
            'auditor_uid' => $auditorUid,
            'action'      => 'revoke',
            'reason'      => $reason,
            'create_time' => $now,
        ));

        self::invalidateUserStatus($uid);

        $type     = self::getType($typeId);
        $typeName = !empty($type['name']) ? $type['name'] : '';
        self::sendNotify($uid, 'revoke', array(
            'type'   => $typeName,
            'reason' => $reason,
        ));

        return array('code' => 0);
    }

    // ===== 通知 =====

    public static function sendNotify($uid, $templateKey, $vars) {
        self::registerKeysIfNeeded();
        $uid = intval($uid);
        if ($uid <= 0 || !is_array($vars)) {
            return false;
        }

        $settings  = self::getSettings();
        $templates = isset($settings['templates']) && is_array($settings['templates']) ? $settings['templates'] : array();
        $template  = isset($templates[$templateKey]) ? $templates[$templateKey] : '';
        if (empty($template)) {
            return false;
        }

        // 用户名优先取 display_name（user_read_cache 自动生成）
        $username = '';
        $user = user_read_cache($uid);
        if (!empty($user)) {
            if (!empty($user['display_name'])) {
                $username = $user['display_name'];
            } elseif (!empty($user['username'])) {
                $username = $user['username'];
            }
        }

        $type   = isset($vars['type']) ? $vars['type'] : '';
        $reason = isset($vars['reason']) ? $vars['reason'] : '';

        $content = str_replace(
            array('{username}', '{type}', '{reason}'),
            array($username, $type, $reason),
            $template
        );

        // 通知函数兼容：notification_send 优先，缺失时降级 xn_notification_send
        if (function_exists('notification_send')) {
            notification_send($uid, 0, $content);
        } elseif (function_exists('xn_notification_send')) {
            xn_notification_send($uid, 0, $content);
        }
        return true;
    }

    // ===== 缓存失效 =====

    public static function invalidateTypeCache() {
        self::registerKeysIfNeeded();
        if (class_exists('CacheHelper', false)) {
            $k1 = CacheHelper::pluginKey('type_list', 'xyi_verify');
            $k2 = CacheHelper::pluginKey('type_enabled', 'xyi_verify');
            cache_delete($k1);
            cache_delete($k2);
        }
    }

    public static function invalidateUserStatus($uid) {
        self::registerKeysIfNeeded();
        $uid = intval($uid);
        // 清静态缓存
        if (array_key_exists($uid, self::$verifyCache)) {
            unset(self::$verifyCache[$uid]);
        }
        // 清 CacheHelper 缓存
        if (class_exists('CacheHelper', false)) {
            $key = CacheHelper::pluginKey('user_status_' . $uid, 'xyi_verify');
            cache_delete($key);
        }
    }
}
