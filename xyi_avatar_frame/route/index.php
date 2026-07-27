<?php
!defined('DEBUG') AND exit('Access Denied');

/**
 * 前台头像框中心统一入口
 * URL 模式：
 *   xyi_avatar_frame.htm                 -> 默认商城
 *   xyi_avatar_frame-shop.htm            -> 商城
 *   xyi_avatar_frame-shop-{page}.htm     -> 商城分页
 *   xyi_avatar_frame-my.htm              -> 我的头像框
 * POST: op=buy/apply/wear/unwear
 */

$action = param(1, 'shop');

// 权限检查
$xyi_af_settings = XyiAvatarFrameService::getSettings();
if (!XyiAvatarFrameService::isEnabled()) {
    message(-1, lang('xyi_avatar_frame_no_permission'));
}
$xyi_af_viewable = empty($xyi_af_settings['view_gids']) || in_array($gid, $xyi_af_settings['view_gids']);
if (!$xyi_af_viewable) {
    message(-1, lang('xyi_avatar_frame_no_permission'));
}

if ($method == 'POST') {
    // index.inc.php 已对非 GET 请求统一 CsrfService::check()
    $op = param('op');
    if ($op == 'buy') {
        $xyi_af_canBuy = empty($xyi_af_settings['buy_gids']) || in_array($gid, $xyi_af_settings['buy_gids']);
        if (!$xyi_af_canBuy) {
            message(1, lang('xyi_avatar_frame_no_buy_permission'));
        }
        if (!$uid) message(-1, lang('login_required'));
        $frame_id = param('frame_id', 0);
        $res = XyiAvatarFrameService::buyFrame($uid, $frame_id);
        if ($res['code'] != 0) {
            message(1, $res['message']);
        }
        $frame = XyiAvatarFrameService::frameGet($frame_id);
        XyiAvatarFrameNotifyService::notifyGrant($uid, $frame['name'], $frame_id, $res['expire_at']);
        message(0, lang('xyi_avatar_frame_buy_success'));
    } elseif ($op == 'apply') {
        $xyi_af_canApply = empty($xyi_af_settings['apply_gids']) || in_array($gid, $xyi_af_settings['apply_gids']);
        if (!$xyi_af_canApply) {
            message(1, lang('xyi_avatar_frame_no_apply_permission'));
        }
        if (!$uid) message(-1, lang('login_required'));
        $frame_id = param('frame_id', 0);
        $reason = param('reason');
        $res = XyiAvatarFrameService::applicationCreate($uid, $frame_id, $reason);
        if ($res['code'] != 0) {
            message(1, $res['message']);
        }
        message(0, lang('xyi_avatar_frame_apply_success'));
    } elseif ($op == 'wear') {
        if (!$uid) message(-1, lang('login_required'));
        $frame_id = param('frame_id', 0);
        $res = XyiAvatarFrameService::wearFrame($uid, $frame_id);
        if ($res['code'] != 0) {
            message(1, $res['message']);
        }
        message(0, lang('xyi_avatar_frame_wear_success'));
    } elseif ($op == 'unwear') {
        if (!$uid) message(-1, lang('login_required'));
        XyiAvatarFrameService::unwearFrame($uid);
        message(0, lang('xyi_avatar_frame_unwear_success'));
    }
    message(-1, 'action error');
}

/* ============ GET 视图 ============ */

// 商城列表
if ($action == 'shop' || $action == '') {
    $page = param(2, 1) ?: max(1, intval(param('page', 1)));
    $pagesize = 12;
    $cid = param('cid', 0);
    $cond = array('enable' => 1);
    if ($cid) $cond['cid'] = intval($cid);
    $frames = XyiAvatarFrameService::frameList($cond, $page, $pagesize);
    $total = XyiAvatarFrameService::frameCount($cond);
    $pagination = pagination(url('xyi_avatar_frame-shop-{page}'), $total, $page, $pagesize);
    $categories = XyiAvatarFrameService::categoryList(TRUE);
    $myFrames = $uid ? XyiAvatarFrameService::getUserFrames($uid) : array();
    $myFrameIds = array();
    foreach ($myFrames as $mf) $myFrameIds[$mf['frame_id']] = 1;
    $header['title'] = lang('xyi_avatar_frame_shop');
    include _include(APP_PATH.'plugin/xyi_avatar_frame/view/htm/shop.htm');
    exit;
}

// 我的头像框
if ($action == 'my') {
    if (!$uid) {
        message(-1, lang('login_required'));
    }
    $myFrames = XyiAvatarFrameService::getUserFrames($uid, FALSE);
    $wornFrame = XyiAvatarFrameService::getWornFrame($uid);
    $header['title'] = lang('xyi_avatar_frame_my_nav');
    include _include(APP_PATH.'plugin/xyi_avatar_frame/view/htm/my.htm');
    exit;
}

message(-1, 'action error');
