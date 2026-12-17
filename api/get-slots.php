<?php
require_once '../includes/config.php';
require_once '../includes/helpers.php';
header('Content-Type: application/json');

$doctorId = (int)($_GET['doctor_id'] ?? 0);
$date     = $_GET['date'] ?? '';

$rejection = slotRequestRejection($doctorId, $date, date('Y-m-d'));
if ($rejection !== null) {
    echo json_encode($rejection);
    exit;
}

try {
    $slots = getAvailableSlots($doctorId, $date);
    echo json_encode(['slots' => $slots, 'date' => $date, 'doctor_id' => $doctorId]);
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage(), 'slots' => []]);
}
