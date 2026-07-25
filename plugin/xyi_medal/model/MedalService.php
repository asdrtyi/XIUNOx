<?php
!defined('DEBUG') AND exit('Access Denied');

/*
 * xyi_medal 勋章中心 - 勋章 Service
 * 提供勋章的增删改查、上传图标、按渠道筛选等
 * channels 字段以逗号分隔字符串存储（如 "purchase,apply,manual"）
 */

class MedalService {

    protected static $table = 'xyi_medal';
    protected static $plugin = 'xyi_medal';

    /**
     * 将 channels 数组转为逗号字符串
     * @param array|string $channels
     * @return string
     */
    protected static function channels_to_string($channels) {
        if (is_array($channels)) {
            $parts = array();
            foreach ($channels as $c) {
                $c = trim((string)$c);
                if ($c !== '') {
                    $parts[] = $c;
                }
            }
            return implode(',', $parts);
        }
        return trim((string)$channels);
    }

    /**
     * 解析 channels 字段为数组
     * @param array|string $medal
     * @return array
     */
    public static function parse_channels($medal) {
        if (is_array($medal)) {
            $channels = isset($medal['channels']) ? $medal['channels'] : '';
        } else {
            $channels = (string)$medal;
        }
        if ($channels === '') {
            return array();
        }
        $parts = explode(',', $channels);
        $result = array();
        foreach ($parts as $p) {
            $p = trim($p);
            if ($p !== '') {
                $result[] = $p;
            }
        }
        return $result;
    }

    /**
     * 创建勋章
     * @param array $data
     * @return int lastInsertId
     */
    public static function create($data) {
        global $time;
        if (isset($data['channels'])) {
            $data['channels'] = self::channels_to_string($data['channels']);
        }
        $data['create_time'] = $time;
        $id = db_insert(self::$table, $data);
        CacheHelper::pluginDeletePrefix(self::$plugin);
        return $id;
    }

    /**
     * 更新勋章
     * @param int $id
     * @param array $data
     * @return bool
     */
    public static function update($id, $data) {
        $id = intval($id);
        if ($id <= 0) {
            return false;
        }
        unset($data['id'], $data['create_time']);
        if (isset($data['channels'])) {
            $data['channels'] = self::channels_to_string($data['channels']);
        }
        $ret = db_update(self::$table, array('id' => $id), $data);
        CacheHelper::pluginDeletePrefix(self::$plugin);
        return $ret !== false;
    }

    /**
     * 删除勋章（级联回收用户已发放记录）
     * @param int $id
     * @return array
     */
    public static function delete($id) {
        $id = intval($id);
        if ($id <= 0) {
            return array('code' => 1, 'msg' => '参数无效');
        }
        // 级联回收用户已发放的该勋章记录（Service 由 model_inc_file.php 保证已加载）
        MedalUserService::revoke_by_medal($id, '勋章已删除');
        db_delete(self::$table, array('id' => $id));
        CacheHelper::pluginDeletePrefix(self::$plugin);
        return array('code' => 0);
    }

    /**
     * 获取单个勋章（含 channels_arr）
     * @param int $id
     * @return array|null
     */
    public static function get($id) {
        $id = intval($id);
        if ($id <= 0) {
            return null;
        }
        $medal = CacheHelper::remember('medal_' . $id, 3600, function () use ($id) {
            return db_find_one(self::$table, array('id' => $id));
        }, self::$plugin);
        if ($medal) {
            $medal['channels_arr'] = self::parse_channels($medal);
        }
        return $medal;
    }

    /**
     * 分页列表
     * @param int $page
     * @param int $pagesize
     * @param array $cond
     * @param array $orderby
     * @return array ['list'=>[], 'total'=>int]
     */
    public static function get_list($page = 1, $pagesize = 20, $cond = array(), $orderby = array('rank' => 1, 'id' => -1)) {
        $page = max(1, intval($page));
        $pagesize = max(1, intval($pagesize));
        $total = db_count(self::$table, $cond);
        $list = db_find(self::$table, $cond, $orderby, $page, $pagesize, 'id');
        if ($list) {
            foreach ($list as &$m) {
                $m['channels_arr'] = self::parse_channels($m);
            }
            unset($m);
        }
        return array('list' => $list, 'total' => $total);
    }

    /**
     * 获取已启用的勋章（按 cid 可选筛选），按 rank ASC
     * @param int $cid 0 表示不过滤
     * @return array
     */
    public static function get_enabled($cid = 0) {
        $cid = intval($cid);
        $cache_key = 'medal_enabled_' . $cid;
        return CacheHelper::remember($cache_key, 3600, function () use ($cid) {
            $cond = array('enable' => 1);
            if ($cid > 0) {
                $cond['cid'] = $cid;
            }
            $rows = db_find(self::$table, $cond, array('rank' => 1, 'id' => 1), 1, 1000, 'id');
            if ($rows) {
                foreach ($rows as &$m) {
                    $m['channels_arr'] = self::parse_channels($m);
                }
                unset($m);
            }
            return $rows;
        }, self::$plugin);
    }

    /**
     * 按 channel 查询包含该渠道的勋章
     * @param string $channel
     * @return array
     */
    public static function get_by_channels($channel) {
        $channel = trim((string)$channel);
        if ($channel === '') {
            return array();
        }
        $rows = db_find(self::$table, array('enable' => 1), array('rank' => 1, 'id' => 1), 1, 1000, 'id');
        $result = array();
        if ($rows) {
            foreach ($rows as $m) {
                $channels_arr = self::parse_channels($m);
                if (in_array($channel, $channels_arr, true)) {
                    $m['channels_arr'] = $channels_arr;
                    $result[] = $m;
                }
            }
        }
        return $result;
    }

    /**
     * 处理勋章图标上传
     * @param array $file $_FILES 单项
     * @return array [url, errmsg] 成功 url=相对URL errmsg=''; 失败 url='' errmsg=错误信息
     */
    public static function upload_icon($file) {
        if (!is_array($file) || empty($file)) {
            return array('', '上传文件无效');
        }
        if (empty($file['name']) || $file['error'] !== UPLOAD_ERR_OK) {
            return array('', '上传失败（错误码：' . intval($file['error']) . ')');
        }
        $allow_exts = array('jpg', 'jpeg', 'png', 'gif', 'svg', 'webp');
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allow_exts, true)) {
            return array('', '不支持的图片格式（允许：' . implode('/', $allow_exts) . ')');
        }
        // 2MB
        if ($file['size'] > 2 * 1024 * 1024) {
            return array('', '图片大小不能超过 2MB');
        }
        // 二次校验 MIME（防止扩展名伪造）
        $finfo_check = true;
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo) {
                $mime = finfo_file($finfo, $file['tmp_name']);
                finfo_close($finfo);
                $allow_mimes = array(
                    'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg',
                    'png' => 'image/png', 'gif' => 'image/gif',
                    'svg' => 'image/svg+xml', 'webp' => 'image/webp',
                );
                $finfo_check = isset($allow_mimes[$ext]) && $mime === $allow_mimes[$ext];
            }
        }
        if (!$finfo_check) {
            return array('', '图片内容与扩展名不匹配');
        }
        global $time;
        $rand = substr(md5(uniqid('', true) . $time . mt_rand()), 0, 8);
        $filename = 'icon_' . $time . '_' . $rand . '.' . $ext;
        $target_dir = APP_PATH . 'plugin/xyi_medal/upload/';
        if (!is_dir($target_dir)) {
            return array('', '上传目录不存在');
        }
        $target_path = $target_dir . $filename;
        if (!move_uploaded_file($file['tmp_name'], $target_path)) {
            return array('', '保存图片失败');
        }
        // 相对 URL：兼容 $conf['view_url'] 前缀
        $url = '../plugin/xyi_medal/upload/' . $filename;
        return array($url, '');
    }
}
