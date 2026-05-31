<?php
$pageTitle = '个人中心';
require_once 'includes/header.php';
requireLogin();

$db = getDB();
$user = currentUser();

// 处理删除活动
$deleteMsg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_activity') {
    $deleteId = intval($_POST['activity_id'] ?? 0);
    if ($deleteId > 0) {
        // 检查是否是当前用户的活动
        $checkStmt = $db->prepare("SELECT id FROM activities WHERE id=? AND user_id=?");
        $checkStmt->execute([$deleteId, $_SESSION['user_id']]);
        if ($checkStmt->fetch()) {
            // 删除相关数据
            $db->prepare("DELETE FROM comments WHERE activity_id=?")->execute([$deleteId]);
            $db->prepare("DELETE FROM registrations WHERE activity_id=?")->execute([$deleteId]);
            // 删除海报文件
            $posterStmt = $db->prepare("SELECT poster FROM activities WHERE id=?");
            $posterStmt->execute([$deleteId]);
            $poster = $posterStmt->fetchColumn();
            if ($poster && file_exists(UPLOAD_DIR . $poster)) {
                unlink(UPLOAD_DIR . $poster);
            }
            // 删除活动
            $db->prepare("DELETE FROM activities WHERE id=?")->execute([$deleteId]);
            $deleteMsg = '活动已成功删除！';
        }
    }
}

// 处理个人信息修改
$editError = '';
$editSuccess = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    $real_name = trim($_POST['real_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // 处理头像上传
    $avatar = $user['avatar'];
    if (!empty($_FILES['avatar']['name'])) {
        $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (!in_array($ext, $allowed)) {
            $editError = '头像仅支持 jpg/png/gif/webp 格式图片';
        } elseif ($_FILES['avatar']['size'] > 2 * 1024 * 1024) {
            $editError = '头像图片大小不能超过2MB';
        } else {
            $avatar = 'avatar_' . $_SESSION['user_id'] . '_' . uniqid() . '.' . $ext;
            $avatarDir = UPLOAD_DIR . 'avatars/';
            if (!is_dir($avatarDir)) {
                mkdir($avatarDir, 0755, true);
            }
            move_uploaded_file($_FILES['avatar']['tmp_name'], $avatarDir . $avatar);
            // 删除旧头像（如果不是默认头像）
            if ($user['avatar'] !== 'default_avatar.png' && file_exists(UPLOAD_DIR . 'avatars/' . $user['avatar'])) {
                unlink(UPLOAD_DIR . 'avatars/' . $user['avatar']);
            }
        }
    }

    if (empty($editError)) {
        if (empty($real_name)) {
            $editError = '真实姓名不能为空';
        } elseif (!empty($new_password) && strlen($new_password) < 6) {
            $editError = '新密码至少6个字符';
        } elseif ($new_password !== $confirm_password) {
            $editError = '两次密码输入不一致';
        } else {
            try {
                updateUserProfile($_SESSION['user_id'], $real_name, $email, $phone, $new_password, $avatar);
                $editSuccess = '个人信息修改成功！';
                $user = currentUser(); // 刷新用户信息
            } catch (Exception $e) {
                $editError = '修改失败：' . $e->getMessage();
            }
        }
    }
}

// 我发布的活动
$myActivities = $db->prepare("SELECT a.*, c.name as category_name FROM activities a LEFT JOIN categories c ON a.category_id=c.id WHERE a.user_id=? ORDER BY a.created_at DESC");
$myActivities->execute([$_SESSION['user_id']]);
$myActs = $myActivities->fetchAll();

// 我报名的活动
$myRegistrations = $db->prepare("SELECT a.*, c.name as category_name, r.status as reg_status, r.created_at as reg_time FROM registrations r JOIN activities a ON r.activity_id=a.id LEFT JOIN categories c ON a.category_id=c.id WHERE r.user_id=? AND r.status='registered' ORDER BY a.start_time DESC");
$myRegistrations->execute([$_SESSION['user_id']]);
$myRegs = $myRegistrations->fetchAll();
?>

<a href="index.php" class="btn btn-outline-secondary mb-3"><i class="bi bi-arrow-left"></i> 返回首页</a>

<?php if ($deleteMsg): ?>
<div class="alert alert-success alert-dismissible fade show"><?= htmlspecialchars($deleteMsg) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if (isset($_GET['msg']) && $_GET['msg'] === 'published'): ?>
<div class="alert alert-success alert-dismissible fade show">活动发布成功！请等待管理员审核。<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<!-- 个人信息头部 -->
<div class="profile-header fade-in">
    <div class="d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-3">
            <div class="avatar">
                <?php if ($user['avatar'] && $user['avatar'] !== 'default_avatar.png'): ?>
                    <img src="uploads/avatars/<?= htmlspecialchars($user['avatar']) ?>" alt="头像" style="width:100%;height:100%;object-fit:cover;border-radius:50%">
                <?php else: ?>
                    <i class="bi bi-person"></i>
                <?php endif; ?>
            </div>
            <div>
                <h3 class="mb-0"><?= htmlspecialchars($user['real_name'] ?: $user['username']) ?></h3>
                <small class="opacity-75">@<?= htmlspecialchars($user['username']) ?> · 学号：<?= htmlspecialchars($user['student_id'] ?? '未填写') ?> · 注册于 <?= date('Y年m月d日', strtotime($user['created_at'])) ?></small>
            </div>
        </div>
        <button class="btn btn-light btn-sm" onclick="showEditProfile()"><i class="bi bi-pencil-square"></i> 修改信息</button>
    </div>
</div>

<!-- Tab 导航 -->
<ul class="nav nav-tabs mb-4" role="tablist">
    <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#myActivities">我发布的 (<?= count($myActs) ?>)</a></li>
    <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#myRegistrations">我报名的 (<?= count($myRegs) ?>)</a></li>
</ul>

<div class="tab-content">
    <!-- 我发布的 -->
    <div class="tab-pane fade show active" id="myActivities">
        <?php if (empty($myActs)): ?>
        <div class="empty-state"><i class="bi bi-calendar-plus"></i><p>你还没有发布过活动</p><a href="publish.php" class="btn btn-primary">发布活动</a></div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead><tr><th>活动名称</th><th>分类</th><th>时间</th><th>报名</th><th>状态</th><th>操作</th></tr></thead>
                <tbody>
                <?php foreach ($myActs as $act): ?>
                <tr>
                    <td><a href="activity_detail.php?id=<?= $act['id'] ?>"><?= htmlspecialchars($act['title']) ?></a></td>
                    <td><span class="badge bg-light text-dark"><?= htmlspecialchars($act['category_name'] ?? '-') ?></span></td>
                    <td><?= date('m/d H:i', strtotime($act['start_time'])) ?></td>
                    <td><?= $act['current_participants'] ?><?= $act['max_participants'] > 0 ? '/' . $act['max_participants'] : '' ?></td>
                    <td>
                        <?php if ($act['status'] === 'approved'): ?><span class="badge bg-success">已通过</span>
                        <?php elseif ($act['status'] === 'pending'): ?><span class="badge bg-warning">待审核</span>
                        <?php elseif ($act['status'] === 'rejected'): ?><span class="badge bg-danger">已拒绝</span>
                        <?php else: ?><span class="badge bg-secondary">已结束</span><?php endif; ?>
                    </td>
                    <td>
                        <a href="edit_activity.php?id=<?= $act['id'] ?>" class="btn btn-outline-primary btn-sm">编辑</a>
                        <form method="POST" class="d-inline" onsubmit="return confirm('确定要删除这个活动吗？删除后无法恢复！')">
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
    </div>

    <!-- 我报名的 -->
    <div class="tab-pane fade" id="myRegistrations">
        <?php if (empty($myRegs)): ?>
        <div class="empty-state"><i class="bi bi-calendar-check"></i><p>你还没有报名任何活动</p><a href="activities.php" class="btn btn-primary">浏览活动</a></div>
        <?php else: ?>
        <div class="row g-4">
            <?php foreach ($myRegs as $act): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card activity-card">
                    <div class="card-body">
                        <h5 class="card-title"><?= htmlspecialchars($act['title']) ?></h5>
                        <div class="meta-info">
                            <div><i class="bi bi-clock"></i><?= date('m月d日 H:i', strtotime($act['start_time'])) ?></div>
                            <div><i class="bi bi-geo-alt"></i><?= htmlspecialchars($act['location'] ?? '待定') ?></div>
                        </div>
                        <a href="activity_detail.php?id=<?= $act['id'] ?>" class="btn btn-primary btn-sm w-100 mt-2">查看详情</a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- 修改信息 -->
    <div class="tab-pane fade" id="editProfile">
        <div class="form-card">
            <h4><i class="bi bi-person-gear text-primary"></i> 修改个人信息</h4>
            <?php if ($editError): ?><div class="alert alert-danger"><?= htmlspecialchars($editError) ?></div><?php endif; ?>
            <?php if ($editSuccess): ?><div class="alert alert-success"><?= htmlspecialchars($editSuccess) ?></div><?php endif; ?>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="update_profile">
                <div class="mb-3 text-center">
                    <label class="form-label">头像</label>
                    <div class="mb-2">
                        <?php if ($user['avatar'] && $user['avatar'] !== 'default_avatar.png'): ?>
                            <img src="uploads/avatars/<?= htmlspecialchars($user['avatar']) ?>" class="rounded-circle" style="width:100px;height:100px;object-fit:cover" id="avatarPreview">
                        <?php else: ?>
                            <div class="avatar mx-auto" style="width:100px;height:100px;font-size:2.5rem" id="avatarPreview"><i class="bi bi-person"></i></div>
                        <?php endif; ?>
                    </div>
                    <input type="file" name="avatar" id="avatarInput" class="form-control" accept="image/*" style="max-width:300px;margin:0 auto">
                    <small class="text-muted">支持 jpg/png/gif/webp，最大2MB</small>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">学号</label>
                        <input type="text" class="form-control" value="<?= htmlspecialchars($user['student_id'] ?? '') ?>" disabled>
                        <small class="text-muted">学号不可修改</small>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">用户名</label>
                        <input type="text" class="form-control" value="<?= htmlspecialchars($user['username']) ?>" disabled>
                        <small class="text-muted">用户名不可修改</small>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">真实姓名 <span class="text-danger">*</span></label>
                    <input type="text" name="real_name" class="form-control" value="<?= htmlspecialchars($user['real_name'] ?? '') ?>" required>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">邮箱</label>
                        <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email'] ?? '') ?>" placeholder="选填">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">手机号</label>
                        <input type="tel" name="phone" class="form-control" value="<?= htmlspecialchars($user['phone'] ?? '') ?>" placeholder="选填">
                    </div>
                </div>
                <hr>
                <h5 class="mb-3">修改密码（不修改请留空）</h5>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">新密码</label>
                        <input type="password" name="new_password" class="form-control" placeholder="至少6个字符">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">确认新密码</label>
                        <input type="password" name="confirm_password" class="form-control" placeholder="再次输入新密码">
                    </div>
                </div>
                <button type="submit" class="btn btn-gradient">保存修改</button>
            </form>
        </div>
    </div>
</div>

<script>
function showEditProfile() {
    // 隐藏所有 tab 内容
    document.querySelectorAll('.tab-pane').forEach(pane => {
        pane.classList.remove('show', 'active');
    });
    // 显示修改信息 tab
    const editPane = document.getElementById('editProfile');
    editPane.classList.add('show', 'active');
    // 更新 tab 导航状态
    document.querySelectorAll('.nav-link').forEach(link => {
        link.classList.remove('active');
    });
    // 滚动到修改信息区域
    editPane.scrollIntoView({ behavior: 'smooth' });
}

// 头像预览
document.getElementById('avatarInput').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const preview = document.getElementById('avatarPreview');
            if (preview.tagName === 'IMG') {
                preview.src = e.target.result;
            } else {
                // 替换默认头像为图片
                const img = document.createElement('img');
                img.src = e.target.result;
                img.className = 'rounded-circle';
                img.style.cssText = 'width:100px;height:100px;object-fit:cover';
                img.id = 'avatarPreview';
                preview.parentNode.replaceChild(img, preview);
            }
        };
        reader.readAsDataURL(file);
    }
});
</script>
<?php require_once 'includes/footer.php'; ?>
