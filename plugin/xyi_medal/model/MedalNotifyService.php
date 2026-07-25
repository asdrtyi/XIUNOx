<?php
!defined('DEBUG') AND exit('Access Denied');

/*
 * xyi_medal 勋章中心 - 通知 Service
 * 负责发放授予/回收/申请被拒/到期提醒通知
 * 通知失败永远不影响业务流程
 */

class MedalNotifyService {

    protected static $plugin = 'xyi_medal';

    /**
     * 默认模板（setting 缺失时回退使用）
     */
    protected static function default_templates() {
        return array(
            'on_grant' => array(
                'title' => '恭喜获得勋章',
                'content' => '亲爱的 {username}，您已获得勋章「{medal_name}」。{reason}',
            ),
            'on_revoke' => array(
                'title' => '勋章被回收',
                'content' => '亲爱的 {username}，您的勋章「{medal_name}」已被回收。原因：{reason}',
            ),
            'on_apply_rejected' => array(
                'title' => '勋章申请被拒',
                'content' => '亲爱的 {username}，您申请的勋章「{medal_name}」未通过审核。原因：{reason}',
            ),
            'on_expire_remind' => array(
                'title' => '勋章即将到期',
                'content' => '亲爱的 {username}，您的勋章「{medal_name}」将于 {expire_date} 到期，请知悉。',
            ),
        );
    }

    /**
     * 取 4 套通知模板
     * @return array
     */
    public static function get_templates() {
        $settings = setting_get('xyi_medal');
        if (!is_array($settings) || empty($settings['notify_templates']) || !is_array($settings['notify_templates'])) {
            return self::default_templates();
        }
        $defaults = self::default_templates();
        $templates = $settings['notify_templates'];
        $merged = array();
        foreach ($defaults as $event => $tpl) {
            if (isset($templates[$event]) && is_array($templates[$event])) {
                $merged[$event] = array(
                    'title' => isset($templates[$event]['title']) ? (string)$templates[$event]['title'] : $tpl['title'],
                    'content' => isset($templates[$event]['content']) ? (string)$templates[$event]['content'] : $tpl['content'],
                );
            } else {
                $merged[$event] = $tpl;
            }
        }
        return $merged;
    }

    /**
     * 保存通知模板（合并到 xyi_medal 设置）
     * @param array $templates
     * @return bool
     */
    public static function save_templates($templates) {
        if (!is_array($templates)) {
            return false;
        }
        $settings = setting_get('xyi_medal');
        if (!is_array($settings)) {
            $settings = array();
        }
        $clean = array();
        $defaults = self::default_templates();
        foreach ($defaults as $event => $tpl) {
            if (isset($templates[$event]) && is_array($templates[$event])) {
                $clean[$event] = array(
                    'title' => isset($templates[$event]['title']) ? (string)$templates[$event]['title'] : $tpl['title'],
                    'content' => isset($templates[$event]['content']) ? (string)$templates[$event]['content'] : $tpl['content'],
                );
            } else {
                $clean[$event] = $tpl;
            }
        }
        $settings['notify_templates'] = $clean;
        setting_set('xyi_medal', $settings);
        CacheHelper::pluginDeletePrefix(self::$plugin);
        return true;
    }

    /**
     * 渲染模板（占位符替换）
     * @param string $template
     * @param array $vars
     * @return string
     */
    public static function render_template($template, $vars) {
        $template = (string)$template;
        if (!is_array($vars) || empty($vars)) {
            return $template;
        }
        $search = array();
        $replace = array();
        foreach ($vars as $k => $v) {
            $search[] = '{' . $k . '}';
            $replace[] = (string)$v;
        }
        return str_replace($search, $replace, $template);
    }

    /**
     * 发送通知
     * @param string $event on_grant|on_revoke|on_apply_rejected|on_expire_remind
     * @param int $uid
     * @param int $medal_id
     * @param array $vars reason / operator / expire_date
     * @return bool
     */
    public static function send($event, $uid, $medal_id, $vars = array()) {
        $uid = intval($uid);
        $medal_id = intval($medal_id);
        if ($uid <= 0) {
            return false;
        }
        $templates = self::get_templates();
        if (!isset($templates[$event])) {
            return false;
        }
        $tpl = $templates[$event];

        $medal = null;
        try {
            $medal = MedalService::get($medal_id);
        } catch (Exception $e) {
            error_log('[xyi_medal] notify load medal failed: ' . $e->getMessage());
        }
        $medal_name = ($medal && isset($medal['name'])) ? $medal['name'] : '';

        $username = '';
        try {
            if (function_exists('user_read')) {
                $u = user_read($uid);
                $username = isset($u['display_name']) ? $u['display_name'] : (isset($u['username']) ? $u['username'] : '');
            }
        } catch (Exception $e) {
            error_log('[xyi_medal] notify load user failed: ' . $e->getMessage());
        }

        $reason = isset($vars['reason']) ? (string)$vars['reason'] : '';
        $expire_date = isset($vars['expire_date']) ? (string)$vars['expire_date'] : '';

        // 操作者名称
        $operator_uid = isset($vars['operator']) ? intval($vars['operator']) : 0;
        $operator_name = '系统';
        if ($operator_uid > 0) {
            try {
                if (function_exists('user_read')) {
                    $ou = user_read($operator_uid);
                    $operator_name = isset($ou['display_name']) ? $ou['display_name'] : (isset($ou['username']) ? $ou['username'] : '系统');
                }
            } catch (Exception $e) {
                // 保持 '系统'
            }
        }

        $tpl_vars = array(
            'username' => $username,
            'medal_name' => $medal_name,
            'reason' => $reason,
            'expire_date' => $expire_date,
            'operator' => $operator_name,
        );

        $title = self::render_template($tpl['title'], $tpl_vars);
        $content = self::render_template($tpl['content'], $tpl_vars);

        try {
            // 优先使用 Xiuno X 原生 notify_send（若存在）
            if (function_exists('notify_send')) {
                notify_send($uid, $title, $content);
                return true;
            }
            // 兜底：直接插入 notify 表（字段名按 Xiuno X 常见结构）
            global $time;
            $row = array(
                'uid' => $uid,
                'title' => $title,
                'content' => $content,
                'create_time' => $time,
            );
            // 防御性：表不存在或字段不匹配时不要让调用方崩溃
            db_insert('notify', $row);
            return true;
        } catch (Exception $e) {
            error_log('[xyi_medal] notify send failed (event=' . $event . ', uid=' . $uid . '): ' . $e->getMessage());
            return false;
        } catch (Throwable $e) {
            error_log('[xyi_medal] notify send fatal (event=' . $event . ', uid=' . $uid . '): ' . $e->getMessage());
            return false;
        }
    }
}
