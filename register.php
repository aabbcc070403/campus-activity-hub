<?php
$pageTitle = '注册';
require_once 'includes/header.php';

if (isLoggedIn()) { header('Location: index.php'); exit; }

$error = '';
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    $real_name = trim($_POST['real_name'] ?? '');
    $student_id = trim($_POST['student_id'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    if (strlen($username) < 3) {
        $error = '用户名至少3个字符';
    } elseif (empty($real_name)) {
        $error = '请输入真实姓名';
    } elseif (empty($student_id)) {
        $error = '请输入学号';
    } elseif (strlen($password) < 6) {
        $error = '密码至少6个字符';
    } elseif ($password !== $confirm) {
        $error = '两次密码输入不一致';
    } else {
        try {
            registerUser($username, $password, $real_name, $student_id, $email, $phone);
            $success = '注册成功！请登录。';
        } catch (PDOException $e) {
            $error = '用户名已被注册';
        }
    }
}
?>

<a href="index.php" class="btn btn-outline-secondary mb-3"><i class="bi bi-arrow-left"></i> 返回首页</a>
<div class="form-card fade-in">
    <h2><i class="bi bi-person-plus text-primary"></i> 用户注册</h2>
    <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
    <form method="POST">
        <div class="mb-3">
            <label class="form-label">用户名 <span class="text-danger">*</span></label>
            <input type="text" name="username" class="form-control" placeholder="至少3个字符" required>
        </div>
        <div class="mb-3">
            <label class="form-label">学号 <span class="text-danger">*</span></label>
            <input type="text" name="student_id" class="form-control" placeholder="请输入学号" required>
        </div>
        <div class="mb-3">
            <label class="form-label">真实姓名 <span class="text-danger">*</span></label>
            <input type="text" name="real_name" class="form-control" placeholder="请输入真实姓名" required>
        </div>
        <div class="row mb-3">
            <div class="col">
                <label class="form-label">密码 <span class="text-danger">*</span></label>
                <input type="password" name="password" class="form-control" placeholder="至少6个字符" required>
            </div>
            <div class="col">
                <label class="form-label">确认密码 <span class="text-danger">*</span></label>
                <input type="password" name="confirm_password" class="form-control" placeholder="再次输入密码" required>
            </div>
        </div>
        <div class="mb-3">
            <label class="form-label">邮箱</label>
            <input type="email" name="email" class="form-control" placeholder="选填">
        </div>
        <div class="mb-3">
            <label class="form-label">手机号</label>
            <input type="tel" name="phone" class="form-control" placeholder="选填">
        </div>
        <button type="submit" class="btn btn-gradient w-100 mb-3">注 册</button>
        <p class="text-center text-muted mb-0">已有账号？<a href="login.php">立即登录</a></p>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?>
