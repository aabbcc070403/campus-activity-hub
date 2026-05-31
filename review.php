<?php
$pageTitle = '活动评价';
require_once 'includes/header.php';
requireLogin();

$db = getDB();
$activity_id = intval($_GET['id'] ?? 0);
if (!$activity_id) { header('Location: activities.php'); exit; }

// 获取活动信息
$stmt = $db->prepare("SELECT * FROM activities WHERE id=?");
$stmt->execute([$activity_id]);
$activity = $stmt->fetch();
if (!$activity) { die('活动不存在'); }

// 检查是否已报名
$regStmt = $db->prepare("SELECT id FROM registrations WHERE user_id=? AND activity_id=? AND status='registered'");
$regStmt->execute([$_SESSION['user_id'], $activity_id]);
$isRegistered = $regStmt->fetch() ? true : false;

if (!$isRegistered) {
    die('只有报名的用户才能评价');
}

// 检查是否已评价
$reviewStmt = $db->prepare("SELECT * FROM activity_reviews WHERE activity_id=? AND user_id=?");
$reviewStmt->execute([$activity_id, $_SESSION['user_id']]);
$existingReview = $reviewStmt->fetch();

// 处理评价提交
$error = '';
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rating = intval($_POST['rating'] ?? 0);
    $content = trim($_POST['content'] ?? '');

    if ($rating < 1 || $rating > 5) {
        $error = '请选择评分';
    } else {
        if ($existingReview) {
            // 更新评价
            $db->prepare("UPDATE activity_reviews SET rating=?, content=? WHERE id=?")->execute([$rating, $content, $existingReview['id']]);
            $success = '评价已更新！';
        } else {
            // 新增评价
            $db->prepare("INSERT INTO activity_reviews (activity_id, user_id, rating, content) VALUES (?, ?, ?, ?)")->execute([$activity_id, $_SESSION['user_id'], $rating, $content]);
            $success = '评价成功！';
        }

        // 更新活动平均评分
        $avgStmt = $db->prepare("SELECT AVG(rating) as avg_rating, COUNT(*) as count FROM activity_reviews WHERE activity_id=?");
        $avgStmt->execute([$activity_id]);
        $avg = $avgStmt->fetch();
        $db->prepare("UPDATE activities SET avg_rating=?, review_count=? WHERE id=?")->execute([round($avg['avg_rating'], 1), $avg['count'], $activity_id]);

        // 刷新评价数据
        $reviewStmt->execute([$activity_id, $_SESSION['user_id']]);
        $existingReview = $reviewStmt->fetch();
    }
}

// 获取所有评价
$reviews = $db->prepare("SELECT r.*, u.username, u.avatar FROM activity_reviews r JOIN users u ON r.user_id=u.id WHERE r.activity_id=? ORDER BY r.created_at DESC");
$reviews->execute([$activity_id]);
$allReviews = $reviews->fetchAll();
?>

<a href="activity_detail.php?id=<?= $activity_id ?>" class="btn btn-outline-secondary mb-3"><i class="bi bi-arrow-left"></i> 返回活动详情</a>

<div class="row">
    <div class="col-lg-8">
        <!-- 评价表单 -->
        <div class="detail-info-card mb-4">
            <h4 class="fw-bold mb-3"><i class="bi bi-star"></i> <?= $existingReview ? '修改评价' : '发表评价' ?></h4>

            <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">评分</label>
                    <div class="rating-input">
                        <?php for ($i = 5; $i >= 1; $i--): ?>
                        <input type="radio" name="rating" value="<?= $i ?>" id="star<?= $i ?>" <?= ($existingReview && $existingReview['rating'] == $i) ? 'checked' : '' ?>>
                        <label for="star<?= $i ?>"><i class="bi bi-star-fill"></i></label>
                        <?php endfor; ?>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">评价内容（选填）</label>
                    <textarea name="content" class="form-control" rows="4" placeholder="分享你的活动体验..."><?= htmlspecialchars($existingReview['content'] ?? '') ?></textarea>
                </div>
                <button type="submit" class="btn btn-gradient"><?= $existingReview ? '更新评价' : '提交评价' ?></button>
            </form>
        </div>

        <!-- 评价列表 -->
        <div class="detail-info-card">
            <h5 class="fw-bold mb-3">全部评价 (<?= count($allReviews) ?>)</h5>
            <?php if (empty($allReviews)): ?>
            <p class="text-muted">暂无评价</p>
            <?php else: ?>
            <?php foreach ($allReviews as $review): ?>
            <div class="border-bottom pb-3 mb-3">
                <div class="d-flex justify-content-between">
                    <div class="d-flex align-items-center gap-2">
                        <div class="comment-avatar" style="width:30px;height:30px;font-size:0.8rem">
                            <?= mb_substr($review['username'], 0, 1) ?>
                        </div>
                        <span class="fw-bold"><?= htmlspecialchars($review['username']) ?></span>
                    </div>
                    <small class="text-muted"><?= date('Y-m-d H:i', strtotime($review['created_at'])) ?></small>
                </div>
                <div class="text-warning my-1">
                    <?php for ($i = 0; $i < $review['rating']; $i++): ?>
                    <i class="bi bi-star-fill"></i>
                    <?php endfor; ?>
                    <?php for ($i = $review['rating']; $i < 5; $i++): ?>
                    <i class="bi bi-star"></i>
                    <?php endfor; ?>
                </div>
                <?php if ($review['content']): ?>
                <p class="mb-0"><?= nl2br(htmlspecialchars($review['content'])) ?></p>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-4">
        <!-- 活动信息 -->
        <div class="detail-info-card mb-4">
            <h5 class="fw-bold mb-3"><?= htmlspecialchars($activity['title']) ?></h5>
            <div class="text-warning mb-2">
                <?php $avg = round($activity['avg_rating']); ?>
                <?php for ($i = 0; $i < $avg; $i++): ?>
                <i class="bi bi-star-fill"></i>
                <?php endfor; ?>
                <?php for ($i = $avg; $i < 5; $i++): ?>
                <i class="bi bi-star"></i>
                <?php endfor; ?>
                <span class="text-muted ms-2"><?= $activity['avg_rating'] ?>分</span>
            </div>
            <p class="text-muted"><?= $activity['review_count'] ?> 条评价</p>
        </div>
    </div>
</div>

<style>
.rating-input {
    display: flex;
    flex-direction: row-reverse;
    justify-content: flex-end;
}
.rating-input input { display: none; }
.rating-input label {
    cursor: pointer;
    font-size: 1.5rem;
    color: #ddd;
    padding: 0 2px;
}
.rating-input label:hover,
.rating-input label:hover ~ label,
.rating-input input:checked ~ label {
    color: #ffc107;
}
</style>

<?php require_once 'includes/footer.php'; ?>
