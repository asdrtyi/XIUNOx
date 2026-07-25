<?php
// xyi_medal 勋章中心 - 图标上传接口
// POST only，返回 JSON
CsrfService::check();
if (empty($_FILES['file']) || !is_array($_FILES['file'])) {
	message(1, '请选择文件');
}
$result = MedalService::upload_icon($_FILES['file']);
$url = isset($result[0]) ? $result[0] : '';
$errmsg = isset($result[1]) ? $result[1] : '上传失败';
if ($url === '') {
	message(1, $errmsg);
}
message(0, '', array('url' => $url));
