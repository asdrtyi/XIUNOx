/* 头像框中心 - 全局 JS */
/* 渲染头像框图层、悬浮浮层、表单交互（无 jQuery/Alpine，仅原生 JS） */
(function () {
    'use strict';

    var I18N = window.XYI_AVATAR_FRAME_I18N || {
        frameTitle: '头像框',
        obtain: '获得时间',
        expire: '有效期至',
        desc: '描述'
    };

    /* ============ 头像框图层渲染 ============ */
    function renderFrameLayer(el) {
        var url = el.getAttribute('data-frame-url');
        if (!url) return;
        // 将 data-frame-url 渲染为背景图，保证图层覆盖整个头像容器
        el.style.backgroundImage = 'url("' + url + '")';
    }

    function renderAllFrameLayers(root) {
        root = root || document;
        var layers = root.querySelectorAll('.xyi-avatar-frame-layer[data-frame-url]');
        for (var i = 0; i < layers.length; i++) {
            if (!layers[i].getAttribute('data-xyi-rendered')) {
                renderFrameLayer(layers[i]);
                layers[i].setAttribute('data-xyi-rendered', '1');
            }
        }
    }

    /* ============ 浮层提示 ============ */
    var tooltipEl = null;
    var currentTooltipTarget = null;

    function ensureTooltipEl() {
        if (tooltipEl) return tooltipEl;
        tooltipEl = document.createElement('div');
        tooltipEl.className = 'xyi-avatar-frame-tooltip';
        tooltipEl.setAttribute('role', 'tooltip');
        document.body.appendChild(tooltipEl);
        return tooltipEl;
    }

    function showTooltip(target) {
        var tooltipData = target.getAttribute('data-frame-tooltip');
        if (!tooltipData) return;
        var parts = tooltipData.split('|');
        var html = '';
        if (parts[0]) html += '<div class="xyi-avatar-frame-tooltip-title">' + escapeHtml(parts[0]) + '</div>';
        if (parts[1]) html += '<div class="xyi-avatar-frame-tooltip-row">' + escapeHtml(parts[1]) + '</div>';
        if (parts[2]) html += '<div class="xyi-avatar-frame-tooltip-row"><strong>' + escapeHtml(I18N.obtain) + '：</strong>' + escapeHtml(parts[2].replace(/^.*：/, '')) + '</div>';
        if (parts[3]) html += '<div class="xyi-avatar-frame-tooltip-row"><strong>' + escapeHtml(I18N.expire) + '：</strong>' + escapeHtml(parts[3].replace(/^.*：/, '')) + '</div>';
        var el = ensureTooltipEl();
        el.innerHTML = html;
        el.classList.add('show');
        positionTooltip(target);
        currentTooltipTarget = target;
    }

    function positionTooltip(target) {
        if (!tooltipEl || !target) return;
        var rect = target.getBoundingClientRect();
        var tipRect = tooltipEl.getBoundingClientRect();
        var top = rect.top - tipRect.height - 8 + window.scrollY;
        var left = rect.left + (rect.width / 2) - (tipRect.width / 2) + window.scrollX;
        // 防止超出视口
        if (top < 0 + window.scrollY) top = rect.bottom + 8 + window.scrollY;
        if (left < 8 + window.scrollX) left = 8 + window.scrollX;
        if (left + tipRect.width > window.innerWidth + window.scrollX - 8) {
            left = window.innerWidth + window.scrollX - tipRect.width - 8;
        }
        tooltipEl.style.top = top + 'px';
        tooltipEl.style.left = left + 'px';
    }

    function hideTooltip() {
        if (tooltipEl) tooltipEl.classList.remove('show');
        currentTooltipTarget = null;
    }

    function escapeHtml(s) {
        if (s == null) return '';
        return String(s).replace(/[&<>"']/g, function (c) {
            return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c];
        });
    }

    /* ============ 事件绑定 ============ */
    function bindFrameLayerEvents() {
        // 鼠标悬停显示浮层（事件委托）
        document.addEventListener('mouseover', function (e) {
            var t = e.target.closest ? e.target.closest('.xyi-avatar-frame-layer[data-frame-tooltip]') : null;
            if (t) {
                showTooltip(t);
            }
        });
        document.addEventListener('mouseout', function (e) {
            var t = e.target.closest ? e.target.closest('.xyi-avatar-frame-layer[data-frame-tooltip]') : null;
            if (t && currentTooltipTarget === t) {
                hideTooltip();
            }
        });
        document.addEventListener('mousemove', function () {
            if (currentTooltipTarget) positionTooltip(currentTooltipTarget);
        });
        // 移动端点击切换浮层
        document.addEventListener('touchstart', function (e) {
            var t = e.target.closest ? e.target.closest('.xyi-avatar-frame-layer[data-frame-tooltip]') : null;
            if (t) {
                if (currentTooltipTarget === t) hideTooltip();
                else showTooltip(t);
            }
        }, {passive: true});
    }

    /* ============ 商城/我的页面交互 ============ */
    function bindShopEvents() {
        // 申请 Modal
        var modalEl = document.getElementById('xyi-apply-modal');
        if (!modalEl) return;
        var modal = null;
        if (window.bootstrap && bootstrap.Modal) modal = new bootstrap.Modal(modalEl);

        // 点击申请按钮
        var applyButtons = document.querySelectorAll('[data-xyi-frame-apply]');
        for (var i = 0; i < applyButtons.length; i++) {
            applyButtons[i].addEventListener('click', function () {
                var id = this.getAttribute('data-xyi-frame-apply');
                var name = this.getAttribute('data-xyi-frame-name');
                document.getElementById('xyi-apply-frame-id').value = id;
                document.getElementById('xyi-apply-frame-name').textContent = name;
                if (modal) modal.show();
            });
        }

        // 购买表单：通过 XN.ajax 提交（避免整页刷新）
        var buyForms = document.querySelectorAll('form[data-xyi-frame-buy]');
        for (var j = 0; j < buyForms.length; j++) {
            buyForms[j].addEventListener('submit', function (e) {
                e.preventDefault();
                var form = this;
                var frameId = form.getAttribute('data-xyi-frame-buy');
                var frameName = form.querySelector('button[type=submit]') ? form.closest('.x-card').querySelector('h3') : null;
                if (!confirm('确定购买此头像框？')) return;
                if (window.XN && XN.submitFormAjax) {
                    XN.submitFormAjax(form, form.action, function (res) {
                        if (res.code === 0) {
                            XN.toast(res.message || '购买成功', 'success');
                            // 局部更新：将购买按钮替换为已拥有
                            var card = form.closest('.x-card');
                            if (card) {
                                var btnContainer = form.parentNode;
                                btnContainer.innerHTML = '<button type="button" class="btn btn-success btn-sm w-100" disabled><i class="ti ti-check me-1"></i>已拥有</button>';
                            }
                        } else {
                            XN.toast(res.message || '购买失败', 'danger');
                        }
                    });
                } else {
                    // 兜底：原生 fetch
                    var fd = new FormData(form);
                    fetch(form.action, {
                        method: 'POST',
                        body: new URLSearchParams(fd),
                        credentials: 'same-origin'
                    }).then(function (r) { return r.json(); }).then(function (res) {
                        if (res.code === 0) {
                            alert(res.message || '购买成功');
                            location.reload();
                        } else {
                            alert(res.message || '购买失败');
                        }
                    }).catch(function (err) {
                        alert('请求失败：' + err.message);
                    });
                }
            });
        }

        // 佩戴/取消佩戴表单：原生提交（页面刷新以更新所有头像渲染）
        // 不做拦截，使用默认表单提交
    }

    /* ============ 初始化 ============ */
    function init() {
        renderAllFrameLayers();
        bindFrameLayerEvents();
        bindShopEvents();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

    // 暴露 API 供其他模块使用（如 htmx 局部刷新后重新渲染）
    window.XYI_AvatarFrame = {
        render: renderAllFrameLayers,
        showTooltip: showTooltip,
        hideTooltip: hideTooltip
    };
})();
