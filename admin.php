<?php
$pageTitle = '后台管理';
require_once 'includes/header.php';
requireAdmin();

$db = getDB();

// 处理审核操作
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $actId = intval($_POST['activity_id'] ?? 0);
    if ($_POST['action'] === 'approve') {
        $db->prepare("UPDATE activities SET status='approved' WHERE id=?")->execute([$actId]);
        // 发送通知给活动发布者
        $actInfo = $db->prepare("SELECT user_id, title FROM activities WHERE id=?");
        $actInfo->execute([$actId]);
        $act = $actInfo->fetch();
        if ($act) {
            sendNotification($act['user_id'], 'activity_approved', '活动审核通过', "您发布的活动「{$act['title']}」已通过审核！", $actId);
        }
    } elseif ($_POST['action'] === 'reject') {
        $db->prepare("UPDATE activities SET status='rejected' WHERE id=?")->execute([$actId]);
        // 发送通知给活动发布者
        $actInfo = $db->prepare("SELECT user_id, title FROM activities WHERE id=?");
        $actInfo->execute([$actId]);
        $act = $actInfo->fetch();
        if ($act) {
            sendNotification($act['user_id'], 'activity_rejected', '活动审核未通过', "您发布的活动「{$act['title']}」审核未通过，请修改后重新提交。", $actId);
        }
    } elseif ($_POST['action'] === 'delete_activity' && $actId > 0) {
        // 删除活动相关数据
        $db->prepare("DELETE FROM comments WHERE activity_id=?")->execute([$actId]);
        $db->prepare("DELETE FROM registrations WHERE activity_id=?")->execute([$actId]);
        // 删除海报文件
        $posterStmt = $db->prepare("SELECT poster FROM activities WHERE id=?");
        $posterStmt->execute([$actId]);
        $poster = $posterStmt->fetchColumn();
        if ($poster && file_exists(UPLOAD_DIR . $poster)) {
            unlink(UPLOAD_DIR . $poster);
        }
        $db->prepare("DELETE FROM activities WHERE id=?")->execute([$actId]);
    } elseif ($_POST['action'] === 'delete_user') {
        $userId = intval($_POST['user_id'] ?? 0);
        if ($userId > 1) { // 不删除admin
            $db->prepare("DELETE FROM users WHERE id=? AND role!='admin'")->execute([$userId]);
        }
    }
    header("Location: admin.php?tab=" . ($_GET['tab'] ?? 'pending'));
    exit;
}

$tab = $_GET['tab'] ?? 'pending';

// 数据统计
$stats = [
    'users' => $db->query("SELECT COUNT(*) FROM users")->fetchColumn(),
    'activities' => $db->query("SELECT COUNT(*) FROM activities")->fetchColumn(),
    'pending' => $db->query("SELECT COUNT(*) FROM activities WHERE status='pending'")->fetchColumn(),
    'registrations' => $db->query("SELECT COUNT(*) FROM registrations")->fetchColumn(),
];
?>

<a href="index.php" class="btn btn-outline-secondary mb-3"><i class="bi bi-arrow-left"></i> 返回首页</a>
<h2 class="fw-bold mb-4"><i class="bi bi-gear"></i> 后台管理</h2>

<!-- 统计卡片 -->
<div class="row g-3 mb-4">
    <div class="col-md-3"><div class="detail-info-card text-center"><div class="stat-number"><?= $stats['users'] ?></div><div>用户总数</div></div></div>
    <div class="col-md-3"><div class="detail-info-card text-center"><div class="stat-number"><?= $stats['activities'] ?></div><div>活动总数</div></div></div>
    <div class="col-md-3"><div class="detail-info-card text-center"><div class="stat-number"><?= $stats['pending'] ?></div><div>待审核</div></div></div>
    <div class="col-md-3"><div class="detail-info-card text-center"><div class="stat-number"><?= $stats['registrations'] ?></div><div>报名总数</div></div></div>
</div>

<!-- Tab 导航 -->
<ul class="nav nav-tabs mb-4">
    <li class="nav-item"><a class="nav-link <?= $tab === 'pending' ? 'active' : '' ?>" href="?tab=pending">待审核活动 <?php if ($stats['pending']): ?><span class="badge bg-danger"><?= $stats['pending'] ?></span><?php endif; ?></a></li>
    <li class="nav-item"><a class="nav-link <?= $tab === 'all' ? 'active' : '' ?>" href="?tab=all">全部活动</a></li>
    <li class="nav-item"><a class="nav-link <?= $tab === 'users' ? 'active' : '' ?>" href="?tab=users">用户管理</a></li>
</ul>

<?php if ($tab === 'pending' || $tab === 'all'): ?>
<!-- 活动管理 -->
<?php
$where = $tab === 'pending' ? "WHERE a.status='pending'" : "";
$activities = $db->query("SELECT a.*, c.name as category_name, u.username FROM activities a LEFT JOIN categories c ON a.category_id=c.id LEFT JOIN users u ON a.user_id=u.id $where ORDER BY a.created_at DESC")->fetchAll();
?>
<?php if (empty($activities)): ?>
<div class="empty-state"><i class="bi bi-check-circle"></i><p><?= $tab === 'pending' ? '没有待审核的活动' : '暂无活动' ?></p></div>
<?php else: ?>
<div class="table-responsive">
    <table class="table table-hover">
        <thead><tr><th>活动名称</th><th>分类</th><th>发布者</th><th>时间</th><th>状态</th><th>操作</th></tr></thead>
        <tbody>
        <?php foreach ($activities as $act): ?>
        <tr>
            <td><a href="activity_detail.php?id=<?= $act['id'] ?>"><?= htmlspecialchars($act['title']) ?></a></td>
            <td><?= htmlspecialchars($act['category_name'] ?? '-') ?></td>
            <td><?= htmlspecialchars($act['username']) ?></td>
            <td><?= date('m/d H:i', strtotime($act['start_time'])) ?></td>
            <td>
                <?php if ($act['status'] === 'approved'): ?><span class="badge bg-success">已通过</span>
                <?php elseif ($act['status'] === 'pending'): ?><span class="badge bg-warning">待审核</span>
                <?php elseif ($act['status'] === 'rejected'): ?><span class="badge bg-danger">已拒绝</span>
                <?php else: ?><span class="badge bg-secondary">已结束</span><?php endif; ?>
            </td>
            <td>
                <?php if ($act['status'] === 'pending'): ?>
                <form method="POST" class="d-inline">
                    <input type="hidden" name="activity_id" value="<?= $act['id'] ?>">
                    <button name="action" value="approve" class="btn btn-success btn-sm">通过</button>
                    <button name="action" value="reject" class="btn btn-danger btn-sm">拒绝</button>
                </form>
                <?php else: ?>
                <a href="activity_detail.php?id=<?= $act['id'] ?>" class="btn btn-outline-primary btn-sm">查看</a>
                <?php endif; ?>
                <form method="POST" class="d-inline" onsubmit="return confirm('确定要删除该活动吗？删除后无法恢复！')">
                    <input type="hidden" name="activity_id" value="<?= $act['id'] ?>">
                    <button name="action" value="delete_activity" class="btn btn-outline-danger btn-sm">删除</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<?php elseif ($tab === 'users'): ?>
<!-- 用户管理 -->
<?php $users = $db->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll(); ?>
<div class="table-responsive">
    <table class="table table-hover">
        <thead><tr><th>ID</th><th>用户名</th><th>真实姓名</th><th>邮箱</th><th>角色</th><th>注册时间</th><th>操作</th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): ?>
        <tr>
            <td><?= $u['id'] ?></td>
            <td><?= htmlspecialchars($u['username']) ?></td>
            <td><?= htmlspecialchars($u['real_name'] ?? '-') ?></td>
            <td><?= htmlspecialchars($u['email'] ?? '-') ?></td>
            <td><span class="badge <?= $u['role'] === 'admin' ? 'bg-danger' : 'bg-primary' ?>"><?= $u['role'] ?></span></td>
            <td><?= date('Y-m-d', strtotime($u['created_at'])) ?></td>
            <td>
                <?php if ($u['role'] !== 'admin'): ?>
                <form method="POST" class="d-inline" onsubmit="return confirm('确定删除该用户？')">
                    <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                    <button name="action" value="delete_user" class="btn btn-outline-danger btn-sm">删除</button>
                </form>
                <?php else: ?>-<?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
