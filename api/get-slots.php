<?php
require_once '../includes/config.php';
require_once '../includes/helpers.php';
header('Content-Type: application/json');

$doctorId = (int)($_GET['doctor_id'] ?? 0);
$date     = $_GET['date'] ?? '';

if (!$doctorId || !$date || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    echo json_encode(['slots' => []]);
    exit;
}

// Prevent booking in the past
if (strtotime($date) < strtotime(date('Y-m-d'))) {
    echo json_encode(['slots' => [], 'message' => 'Cannot book past dates.']);
    exit;
}

try {
    $slots = getAvailableSlots($doctorId, $date);
    echo json_encode(['slots' => $slots, 'date' => $date, 'doctor_id' => $doctorId]);
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage(), 'slots' => []]);
}
