<?php
$pageTitle = '活动签到';
require_once 'includes/header.php';
requireLogin();

$db = getDB();
$activity_id = intval($_GET['id'] ?? 0);
if (!$activity_id) { header('Location: activities.php'); exit; }

// 获取活动信息
$stmt = $db->prepare("SELECT a.*, u.username as publisher FROM activities a LEFT JOIN users u ON a.user_id=u.id WHERE a.id=?");
$stmt->execute([$activity_id]);
$activity = $stmt->fetch();
if (!$activity) { die('活动不存在'); }

// 检查是否已报名
$regStmt = $db->prepare("SELECT id FROM registrations WHERE user_id=? AND activity_id=? AND status='registered'");
$regStmt->execute([$_SESSION['user_id'], $activity_id]);
$isRegistered = $regStmt->fetch() ? true : false;

// 检查是否已签到
$checkinStmt = $db->prepare("SELECT * FROM checkins WHERE activity_id=? AND user_id=?");
$checkinStmt->execute([$activity_id, $_SESSION['user_id']]);
$isCheckedIn = $checkinStmt->fetch() ? true : false;

// 处理签到
$success = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'checkin') {
    if (!$isRegistered) {
        $error = '请先报名活动';
    } elseif ($isCheckedIn) {
        $error = '你已经签到过了';
    } else {
        $db->prepare("INSERT INTO checkins (activity_id, user_id) VALUES (?, ?)")->execute([$activity_id, $_SESSION['user_id']]);
        $isCheckedIn = true;
        $success = '签到成功！';
    }
}

// 获取签到人数
$checkinCount = $db->prepare("SELECT COUNT(*) FROM checkins WHERE activity_id=?");
$checkinCount->execute([$activity_id]);
$totalCheckins = $checkinCount->fetchColumn();

// 发布者可以查看签到列表
$isPublisher = ($_SESSION['user_id'] == $activity['user_id'] || isAdmin());

if ($isPublisher) {
    $checkins = $db->prepare("SELECT c.*, u.username, u.real_name, u.student_id FROM checkins c JOIN users u ON c.user_id=u.id WHERE c.activity_id=? ORDER BY c.checkin_time DESC");
    $checkins->execute([$activity_id]);
    $allCheckins = $checkins->fetchAll();
}
?>

<a href="activity_detail.php?id=<?= $activity_id ?>" class="btn btn-outline-secondary mb-3"><i class="bi bi-arrow-left"></i> 返回活动详情</a>

<div class="row">
    <div class="col-lg-8">
        <!-- 签到区域 -->
        <div class="detail-info-card mb-4">
            <h4 class="fw-bold mb-3"><i class="bi bi-qr-code"></i> 活动签到</h4>

            <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>

            <?php if ($isCheckedIn): ?>
            <div class="text-center py-4">
                <i class="bi bi-check-circle-fill text-success" style="font-size:4rem"></i>
                <h4 class="mt-3">你已签到</h4>
                <p class="text-muted">签到时间：<?= date('Y-m-d H:i', strtotime($checkinStmt->fetch()['checkin_time'] ?? 'now')) ?></p>
            </div>
            <?php elseif ($isRegistered): ?>
            <div class="text-center py-4">
                <form method="POST">
                    <input type="hidden" name="action" value="checkin">
                    <button type="submit" class="btn btn-gradient btn-lg"><i class="bi bi-check-circle"></i> 点击签到</button>
                </form>
            </div>
            <?php else: ?>
            <div class="alert alert-warning">请先报名活动后再签到</div>
            <?php endif; ?>

            <hr>
            <div class="text-center">
                <p class="text-muted">已签到：<strong><?= $totalCheckins ?></strong> / <?= $activity['current_participants'] ?> 人报名</p>
            </div>
        </div>

        <?php if ($isPublisher): ?>
        <!-- 签到列表（发布者可见） -->
        <div class="detail-info-card">
            <h5 class="fw-bold mb-3">签到记录</h5>
            <?php if (empty($allCheckins)): ?>
            <p class="text-muted">暂无签到记录</p>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead><tr><th>序号</th><th>学号</th><th>姓名</th><th>签到时间</th></tr></thead>
                    <tbody>
                    <?php foreach ($allCheckins as $i => $checkin): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td><?= htmlspecialchars($checkin['student_id'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($checkin['real_name'] ?: $checkin['username']) ?></td>
                        <td><?= date('Y-m-d H:i', strtotime($checkin['checkin_time'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>

    <div class="col-lg-4">
        <!-- 二维码签到（发布者可见） -->
        <?php if ($isPublisher): ?>
        <div class="detail-info-card mb-4 text-center">
            <h5 class="fw-bold mb-3">签到二维码</h5>
            <div id="qrcode" class="mb-3"></div>
            <p class="text-muted small">让参与者扫描此二维码签到</p>
            <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
            <script>
            new QRCode(document.getElementById("qrcode"), {
                text: window.location.href,
                width: 200,
                height: 200
            });
            </script>
        </div>
        <?php endif; ?>

        <!-- 活动信息 -->
        <div class="detail-info-card">
            <h5 class="fw-bold mb-3"><?= htmlspecialchars($activity['title']) ?></h5>
            <p><i class="bi bi-clock"></i> <?= date('Y-m-d H:i', strtotime($activity['start_time'])) ?></p>
            <p><i class="bi bi-geo-alt"></i> <?= htmlspecialchars($activity['location'] ?? '待定') ?></p>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
