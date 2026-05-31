<?php
$pageTitle = '活动列表';
require_once 'includes/header.php';
require_once 'includes/db.php';

$db = getDB();

// 筛选参数
$keyword = $_GET['q'] ?? '';
$categoryId = $_GET['cat'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 9;
$offset = ($page - 1) * $perPage;

// 构建查询
$where = ["a.status = 'approved'"];
$params = [];

if ($keyword) {
    $where[] = "a.title LIKE ?";
    $params[] = "%$keyword%";
}
if ($categoryId) {
    $where[] = "a.category_id = ?";
    $params[] = $categoryId;
}

$whereClause = implode(' AND ', $where);

// 总数
$countStmt = $db->prepare("SELECT COUNT(*) FROM activities a WHERE $whereClause");
$countStmt->execute($params);
$total = $countStmt->fetchColumn();
$totalPages = ceil($total / $perPage);

// 活动列表
$stmt = $db->prepare("SELECT a.*, c.name as category_name, u.username FROM activities a LEFT JOIN categories c ON a.category_id=c.id LEFT JOIN users u ON a.user_id=u.id WHERE $whereClause ORDER BY a.created_at DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$activities = $stmt->fetchAll();

// 分类列表
$categories = $db->query("SELECT * FROM categories WHERE id < 7 ORDER BY sort_order")->fetchAll();
?>

<a href="index.php" class="btn btn-outline-secondary mb-3"><i class="bi bi-arrow-left"></i> 返回首页</a>
<h2 class="fw-bold mb-4"><i class="bi bi-calendar3"></i> 活动列表</h2>

<!-- 搜索和筛选 -->
<div class="row mb-4">
    <div class="col-md-8">
        <form action="activities.php" method="GET" class="d-flex gap-2">
            <?php if ($categoryId): ?><input type="hidden" name="cat" value="<?= htmlspecialchars($categoryId) ?>"><?php endif; ?>
            <input type="text" name="q" class="form-control" placeholder="搜索活动..." value="<?= htmlspecialchars($keyword) ?>">
            <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i></button>
        </form>
    </div>
</div>

<!-- 分类标签 -->
<div class="filter-tags mb-4">
    <a href="activities.php" class="badge <?= !$categoryId ? 'bg-primary' : 'bg-light text-dark' ?> me-2 mb-2">全部</a>
    <?php foreach ($categories as $cat): ?>
    <a href="activities.php?cat=<?= $cat['id'] ?><?= $keyword ? '&q=' . urlencode($keyword) : '' ?>" class="badge <?= $categoryId == $cat['id'] ? 'bg-primary' : 'bg-light text-dark' ?> me-2 mb-2"><?= htmlspecialchars($cat['name']) ?></a>
    <?php endforeach; ?>
</div>

<div class="mb-3 text-muted">共找到 <?= $total ?> 个活动</div>

<!-- 活动列表 -->
<div class="row g-4">
    <?php if (empty($activities)): ?>
        <div class="col-12 empty-state"><i class="bi bi-calendar-x"></i><p>暂无符合条件的活动</p></div>
    <?php else: ?>
        <?php foreach ($activities as $act): ?>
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
                        <div><i class="bi bi-person"></i>发布者: <?= htmlspecialchars($act['username']) ?></div>
                    </div>
                    <a href="activity_detail.php?id=<?= $act['id'] ?>" class="btn btn-primary btn-sm w-100">查看详情</a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- 分页 -->
<?php if ($totalPages > 1): ?>
<nav class="mt-4">
    <ul class="pagination justify-content-center">
        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
            <a class="page-link" href="?page=<?= $page-1 ?><?= $keyword ? '&q=' . urlencode($keyword) : '' ?><?= $categoryId ? '&cat=' . $categoryId : '' ?>">上一页</a>
        </li>
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
        <li class="page-item <?= $i == $page ? 'active' : '' ?>">
            <a class="page-link" href="?page=<?= $i ?><?= $keyword ? '&q=' . urlencode($keyword) : '' ?><?= $categoryId ? '&cat=' . $categoryId : '' ?>"><?= $i ?></a>
        </li>
        <?php endfor; ?>
        <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
            <a class="page-link" href="?page=<?= $page+1 ?><?= $keyword ? '&q=' . urlencode($keyword) : '' ?><?= $categoryId ? '&cat=' . $categoryId : '' ?>">下一页</a>
        </li>
    </ul>
</nav>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
