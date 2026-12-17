<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/validation.php';

// ── Session helpers ──────────────────────────────────────────
function startSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

function isLoggedIn(?string $role = null): bool {
    startSession();
    if ($role === 'parent')  return isset($_SESSION['parent_id']);
    if ($role === 'doctor')  return isset($_SESSION['doctor_id']);
    if ($role === 'admin')   return isset($_SESSION['admin_id']);
    return isset($_SESSION['parent_id']) || isset($_SESSION['doctor_id']) || isset($_SESSION['admin_id']);
}

function requireLogin(string $role, ?string $redirect = null): void {
    startSession();
    if (!isLoggedIn($role)) {
        $defaults = ['parent'=>'../auth/parent-login.php','doctor'=>'../auth/doctor-login.php','admin'=>'../auth/admin-login.php'];
        header('Location: ' . ($redirect ?? ($defaults[$role] ?? '../index.php')));
        exit;
    }
}

// ── Security helpers ─────────────────────────────────────────
function sanitize(string $val): string { return htmlspecialchars(trim($val), ENT_QUOTES, 'UTF-8'); }
function e(string $val): string        { return htmlspecialchars($val, ENT_QUOTES, 'UTF-8'); }

function hashPassword(string $pw): string          { return password_hash($pw, PASSWORD_BCRYPT, ['cost'=>12]); }
function verifyPassword(string $pw, string $hash): bool { return password_verify($pw, $hash); }

function generateToken(int $len = 32): string { return bin2hex(random_bytes($len)); }

// ── Notification helpers ─────────────────────────────────────
function createNotification(int $userId, string $userType, string $title, string $message, string $type = 'general', ?int $appointmentId = null): void {
    $db = getDB();
    $stmt = $db->prepare("INSERT INTO notifications (user_id, user_type, title, message, type, appointment_id) VALUES (?,?,?,?,?,?)");
    $stmt->execute([$userId, $userType, $title, $message, $type, $appointmentId]);
}

function getUnreadCount(int $userId, string $userType): int {
    $db = getDB();
    $stmt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id=? AND user_type=? AND is_read=0");
    $stmt->execute([$userId, $userType]);
    return (int)$stmt->fetchColumn();
}

function getNotifications(int $userId, string $userType, int $limit = 20): array {
    $db = getDB();
    // تحسين أمني: تمرير الـ limit كـ Parameter آمن لمنع الـ SQL Injection
    $stmt = $db->prepare("SELECT * FROM notifications WHERE user_id=? AND user_type=? ORDER BY created_at DESC LIMIT ?");
    $stmt->bindValue(1, $userId, PDO::PARAM_INT);
    $stmt->bindValue(2, $userType, PDO::PARAM_STR);
    $stmt->bindValue(3, $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

// ── File upload helper ───────────────────────────────────────
function uploadFile(array $file, string $subDir = ''): array {
    $allowedTypes = ['image/jpeg','image/png','image/gif','image/webp'];
    if (!in_array($file['type'], $allowedTypes)) return ['error' => 'Invalid file type.'];
    if ($file['size'] > 5 * 1024 * 1024) return ['error' => 'File too large (max 5MB).'];

    $ext  = pathinfo($file['name'], PATHINFO_EXTENSION);
    $name = generateToken(16) . '.' . $ext;
    $dir  = UPLOAD_DIR . ltrim($subDir, '/');
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $dest = $dir . '/' . $name;
    if (!move_uploaded_file($file['tmp_name'], $dest)) return ['error' => 'Upload failed.'];
    return ['success' => true, 'filename' => ($subDir ? trim($subDir,'/') . '/' : '') . $name];
}

// ── Date/Time helpers ────────────────────────────────────────
function formatDate(string $date): string     { return date('F j, Y', strtotime($date)); }
function formatTime(string $time): string     { return date('g:i A', strtotime($time)); }
function formatDateTime(string $dt): string   { return date('M j, Y g:i A', strtotime($dt)); }
function calculateAge(string $dob): string    {
    $d = new DateTime($dob);
    $now = new DateTime();
    $diff = $now->diff($d);
    if ($diff->y > 0) return $diff->y . ' yr' . ($diff->y > 1 ? 's' : '');
    if ($diff->m > 0) return $diff->m . ' mo';
    return $diff->d . ' day' . ($diff->d !== 1 ? 's' : '');
}

// ── Appointment time slots ───────────────────────────────────
function getAvailableSlots(int $doctorId, string $date): array {
    $db = getDB();
    $dayName = date('l', strtotime($date));
    $sched   = $db->prepare("SELECT * FROM doctor_schedules WHERE doctor_id=? AND day_of_week=? AND is_active=1");
    $sched->execute([$doctorId, $dayName]);
    $schedule = $sched->fetch();
    if (!$schedule) return [];

    $booked = $db->prepare("SELECT appointment_time FROM appointments WHERE doctor_id=? AND appointment_date=? AND status NOT IN ('cancelled')");
    $booked->execute([$doctorId, $date]);
    $bookedTimes = array_column($booked->fetchAll(), 'appointment_time');

    return buildAppointmentSlots($schedule, $bookedTimes);
}

function buildAppointmentSlots(array $schedule, array $bookedTimes): array {
    $slots   = [];
    $current = strtotime($schedule['start_time']);
    $end     = strtotime($schedule['end_time']);
    $dur     = $schedule['slot_duration'] * 60;
    while ($current + $dur <= $end) {
        $timeStr = date('H:i:s', $current);
        $slots[] = ['time' => $timeStr, 'available' => !in_array($timeStr, $bookedTimes)];
        $current += $dur;
    }
    return $slots;
}

// ── Status badge helper ──────────────────────────────────────
function statusBadge(string $status): string {
    $map = [
        'pending'   => ['color'=>'#F59E0B','bg'=>'#FEF3C7','label'=>'Pending'],
        'confirmed' => ['color'=>'#10B981','bg'=>'#D1FAE5','label'=>'Confirmed'],
        'completed' => ['color'=>'#3B82F6','bg'=>'#DBEAFE','label'=>'Completed'],
        'cancelled' => ['color'=>'#EF4444','bg'=>'#FEE2E2','label'=>'Cancelled'],
        'no_show'   => ['color'=>'#6B7280','bg'=>'#F3F4F6','label'=>'No Show'],
    ];
    $s = $map[$status] ?? $map['pending'];
    return "<span class='badge' style='color:{$s['color']};background:{$s['bg']}'>{$s['label']}</span>";
}

// ── Flash messages ───────────────────────────────────────────
function setFlash(string $type, string $msg): void { startSession(); $_SESSION['flash'] = ['type'=>$type,'msg'=>$msg]; }
function getFlash(): ?array {
    startSession();
    if (isset($_SESSION['flash'])) { $f=$_SESSION['flash']; unset($_SESSION['flash']); return $f; }
    return null;
}
function showFlash(): string {
    $f = getFlash();
    if (!$f) return '';
    $icon = $f['type']==='success' ? '✓' : ($f['type']==='error' ? '✕' : 'ℹ');
    return "<div class='flash flash-{$f['type']}'><span>$icon</span> " . e($f['msg']) . "</div>";
}

// ── AI Chatbot Persist Helpers ───────────────────────────────
function saveChatMessage(string $sessionId, ?int $userId, string $userType, string $role, string $message, int $tokens = 0): void {
    try {
        $db = getDB();
        $stmt = $db->prepare("INSERT INTO chatbot_messages (session_id, user_id, user_type, role, message, tokens_used) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$sessionId, $userId, $userType, $role, $message, $tokens]);
    } catch (Exception $e) {
        // تفادي توقف الـ API في حال وجود مشكلة طارئة بقاعدة البيانات
    }
}

function getChatHistory(string $sessionId, int $limit = 16): array {
    try {
        $db = getDB();
        $stmt = $db->prepare("SELECT role, message FROM chatbot_messages WHERE session_id = ? ORDER BY id ASC LIMIT ?");
        $stmt->bindValue(1, $sessionId, PDO::PARAM_STR);
        $stmt->bindValue(2, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        return [];
    }
}
