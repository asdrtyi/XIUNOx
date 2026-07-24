<?php
!defined('DEBUG') AND exit('Access Denied');

/**
 * 用户称号系统核心 Service。
 *
 * 提供称号类型 CRUD、申请提交、审核处理、用户当前生效称号批量查询（带静态缓存）、
 * 称号渲染、申请资格校验、站内消息通知等能力。所有方法为静态调用。
 */
class XyiTitleService {
    private static $cacheKeys = [
        'types_all'      => [3600, '所有称号类型'],
        'types_enabled'  => [3600, '启用称号类型'],
        'user_titles'    => [600,  '用户生效称号批量'],
    ];
    private static $userTitleCache = [];  // 请求内静态缓存 uid => xyi_title_user 行（或 false）
    private static $userTitleLoaded = []; // 已批量查询过的 uid 集合 uid => true

    public static function init() {
        if (class_exists('CacheHelper', false)) {
            CacheHelper::registerKeys('xyi_title', self::$cacheKeys);
        }
    }

    // ===== 设置读写 =====

    private static function defaultSettings() {
        return [
            'enabled'      => 1,
            'show_thread'  => 1,
            'show_post'    => 1,
            'position'     => 'after',
            'min_credits'  => 0,
            'allow_gids'   => [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11],
            'tpl_approve'  => '您好，{username}，您申请的称号「{title_name}」已审核通过，已在前台生效。',
            'tpl_reject'   => '您好，{username}，您申请的称号「{title_name}」被拒绝。理由：{reject_reason}',
        ];
    }

    public static function getSettings() {
        $saved = setting_get('xyi_title');
        $defaults = self::defaultSettings();
        if (!is_array($saved)) {
            return $defaults;
        }
        $merged = array_merge($defaults, $saved);
        if (!isset($merged['allow_gids']) || !is_array($merged['allow_gids'])) {
            $merged['allow_gids'] = $defaults['allow_gids'];
        }
        return $merged;
    }

    public static function saveSettings($settings) {
        $clean = [
            'enabled'      => intval(isset($settings['enabled']) ? $settings['enabled'] : 0),
            'show_thread'  => intval(isset($settings['show_thread']) ? $settings['show_thread'] : 0),
            'show_post'    => intval(isset($settings['show_post']) ? $settings['show_post'] : 0),
            'position'     => (isset($settings['position']) && in_array($settings['position'], ['before', 'after'], true)) ? $settings['position'] : 'after',
            'min_credits'  => intval(isset($settings['min_credits']) ? $settings['min_credits'] : 0),
            'allow_gids'   => [],
            'tpl_approve'  => isset($settings['tpl_approve']) ? strval($settings['tpl_approve']) : '',
            'tpl_reject'   => isset($settings['tpl_reject']) ? strval($settings['tpl_reject']) : '',
        ];
        if (isset($settings['allow_gids']) && is_array($settings['allow_gids'])) {
            foreach ($settings['allow_gids'] as $g) {
                $g = intval($g);
                if ($g > 0 && !in_array($g, $clean['allow_gids'], true)) {
                    $clean['allow_gids'][] = $g;
                }
            }
        }
        setting_set('xyi_title', $clean);
        CacheHelper::pluginDeletePrefix('xyi_title');
    }

    // ===== 称号类型 CRUD =====

    public static function typeList($onlyEnabled = false) {
        $cacheKey = $onlyEnabled ? 'types_enabled' : 'types_all';
        return CacheHelper::remember($cacheKey, 3600, function() use ($onlyEnabled) {
            $cond = $onlyEnabled ? ['enabled' => 1] : [];
            return db_find('xyi_title_type', $cond, ['display_order' => 1, 'id' => 1], 1, 1000, 'id');
        }, 'xyi_title');
    }

    public static function typeGet($id) {
        return db_find_one('xyi_title_type', ['id' => intval($id)]);
    }

    public static function typeCreate($data) {
        $arr = [
            'name'               => isset($data['name']) ? strval($data['name']) : '',
            'color_type'         => intval(isset($data['color_type']) ? $data['color_type'] : 0),
            'color_main'         => isset($data['color_main']) ? strval($data['color_main']) : '#000000',
            'color_end'          => isset($data['color_end']) ? strval($data['color_end']) : '#FFFFFF',
            'gradient_direction' => isset($data['gradient_direction']) ? strval($data['gradient_direction']) : '90deg',
            'icon'               => isset($data['icon']) ? strval($data['icon']) : '',
            'description'        => isset($data['description']) ? strval($data['description']) : '',
            'enabled'            => intval(isset($data['enabled']) ? $data['enabled'] : 1),
            'display_order'      => intval(isset($data['display_order']) ? $data['display_order'] : 0),
            'created'            => time(),
        ];
        $ret = db_insert('xyi_title_type', $arr);
        if (!$ret) {
            return false;
        }
        CacheHelper::pluginDeletePrefix('xyi_title');
        return $ret;
    }

    public static function typeUpdate($id, $data) {
        $id = intval($id);
        $arr = [
            'name'               => isset($data['name']) ? strval($data['name']) : '',
            'color_type'         => intval(isset($data['color_type']) ? $data['color_type'] : 0),
            'color_main'         => isset($data['color_main']) ? strval($data['color_main']) : '#000000',
            'color_end'          => isset($data['color_end']) ? strval($data['color_end']) : '#FFFFFF',
            'gradient_direction' => isset($data['gradient_direction']) ? strval($data['gradient_direction']) : '90deg',
            'icon'               => isset($data['icon']) ? strval($data['icon']) : '',
            'description'        => isset($data['description']) ? strval($data['description']) : '',
            'enabled'            => intval(isset($data['enabled']) ? $data['enabled'] : 1),
            'display_order'      => intval(isset($data['display_order']) ? $data['display_order'] : 0),
        ];
        db_update('xyi_title_type', ['id' => $id], $arr);
        CacheHelper::pluginDeletePrefix('xyi_title');
        return true;
    }

    public static function typeDelete($id) {
        $id = intval($id);
        db_delete('xyi_title_type', ['id' => $id]);
        // 同时清理指向该类型的用户生效称号，避免前台继续展示已删除类型
        db_delete('xyi_title_user', ['type_id' => $id]);
        // 清理静态缓存 + 跨请求缓存（含 types_all/types_enabled）
        self::clearUserCache();
        return true;
    }

    // ===== 申请与审核 =====

    public static function applyList($cond, $page = 1, $pagesize = 20) {
        $total = db_count('xyi_title_apply', $cond);
        $list = db_find('xyi_title_apply', $cond, ['id' => -1], $page, $pagesize, 'id');
        return ['list' => $list, 'total' => $total];
    }

    public static function applyCreate($uid, $typeId, $reason) {
        $uid = intval($uid);
        $typeId = intval($typeId);
        $type = self::typeGet($typeId);
        if (!$type || empty($type['enabled'])) {
            return false;
        }
        $arr = [
            'uid'           => $uid,
            'type_id'       => $typeId,
            'reason'        => $reason,
            'status'        => 0,
            'reviewer_uid'  => 0,
            'review_time'   => 0,
            'reject_reason' => '',
            'created'       => time(),
        ];
        $ret = db_insert('xyi_title_apply', $arr);
        if (!$ret) {
            return false;
        }
        return $ret;
    }

    public static function applyGet($id) {
        return db_find_one('xyi_title_apply', ['id' => intval($id)]);
    }

    public static function canApply($uid) {
        $settings = self::getSettings();
        if (empty($settings['enabled'])) {
            return ['ok' => false, 'msg' => lang('xyi_title_no_permission')];
        }
        $user = user_read_cache(intval($uid));
        $allowGids = isset($settings['allow_gids']) && is_array($settings['allow_gids']) ? $settings['allow_gids'] : [];
        if (!in_array(intval(isset($user['gid']) ? $user['gid'] : 0), $allowGids, true)) {
            return ['ok' => false, 'msg' => lang('xyi_title_no_permission')];
        }
        $minCredits = intval($settings['min_credits']);
        if ($minCredits > 0 && intval(isset($user['credits']) ? $user['credits'] : 0) < $minCredits) {
            return ['ok' => false, 'msg' => lang('xyi_title_credits_not_enough')];
        }
        return ['ok' => true, 'msg' => ''];
    }

    public static function approve($applyId, $reviewerUid) {
        $applyId = intval($applyId);
        $reviewerUid = intval($reviewerUid);
        $apply = self::applyGet($applyId);
        if (!$apply || intval($apply['status']) !== 0) {
            return false;
        }
        $type = self::typeGet($apply['type_id']);
        if (!$type || empty($type['enabled'])) {
            return false;
        }

        db_update('xyi_title_apply', ['id' => $applyId], [
            'status'       => 1,
            'reviewer_uid' => $reviewerUid,
            'review_time'  => time(),
        ]);

        // Upsert xyi_title_user（uid 唯一）：先查存在性再决定 update/insert
        $uid = intval($apply['uid']);
        $typeId = intval($apply['type_id']);
        $now = time();
        $existing = db_find_one('xyi_title_user', ['uid' => $uid]);
        if ($existing) {
            db_update('xyi_title_user', ['uid' => $uid], [
                'type_id'  => $typeId,
                'apply_id' => $applyId,
                'updated'  => $now,
            ]);
        } else {
            db_insert('xyi_title_user', [
                'uid'      => $uid,
                'type_id'  => $typeId,
                'apply_id' => $applyId,
                'updated'  => $now,
            ]);
        }

        self::clearUserCache($uid);
        self::notifyApprove($uid, $type['name']);
        CacheHelper::pluginDeletePrefix('xyi_title');
        return true;
    }

    public static function reject($applyId, $reviewerUid, $rejectReason) {
        $applyId = intval($applyId);
        $reviewerUid = intval($reviewerUid);
        $apply = self::applyGet($applyId);
        if (!$apply || intval($apply['status']) !== 0) {
            return false;
        }
        $type = self::typeGet($apply['type_id']);
        $typeName = $type ? $type['name'] : '';

        db_update('xyi_title_apply', ['id' => $applyId], [
            'status'        => 2,
            'reviewer_uid'  => $reviewerUid,
            'review_time'   => time(),
            'reject_reason' => $rejectReason,
        ]);

        self::notifyReject(intval($apply['uid']), $typeName, $rejectReason);
        return true;
    }

    // ===== 用户当前生效称号批量查询（避免 N+1） =====

    public static function getCachedByUids($uids) {
        // 归一化：数组或逗号字符串 -> 去重、去零的 int 数组
        if (is_string($uids)) {
            $uids = explode(',', $uids);
        } elseif (!is_array($uids)) {
            return [];
        }
        $allUids = [];
        foreach ($uids as $u) {
            $u = intval($u);
            if ($u > 0 && !in_array($u, $allUids, true)) {
                $allUids[] = $u;
            }
        }
        if (empty($allUids)) {
            return [];
        }

        // 找出本请求尚未加载过的 uid
        $missing = [];
        foreach ($allUids as $u) {
            if (!isset(self::$userTitleLoaded[$u])) {
                $missing[] = $u;
            }
        }

        if (!empty($missing)) {
            // 排序以稳定跨请求缓存键
            sort($missing);
            $cacheKey = 'user_titles_' . md5(implode(',', $missing));
            // 跨请求缓存：返回以 uid 为键的 xyi_title_user 行数组
            $rows = CacheHelper::remember($cacheKey, 600, function() use ($missing) {
                return db_find('xyi_title_user', ['uid' => $missing], [], 1, count($missing), 'uid');
            }, 'xyi_title');
            // 用缓存结果回填请求内静态缓存
            foreach ($missing as $u) {
                self::$userTitleCache[$u] = isset($rows[$u]) ? $rows[$u] : false;
                self::$userTitleLoaded[$u] = true;
            }
        }

        // 一次性取所有启用类型（已走 CacheHelper 缓存），做有效性校验，避免按 uid 查类型
        $enabledTypes = self::typeList(true);

        $result = [];
        foreach ($allUids as $u) {
            $userRow = isset(self::$userTitleCache[$u]) ? self::$userTitleCache[$u] : false;
            if (!empty($userRow) && !empty($userRow['type_id'])) {
                $typeId = intval($userRow['type_id']);
                if (isset($enabledTypes[$typeId])) {
                    $result[$u] = $enabledTypes[$typeId];
                }
            }
        }
        return $result;
    }

    public static function getCachedByUid($uid) {
        $uid = intval($uid);
        $all = self::getCachedByUids([$uid]);
        return isset($all[$uid]) ? $all[$uid] : false;
    }

    public static function clearUserCache($uid = null) {
        if ($uid === null) {
            self::$userTitleCache = [];
            self::$userTitleLoaded = [];
        } else {
            $uid = intval($uid);
            unset(self::$userTitleCache[$uid], self::$userTitleLoaded[$uid]);
        }
        // 同步失效跨请求缓存（user_titles_* 与 types_* 共用前缀）
        CacheHelper::pluginDeletePrefix('xyi_title');
    }

    // ===== 渲染 =====

    public static function renderHtml($type) {
        if (empty($type)) {
            return '';
        }
        $typeId = intval(isset($type['id']) ? $type['id'] : 0);

        // 图标 HTML
        $iconHtml = '';
        if (!empty($type['icon'])) {
            $icon = strval($type['icon']);
            if (strpos($icon, 'http') === 0 || strpos($icon, '/') === 0 || strpos($icon, '.') !== false) {
                $iconHtml = '<img src="' . esc_attr($icon) . '" alt="" style="height:1em;width:1em;vertical-align:-0.125em;">';
            } else {
                $iconHtml = '<i class="' . esc_attr($icon) . '"></i>';
            }
        }

        // 样式
        $colorType = intval(isset($type['color_type']) ? $type['color_type'] : 0);
        if ($colorType === 1) {
            $direction = isset($type['gradient_direction']) ? strval($type['gradient_direction']) : '90deg';
            $colorMain = isset($type['color_main']) ? strval($type['color_main']) : '#000000';
            $colorEnd = isset($type['color_end']) ? strval($type['color_end']) : '#FFFFFF';
            $style = 'background: linear-gradient(' . esc_attr($direction) . ', ' . esc_attr($colorMain) . ', ' . esc_attr($colorEnd) . '); -webkit-background-clip: text; background-clip: text; color: transparent;';
        } else {
            $colorMain = isset($type['color_main']) ? strval($type['color_main']) : '#000000';
            $style = 'color: ' . esc_attr($colorMain) . ';';
        }

        // 内部内容：图标 + 空格 + 名称（仅有图标时加空格）
        $name = isset($type['name']) ? strval($type['name']) : '';
        $inner = $iconHtml;
        if ($iconHtml !== '') {
            $inner .= ' ';
        }
        $inner .= esc_html($name);

        return '<span class="xyi-title-badge xyi-title-badge-' . $typeId . '" style="' . $style . '">' . $inner . '</span>';
    }

    // ===== 通知 =====

    public static function notifyApprove($uid, $typeName) {
        $settings = self::getSettings();
        $template = isset($settings['tpl_approve']) ? strval($settings['tpl_approve']) : '';
        $user = user_read_cache(intval($uid));
        $username = '';
        if (isset($user['display_name']) && $user['display_name'] !== '') {
            $username = $user['display_name'];
        } elseif (isset($user['username'])) {
            $username = $user['username'];
        }
        $message = strtr($template, [
            '{username}' => $username,
            '{title_name}' => $typeName,
        ]);
        self::sendNotification(intval($uid), $message);
    }

    public static function notifyReject($uid, $typeName, $reason) {
        $settings = self::getSettings();
        $template = isset($settings['tpl_reject']) ? strval($settings['tpl_reject']) : '';
        $user = user_read_cache(intval($uid));
        $username = '';
        if (isset($user['display_name']) && $user['display_name'] !== '') {
            $username = $user['display_name'];
        } elseif (isset($user['username'])) {
            $username = $user['username'];
        }
        $message = strtr($template, [
            '{username}'      => $username,
            '{title_name}'    => $typeName,
            '{reject_reason}' => $reason,
        ]);
        self::sendNotification(intval($uid), $message);
    }

    /**
     * 站内通知发送：优先使用核心 notification_send；
     * 缺失时静默跳过，避免抛错影响审核主流程。
     * 不直接写 notice 表以防不同版本 schema 差异导致白屏。
     */
    private static function sendNotification($uid, $message) {
        $uid = intval($uid);
        if ($message === '') {
            return;
        }
        if (function_exists('notification_send')) {
            notification_send($uid, 'title_apply', $message);
            return;
        }
        // 兜底：核心无 notification_send 时不发送，通知失败不影响业务
    }
}

XyiTitleService::init();
