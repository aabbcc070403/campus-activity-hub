<?php
require_once __DIR__ . '/auth.php';
$currentUser = currentUser();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? $pageTitle . ' - ' : '' ?><?= SITE_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary sticky-top">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">
            <i class="bi bi-stars"></i> <?= SITE_NAME ?>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link" href="index.php">首页</a></li>
                <li class="nav-item"><a class="nav-link" href="activities.php">活动列表</a></li>
                <li class="nav-item"><a class="nav-link" href="about.php">关于我们</a></li>
            </ul>
            <ul class="navbar-nav">
                <?php if ($currentUser): ?>
                    <li class="nav-item"><a class="nav-link" href="publish.php"><i class="bi bi-plus-circle"></i> 发布活动</a></li>
                    <li class="nav-item">
                        <a class="nav-link position-relative" href="notifications.php">
                            <i class="bi bi-bell"></i>
                            <?php $unreadCount = getUnreadNotificationCount($_SESSION['user_id']); ?>
                            <?php if ($unreadCount > 0): ?>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size:0.6rem">
                                <?= $unreadCount > 99 ? '99+' : $unreadCount ?>
                            </span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                            <?php if ($currentUser['avatar'] && $currentUser['avatar'] !== 'default_avatar.png'): ?>
                                <img src="uploads/avatars/<?= htmlspecialchars($currentUser['avatar']) ?>" class="rounded-circle" style="width:24px;height:24px;object-fit:cover">
                            <?php else: ?>
                                <i class="bi bi-person-circle"></i>
                            <?php endif; ?>
                            <?= htmlspecialchars($currentUser['username']) ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="profile.php">个人中心</a></li>
                            <?php if (isAdmin()): ?>
                                <li><a class="dropdown-item" href="admin.php">后台管理</a></li>
                            <?php endif; ?>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout.php">退出登录</a></li>
                        </ul>
                    </li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="login.php">登录</a></li>
                    <li class="nav-item"><a class="nav-link" href="register.php">注册</a></li>
                <?php endif; ?>
                <li class="nav-item">
                    <a class="nav-link theme-toggle" onclick="toggleTheme()" title="切换暗黑模式">
                        <i class="bi bi-moon-stars-fill" id="themeIcon"></i>
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>
<main class="container py-4">
