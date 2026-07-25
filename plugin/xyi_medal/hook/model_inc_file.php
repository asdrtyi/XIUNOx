<?php exit;
// xyi_medal 勋章中心 - 注册 Service 到 model 加载列表
// 插件启用状态由框架在 hook 触发前检查，此处直接追加文件列表
$model_files[] = APP_PATH.'plugin/xyi_medal/model/MedalCategoryService.php';
$model_files[] = APP_PATH.'plugin/xyi_medal/model/MedalService.php';
$model_files[] = APP_PATH.'plugin/xyi_medal/model/MedalUserService.php';
$model_files[] = APP_PATH.'plugin/xyi_medal/model/MedalApplyService.php';
$model_files[] = APP_PATH.'plugin/xyi_medal/model/MedalOrderService.php';
$model_files[] = APP_PATH.'plugin/xyi_medal/model/MedalNotifyService.php';
