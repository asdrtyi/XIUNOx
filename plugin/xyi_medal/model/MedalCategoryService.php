<?php
!defined('DEBUG') AND exit('Access Denied');

/*
 * xyi_medal 勋章中心 - 勋章分类 Service
 * 提供分类的增删改查、分页列表、下拉选项
 * 静态方法模式；缓存走 CacheHelper（plugin='xyi_medal'）
 */

class MedalCategoryService {

    protected static $table = 'xyi_medal_category';
    protected static $plugin = 'xyi_medal';

    /**
     * 创建分类
     * @param array $data 字段数据
     * @return int lastInsertId
     */
    public static function create($data) {
        global $time;
        if (!isset($data['create_time'])) {
            $data['create_time'] = $time;
        }
        $id = db_insert(self::$table, $data);
        CacheHelper::pluginDeletePrefix(self::$plugin);
        return $id;
    }

    /**
     * 更新分类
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
        $ret = db_update(self::$table, array('id' => $id), $data);
        CacheHelper::pluginDeletePrefix(self::$plugin);
        return $ret !== false;
    }

    /**
     * 删除分类（分类下存在勋章时拒绝删除）
     * @param int $id
     * @return array ['code'=>0] 或 ['code'=>1, 'msg'=>...]
     */
    public static function delete($id) {
        $id = intval($id);
        if ($id <= 0) {
            return array('code' => 1, 'msg' => '参数无效');
        }
        $count = db_count('xyi_medal', array('cid' => $id));
        if ($count > 0) {
            return array('code' => 1, 'msg' => '该分类下有勋章，无法删除');
        }
        db_delete(self::$table, array('id' => $id));
        CacheHelper::pluginDeletePrefix(self::$plugin);
        return array('code' => 0);
    }

    /**
     * 获取单个分类
     * @param int $id
     * @return array|null
     */
    public static function get($id) {
        $id = intval($id);
        if ($id <= 0) {
            return null;
        }
        return CacheHelper::remember('cat_' . $id, 3600, function () use ($id) {
            return db_find_one(self::$table, array('id' => $id));
        }, self::$plugin);
    }

    /**
     * 获取全部分类（按 rank ASC, id ASC）
     * @return array
     */
    public static function get_all() {
        return CacheHelper::remember('cat_all', 3600, function () {
            return db_find(self::$table, array(), array('rank' => 1, 'id' => 1), 1, 1000, 'id');
        }, self::$plugin);
    }

    /**
     * 分页列表
     * @param int $page
     * @param int $pagesize
     * @param array $cond
     * @return array ['list'=>[], 'total'=>int]
     */
    public static function get_list($page = 1, $pagesize = 20, $cond = array()) {
        $page = max(1, intval($page));
        $pagesize = max(1, intval($pagesize));
        $total = db_count(self::$table, $cond);
        $list = db_find(self::$table, $cond, array('rank' => 1, 'id' => 1), $page, $pagesize, 'id');
        return array('list' => $list, 'total' => $total);
    }

    /**
     * 下拉选项 [id => name]
     * @return array
     */
    public static function get_options() {
        return CacheHelper::remember('cat_options', 3600, function () {
            $rows = db_find(self::$table, array('enable' => 1), array('rank' => 1, 'id' => 1), 1, 500, 'id');
            $options = array();
            if ($rows) {
                foreach ($rows as $row) {
                    $options[$row['id']] = $row['name'];
                }
            }
            return $options;
        }, self::$plugin);
    }
}
