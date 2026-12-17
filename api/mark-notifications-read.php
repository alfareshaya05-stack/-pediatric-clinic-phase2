<?php
require_once '../includes/helpers.php';
header('Content-Type: application/json');
startSession();

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

$db = getDB();

if (isset($_SESSION['parent_id'])) {
    $db->prepare("UPDATE notifications SET is_read=1 WHERE user_id=? AND user_type='parent'")->execute([$_SESSION['parent_id']]);
} elseif (isset($_SESSION['doctor_id'])) {
    $db->prepare("UPDATE notifications SET is_read=1 WHERE user_id=? AND user_type='doctor'")->execute([$_SESSION['doctor_id']]);
} elseif (isset($_SESSION['admin_id'])) {
    $db->prepare("UPDATE notifications SET is_read=1 WHERE user_id=? AND user_type='admin'")->execute([$_SESSION['admin_id']]);
}

echo json_encode(['success' => true]);
