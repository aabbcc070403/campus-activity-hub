<?php
$pageTitle = '发布活动';
require_once 'includes/header.php';
requireLogin();

$db = getDB();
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
    elseif (empty($start_time)) { $error = '请选择开始时间'; }
    elseif (empty($end_time)) { $error = '请选择结束时间'; }
    elseif ($start_time >= $end_time) { $error = '结束时间必须晚于开始时间'; }
    else {
        // 处理海报上传
        $poster = '';
        if (!empty($_FILES['poster']['name'])) {
            $ext = strtolower(pathinfo($_FILES['poster']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            if (!in_array($ext, $allowed)) { $error = '仅支持 jpg/png/gif/webp 格式图片'; }
            elseif ($_FILES['poster']['size'] > MAX_UPLOAD_SIZE) { $error = '图片大小不能超过5MB'; }
            else {
                $poster = uniqid() . '.' . $ext;
                move_uploaded_file($_FILES['poster']['tmp_name'], UPLOAD_DIR . $poster);
            }
        }

        // 处理附件上传
        $attachment = '';
        if (!empty($_FILES['attachment']['name'])) {
            $ext = strtolower(pathinfo($_FILES['attachment']['name'], PATHINFO_EXTENSION));
            $allowed_ext = ['doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'pdf', 'txt', 'zip', 'rar'];
            if (!in_array($ext, $allowed_ext)) { $error = '附件仅支持 doc/docx/xls/xlsx/ppt/pptx/pdf/txt/zip/rar 格式'; }
            elseif ($_FILES['attachment']['size'] > 10 * 1024 * 1024) { $error = '附件大小不能超过10MB'; }
            else {
                $attachmentDir = UPLOAD_DIR . 'attachments/';
                if (!is_dir($attachmentDir)) { mkdir($attachmentDir, 0755, true); }
                $attachment = uniqid() . '_'. preg_replace('/[^a-zA-Z0-9._-]/', '', $_FILES['attachment']['name']);
                move_uploaded_file($_FILES['attachment']['tmp_name'], $attachmentDir . $attachment);
            }
        }

        if (!$error) {
            $stmt = $db->prepare("INSERT INTO activities (title, description, category_id, location, start_time, end_time, max_participants, poster, attachment, allow_attachment, user_id, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
            $stmt->execute([$title, $description, $category_id ?: null, $location, $start_time, $end_time, $max_participants, $poster, $attachment, $allow_attachment, $_SESSION['user_id']]);
            header('Location: profile.php?msg=published');
            exit;
        }
    }
}
?>

<a href="profile.php" class="btn btn-outline-secondary mb-3"><i class="bi bi-arrow-left"></i> 返回个人中心</a>
<div class="form-card fade-in" style="max-width:800px">
    <h2><i class="bi bi-plus-circle text-primary"></i> 发布活动</h2>
    <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <form method="POST" enctype="multipart/form-data">
        <div class="mb-3">
            <label class="form-label">活动标题 <span class="text-danger">*</span></label>
            <input type="text" name="title" class="form-control" placeholder="请输入活动标题" required>
        </div>
        <div class="mb-3">
            <label class="form-label">活动分类</label>
            <select name="category_id" class="form-select">
                <option value="">请选择分类</option>
                <?php foreach ($categories as $cat): ?>
                <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label">活动描述</label>
            <textarea name="description" class="form-control" rows="5" placeholder="详细描述活动内容..."></textarea>
        </div>
        <div class="row mb-3">
            <div class="col-md-6">
                <label class="form-label">开始时间 <span class="text-danger">*</span></label>
                <input type="datetime-local" name="start_time" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">结束时间 <span class="text-danger">*</span></label>
                <input type="datetime-local" name="end_time" class="form-control" required>
            </div>
        </div>
        <div class="row mb-3">
            <div class="col-md-6">
                <label class="form-label">活动地点</label>
                <input type="text" name="location" class="form-control" placeholder="如：教学楼A301">
            </div>
            <div class="col-md-6">
                <label class="form-label">最大参与人数</label>
                <input type="number" name="max_participants" class="form-control" placeholder="0为不限人数" min="0">
            </div>
        </div>
        <div class="mb-3">
            <label class="form-label">活动海报</label>
            <input type="file" name="poster" id="poster" class="form-control" accept="image/*">
            <div class="form-text">支持 jpg/png/gif/webp，最大5MB</div>
            <img id="posterPreview" class="img-fluid rounded mt-2" style="max-height:200px;display:none">
        </div>
        <div class="mb-3">
            <label class="form-label">活动附件</label>
            <input type="file" name="attachment" class="form-control">
            <div class="form-text">支持 doc/docx/xls/xlsx/ppt/pptx/pdf/txt/zip/rar，最大10MB（供报名人下载）</div>
        </div>
        <div class="mb-3">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="allow_attachment" id="allow_attachment" value="1">
                <label class="form-check-label" for="allow_attachment">
                    允许报名人上传附件（如作品、简历等）
                </label>
            </div>
            <div class="form-text">勾选后，报名人在报名时可以上传附件文件</div>
        </div>
        <button type="submit" class="btn btn-gradient w-100">提交发布</button>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?>
