<?php
require_once '../includes/config.php';
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$deptId = (int)($_GET['dept_id'] ?? 0);
if (!$deptId) { echo json_encode(['doctors' => []]); exit; }

try {
    $db   = getDB();
    $stmt = $db->prepare("SELECT id, full_name, specialization, experience_years, consultation_fee, bio FROM doctors WHERE department_id = ? AND is_active = 1 ORDER BY full_name");
    $stmt->execute([$deptId]);
    $doctors = $stmt->fetchAll();
    echo json_encode(['doctors' => $doctors]);
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage(), 'doctors' => []]);
}
