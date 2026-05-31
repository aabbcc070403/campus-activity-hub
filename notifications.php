<?php
$pageTitle = '消息通知';
require_once 'includes/header.php';
requireLogin();

$db = getDB();

// 标记单个通知为已读
if (isset($_GET['read'])) {
    $notifId = intval($_GET['read']);
    markNotificationAsRead($notifId, $_SESSION['user_id']);
    header("Location: notifications.php");
    exit;
}

// 标记所有为已读
if (isset($_GET['read_all'])) {
    markAllNotificationsAsRead($_SESSION['user_id']);
    header("Location: notifications.php");
    exit;
}

$notifications = getNotifications($_SESSION['user_id'], 50);
?>

<a href="index.php" class="btn btn-outline-secondary mb-3"><i class="bi bi-arrow-left"></i> 返回首页</a>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-bell"></i> 消息通知</h2>
    <?php if (count($notifications) > 0): ?>
    <a href="?read_all" class="btn btn-outline-primary btn-sm"><i class="bi bi-check-all"></i> 全部已读</a>
    <?php endif; ?>
</div>

<?php if (empty($notifications)): ?>
<div class="empty-state">
    <i class="bi bi-bell-slash"></i>
    <p>暂无通知消息</p>
</div>
<?php else: ?>
<div class="list-group">
    <?php foreach ($notifications as $notif): ?>
    <a href="<?= $notif['related_id'] ? 'activity_detail.php?id=' . $notif['related_id'] : '#' ?>"
       class="list-group-item list-group-item-action <?= $notif['is_read'] ? '' : 'list-group-item-primary' ?>">
        <div class="d-flex justify-content-between align-items-start">
            <div>
                <div class="d-flex align-items-center gap-2">
                    <?php if ($notif['type'] === 'activity_approved'): ?>
                        <i class="bi bi-check-circle text-success"></i>
                    <?php elseif ($notif['type'] === 'activity_rejected'): ?>
                        <i class="bi bi-x-circle text-danger"></i>
                    <?php elseif ($notif['type'] === 'registration'): ?>
                        <i class="bi bi-person-plus text-primary"></i>
                    <?php else: ?>
                        <i class="bi bi-info-circle text-info"></i>
                    <?php endif; ?>
                    <h6 class="mb-0 <?= $notif['is_read'] ? 'text-muted' : 'fw-bold' ?>"><?= htmlspecialchars($notif['title']) ?></h6>
                </div>
                <p class="mb-1 text-muted small"><?= htmlspecialchars($notif['content']) ?></p>
            </div>
            <small class="text-muted"><?= date('m-d H:i', strtotime($notif['created_at'])) ?></small>
        </div>
    </a>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
