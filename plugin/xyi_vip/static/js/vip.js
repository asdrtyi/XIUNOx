/*!
 * XYI VIP Plugin - Frontend JS
 * Native JS (no jQuery), htmx 4 compatible.
 * Features: red-name coloring, auto-renew toggle, package card interaction.
 */
(function(){
	'use strict';

	var I18N = window.XYI_VIP_I18N || {
		renew_updated: '自动续费设置已更新',
		renew_err: '更新自动续费设置失败'
	};

	var CONFIG = window.XYI_VIP_CONFIG || {};

	/**
	 * Build a plugin URL.
	 * Prefers injected config (window.XYI_VIP_CONFIG), then XN.url, then .htm fallback.
	 */
	function buildUrl(action){
		var key = action + 'Url';
		if(CONFIG && CONFIG[key]){
			return CONFIG[key];
		}
		if(typeof XN !== 'undefined' && typeof XN.url === 'function'){
			return XN.url('vip-' + action);
		}
		// Xiuno default URL suffix fallback
		return 'vip-' + action + '.htm';
	}

	/**
	 * Retrieve CSRF token from cookie or meta tag.
	 */
	function getCsrfToken(){
		var match = document.cookie.match(/(?:^|;\s*)bbs_csrf=([^;]+)/);
		if(match){
			try { return decodeURIComponent(match[1]); } catch(e){ return match[1]; }
		}
		var meta = document.querySelector('meta[name="csrf-token"]');
		if(meta){
			return meta.getAttribute('content') || '';
		}
		return '';
	}

	/**
	 * Apply VIP red-name coloring and level icons to all [data-uid] elements.
	 * Fetches the VIP map from the server, then styles matching elements.
	 * PC and mobile both use querySelectorAll (class selectors cover dual templates).
	 */
	function applyVipNames(){
		try {
			fetch(buildUrl('online'), {credentials: 'same-origin'})
				.then(function(res){ return res.json(); })
				.then(function(map){
					if(!map || typeof map !== 'object'){ return; }
					applyVipMap(map);
				})
				.catch(function(){ /* silent fail - red name is non-critical */ });
		} catch(e){
			/* silent fail */
		}
	}

	/**
	 * Apply the VIP map to all matching DOM elements.
	 */
	function applyVipMap(map){
		var nodes = document.querySelectorAll('[data-uid]');
		if(!nodes || nodes.length === 0){ return; }
		for(var i = 0; i < nodes.length; i++){
			applyVipToNode(nodes[i], map);
		}
	}

	/**
	 * Apply VIP styling to a single element if it matches the map.
	 * Uses textContent/createElement (no innerHTML with user input).
	 */
	function applyVipToNode(el, map){
		var uid = el.getAttribute('data-uid');
		if(!uid || !map[uid]){ return; }
		var info = map[uid];

		// Add VIP name class and color
		el.classList.add('xyi-vip-name');
		if(info.color){
			el.style.color = info.color;
		}

		// Append level icon (avoid duplicate append)
		if(info.icon && !el.querySelector('.xyi-vip-icon')){
			var icon = document.createElement('i');
			var iconCls = info.icon;
			// Ensure 'ti ' base class prefix
			if(iconCls.indexOf('ti ') !== 0){
				iconCls = 'ti ' + iconCls;
			}
			icon.className = iconCls + ' xyi-vip-icon';
			icon.setAttribute('aria-hidden', 'true');
			el.appendChild(document.createTextNode(' '));
			el.appendChild(icon);
		}
	}

	/**
	 * Initialize auto-renew toggle.
	 * Sends fetch POST with X-CSRF-TOKEN header on change.
	 */
	function initAutoRenew(){
		var checkbox = document.querySelector('[name="auto_renew"]');
		if(!checkbox || checkbox.dataset.xyiVipInit){ return; }
		checkbox.dataset.xyiVipInit = '1';

		checkbox.addEventListener('change', function(){
			var val = checkbox.checked ? 1 : 0;
			var data = new FormData();
			data.append('auto_renew', val);

			var headers = {};
			var token = getCsrfToken();
			if(token){
				headers['X-CSRF-TOKEN'] = token;
			}

			fetch(buildUrl('pay'), {
				method: 'POST',
				body: data,
				credentials: 'same-origin',
				headers: headers
			})
			.then(function(res){ return res.json(); })
			.then(function(res){
				var ok = res && res.code === 0;
				if(typeof XN !== 'undefined' && XN.toast){
					XN.toast(ok ? I18N.renew_updated : I18N.renew_err);
				}
				// Revert checkbox on failure
				if(!ok){
					checkbox.checked = !checkbox.checked;
				}
			})
			.catch(function(){
				if(typeof XN !== 'undefined' && XN.toast){
					XN.toast(I18N.renew_err);
				}
				checkbox.checked = !checkbox.checked;
			});
		});
	}

	/**
	 * Initialize package card interactions.
	 * Disabled buy buttons are prevented from navigation.
	 */
	function initPackageCards(){
		var cards = document.querySelectorAll('.xyi-vip-package-card');
		for(var i = 0; i < cards.length; i++){
			var btn = cards[i].querySelector('.xyi-vip-buy-btn');
			if(btn && btn.classList.contains('disabled')){
				(function(b){
					b.addEventListener('click', function(e){ e.preventDefault(); });
				})(btn);
			}
		}
	}

	function init(){
		applyVipNames();
		initAutoRenew();
		initPackageCards();
	}

	if(document.readyState === 'loading'){
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
