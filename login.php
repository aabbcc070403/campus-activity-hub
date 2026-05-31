<?php
$pageTitle = '登录';
require_once 'includes/header.php';

if (isLoggedIn()) { header('Location: index.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = trim($_POST['student_id'] ?? '');
    $password = $_POST['password'] ?? '';
    if (loginUser($student_id, $password)) {
        header('Location: index.php');
        exit;
    } else {
        $error = '学号或密码错误';
    }
}
?>

<a href="index.php" class="btn btn-outline-secondary mb-3"><i class="bi bi-arrow-left"></i> 返回首页</a>
<div class="form-card fade-in">
    <h2><i class="bi bi-box-arrow-in-right text-primary"></i> 用户登录</h2>
    <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <form method="POST">
        <div class="mb-3">
            <label class="form-label">学号</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-person-badge"></i></span>
                <input type="text" name="student_id" class="form-control" placeholder="请输入学号" required>
            </div>
        </div>
        <div class="mb-3">
            <label class="form-label">密码</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                <input type="password" name="password" class="form-control" placeholder="请输入密码" required>
            </div>
        </div>
        <button type="submit" class="btn btn-gradient w-100 mb-3">登 录</button>
        <p class="text-center text-muted mb-0">还没有账号？<a href="register.php">立即注册</a></p>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?>
