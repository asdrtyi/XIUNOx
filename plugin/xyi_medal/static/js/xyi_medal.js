/*!
 * xyi_medal 勋章中心 - 前端交互
 * 纯原生 JS 实现，无外部框架依赖
 * 悬浮提示 + 佩戴拖拽排序
 */
(function () {
    'use strict';

    var I18N = window.XYI_MEDAL_I18N || {
        medal: '勋章',
        grant_time: '获得时间',
        expire: '有效期',
        permanent: '永久',
        description: '描述'
    };

    /* ============== 悬浮提示 ============== */

    var tooltipEl = null;
    var tooltipHideTimer = null;
    var currentIcon = null;

    function ensureTooltipEl() {
        if (tooltipEl && tooltipEl.parentNode) {
            return tooltipEl;
        }
        tooltipEl = document.createElement('div');
        tooltipEl.className = 'xyi-medal-tooltip';
        tooltipEl.style.display = 'none';
        document.body.appendChild(tooltipEl);
        return tooltipEl;
    }

    function buildTooltipContent(icon) {
        var name = icon.getAttribute('data-medal-name') || I18N.medal;
        var brief = icon.getAttribute('data-medal-brief') || '';
        var granted = icon.getAttribute('data-granted') || '';
        var expire = icon.getAttribute('data-expire') || I18N.permanent;

        var html = '';
        html += '<div class="xyi-medal-tooltip-title">' + escapeHtml(name) + '</div>';
        if (brief) {
            html += '<div class="xyi-medal-tooltip-brief">' + escapeHtml(brief) + '</div>';
        }
        html += '<div class="xyi-medal-tooltip-row">';
        html += '<span class="xyi-medal-tooltip-label">' + escapeHtml(I18N.grant_time) + '</span>';
        html += '<span class="xyi-medal-tooltip-value">' + escapeHtml(granted) + '</span>';
        html += '</div>';
        html += '<div class="xyi-medal-tooltip-row">';
        html += '<span class="xyi-medal-tooltip-label">' + escapeHtml(I18N.expire) + '</span>';
        html += '<span class="xyi-medal-tooltip-value">' + escapeHtml(expire) + '</span>';
        html += '</div>';
        return html;
    }

    function escapeHtml(s) {
        if (s === null || s === undefined) {
            return '';
        }
        return String(s)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function positionTooltip(icon) {
        var el = ensureTooltipEl();
        var rect = icon.getBoundingClientRect();
        var tipRect = el.getBoundingClientRect();
        var margin = 8;

        var top = rect.top + window.scrollY + rect.height + margin;
        var left = rect.left + window.scrollX;

        // 右侧溢出 → 向左偏移
        var maxLeft = window.scrollX + document.documentElement.clientWidth - tipRect.width - margin;
        if (left > maxLeft) {
            left = maxLeft;
        }
        if (left < window.scrollX + margin) {
            left = window.scrollX + margin;
        }

        // 下方溢出 → 显示在图标上方
        var tipHeight = tipRect.height || 60;
        if (top + tipHeight > window.scrollY + document.documentElement.clientHeight - margin) {
            top = rect.top + window.scrollY - tipHeight - margin;
            if (top < window.scrollY + margin) {
                top = window.scrollY + margin;
            }
        }

        el.style.top = top + 'px';
        el.style.left = left + 'px';
    }

    function showTooltip(icon) {
        if (!icon || !icon.classList || !icon.classList.contains('xyi-medal-icon')) {
            return;
        }
        if (tooltipHideTimer) {
            clearTimeout(tooltipHideTimer);
            tooltipHideTimer = null;
        }
        currentIcon = icon;
        var el = ensureTooltipEl();
        el.innerHTML = buildTooltipContent(icon);
        el.style.display = 'block';
        positionTooltip(icon);
    }

    function hideTooltip() {
        if (tooltipEl) {
            tooltipEl.style.display = 'none';
        }
        currentIcon = null;
    }

    function findIcon(target) {
        if (!target || target.nodeType !== 1) {
            return null;
        }
        if (target.classList && target.classList.contains('xyi-medal-icon')) {
            return target;
        }
        if (target.closest) {
            return target.closest('.xyi-medal-icon');
        }
        return null;
    }

    // 鼠标悬浮（事件委托，支持动态插入的图标）
    document.addEventListener('mouseover', function (e) {
        var icon = findIcon(e.target);
        if (icon) {
            showTooltip(icon);
        }
    });

    document.addEventListener('mouseout', function (e) {
        var icon = findIcon(e.target);
        if (icon) {
            // 延迟隐藏，避免在图标与提示间移动时闪烁
            tooltipHideTimer = setTimeout(hideTooltip, 120);
        }
    });

    // 移动端触摸：点击图标显示/切换，点击其他位置隐藏
    document.addEventListener('touchstart', function (e) {
        var icon = findIcon(e.target);
        if (icon) {
            e.preventDefault();
            if (currentIcon === icon && tooltipEl && tooltipEl.style.display === 'block') {
                hideTooltip();
            } else {
                showTooltip(icon);
            }
        } else {
            // 点击非图标区域隐藏
            if (tooltipEl && tooltipEl.style.display === 'block') {
                hideTooltip();
            }
        }
    }, { passive: false });

    // 滚动时隐藏提示，避免错位
    window.addEventListener('scroll', hideTooltip, true);

    /* ============== 佩戴拖拽排序 ============== */

    function initDragDrop() {
        var lists = document.querySelectorAll('.xyi-medal-worn-list');
        if (!lists || lists.length === 0) {
            return;
        }
        for (var i = 0; i < lists.length; i++) {
            bindDragList(lists[i]);
        }
    }

    function bindDragList(list) {
        var dragSrc = null;

        list.addEventListener('dragstart', function (e) {
            var item = e.target.closest ? e.target.closest('.xyi-medal-worn-item') : null;
            if (!item) {
                return;
            }
            dragSrc = item;
            item.classList.add('dragging');
            try {
                e.dataTransfer.effectAllowed = 'move';
                e.dataTransfer.setData('text/plain', '');
            } catch (err) {}
        });

        list.addEventListener('dragend', function () {
            if (dragSrc) {
                dragSrc.classList.remove('dragging');
            }
            // 清理所有 drag-over 标记
            var marked = list.querySelectorAll('.xyi-medal-worn-item.drag-over');
            for (var i = 0; i < marked.length; i++) {
                marked[i].classList.remove('drag-over');
            }
            dragSrc = null;
        });

        list.addEventListener('dragover', function (e) {
            if (!dragSrc) {
                return;
            }
            e.preventDefault();
            try {
                e.dataTransfer.dropEffect = 'move';
            } catch (err) {}

            var target = e.target.closest ? e.target.closest('.xyi-medal-worn-item') : null;
            if (!target || target === dragSrc) {
                return;
            }

            // 清理其他标记，仅标记当前目标
            var marked = list.querySelectorAll('.xyi-medal-worn-item.drag-over');
            for (var i = 0; i < marked.length; i++) {
                marked[i].classList.remove('drag-over');
            }
            target.classList.add('drag-over');

            // 根据鼠标位置决定插入到目标前或后
            var rect = target.getBoundingClientRect();
            var midpoint = rect.left + rect.width / 2;
            if (e.clientX < midpoint) {
                list.insertBefore(dragSrc, target);
            } else {
                list.insertBefore(dragSrc, target.nextSibling);
            }
        });

        list.addEventListener('drop', function (e) {
            e.preventDefault();
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initDragDrop);
    } else {
        initDragDrop();
    }
})();
