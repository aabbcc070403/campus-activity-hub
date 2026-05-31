<?php
require_once __DIR__ . '/db.php';

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function currentUser() {
    if (!isLoggedIn()) return null;
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        die('权限不足');
    }
}

function loginUser($student_id, $password) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE student_id = ?");
    $stmt->execute([$student_id]);
    $user = $stmt->fetch();
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        return true;
    }
    return false;
}

function registerUser($username, $password, $real_name, $student_id, $email, $phone) {
    $db = getDB();
    $hashed = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $db->prepare("INSERT INTO users (username, password, real_name, student_id, email, phone) VALUES (?, ?, ?, ?, ?, ?)");
    return $stmt->execute([$username, $hashed, $real_name, $student_id, $email, $phone]);
}

function logoutUser() {
    session_destroy();
    header('Location: login.php');
    exit;
}

function updateUserProfile($user_id, $real_name, $email, $phone, $new_password = '', $avatar = '') {
    $db = getDB();
    if (!empty($new_password)) {
        $hashed = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $db->prepare("UPDATE users SET real_name=?, email=?, phone=?, password=?, avatar=? WHERE id=?");
        return $stmt->execute([$real_name, $email, $phone, $hashed, $avatar, $user_id]);
    } else {
        $stmt = $db->prepare("UPDATE users SET real_name=?, email=?, phone=?, avatar=? WHERE id=?");
        return $stmt->execute([$real_name, $email, $phone, $avatar, $user_id]);
    }
}

// 通知相关函数
function sendNotification($user_id, $type, $title, $content, $related_id = null) {
    $db = getDB();
    $stmt = $db->prepare("INSERT INTO notifications (user_id, type, title, content, related_id) VALUES (?, ?, ?, ?, ?)");
    return $stmt->execute([$user_id, $type, $title, $content, $related_id]);
}

function getUnreadNotificationCount($user_id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0");
    $stmt->execute([$user_id]);
    return $stmt->fetchColumn();
}

function getNotifications($user_id, $limit = 20) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT ?");
    $stmt->execute([$user_id, $limit]);
    return $stmt->fetchAll();
}

function markNotificationAsRead($notification_id, $user_id) {
    $db = getDB();
    $stmt = $db->prepare("UPDATE notifications SET is_read=1 WHERE id=? AND user_id=?");
    return $stmt->execute([$notification_id, $user_id]);
}

function markAllNotificationsAsRead($user_id) {
    $db = getDB();
    $stmt = $db->prepare("UPDATE notifications SET is_read=1 WHERE user_id=?");
    return $stmt->execute([$user_id]);
}
