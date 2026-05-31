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

// 获取报名用户列表
$registrations = $db->prepare("
    SELECT u.student_id, u.real_name, u.username, u.email, u.phone, r.created_at as register_time
    FROM registrations r
    JOIN users u ON r.user_id = u.id
    WHERE r.activity_id = ? AND r.status = 'registered'
    ORDER BY r.created_at ASC
");
$registrations->execute([$id]);
$attendees = $registrations->fetchAll();

// 创建临时目录
$tempDir = sys_get_temp_dir() . '/xlsx_' . uniqid();
@mkdir($tempDir);
@mkdir($tempDir . '/_rels');
@mkdir($tempDir . '/xl');
@mkdir($tempDir . '/xl/_rels');
@mkdir($tempDir . '/xl/worksheets');

// [Content_Types].xml
file_put_contents($tempDir . '/[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
    <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
    <Default Extension="xml" ContentType="application/xml"/>
    <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
    <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
    <Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
</Types>');

// _rels/.rels
file_put_contents($tempDir . '/_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
    <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>');

// xl/_rels/workbook.xml.rels
file_put_contents($tempDir . '/xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
    <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
    <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
</Relationships>');

// xl/workbook.xml
file_put_contents($tempDir . '/xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
    <sheets>
        <sheet name="参会名单" sheetId="1" r:id="rId1"/>
    </sheets>
</workbook>');

// xl/styles.xml
file_put_contents($tempDir . '/xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
    <fonts count="2">
        <font><sz val="11"/><name val="Microsoft YaHei"/></font>
        <font><b/><sz val="12"/><name val="Microsoft YaHei"/><color rgb="FFFFFFFF"/></font>
    </fonts>
    <fills count="3">
        <fill><patternFill patternType="none"/></fill>
        <fill><patternFill patternType="gray125"/></fill>
        <fill><patternFill patternType="solid"><fgColor rgb="FF4472C4"/></patternFill></fill>
    </fills>
    <borders count="2">
        <border><left/><right/><top/><bottom/></border>
        <border>
            <left style="thin"><color indexed="64"/></left>
            <right style="thin"><color indexed="64"/></right>
            <top style="thin"><color indexed="64"/></top>
            <bottom style="thin"><color indexed="64"/></bottom>
        </border>
    </borders>
    <cellXfs count="3">
        <xf numFmtId="0" fontId="0" fillId="0" borderId="0"/>
        <xf numFmtId="0" fontId="1" fillId="2" borderId="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1">
            <alignment horizontal="center" vertical="center"/>
        </xf>
        <xf numFmtId="0" fontId="0" fillId="0" borderId="1" applyBorder="1"/>
    </cellXfs>
</styleSheet>');

// 生成工作表XML
$sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
    <cols>
        <col min="1" max="1" width="8" customWidth="1"/>
        <col min="2" max="2" width="15" customWidth="1"/>
        <col min="3" max="3" width="12" customWidth="1"/>
        <col min="4" max="4" width="15" customWidth="1"/>
        <col min="5" max="5" width="25" customWidth="1"/>
        <col min="6" max="6" width="15" customWidth="1"/>
        <col min="7" max="7" width="20" customWidth="1"/>
    </cols>
    <sheetData>';

// 表头
$headers = ['序号', '学号', '真实姓名', '用户名', '邮箱', '手机号', '报名时间'];
$sheetXml .= '<row r="1" ht="20" customHeight="1">';
foreach ($headers as $i => $h) {
    $col = chr(65 + $i);
    $sheetXml .= '<c r="'.$col.'1" s="1" t="inlineStr"><is><t>'.htmlspecialchars($h, ENT_XML1).'</t></is></c>';
}
$sheetXml .= '</row>';

// 数据行
$rowNum = 2;
$index = 1;
foreach ($attendees as $a) {
    $sheetXml .= '<row r="'.$rowNum.'">';
    $values = [
        $index++,
        $a['student_id'] ?? '',
        $a['real_name'] ?? '',
        $a['username'],
        $a['email'] ?? '',
        $a['phone'] ?? '',
        date('Y-m-d H:i', strtotime($a['register_time']))
    ];
    foreach ($values as $i => $v) {
        $col = chr(65 + $i);
        $sheetXml .= '<c r="'.$col.$rowNum.'" s="2" t="inlineStr"><is><t>'.htmlspecialchars($v, ENT_XML1).'</t></is></c>';
    }
    $sheetXml .= '</row>';
    $rowNum++;
}

$sheetXml .= '</sheetData></worksheet>';
file_put_contents($tempDir . '/xl/worksheets/sheet1.xml', $sheetXml);

// 创建ZIP
$zipFile = tempnam(sys_get_temp_dir(), 'xlsx');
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
$filename = $activity['title'] . '_参会名单_' . date('Ymd') . '.xlsx';
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . filesize($zipFile));
header('Cache-Control: no-cache');

readfile($zipFile);
unlink($zipFile);
exit;
