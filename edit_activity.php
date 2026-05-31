<?php
$pageTitle = '编辑活动';
require_once 'includes/header.php';
requireLogin();

$db = getDB();
$id = intval($_GET['id'] ?? 0);
if (!$id) { header('Location: profile.php'); exit; }

$stmt = $db->prepare("SELECT * FROM activities WHERE id=?");
$stmt->execute([$id]);
$activity = $stmt->fetch();
if (!$activity) { die('活动不存在'); }
if ($_SESSION['user_id'] != $activity['user_id'] && !isAdmin()) { die('无权编辑'); }

$categories = $db->query("SELECT * FROM categories ORDER BY sort_order")->fetchAll();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $category_id = intval($_POST['category_id'] ?? 0);
    $location = trim($_POST['location'] ?? '');
    $start_time = $_POST['start_time'] ?? '';
    $end_time = $_POST['end_time'] ?? '';
    $max_participants = intval($_POST['max_participants'] ?? 0);
    $allow_attachment = isset($_POST['allow_attachment']) ? 1 : 0;

    if (empty($title)) { $error = '请输入活动标题'; }
    else {
        $poster = $activity['poster'];
        if (!empty($_FILES['poster']['name'])) {
            $ext = strtolower(pathinfo($_FILES['poster']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            if (in_array($ext, $allowed) && $_FILES['poster']['size'] <= MAX_UPLOAD_SIZE) {
                $poster = uniqid() . '.' . $ext;
                move_uploaded_file($_FILES['poster']['tmp_name'], UPLOAD_DIR . $poster);
            }
        }

        // 处理附件上传
        $attachment = $activity['attachment'];
        if (!empty($_FILES['attachment']['name'])) {
            $ext = strtolower(pathinfo($_FILES['attachment']['name'], PATHINFO_EXTENSION));
            $allowed_ext = ['doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'pdf', 'txt', 'zip', 'rar'];
            if (in_array($ext, $allowed_ext) && $_FILES['attachment']['size'] <= 10 * 1024 * 1024) {
                $attachmentDir = UPLOAD_DIR . 'attachments/';
                if (!is_dir($attachmentDir)) { mkdir($attachmentDir, 0755, true); }
                // 删除旧附件
                if ($activity['attachment'] && file_exists($attachmentDir . $activity['attachment'])) {
                    unlink($attachmentDir . $activity['attachment']);
                }
                $attachment = uniqid() . '_'. preg_replace('/[^a-zA-Z0-9._-]/', '', $_FILES['attachment']['name']);
                move_uploaded_file($_FILES['attachment']['tmp_name'], $attachmentDir . $attachment);
            }
        }

        $stmt = $db->prepare("UPDATE activities SET title=?, description=?, category_id=?, location=?, start_time=?, end_time=?, max_participants=?, poster=?, attachment=?, allow_attachment=? WHERE id=?");
        $stmt->execute([$title, $description, $category_id ?: null, $location, $start_time, $end_time, $max_participants, $poster, $attachment, $allow_attachment, $id]);
        header('Location: profile.php?msg=updated');
        exit;
    }
}
?>

<a href="profile.php" class="btn btn-outline-secondary mb-3"><i class="bi bi-arrow-left"></i> 返回个人中心</a>
<div class="form-card fade-in" style="max-width:800px">
    <h2><i class="bi bi-pencil text-primary"></i> 编辑活动</h2>
    <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <form method="POST" enctype="multipart/form-data">
        <div class="mb-3">
            <label class="form-label">活动标题 <span class="text-danger">*</span></label>
            <input type="text" name="title" class="form-control" value="<?= htmlspecialchars($activity['title']) ?>" required>
        </div>
        <div class="mb-3">
            <label class="form-label">活动分类</label>
            <select name="category_id" class="form-select">
                <option value="">请选择分类</option>
                <?php foreach ($categories as $cat): ?>
                <option value="<?= $cat['id'] ?>" <?= $activity['category_id'] == $cat['id'] ? 'selected' : '' ?>><?= htmlspecialchars($cat['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label">活动描述</label>
            <textarea name="description" class="form-control" rows="5"><?= htmlspecialchars($activity['description'] ?? '') ?></textarea>
        </div>
        <div class="row mb-3">
            <div class="col-md-6">
                <label class="form-label">开始时间</label>
                <input type="datetime-local" name="start_time" class="form-control" value="<?= date('Y-m-d\TH:i', strtotime($activity['start_time'])) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">结束时间</label>
                <input type="datetime-local" name="end_time" class="form-control" value="<?= date('Y-m-d\TH:i', strtotime($activity['end_time'])) ?>">
            </div>
        </div>
        <div class="row mb-3">
            <div class="col-md-6">
                <label class="form-label">活动地点</label>
                <input type="text" name="location" class="form-control" value="<?= htmlspecialchars($activity['location'] ?? '') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">最大参与人数</label>
                <input type="number" name="max_participants" class="form-control" value="<?= $activity['max_participants'] ?>" min="0">
            </div>
        </div>
        <div class="mb-3">
            <label class="form-label">活动海报</label>
            <?php if ($activity['poster']): ?>
            <div class="mb-2"><img src="uploads/<?= htmlspecialchars($activity['poster']) ?>" class="rounded" style="max-height:100px"></div>
            <?php endif; ?>
            <input type="file" name="poster" class="form-control" accept="image/*">
            <div class="form-text">留空则保持原有海报</div>
        </div>
        <div class="mb-3">
            <label class="form-label">活动附件</label>
            <?php if ($activity['attachment']): ?>
            <div class="mb-2"><i class="bi bi-file-earmark"></i> <?= htmlspecialchars($activity['attachment']) ?></div>
            <?php endif; ?>
            <input type="file" name="attachment" class="form-control">
            <div class="form-text">支持 doc/docx/xls/xlsx/ppt/pptx/pdf/txt/zip/rar，最大10MB，留空则保持原附件</div>
        </div>
        <div class="mb-3">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="allow_attachment" id="allow_attachment" value="1" <?= $activity['allow_attachment'] ? 'checked' : '' ?>>
                <label class="form-check-label" for="allow_attachment">
                    允许报名人上传附件（如作品、简历等）
                </label>
            </div>
            <div class="form-text">勾选后，报名人在报名时可以上传附件文件</div>
        </div>
        <button type="submit" class="btn btn-gradient w-100">保存修改</button>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?>
