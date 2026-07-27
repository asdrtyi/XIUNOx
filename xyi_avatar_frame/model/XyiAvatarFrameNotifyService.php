<?php
!defined('DEBUG') AND exit('Access Denied');

/**
 * 头像框通知服务
 * 通过 Xiuno BBS 内置 notify 系统发送站内通知
 */
class XyiAvatarFrameNotifyService {

    public function __construct() {
        if (!class_exists('CacheHelper')) {
            include_once APP_PATH.'lib/CacheHelper.php';
        }
    }

    /**
     * 渲染消息模板（替换变量）
     * 变量：{username} {frame_name} {reason} {expire_time} {days}
     */
    public static function renderTemplate($tpl, $vars) {
        $search = array('{username}', '{frame_name}', '{reason}', '{expire_time}', '{days}');
        $replace = array(
            isset($vars['username']) ? $vars['username'] : '',
            isset($vars['frame_name']) ? $vars['frame_name'] : '',
            isset($vars['reason']) ? $vars['reason'] : '',
            isset($vars['expire_time']) ? $vars['expire_time'] : '永久',
            isset($vars['days']) ? $vars['days'] : ''
        );
        return str_replace($search, $replace, $tpl);
    }

    public static function getTemplate($type) {
        $s = XyiAvatarFrameService::getSettings();
        if (!isset($s['templates'][$type])) {
            return array('title' => '', 'content' => '');
        }
        return $s['templates'][$type];
    }

    /**
     * 调用 Xiuno BBS 通知系统发送
     * 优先使用 notify_create 业务层函数（如果存在）
     */
    public static function send($uid, $title, $content) {
        $uid = intval($uid);
        if ($uid <= 0 || empty($title)) return FALSE;
        $time = time();
        // 优先使用核心 notify_create
        if (function_exists('notify_create')) {
            return notify_create(array(
                'uid' => $uid,
                'type' => 0,
                'subject' => $title,
                'message' => $content,
                'create_date' => $time,
            ));
        }
        // 兜底：直接写表（业务层命名 notify__create）
        if (function_exists('notify__create')) {
            return notify__create(array(
                'uid' => $uid,
                'type' => 0,
                'subject' => $title,
                'message' => $content,
                'create_date' => $time,
            ));
        }
        // 最后兜底：直接 db_insert
        return db_insert('notify', array(
            'uid' => $uid,
            'type' => 0,
            'subject' => $title,
            'message' => $content,
            'create_date' => $time,
        ));
    }

    /* ============ 事件触发 ============ */

    public static function notifyGrant($uid, $frameName, $frameId, $expireAt) {
        $user = user_read($uid);
        $username = $user ? $user['username'] : '';
        $expireTime = $expireAt > 0 ? date('Y-m-d H:i', $expireAt) : '永久';
        $tpl = self::getTemplate('grant');
        $title = self::renderTemplate($tpl['title'], array(
            'username' => $username, 'frame_name' => $frameName, 'expire_time' => $expireTime
        ));
        $content = self::renderTemplate($tpl['content'], array(
            'username' => $username, 'frame_name' => $frameName, 'expire_time' => $expireTime
        ));
        return self::send($uid, $title, $content);
    }

    public static function notifyReclaim($uid, $frameName, $frameId, $reason) {
        $user = user_read($uid);
        $username = $user ? $user['username'] : '';
        $tpl = self::getTemplate('reclaim');
        $title = self::renderTemplate($tpl['title'], array(
            'username' => $username, 'frame_name' => $frameName, 'reason' => $reason
        ));
        $content = self::renderTemplate($tpl['content'], array(
            'username' => $username, 'frame_name' => $frameName, 'reason' => $reason
        ));
        return self::send($uid, $title, $content);
    }

    public static function notifyApplyReject($uid, $frameName, $frameId, $reason) {
        $user = user_read($uid);
        $username = $user ? $user['username'] : '';
        $tpl = self::getTemplate('apply_reject');
        $title = self::renderTemplate($tpl['title'], array(
            'username' => $username, 'frame_name' => $frameName, 'reason' => $reason
        ));
        $content = self::renderTemplate($tpl['content'], array(
            'username' => $username, 'frame_name' => $frameName, 'reason' => $reason
        ));
        return self::send($uid, $title, $content);
    }

    public static function notifyApplyPass($uid, $frameName, $frameId) {
        $user = user_read($uid);
        $username = $user ? $user['username'] : '';
        $tpl = self::getTemplate('apply_pass');
        $title = self::renderTemplate($tpl['title'], array(
            'username' => $username, 'frame_name' => $frameName
        ));
        $content = self::renderTemplate($tpl['content'], array(
            'username' => $username, 'frame_name' => $frameName
        ));
        return self::send($uid, $title, $content);
    }

    public static function notifyExpireRemind($uid, $frameName, $frameId, $days) {
        $user = user_read($uid);
        $username = $user ? $user['username'] : '';
        $tpl = self::getTemplate('expire_remind');
        $title = self::renderTemplate($tpl['title'], array(
            'username' => $username, 'frame_name' => $frameName, 'days' => $days
        ));
        $content = self::renderTemplate($tpl['content'], array(
            'username' => $username, 'frame_name' => $frameName, 'days' => $days
        ));
        return self::send($uid, $title, $content);
    }
}
