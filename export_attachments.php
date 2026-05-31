<?php
require_once 'includes/db.php';

if (!isset($_SESSION['user_id'])) {
    die('请先登录');
}

$db = getDB();
$id = intval($_GET['id'] ?? 0);
if (!$id) { header('Location: activities.php'); exit; }

// 获取活动信息
$stmt = $db->prepare("SELECT * FROM activities WHERE id=?");
$stmt->execute([$id]);
$activity = $stmt->fetch();
if (!$activity) { die('活动不存在'); }

// 检查权限
if ($_SESSION['user_id'] != $activity['user_id'] && $_SESSION['role'] !== 'admin') {
    die('权限不足');
}

// 获取有附件的报名记录
$registrations = $db->prepare("
    SELECT u.student_id, u.real_name, u.username, r.attachment, r.created_at as register_time
    FROM registrations r
    JOIN users u ON r.user_id = u.id
    WHERE r.activity_id = ? AND r.status = 'registered' AND r.attachment IS NOT NULL AND r.attachment != ''
    ORDER BY r.created_at ASC
");
$registrations->execute([$id]);
$attendees = $registrations->fetchAll();

if (empty($attendees)) {
    die('暂无报名附件');
}

// 创建临时目录
$tempDir = sys_get_temp_dir() . '/attachments_' . uniqid();
mkdir($tempDir);

// 复制附件到临时目录
$attachDir = UPLOAD_DIR . 'registration_attachments/';
$index = 1;
foreach ($attendees as $a) {
    $sourceFile = $attachDir . $a['attachment'];
    if (file_exists($sourceFile)) {
        $ext = pathinfo($a['attachment'], PATHINFO_EXTENSION);
        $newName = $index . '_' . ($a['student_id'] ?: $a['username']) . '_' . ($a['real_name'] ?: $a['username']) . '.' . $ext;
        copy($sourceFile, $tempDir . '/' . $newName);
        $index++;
    }
}

// 创建ZIP文件
$zipFile = tempnam(sys_get_temp_dir(), 'zip');
$zip = new ZipArchive();
$zip->open($zipFile, ZipArchive::CREATE | ZipArchive::OVERWRITE);

$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($tempDir));
foreach ($files as $file) {
    if ($file->isFile()) {
        $relativePath = str_replace($tempDir . DIRECTORY_SEPARATOR, '', $file->getPathname());
        $zip->addFile($file->getPathname(), $relativePath);
    }
}
$zip->close();

// 清理临时目录
function rrmdir($dir) {
    if (is_dir($dir)) {
        $objects = scandir($dir);
        foreach ($objects as $object) {
            if ($object != "." && $object != "..") {
                if (is_dir($dir . "/" . $object)) rrmdir($dir . "/" . $object);
                else unlink($dir . "/" . $object);
            }
        }
        rmdir($dir);
    }
}
rrmdir($tempDir);

// 输出文件
$filename = $activity['title'] . '_报名附件_' . date('Ymd') . '.zip';
header('Content-Type: application/zip');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . filesize($zipFile));

readfile($zipFile);
unlink($zipFile);
exit;
