// xyi_verify 前端交互（原生 JS，禁止 jQuery，依赖 Bootstrap 5.3 + Tabler Icons）
document.addEventListener('DOMContentLoaded', function() {
    // 初始化所有 xyi-verify-badge 的 Bootstrap tooltip
    if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
        document.querySelectorAll('.xyi-verify-badge[data-bs-toggle="tooltip"]').forEach(function(el) {
            new bootstrap.Tooltip(el);
        });
    }

    // 审核列表：资料展开/收起
    document.querySelectorAll('[data-xyi-toggle="materials"]').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var target = btn.getAttribute('data-xyi-target');
            if (target) {
                var el = document.querySelector(target);
                if (el) { el.classList.toggle('show'); }
            }
        });
    });

    // 审核列表：全选/反选
    var selectAll = document.getElementById('xyi_verify_select_all');
    if (selectAll) {
        selectAll.addEventListener('change', function() {
            document.querySelectorAll('input[name="ids[]"]').forEach(function(cb) {
                cb.checked = selectAll.checked;
            });
        });
    }

    // 删除/审核二次确认
    document.querySelectorAll('[data-xyi-confirm]').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            var msg = btn.getAttribute('data-xyi-confirm');
            if (msg && !confirm(msg)) { e.preventDefault(); }
        });
    });

    // 图标类型切换预览（类型表单）
    var iconTypeRadios = document.querySelectorAll('input[name="icon_type"]');
    var iconValueInput = document.querySelector('input[name="icon_value"]');
    var iconPreview = document.getElementById('xyi_verify_icon_preview');
    if (iconTypeRadios.length && iconValueInput) {
        function updateIconPreview() {
            var checked = document.querySelector('input[name="icon_type"]:checked');
            if (!checked || !iconPreview) return;
            var type = parseInt(checked.value, 10);
            var val = iconValueInput.value;
            iconPreview.innerHTML = '';
            if (type === 2 && val) {
                var img = document.createElement('img');
                img.src = val; img.style.maxWidth = '24px'; img.style.maxHeight = '24px';
                iconPreview.appendChild(img);
            } else if (val) {
                var i = document.createElement('i');
                i.className = 'ti ti-' + val; i.style.fontSize = '1.5rem';
                iconPreview.appendChild(i);
            }
        }
        iconTypeRadios.forEach(function(r) { r.addEventListener('change', updateIconPreview); });
        iconValueInput.addEventListener('input', updateIconPreview);
        updateIconPreview();
    }
});
