<?php exit;
// hook/avatar_component_frame.php
// 头像框渲染钩子：在头像图片上层叠加头像框
// $data 字段：uid / gid / size / avatar_url / frame_html
if (!empty($data['uid'])) {
    $wornFrame = XyiAvatarFrameService::getWornFrame($data['uid']);
    if (!empty($wornFrame) && !empty($wornFrame['frame_id'])) {
        $frame = XyiAvatarFrameService::frameGet($wornFrame['frame_id']);
        if (!empty($frame) && !empty($frame['material_url'])) {
            $materialUrl = $frame['material_url'];
            $frameName = $frame['name'];
            $frameDesc = $frame['description'];
            $grantTime = $wornFrame['grant_time'];
            $expireAt = $wornFrame['expire_at'];
            $expireText = $expireAt > 0 ? date('Y-m-d', $expireAt) : '永久';
            $grantText = date('Y-m-d', $grantTime);
            $tooltip = $frameName.'|'.$frameDesc.'|获得时间：'.$grantText.'|有效期至：'.$expireText;
            // 通过 data- 属性传给前端 JS，由 JS 渲染头像框图层
            $data['frame_html'] = '<div class="xyi-avatar-frame-layer" '
                .'data-frame-url="'.esc_attr($materialUrl).'" '
                .'data-frame-tooltip="'.esc_attr($tooltip).'" '
                .'data-frame-id="'.intval($frame['frame_id']).'" '
                .'aria-label="'.esc_attr($frameName).'"></div>';
        }
    }
}
