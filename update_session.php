<?php
// update_session.php
session_start();
require 'db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user'])) {
    echo json_encode(['success' => false]);
    exit;
}

$user_id = $_SESSION['user']['id'];

// تحديث بيانات الجلسة من قاعدة البيانات
$stmt = $pdo->prepare("SELECT name, email, avatar, phone, bio FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if ($user) {
    $_SESSION['user'] = array_merge($_SESSION['user'], $user);
    echo json_encode(['success' => true, 'message' => 'Session updated']);
} else {
    echo json_encode(['success' => false, 'message' => 'User not found']);
}
?>