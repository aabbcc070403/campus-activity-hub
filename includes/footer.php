</main>
<footer class="py-4 mt-5" style="background:#222;color:#eee;">
    <div class="container">
        <div class="row">
            <div class="col-md-4 mb-3">
                <h5 style="color:#fff;"><i class="bi bi-stars"></i> <?= SITE_NAME ?></h5>
                <p style="color:#aaa;"><?= SITE_DESC ?></p>
            </div>
            <div class="col-md-4 mb-3">
                <h5 style="color:#fff;">快速链接</h5>
                <ul class="list-unstyled">
                    <li><a href="index.php" class="text-decoration-none" style="color:#aaa;">首页</a></li>
                    <li><a href="activities.php" class="text-decoration-none" style="color:#aaa;">活动列表</a></li>
                    <li><a href="about.php" class="text-decoration-none" style="color:#aaa;">关于我们</a></li>
                </ul>
            </div>
            <div class="col-md-4 mb-3">
                <h5 style="color:#fff;">联系我们</h5>
                <p style="color:#aaa;"><i class="bi bi-envelope"></i> 1270303166@qq.com</p>
                <p style="color:#aaa;"><i class="bi bi-geo-alt"></i> 广东理工职业学院</p>
            </div>
        </div>
        <hr style="border-color:#444;">
        <p class="text-center mb-0" style="color:#888;">&copy; 2026 <?= SITE_NAME ?> - 广东理工职业学院 第六届网站设计开发大赛参赛作品</p>
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="js/main.js"></script>
<script>
// 暗黑模式切换
function toggleTheme() {
    const html = document.documentElement;
    const currentTheme = html.getAttribute('data-theme');
    const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
    html.setAttribute('data-theme', newTheme);
    localStorage.setItem('theme', newTheme);
    updateThemeIcon(newTheme);
}

function updateThemeIcon(theme) {
    const icon = document.getElementById('themeIcon');
    if (icon) {
        icon.className = theme === 'dark' ? 'bi bi-sun-fill' : 'bi bi-moon-stars-fill';
    }
}

// 初始化主题
const savedTheme = localStorage.getItem('theme') || 'light';
document.documentElement.setAttribute('data-theme', savedTheme);
updateThemeIcon(savedTheme);
</script>
</body>
</html>
