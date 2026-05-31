<?php
// 开启输出缓冲，解决 header() 重定向问题
ob_start();

// 数据库配置（请修改为你的数据库信息）
define('DB_HOST', 'localhost');
define('DB_NAME', 'campus_activity');
define('DB_USER', 'root');
define('DB_PASS', '');  // 请填写你的数据库密码
define('DB_CHARSET', 'utf8mb4');

// 站点配置
define('SITE_NAME', '活动星');
define('SITE_DESC', '校园活动发布与报名平台');
define('SITE_URL', 'http://localhost/campus-activity-hub');

// 上传配置
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024); // 5MB

// Session
session_start();

// 错误报告（开发环境）
error_reporting(E_ALL);
ini_set('display_errors', 1);
