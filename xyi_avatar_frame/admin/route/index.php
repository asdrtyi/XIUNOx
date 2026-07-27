<?php
!defined('DEBUG') AND exit('Access Denied');

/**
 * 后台头像框中心统一入口
 * URL 模式：
 *   admin-xyi_avatar_frame_admin.htm                  -> 默认 frame 列表
 *   admin-xyi_avatar_frame_admin-{action}.htm         -> 各子页面
 *   admin-xyi_avatar_frame_admin-{action}-{id}.htm    -> 带 id 的子页面
 *
 * action: frame / category / grant / application / order / template / permission / stats
 */

// 权限检查：仅管理员组
if ($gid != 1 && $gid != 2) {
    message(-1, '无权限');
}

$action = param(1, 'frame');

// 后台导航高亮
$xyi_af_active = $action;

/* ============ 头像框管理 ============ */
if ($action == 'frame') {
    $op = param('op');
    if ($method == 'POST') {
        CsrfService::check();
        if ($op == 'save') {
            $frame_id = param('frame_id', 0);
            $arr = array(
                'name' => param('name'),
                'description' => param('description'),
                'preview_url' => param('preview_url'),
                'material_url' => param('material_url'),
                'cid' => param('cid', 0),
                'obtain_methods' => param('obtain_methods', array()),
                'credits_price' => param('credits_price', 0),
                'stock' => param('stock', -1),
                'limit_per_user' => param('limit_per_user', 0),
                'level_required' => param('level_required', 0),
                'valid_days' => param('valid_days', 0),
                'auto_reclaim' => param('auto_reclaim', 0) ? 1 : 0,
                'shelf_start' => param('shelf_start', 0),
                'shelf_end' => param('shelf_end', 0),
                'sort' => param('sort', 0),
                'enable' => param('enable', 0) ? 1 : 0,
            );
            if (empty($arr['name'])) message(1, '请填写名称');
            if ($frame_id > 0) {
                XyiAvatarFrameService::frameUpdate($frame_id, $arr);
            } else {
                $frame_id = XyiAvatarFrameService::frameCreate($arr);
            }
            message(0, lang('xyi_avatar_frame_save_success'));
        } elseif ($op == 'delete') {
            $frame_id = param('frame_id', 0);
            XyiAvatarFrameService::frameDelete($frame_id);
            message(0, lang('xyi_avatar_frame_save_success'));
        } elseif ($op == 'toggle') {
            $frame_id = param('frame_id', 0);
            $enable = param('enable', 0);
            XyiAvatarFrameService::frameToggle($frame_id, $enable);
            message(0, lang('xyi_avatar_frame_save_success'));
        }
        message(-1, 'op error');
    }

    $do = param(2, 'list');
    if ($do == 'edit') {
        $frame_id = param(3, 0);
        $frame = $frame_id ? XyiAvatarFrameService::frameGet($frame_id) : array();
        $categories = XyiAvatarFrameService::categoryList(FALSE);
        include _include(ADMIN_PATH.'view/htm/header.inc.htm');
        include _include(APP_PATH.'plugin/xyi_avatar_frame/admin/view/htm/frame_edit.htm');
        include _include(ADMIN_PATH.'view/htm/footer.inc.htm');
        exit;
    }

    // 列表
    $page = max(1, intval(param('page', 1)));
    $pagesize = 20;
    $keyword = param('keyword');
    $cond = array();
    if (!empty($keyword)) {
        $cond['name'] = array('LIKE' => '%'.$keyword.'%');
    }
    $cid = param('cid', 0);
    if ($cid) $cond['cid'] = intval($cid);
    $frames = XyiAvatarFrameService::frameList($cond, $page, $pagesize);
    $total = XyiAvatarFrameService::frameCount($cond);
    $pagination = pagination(url('admin-xyi_avatar_frame_admin-frame').'?page={page}', $total, $page, $pagesize);
    $categories = XyiAvatarFrameService::categoryList(FALSE);
    include _include(ADMIN_PATH.'view/htm/header.inc.htm');
    include _include(APP_PATH.'plugin/xyi_avatar_frame/admin/view/htm/frame_list.htm');
    include _include(ADMIN_PATH.'view/htm/footer.inc.htm');
    exit;
}

/* ============ 分类管理 ============ */
if ($action == 'category') {
    if ($method == 'POST') {
        CsrfService::check();
        $op = param('op');
        if ($op == 'save') {
            $cid = param('cid', 0);
            $arr = array(
                'name' => param('name'),
                'sort' => param('sort', 0),
                'enable' => param('enable', 0) ? 1 : 0,
            );
            if (empty($arr['name'])) message(1, '请填写分类名称');
            if ($cid > 0) {
                XyiAvatarFrameService::categoryUpdate($cid, $arr);
            } else {
                XyiAvatarFrameService::categoryCreate($arr['name'], $arr['sort'], $arr['enable']);
            }
            message(0, lang('xyi_avatar_frame_save_success'));
        } elseif ($op == 'delete') {
            $cid = param('cid', 0);
            $ok = XyiAvatarFrameService::categoryDelete($cid);
            if (!$ok) message(1, '该分类下还有头像框，不能删除');
            message(0, lang('xyi_avatar_frame_save_success'));
        }
        message(-1, 'op error');
    }
    $categories = XyiAvatarFrameService::categoryList(FALSE);
    include _include(ADMIN_PATH.'view/htm/header.inc.htm');
    include _include(APP_PATH.'plugin/xyi_avatar_frame/admin/view/htm/category_list.htm');
    include _include(ADMIN_PATH.'view/htm/footer.inc.htm');
    exit;
}

/* ============ 手动授予 ============ */
if ($action == 'grant') {
    if ($method == 'POST') {
        CsrfService::check();
        $op = param('op');
        if ($op == 'search') {
            $keyword = param('keyword');
            if (empty($keyword)) message(0, array('list' => array()));
            $users = user_find(array('username' => array('LIKE' => '%'.$keyword.'%')), array(), 1, 10);
            $list = array();
            foreach ($users as $u) {
                $list[] = array(
                    'uid' => $u['uid'],
                    'username' => $u['username'],
                    'display_name' => $u['display_name'],
                    'avatar_url' => $u['avatar_url'],
                );
            }
            message(0, array('list' => $list));
        } elseif ($op == 'grant') {
            $frame_id = param('frame_id', 0);
            $uids = param('uids');
            $reason = param('reason');
            $validDays = param('valid_days', 0);
            $uidArr = array_filter(array_map('intval', explode(',', $uids)));
            if (empty($uidArr) || $frame_id <= 0) message(1, '参数错误');
            $success = array();
            $fail = array();
            $frame = XyiAvatarFrameService::frameGet($frame_id);
            foreach ($uidArr as $tuid) {
                $res = XyiAvatarFrameService::grantFrame($tuid, $frame_id, 'manual', $reason, $validDays);
                if ($res['code'] == 0) {
                    $success[] = $tuid;
                    // 发送获得通知
                    if ($frame) {
                        XyiAvatarFrameNotifyService::notifyGrant($tuid, $frame['name'], $frame_id, $res['expire_at']);
                    }
                } else {
                    $fail[] = $tuid.': '.$res['message'];
                }
            }
            message(0, array('success' => $success, 'fail' => $fail));
        } elseif ($op == 'revoke') {
            $uid = param('uid', 0);
            $frame_id = param('frame_id', 0);
            $reason = param('reason', '管理员手动回收');
            $frame = XyiAvatarFrameService::frameGet($frame_id);
            XyiAvatarFrameService::reclaimFrame($uid, $frame_id, $reason);
            if ($frame) {
                XyiAvatarFrameNotifyService::notifyReclaim($uid, $frame['name'], $frame_id, $reason);
            }
            message(0, lang('xyi_avatar_frame_save_success'));
        }
        message(-1, 'op error');
    }
    $frames = XyiAvatarFrameService::frameList(array('enable' => 1), 1, 100);
    include _include(ADMIN_PATH.'view/htm/header.inc.htm');
    include _include(APP_PATH.'plugin/xyi_avatar_frame/admin/view/htm/grant.htm');
    include _include(ADMIN_PATH.'view/htm/footer.inc.htm');
    exit;
}

/* ============ 申请审核 ============ */
if ($action == 'application') {
    if ($method == 'POST') {
        CsrfService::check();
        $op = param('op');
        if ($op == 'review') {
            $app_id = param('app_id', 0);
            $pass = param('pass', 0);
            $admin_reason = param('admin_reason');
            $res = XyiAvatarFrameService::applicationReview($app_id, $pass, $admin_reason, $uid);
            if ($res['code'] != 0) message(1, $res['message']);
            message(0, lang('xyi_avatar_frame_save_success'));
        }
        message(-1, 'op error');
    }
    $status = param(2, '');
    $page = max(1, intval(param('page', 1)));
    $pagesize = 20;
    $cond = array();
    if ($status !== 'all' && $status !== '') {
        $cond['status'] = intval($status);
    }
    $apps = XyiAvatarFrameService::applicationList($cond, $page, $pagesize);
    $total = XyiAvatarFrameService::applicationCount($cond);
    $pagination = pagination(url('admin-xyi_avatar_frame_admin-application').'?page={page}', $total, $page, $pagesize);
    // 关联用户与头像框
    $uidList = $frameIdList = array();
    foreach ($apps as $a) {
        $uidList[$a['uid']] = 1;
        $frameIdList[$a['frame_id']] = 1;
    }
    $users = $uidList ? user_find_by_uids(implode(',', array_keys($uidList))) : array();
    $usersById = array();
    foreach ($users as $u) $usersById[$u['uid']] = $u;
    $framesById = array();
    foreach ($frameIdList as $fid => $_) {
        $f = XyiAvatarFrameService::frameGet($fid);
        if ($f) $framesById[$fid] = $f;
    }
    include _include(ADMIN_PATH.'view/htm/header.inc.htm');
    include _include(APP_PATH.'plugin/xyi_avatar_frame/admin/view/htm/application_list.htm');
    include _include(ADMIN_PATH.'view/htm/footer.inc.htm');
    exit;
}

/* ============ 订单管理 ============ */
if ($action == 'order') {
    $page = max(1, intval(param('page', 1)));
    $pagesize = 20;
    $cond = array();
    $orders = XyiAvatarFrameService::orderList($cond, $page, $pagesize);
    $total = XyiAvatarFrameService::orderCount($cond);
    $pagination = pagination(url('admin-xyi_avatar_frame_admin-order').'?page={page}', $total, $page, $pagesize);
    $uidList = $frameIdList = array();
    foreach ($orders as $o) {
        $uidList[$o['uid']] = 1;
        $frameIdList[$o['frame_id']] = 1;
    }
    $users = $uidList ? user_find_by_uids(implode(',', array_keys($uidList))) : array();
    $usersById = array();
    foreach ($users as $u) $usersById[$u['uid']] = $u;
    $framesById = array();
    foreach ($frameIdList as $fid => $_) {
        $f = XyiAvatarFrameService::frameGet($fid);
        if ($f) $framesById[$fid] = $f;
    }
    include _include(ADMIN_PATH.'view/htm/header.inc.htm');
    include _include(APP_PATH.'plugin/xyi_avatar_frame/admin/view/htm/order_list.htm');
    include _include(ADMIN_PATH.'view/htm/footer.inc.htm');
    exit;
}

/* ============ 通知模板 ============ */
if ($action == 'template') {
    if ($method == 'POST') {
        CsrfService::check();
        $s = XyiAvatarFrameService::getSettings();
        $templates = $s['templates'];
        foreach (array('grant', 'reclaim', 'apply_reject', 'apply_pass', 'expire_remind') as $type) {
            $title = param('tpl_'.$type.'_title');
            $content = param('tpl_'.$type.'_content');
            if ($title !== NULL) $templates[$type]['title'] = $title;
            if ($content !== NULL) $templates[$type]['content'] = $content;
        }
        $s['templates'] = $templates;
        XyiAvatarFrameService::saveSettings($s);
        message(0, lang('xyi_avatar_frame_save_success'));
    }
    $templates = XyiAvatarFrameService::getSettings()['templates'];
    include _include(ADMIN_PATH.'view/htm/header.inc.htm');
    include _include(APP_PATH.'plugin/xyi_avatar_frame/admin/view/htm/template.htm');
    include _include(ADMIN_PATH.'view/htm/footer.inc.htm');
    exit;
}

/* ============ 权限设置 ============ */
if ($action == 'permission') {
    if ($method == 'POST') {
        CsrfService::check();
        $s = XyiAvatarFrameService::getSettings();
        $s['enabled'] = param('enabled', 0) ? 1 : 0;
        $s['default_frame'] = param('default_frame', 0);
        $s['buy_gids'] = param('buy_gids', array());
        $s['apply_gids'] = param('apply_gids', array());
        $s['view_gids'] = param('view_gids', array());
        $s['apply_daily_limit'] = param('apply_daily_limit', 3);
        $s['expire_remind_days'] = param('expire_remind_days', 3);
        $s['credits_field'] = param('credits_field', 'credits');
        XyiAvatarFrameService::saveSettings($s);
        message(0, lang('xyi_avatar_frame_save_success'));
    }
    $s = XyiAvatarFrameService::getSettings();
    // 用户组列表
    $grouplist = group_find();
    include _include(ADMIN_PATH.'view/htm/header.inc.htm');
    include _include(APP_PATH.'plugin/xyi_avatar_frame/admin/view/htm/permission.htm');
    include _include(ADMIN_PATH.'view/htm/footer.inc.htm');
    exit;
}

/* ============ 数据统计 ============ */
if ($action == 'stats') {
    $stats = XyiAvatarFrameService::stats();
    $wearRank = XyiAvatarFrameService::wearRank(10);
    include _include(ADMIN_PATH.'view/htm/header.inc.htm');
    include _include(APP_PATH.'plugin/xyi_avatar_frame/admin/view/htm/stats.htm');
    include _include(ADMIN_PATH.'view/htm/footer.inc.htm');
    exit;
}

message(-1, 'action error');
