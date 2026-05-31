<?php
$pageTitle = '首页';
require_once 'includes/header.php';
require_once 'includes/db.php';

$db = getDB();

// 获取分类
$categories = $db->query("SELECT * FROM categories WHERE id < 7 ORDER BY sort_order")->fetchAll();

// 获取热门活动（最近发布的已审核活动）
$stmt = $db->prepare("SELECT a.*, c.name as category_name, u.username FROM activities a LEFT JOIN categories c ON a.category_id=c.id LEFT JOIN users u ON a.user_id=u.id WHERE a.status='approved' AND a.end_time > NOW() ORDER BY a.current_participants DESC, a.created_at DESC LIMIT 6");
$stmt->execute();
$hotActivities = $stmt->fetchAll();

// 获取最新活动
$stmt2 = $db->prepare("SELECT a.*, c.name as category_name, u.username FROM activities a LEFT JOIN categories c ON a.category_id=c.id LEFT JOIN users u ON a.user_id=u.id WHERE a.status='approved' AND a.end_time > NOW() ORDER BY a.created_at DESC LIMIT 6");
$stmt2->execute();
$newActivities = $stmt2->fetchAll();
?>

<!-- Hero Banner -->
<section class="hero-banner mb-5">
    <div class="container position-relative">
        <h1 class="mb-3">发现校园精彩活动</h1>
        <p class="mb-4">发布、报名、参与 —— 让校园生活更精彩</p>
        <form action="activities.php" method="GET" class="search-box">
            <input type="text" name="q" class="form-control" placeholder="搜索你感兴趣的活动...">
            <button type="submit" class="btn"><i class="bi bi-search"></i> 搜索</button>
        </form>
    </div>
</section>

<!-- 活动分类 -->
<section class="container mb-5">
    <h3 class="fw-bold mb-4"><i class="bi bi-grid"></i> 活动分类</h3>
    <div class="row g-3">
        <?php foreach ($categories as $cat): ?>
        <div class="col-6 col-md-4 col-lg-3">
            <a href="activities.php?cat=<?= $cat['id'] ?>" class="category-card">
                <i class="bi <?= htmlspecialchars($cat['icon']) ?>"></i>
                <div class="fw-bold"><?= htmlspecialchars($cat['name']) ?></div>
            </a>
        </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- 热门活动 -->
<section class="container mb-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold mb-0"><i class="bi bi-fire"></i> 热门活动</h3>
        <a href="activities.php" class="btn btn-outline-primary btn-sm">查看全部 <i class="bi bi-arrow-right"></i></a>
    </div>
    <div class="row g-4">
        <?php if (empty($hotActivities)): ?>
            <div class="col-12 empty-state"><i class="bi bi-calendar-x"></i><p>暂无活动，快来发布第一个吧！</p></div>
        <?php else: ?>
            <?php foreach ($hotActivities as $act): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card activity-card position-relative">
                    <?php if ($act['poster']): ?>
                        <img src="uploads/<?= htmlspecialchars($act['poster']) ?>" class="card-img-top" alt="">
                    <?php else: ?>
                        <div class="card-img-top activity-placeholder" style="background:linear-gradient(135deg, #4361ee, #f72585);display:flex;align-items:center;justify-content:center;min-height:200px;">
                            <h4 class="text-white text-center fw-bold px-3"><?= htmlspecialchars(mb_strimwidth($act['title'], 0, 20, '...')) ?></h4>
                        </div>
                    <?php endif; ?>
                    <span class="badge bg-primary badge-status"><?= htmlspecialchars($act['category_name'] ?? '未分类') ?></span>
                    <div class="card-body">
                        <h5 class="card-title"><?= htmlspecialchars($act['title']) ?></h5>
                        <div class="meta-info mb-2">
                            <div><i class="bi bi-clock"></i><?= date('m月d日 H:i', strtotime($act['start_time'])) ?></div>
                            <div><i class="bi bi-geo-alt"></i><?= htmlspecialchars($act['location'] ?? '待定') ?></div>
                            <div><i class="bi bi-people"></i><?= $act['current_participants'] ?>人报名<?= $act['max_participants'] > 0 ? '/' . $act['max_participants'] . '人' : '' ?></div>
                        </div>
                        <a href="activity_detail.php?id=<?= $act['id'] ?>" class="btn btn-primary btn-sm w-100">查看详情</a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>

<!-- 最新发布 -->
<section class="container mb-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold mb-0"><i class="bi bi-clock-history"></i> 最新发布</h3>
        <a href="activities.php" class="btn btn-outline-primary btn-sm">查看全部 <i class="bi bi-arrow-right"></i></a>
    </div>
    <div class="row g-4">
        <?php foreach ($newActivities as $act): ?>
        <div class="col-md-6 col-lg-4">
            <div class="card activity-card position-relative">
                <?php if ($act['poster']): ?>
                    <img src="uploads/<?= htmlspecialchars($act['poster']) ?>" class="card-img-top" alt="">
                <?php else: ?>
                    <div class="card-img-top activity-placeholder" style="background:linear-gradient(135deg, #f72585, #4361ee);display:flex;align-items:center;justify-content:center;min-height:200px;">
                        <h4 class="text-white text-center fw-bold px-3"><?= htmlspecialchars(mb_strimwidth($act['title'], 0, 20, '...')) ?></h4>
                    </div>
                <?php endif; ?>
                <span class="badge bg-danger badge-status">最新</span>
                <div class="card-body">
                    <h5 class="card-title"><?= htmlspecialchars($act['title']) ?></h5>
                    <div class="meta-info mb-2">
                        <div><i class="bi bi-clock"></i><?= date('m月d日 H:i', strtotime($act['start_time'])) ?></div>
                        <div><i class="bi bi-geo-alt"></i><?= htmlspecialchars($act['location'] ?? '待定') ?></div>
                    </div>
                    <a href="activity_detail.php?id=<?= $act['id'] ?>" class="btn btn-primary btn-sm w-100">查看详情</a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
