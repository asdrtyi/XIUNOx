<?php
!defined('DEBUG') AND exit('Access Denied');

$action = param(1, 'list');

// VIP 中心、确认页、支付、结果页需要登录；
// online（红名JS公开端点）和 callback（第三方支付回调）无需登录态。
if($action !== 'online' && $action !== 'callback'){
	user_login_check();
}

switch($action){

	case 'list': default:
		// VIP 中心页
		$vip = XyiVipService::get_vip($uid);
		if(empty($vip)){
			$vip = array('level' => 0, 'growth' => 0, 'expire' => 0, 'auto_renew' => 0);
		}
		$level = intval(isset($vip['level']) ? $vip['level'] : 0);
		$growth = intval(isset($vip['growth']) ? $vip['growth'] : 0);
		$levels = XyiVipService::get_level_config(0);
		$packages = XyiVipService::get_packages();

		// 当前等级信息
		$current_level_info = isset($levels[$level]) ? $levels[$level] : null;

		// 下一级门槛与进度百分比
		$next_level = $level + 1;
		$next_level_info = isset($levels[$next_level]) ? $levels[$next_level] : null;
		$current_threshold = ($current_level_info && isset($current_level_info['threshold'])) ? intval($current_level_info['threshold']) : 0;
		$next_threshold = ($next_level_info && isset($next_level_info['threshold'])) ? intval($next_level_info['threshold']) : 0;

		if($next_level_info && $next_threshold > $current_threshold){
			$remaining = max(0, $next_threshold - $growth);
			$progress = min(100, max(0, round(($growth - $current_threshold) / ($next_threshold - $current_threshold) * 100)));
		} else {
			// 已达最高级或无下一级配置
			$remaining = 0;
			$progress = 100;
		}

		$is_active = XyiVipService::is_active($uid);
		$expire_text = ($is_active && !empty($vip['expire'])) ? date('Y-m-d', $vip['expire']) : '未开通';
		$auto_renew = !empty($vip['auto_renew']) ? 1 : 0;

		$header['title'] = 'VIP会员中心';
		include _include(APP_PATH.'plugin/xyi_vip/view/htm/vip_index.htm');
		break;

	case 'confirm':
		// 支付确认页（GET）
		$package_id = param(2, 0);
		$packages = XyiVipService::get_packages();
		$package = isset($packages[$package_id]) ? $packages[$package_id] : array();
		if(empty($package)){
			message(-1, '套餐不存在');
		}
		$pay_config = setting_get('xyi_vip_pay');
		$credit_ratio = isset($pay_config['credit_ratio']) ? floatval($pay_config['credit_ratio']) : 1;
		$credit_cost = intval(isset($package['price']) ? $package['price'] : 0) * $credit_ratio;

		$header['title'] = '确认支付';
		include _include(APP_PATH.'plugin/xyi_vip/view/htm/vip_pay.htm');
		break;

	case 'pay':
		// 支付处理（POST）
		CsrfService::check();
		$package_id = param('package_id', 0);

		// 自动续费开关切换（无 package_id 时单独处理）
		if(!$package_id){
			$auto_renew_val = param('auto_renew', -1);
			if($auto_renew_val !== -1){
				$new_val = $auto_renew_val ? 1 : 0;
				// 直接更新 auto_renew 字段（核心 db_update，表名不含前缀）
				db_update('xyi_vip_user', array('uid' => $uid), array('auto_renew' => $new_val));
				message(0, '已更新自动续费设置');
			}
			message(-1, '请选择套餐');
		}

		$pay_method = param('pay_method', 'credit');

		// 校验套餐存在且已启用
		$packages = XyiVipService::get_packages();
		$package = isset($packages[$package_id]) ? $packages[$package_id] : array();
		if(empty($package)){
			message(-1, '套餐不存在');
		}
		if(empty($package['enabled'])){
			message(-1, '该套餐未启用');
		}

		// 校验用户组是否允许购买
		$rule = setting_get('xyi_vip_rule');
		$allowed_groups = isset($rule['allowed_groups']) ? $rule['allowed_groups'] : array();
		if(!empty($allowed_groups) && !in_array($user['gid'], $allowed_groups)){
			message(-1, '您的用户组暂不支持购买 VIP');
		}

		// 创建订单
		$order = XyiVipOrderService::create_order($uid, $package_id, $pay_method);

		if($pay_method === 'credit'){
			$ok = XyiVipOrderService::pay_with_credits($order['order_no']);
			if($ok){
				message(0, '支付成功', array('redirect_url' => url('vip-result-'.$order['order_no'])));
			} else {
				message(-1, '支付失败，积分不足或系统异常');
			}
		} else {
			message(-1, '暂不支持该支付方式');
		}
		break;

	case 'result':
		// 支付结果页（无需单独模板，直接 message 展示）
		$order_no = param(2, '');
		$order = XyiVipOrderService::get_order($order_no);
		if(empty($order)){
			message(-1, '订单不存在');
		}
		if($order['uid'] != $uid){
			message(-1, '无权查看该订单');
		}
		// status: 0=未支付 1=已支付 2=已失败/取消
		if(isset($order['status']) && $order['status'] == 1){
			message(0, '支付成功，VIP 已开通/续费', array('redirect_url' => url('vip')));
		} else {
			message(-1, '支付未完成', array('redirect_url' => url('vip')));
		}
		break;

	case 'callback':
		// 第三方支付回调骨架
		$order_no = param('order_no', '');
		$pay_method = param('pay_method', '');
		// TODO: 校验第三方签名（占位，接入时实现）
		// if(!verify_thirdparty_signature()){ exit('fail'); }
		if(empty($order_no)){
			exit('fail');
		}
		$ok = XyiVipOrderService::complete_order($order_no, $pay_method);
		echo $ok ? 'success' : 'fail';
		exit;
		break;

	case 'online':
		// 返回当前有效 VIP 用户的 {uid:{level,color,icon}} JSON，供红名 JS 使用。
		// 简化处理：返回所有有效 VIP（到期时间大于当前、等级>0），不区分在线状态，
		// 上限 200 条。红名 JS 拿到后对页面 [data-uid] 元素着色。
		$vip_users = db_find('xyi_vip_user', array('expire' => array('>' => time()), 'level' => array('>' => 0)), array(), 1, 200, 'uid');
		$levels = XyiVipService::get_level_config(0);
		$map = array();
		foreach($vip_users as $a_uid => $row){
			$lvl = intval($row['level']);
			$cfg = isset($levels[$lvl]) ? $levels[$lvl] : array();
			$map[$a_uid] = array(
				'level' => $lvl,
				'color' => isset($cfg['color']) ? $cfg['color'] : '',
				'icon'  => isset($cfg['icon']) ? $cfg['icon'] : '',
			);
		}
		header('Content-Type: application/json');
		echo json_encode($map);
		exit;
		break;
}
