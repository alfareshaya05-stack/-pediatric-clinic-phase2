<?php
require_once '../includes/helpers.php';
startSession();
requireLogin('doctor');
$docId = $_SESSION['doctor_id'];
$db = getDB();

$apptId = (int)($_POST['appointment_id'] ?? 0);
// Verify appointment belongs to this doctor
$chk = $db->prepare("SELECT * FROM appointments WHERE id=? AND doctor_id=?");
$chk->execute([$apptId,$docId]);
$appt = $chk->fetch();

if (!$appt) { setFlash('error','Appointment not found.'); header('Location: dashboard.php'); exit; }

if (isset($_POST['mark_complete'])) {
    $db->prepare("UPDATE appointments SET status='completed' WHERE id=?")->execute([$apptId]);
    $notes = sanitize($_POST['doctor_notes'] ?? '');
    if ($notes) $db->prepare("UPDATE appointments SET doctor_notes=? WHERE id=?")->execute([$notes,$apptId]);
    // Notify parent
    createNotification($appt['parent_id'],'parent','Appointment Completed ✅','Your appointment on '.formatDate($appt['appointment_date']).' has been marked as completed.','update',$apptId);
    setFlash('success','Appointment marked as completed.');
} else {
    $notes = sanitize($_POST['doctor_notes'] ?? '');
    $db->prepare("UPDATE appointments SET doctor_notes=? WHERE id=?")->execute([$notes,$apptId]);
    setFlash('success','Notes saved successfully.');
}

$ref = $_SERVER['HTTP_REFERER'] ?? 'dashboard.php';
header('Location: '.$ref); exit;
