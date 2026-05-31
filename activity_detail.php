<?php
require_once 'includes/header.php';
require_once 'includes/db.php';

$db = getDB();
$id = intval($_GET['id'] ?? 0);
if (!$id) { header('Location: activities.php'); exit; }

$stmt = $db->prepare("SELECT a.*, c.name as category_name, u.username, u.real_name, u.avatar FROM activities a LEFT JOIN categories c ON a.category_id=c.id LEFT JOIN users u ON a.user_id=u.id WHERE a.id=?");
$stmt->execute([$id]);
$activity = $stmt->fetch();
if (!$activity) { die('活动不存在'); }
$pageTitle = $activity['title'];

// 检查是否已报名
$isRegistered = false;
if (isLoggedIn()) {
    $checkStmt = $db->prepare("SELECT id FROM registrations WHERE user_id=? AND activity_id=? AND status='registered'");
    $checkStmt->execute([$_SESSION['user_id'], $id]);
    $isRegistered = $checkStmt->fetch() ? true : false;
}

// 处理报名和评论
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    requireLogin();
    if ($_POST['action'] === 'register' && !$isRegistered) {
        if ($activity['max_participants'] > 0 && $activity['current_participants'] >= $activity['max_participants']) {
            $error = '报名人数已满';
        } else {
            // 处理附件上传
            $regAttachment = '';
            if (!empty($_FILES['registration_attachment']['name'])) {
                $ext = strtolower(pathinfo($_FILES['registration_attachment']['name'], PATHINFO_EXTENSION));
                $allowed_ext = ['doc', 'docx', 'xls', 'xlsx', 'pdf', 'zip', 'rar'];
                if (!in_array($ext, $allowed_ext)) {
                    $error = '附件仅支持 doc/docx/xls/xlsx/pdf/zip/rar 格式';
                } elseif ($_FILES['registration_attachment']['size'] > 10 * 1024 * 1024) {
                    $error = '附件大小不能超过10MB';
                } else {
                    $attachDir = UPLOAD_DIR . 'registration_attachments/';
                    if (!is_dir($attachDir)) { mkdir($attachDir, 0755, true); }
                    $regAttachment = uniqid() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $_FILES['registration_attachment']['name']);
                    move_uploaded_file($_FILES['registration_attachment']['tmp_name'], $attachDir . $regAttachment);
                }
            }

            if (!$error) {
                // 检查是否有取消的报名记录
                $checkCancelled = $db->prepare("SELECT id FROM registrations WHERE user_id=? AND activity_id=? AND status='cancelled'");
                $checkCancelled->execute([$_SESSION['user_id'], $id]);
                if ($checkCancelled->fetch()) {
                    // 更新为已报名状态
                    $db->prepare("UPDATE registrations SET status='registered', attachment=?, created_at=NOW() WHERE user_id=? AND activity_id=?")->execute([$regAttachment, $_SESSION['user_id'], $id]);
                } else {
                    // 插入新记录
                    $db->prepare("INSERT INTO registrations (user_id, activity_id, attachment) VALUES (?, ?, ?)")->execute([$_SESSION['user_id'], $id, $regAttachment]);
                }
                $db->prepare("UPDATE activities SET current_participants = current_participants + 1 WHERE id = ?")->execute([$id]);
                header("Location: activity_detail.php?id=$id&msg=registered");
                exit;
            }
        }
    } elseif ($_POST['action'] === 'cancel' && $isRegistered) {
        $db->prepare("UPDATE registrations SET status='cancelled' WHERE user_id=? AND activity_id=?")->execute([$_SESSION['user_id'], $id]);
        $db->prepare("UPDATE activities SET current_participants = GREATEST(current_participants - 1, 0) WHERE id = ?")->execute([$id]);
        header("Location: activity_detail.php?id=$id&msg=cancelled");
        exit;
    } elseif ($_POST['action'] === 'comment' && !empty($_POST['content'])) {
        $parentId = intval($_POST['parent_id'] ?? 0) ?: null;
        $db->prepare("INSERT INTO comments (user_id, activity_id, parent_id, content) VALUES (?, ?, ?, ?)")->execute([$_SESSION['user_id'], $id, $parentId, trim($_POST['content'])]);
        header("Location: activity_detail.php?id=$id#comments");
        exit;
    } elseif ($_POST['action'] === 'like') {
        $commentId = intval($_POST['comment_id'] ?? 0);
        $checkLike = $db->prepare("SELECT id FROM comment_likes WHERE user_id=? AND comment_id=?");
        $checkLike->execute([$_SESSION['user_id'], $commentId]);
        if ($checkLike->fetch()) {
            $db->prepare("DELETE FROM comment_likes WHERE user_id=? AND comment_id=?")->execute([$_SESSION['user_id'], $commentId]);
        } else {
            $db->prepare("INSERT INTO comment_likes (user_id, comment_id) VALUES (?, ?)")->execute([$_SESSION['user_id'], $commentId]);
        }
        header("Location: activity_detail.php?id=$id#comments");
        exit;
    } elseif ($_POST['action'] === 'delete_comment') {
        $commentId = intval($_POST['comment_id'] ?? 0);
        // 检查是否是管理员或评论作者
        $checkComment = $db->prepare("SELECT user_id FROM comments WHERE id=?");
        $checkComment->execute([$commentId]);
        $commentOwner = $checkComment->fetch();
        if ($commentOwner && (isAdmin() || $_SESSION['user_id'] == $commentOwner['user_id'])) {
            $db->prepare("DELETE FROM comment_likes WHERE comment_id=?")->execute([$commentId]);
            $db->prepare("DELETE FROM comments WHERE id=? OR parent_id=?")->execute([$commentId, $commentId]);
        }
        header("Location: activity_detail.php?id=$id#comments");
        exit;
    }
}

// 获取主评论（不含回复）
$commentStmt = $db->prepare("SELECT c.*, u.username, u.real_name, u.avatar FROM comments c LEFT JOIN users u ON c.user_id=u.id WHERE c.activity_id=? AND c.parent_id IS NULL ORDER BY c.created_at DESC");
$commentStmt->execute([$id]);
$mainComments = $commentStmt->fetchAll();

// 获取所有回复
$replyStmt = $db->prepare("SELECT c.*, u.username, u.real_name, u.avatar FROM comments c LEFT JOIN users u ON c.user_id=u.id WHERE c.activity_id=? AND c.parent_id IS NOT NULL ORDER BY c.created_at ASC");
$replyStmt->execute([$id]);
$allReplies = $replyStmt->fetchAll();

// 按 parent_id 分组回复
$replies = [];
foreach ($allReplies as $reply) {
    $replies[$reply['parent_id']][] = $reply;
}

// 获取当前用户点赞的评论
$userLikes = [];
if (isLoggedIn()) {
    $likeStmt = $db->prepare("SELECT comment_id FROM comment_likes WHERE user_id=?");
    $likeStmt->execute([$_SESSION['user_id']]);
    $userLikes = $likeStmt->fetchAll(PDO::FETCH_COLUMN);
}

// 获取每个评论的点赞数
$likeCounts = [];
$likeCountStmt = $db->prepare("SELECT comment_id, COUNT(*) as cnt FROM comment_likes GROUP BY comment_id");
$likeCountStmt->execute();
while ($row = $likeCountStmt->fetch()) {
    $likeCounts[$row['comment_id']] = $row['cnt'];
}
?>

<?php if (isset($_GET['msg'])): ?>
<div class="alert alert-success alert-dismissible fade show">
    <?php if ($_GET['msg'] === 'registered'): ?>报名成功！
    <?php elseif ($_GET['msg'] === 'cancelled'): ?>已取消报名。
    <?php endif; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- 活动头部 -->
<section class="activity-detail-hero mb-4">
    <div class="container">
        <a href="activities.php" class="btn btn-outline-light btn-sm mb-2"><i class="bi bi-arrow-left"></i> 返回活动列表</a>
        <span class="badge bg-light text-primary mb-2"><?= htmlspecialchars($activity['category_name'] ?? '未分类') ?></span>
        <h1 class="fw-bold"><?= htmlspecialchars($activity['title']) ?></h1>
        <p class="mb-0 opacity-75">发布者: <?= htmlspecialchars($activity['real_name'] ?: $activity['username']) ?> · <?= date('Y年m月d日', strtotime($activity['created_at'])) ?></p>
        <?php if ($activity['review_count'] > 0): ?>
        <div class="mt-2">
            <span class="text-warning">
                <?php $avg = round($activity['avg_rating']); ?>
                <?php for ($i = 0; $i < $avg; $i++): ?><i class="bi bi-star-fill"></i><?php endfor; ?>
                <?php for ($i = $avg; $i < 5; $i++): ?><i class="bi bi-star"></i><?php endfor; ?>
            </span>
            <span class="opacity-75 ms-2"><?= $activity['avg_rating'] ?>分 (<?= $activity['review_count'] ?>条评价)</span>
        </div>
        <?php endif; ?>
    </div>
</section>

<div class="container">
    <div class="row">
        <!-- 左侧：活动详情 -->
        <div class="col-lg-8">
            <?php if ($activity['poster']): ?>
            <img src="uploads/<?= htmlspecialchars($activity['poster']) ?>" class="img-fluid rounded-3 mb-4" alt="">
            <?php endif; ?>

            <div class="detail-info-card mb-4">
                <h4 class="fw-bold mb-3">活动详情</h4>
                <div class=""><?= nl2br(htmlspecialchars($activity['description'] ?? '暂无详细描述')) ?></div>
            </div>

            <?php if ($activity['attachment']): ?>
            <div class="detail-info-card mb-4">
                <h5 class="fw-bold mb-3"><i class="bi bi-paperclip"></i> 活动附件</h5>
                <a href="uploads/attachments/<?= htmlspecialchars($activity['attachment']) ?>" class="btn btn-outline-primary" download>
                    <i class="bi bi-download"></i> <?= htmlspecialchars($activity['attachment']) ?>
                </a>
            </div>
            <?php endif; ?>
        </div>

        <!-- 右侧：信息和操作 -->
        <div class="col-lg-4">
            <div class="detail-info-card mb-4">
                <h5 class="fw-bold mb-3">活动信息</h5>
                <div class="info-item"><i class="bi bi-clock"></i><div><strong>开始时间</strong><br><?= date('Y年m月d日 H:i', strtotime($activity['start_time'])) ?></div></div>
                <div class="info-item"><i class="bi bi-clock-history"></i><div><strong>结束时间</strong><br><?= date('Y年m月d日 H:i', strtotime($activity['end_time'])) ?></div></div>
                <div class="info-item"><i class="bi bi-geo-alt"></i><div><strong>活动地点</strong><br><?= htmlspecialchars($activity['location'] ?? '待定') ?></div></div>
                <div class="info-item"><i class="bi bi-people"></i><div><strong>报名人数</strong><br><?= $activity['current_participants'] ?>人<?= $activity['max_participants'] > 0 ? ' / ' . $activity['max_participants'] . '人' : ' (不限)' ?></div></div>
            </div>

            <!-- 报名按钮 -->
            <?php if ($activity['status'] === 'approved' && strtotime($activity['end_time']) > time()): ?>
                <?php if ($isRegistered): ?>
                <form method="POST">
                    <input type="hidden" name="action" value="cancel">
                    <button type="submit" class="btn btn-outline-danger w-100 mb-2" data-confirm="确定取消报名吗？"><i class="bi bi-x-circle"></i> 取消报名</button>
                </form>
                <div class="text-success text-center"><i class="bi bi-check-circle"></i> 你已报名</div>
                <?php else: ?>
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="register">
                    <?php if ($activity['allow_attachment']): ?>
                    <div class="mb-2">
                        <label class="form-label"><i class="bi bi-paperclip"></i> 上传附件</label>
                        <input type="file" name="registration_attachment" class="form-control form-control-sm">
                        <div class="form-text">支持 doc/docx/xls/xlsx/pdf/zip/rar，最大10MB</div>
                    </div>
                    <?php endif; ?>
                    <button type="submit" class="btn btn-gradient w-100"><i class="bi bi-check-circle"></i> 立即报名</button>
                </form>
                <?php endif; ?>
            <?php else: ?>
                <div class="alert alert-secondary text-center">活动已结束或未审核</div>
            <?php endif; ?>

            <!-- 评价按钮（已报名用户可见） -->
            <?php if ($isRegistered): ?>
            <a href="review.php?id=<?= $id ?>" class="btn btn-outline-warning w-100 mt-2"><i class="bi bi-star"></i> 评价活动</a>
            <a href="checkin.php?id=<?= $id ?>" class="btn btn-outline-info w-100 mt-2"><i class="bi bi-qr-code"></i> 活动签到</a>
            <?php endif; ?>

            <!-- 编辑按钮（仅发布者可见） -->
            <?php if (isLoggedIn() && ($_SESSION['user_id'] == $activity['user_id'] || isAdmin())): ?>
            <a href="edit_activity.php?id=<?= $id ?>" class="btn btn-outline-primary w-100 mt-2"><i class="bi bi-pencil"></i> 编辑活动</a>
            <a href="export_attendees.php?id=<?= $id ?>" class="btn btn-outline-success w-100 mt-2"><i class="bi bi-download"></i> 导出参会名单</a>
            <a href="generate_poster.php?id=<?= $id ?>" class="btn btn-outline-secondary w-100 mt-2" target="_blank"><i class="bi bi-image"></i> 生成活动海报</a>
            <?php if ($activity['allow_attachment']): ?>
            <a href="export_attachments.php?id=<?= $id ?>" class="btn btn-outline-info w-100 mt-2"><i class="bi bi-file-earmark-zip"></i> 导出报名附件</a>
            <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- 评论区 -->
    <div class="detail-info-card mt-4" id="comments">
        <h4 class="fw-bold mb-3"><i class="bi bi-chat-dots"></i> 评论区 (<?= count($mainComments) ?>)</h4>

        <?php if (isLoggedIn()): ?>
        <form method="POST" class="mb-4">
            <input type="hidden" name="action" value="comment">
            <input type="hidden" name="parent_id" value="0">
            <div class="mb-2">
                <textarea name="content" class="form-control" rows="3" placeholder="发表你的评论..." required></textarea>
            </div>
            <button type="submit" class="btn btn-primary btn-sm">发表评论</button>
        </form>
        <?php else: ?>
        <div class="alert alert-light">请先 <a href="login.php">登录</a> 后发表评论</div>
        <?php endif; ?>

        <?php foreach ($mainComments as $comment): ?>
        <div class="comment-item" id="comment-<?= $comment['id'] ?>">
            <div class="d-flex gap-3">
                <div class="comment-avatar">
                    <?php if ($comment['avatar'] && $comment['avatar'] !== 'default_avatar.png'): ?>
                        <img src="uploads/avatars/<?= htmlspecialchars($comment['avatar']) ?>" style="width:100%;height:100%;object-fit:cover;border-radius:50%">
                    <?php else: ?>
                        <?= mb_substr($comment['username'], 0, 1) ?>
                    <?php endif; ?>
                </div>
                <div class="flex-grow-1">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <span class="fw-bold"><?= htmlspecialchars($comment['username']) ?></span>
                            <small class="text-muted"><?= date('Y-m-d H:i', strtotime($comment['created_at'])) ?></small>
                        </div>
                        <?php if (isAdmin() || (isLoggedIn() && $_SESSION['user_id'] == $comment['user_id'])): ?>
                        <form method="POST" class="d-inline" onsubmit="return confirm('确定删除该评论？')">
                            <input type="hidden" name="comment_id" value="<?= $comment['id'] ?>">
                            <button name="action" value="delete_comment" class="btn btn-link text-danger p-0" title="删除评论"><i class="bi bi-trash"></i></button>
                        </form>
                        <?php endif; ?>
                    </div>
                    <div class="mt-1"><?= nl2br(htmlspecialchars($comment['content'])) ?></div>
                    <div class="mt-2 d-flex gap-3 align-items-center">
                        <!-- 点赞按钮 -->
                        <?php if (isLoggedIn()): ?>
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="comment_id" value="<?= $comment['id'] ?>">
                            <button name="action" value="like" class="btn btn-link p-0 <?= in_array($comment['id'], $userLikes) ? 'text-danger' : 'text-muted' ?>">
                                <i class="bi <?= in_array($comment['id'], $userLikes) ? 'bi-heart-fill' : 'bi-heart' ?>"></i>
                                <?= $likeCounts[$comment['id']] ?? 0 ?>
                            </button>
                        </form>
                        <?php else: ?>
                        <span class="text-muted"><i class="bi bi-heart"></i> <?= $likeCounts[$comment['id']] ?? 0 ?></span>
                        <?php endif; ?>
                        <!-- 回复按钮 -->
                        <?php if (isLoggedIn()): ?>
                        <button class="btn btn-link p-0 text-muted" onclick="showReplyForm(<?= $comment['id'] ?>)"><i class="bi bi-reply"></i> 回复</button>
                        <?php endif; ?>
                    </div>
                    <!-- 回复表单 -->
                    <?php if (isLoggedIn()): ?>
                    <div id="reply-form-<?= $comment['id'] ?>" class="reply-form mt-2" style="display:none">
                        <form method="POST">
                            <input type="hidden" name="action" value="comment">
                            <input type="hidden" name="parent_id" value="<?= $comment['id'] ?>">
                            <div class="input-group input-group-sm">
                                <input type="text" name="content" class="form-control" placeholder="回复 <?= htmlspecialchars($comment['username']) ?>..." required>
                                <button type="submit" class="btn btn-primary">回复</button>
                                <button type="button" class="btn btn-outline-secondary" onclick="hideReplyForm(<?= $comment['id'] ?>)">取消</button>
                            </div>
                        </form>
                    </div>
                    <?php endif; ?>
                    <!-- 显示回复 -->
                    <?php if (isset($replies[$comment['id']])): ?>
                    <div class="replies mt-3 ps-3 border-start">
                        <?php foreach ($replies[$comment['id']] as $reply): ?>
                        <div class="comment-item py-2">
                            <div class="d-flex gap-2">
                                <div class="comment-avatar" style="width:30px;height:30px;font-size:0.8rem">
                                    <?php if ($reply['avatar'] && $reply['avatar'] !== 'default_avatar.png'): ?>
                                        <img src="uploads/avatars/<?= htmlspecialchars($reply['avatar']) ?>" style="width:100%;height:100%;object-fit:cover;border-radius:50%">
                                    <?php else: ?>
                                        <?= mb_substr($reply['username'], 0, 1) ?>
                                    <?php endif; ?>
                                </div>
                                <div class="flex-grow-1">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <span class="fw-bold" style="font-size:0.9rem"><?= htmlspecialchars($reply['username']) ?></span>
                                            <small class="text-muted"><?= date('Y-m-d H:i', strtotime($reply['created_at'])) ?></small>
                                        </div>
                                        <?php if (isAdmin() || (isLoggedIn() && $_SESSION['user_id'] == $reply['user_id'])): ?>
                                        <form method="POST" class="d-inline" onsubmit="return confirm('确定删除该回复？')">
                                            <input type="hidden" name="comment_id" value="<?= $reply['id'] ?>">
                                            <button name="action" value="delete_comment" class="btn btn-link text-danger p-0" title="删除回复"><i class="bi bi-trash" style="font-size:0.8rem"></i></button>
                                        </form>
                                        <?php endif; ?>
                                    </div>
                                    <div style="font-size:0.9rem"><?= nl2br(htmlspecialchars($reply['content'])) ?></div>
                                    <div class="mt-1">
                                        <?php if (isLoggedIn()): ?>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="comment_id" value="<?= $reply['id'] ?>">
                                            <button name="action" value="like" class="btn btn-link p-0 <?= in_array($reply['id'], $userLikes) ? 'text-danger' : 'text-muted' ?>" style="font-size:0.85rem">
                                                <i class="bi <?= in_array($reply['id'], $userLikes) ? 'bi-heart-fill' : 'bi-heart' ?>"></i>
                                                <?= $likeCounts[$reply['id']] ?? 0 ?>
                                            </button>
                                        </form>
                                        <?php else: ?>
                                        <span class="text-muted" style="font-size:0.85rem"><i class="bi bi-heart"></i> <?= $likeCounts[$reply['id']] ?? 0 ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>

        <?php if (empty($mainComments)): ?>
        <div class="empty-state py-3"><i class="bi bi-chat" style="font-size:2rem"></i><p class="mt-2">暂无评论，快来抢沙发！</p></div>
        <?php endif; ?>
    </div>
</div>

<script>
function showReplyForm(commentId) {
    document.getElementById('reply-form-' + commentId).style.display = 'block';
    document.querySelector('#reply-form-' + commentId + ' input[name="content"]').focus();
}
function hideReplyForm(commentId) {
    document.getElementById('reply-form-' + commentId).style.display = 'none';
}
</script>

<?php require_once 'includes/footer.php'; ?>
