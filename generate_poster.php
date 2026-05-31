<?php
require_once 'includes/db.php';
session_start();

$db = getDB();
$activity_id = intval($_GET['id'] ?? 0);
if (!$activity_id) { die('活动不存在'); }

// 获取活动信息
$stmt = $db->prepare("SELECT a.*, c.name as category_name FROM activities a LEFT JOIN categories c ON a.category_id=c.id WHERE a.id=?");
$stmt->execute([$activity_id]);
$activity = $stmt->fetch();
if (!$activity) { die('活动不存在'); }

// 创建海报画布
$width = 800;
$height = 1200;
$image = imagecreatetruecolor($width, $height);

// 颜色
$white = imagecolorallocate($image, 255, 255, 255);
$black = imagecolorallocate($image, 0, 0, 0);
$primary = imagecolorallocate($image, 67, 97, 238);
$secondary = imagecolorallocate($image, 247, 37, 133);
$gray = imagecolorallocate($image, 128, 128, 128);

// 背景渐变
for ($y = 0; $y < $height; $y++) {
    $ratio = $y / $height;
    $r = intval(67 + (247 - 67) * $ratio);
    $g = intval(97 + (37 - 97) * $ratio);
    $b = intval(238 + (133 - 238) * $ratio);
    $color = imagecolorallocate($image, $r, $g, $b);
    imageline($image, 0, $y, $width, $y, $color);
}

// 白色内容区域
imagefilledrectangle($image, 40, 350, $width - 40, $height - 40, $white);

// 标题
$font = 'C:/Windows/Fonts/msyh.ttc'; // 微软雅黑
if (file_exists($font)) {
    imagettftext($image, 36, 0, 80, 430, $black, $font, mb_substr($activity['title'], 0, 20));
    if (mb_strlen($activity['title']) > 20) {
        imagettftext($image, 36, 0, 80, 480, $black, $font, mb_substr($activity['title'], 20, 20));
    }
} else {
    imagestring($image, 5, 80, 430, substr($activity['title'], 0, 30), $black);
}

// 分类标签
if ($activity['category_name']) {
    $tagWidth = strlen($activity['category_name']) * 20 + 20;
    imagefilledrectangle($image, 80, 510, 80 + $tagWidth, 545, $primary);
    imagestring($image, 4, 90, 518, $activity['category_name'], $white);
}

// 活动信息
$infoY = 580;
$infoItems = [
    '🕐 ' . date('Y年m月d日 H:i', strtotime($activity['start_time'])),
    '📍 ' . ($activity['location'] ?? '待定'),
    '👥 限' . ($activity['max_participants'] > 0 ? $activity['max_participants'] : '不限') . '人',
];

foreach ($infoItems as $info) {
    if (file_exists($font)) {
        imagettftext($image, 20, 0, 80, $infoY, $gray, $font, $info);
    } else {
        imagestring($image, 4, 80, $infoY, $info, $gray);
    }
    $infoY += 45;
}

// 二维码区域
$qrX = $width - 200;
$qrY = $height - 250;
imagefilledrectangle($image, $qrX - 10, $qrY - 10, $qrX + 150, $qrY + 150, $white);
imagestring($image, 3, $qrX, $qrY + 160, '扫码报名', $gray);

// 生成简单的二维码占位符
imagefilledrectangle($image, $qrX, $qrY, $qrX + 140, $qrY + 140, $black);
imagefilledrectangle($image, $qrX + 10, $qrY + 10, $qrX + 130, $qrY + 130, $white);
imagefilledrectangle($image, $qrX + 20, $qrY + 20, $qrX + 120, $qrY + 120, $black);

// 底部品牌
if (file_exists($font)) {
    imagettftext($image, 16, 0, 80, $height - 80, $primary, $font, '活动星 - 校园活动平台');
} else {
    imagestring($image, 4, 80, $height - 80, '活动星 - 校园活动平台', $primary);
}

// 输出图片
header('Content-Type: image/png');
imagepng($image);
imagedestroy($image);
exit;
