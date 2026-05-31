// 活动星 - 主JS文件
document.addEventListener('DOMContentLoaded', function() {

    // 搜索框聚焦效果
    const searchInput = document.querySelector('.search-box input');
    if (searchInput) {
        searchInput.addEventListener('focus', function() {
            this.parentElement.style.transform = 'scale(1.02)';
        });
        searchInput.addEventListener('blur', function() {
            this.parentElement.style.transform = 'scale(1)';
        });
    }

    // 卡片滚动动画
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('fade-in');
            }
        });
    }, { threshold: 0.1 });
    document.querySelectorAll('.activity-card, .category-card, .stat-card').forEach(el => {
        observer.observe(el);
    });

    // 确认删除
    document.querySelectorAll('[data-confirm]').forEach(el => {
        el.addEventListener('click', function(e) {
            if (!confirm(this.dataset.confirm)) {
                e.preventDefault();
            }
        });
    });

    // 图片预览
    const posterInput = document.querySelector('#poster');
    const posterPreview = document.querySelector('#posterPreview');
    if (posterInput && posterPreview) {
        posterInput.addEventListener('change', function() {
            const file = this.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = (e) => {
                    posterPreview.src = e.target.result;
                    posterPreview.style.display = 'block';
                };
                reader.readAsDataURL(file);
            }
        });
    }

    // 表单验证
    const forms = document.querySelectorAll('.needs-validation');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            if (!form.checkValidity()) {
                e.preventDefault();
                e.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });
});
