<?php
require_once '../includes/helpers.php';
startSession();
if (isLoggedIn('admin')) { header('Location: ../admin/dashboard.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';
    if ($email && $pass) {
        $db   = getDB();
        $stmt = $db->prepare("SELECT * FROM admins WHERE email=? AND is_active=1");
        $stmt->execute([$email]);
        $admin = $stmt->fetch();
        if ($admin && verifyPassword($pass, $admin['password'])) {
            $_SESSION['admin_id']   = $admin['id'];
            $_SESSION['admin_name'] = $admin['full_name'];
            $_SESSION['admin_role'] = $admin['role'];
            setFlash('success', 'Welcome, ' . $admin['full_name'] . '!');
            header('Location: ../admin/dashboard.php'); exit;
        } else { $error = 'Invalid credentials or account inactive.'; }
    } else { $error = 'Please fill in all fields.'; }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Login — PediaCare Clinic</title>
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="auth-page">
  <div class="auth-left" style="background:linear-gradient(160deg,#1A2B4A 0%,#2D3F6A 100%);">
    <div class="brand-icon">⚙️</div>
    <h1>Admin Portal</h1>
    <p>Manage the entire clinic operations — appointments, doctors, schedules, and system statistics.</p>
    <div class="auth-features">
      <div class="auth-feature"><div class="feat-icon">📊</div><span>System statistics</span></div>
      <div class="auth-feature"><div class="feat-icon">👨‍⚕️</div><span>Manage doctors</span></div>
      <div class="auth-feature"><div class="feat-icon">📅</div><span>Control schedules</span></div>
      <div class="auth-feature"><div class="feat-icon">✅</div><span>Confirm appointments</span></div>
    </div>
    <div style="margin-top:32px;padding:16px;background:rgba(255,255,255,0.08);border-radius:12px;position:relative;z-index:1;">
      <p style="font-size:13px;opacity:0.9;font-weight:700;margin-bottom:8px;">Demo Admin Account:</p>
      <p style="font-size:12px;opacity:0.8;">admin@clinic.com / password<br>reception@clinic.com / password</p>
    </div>
  </div>
  <div class="auth-right">
    <div class="auth-box">
      <div class="auth-logo">
        <div class="logo-icon" style="background:linear-gradient(135deg,#1A2B4A,#2D3F6A);">⚙️</div>
        <div>
          <div style="font-family:'Quicksand',sans-serif;font-weight:700;font-size:16px;color:var(--text);">Admin Login</div>
          <div style="font-size:11px;color:var(--text-muted);">PediaCare Clinic</div>
        </div>
      </div>
      <h2>Admin / Receptionist</h2>
      <p class="auth-sub">Secure access for clinic staff only.</p>
      <?php if ($error): ?><div class="flash flash-error"><span>✕</span><?= e($error) ?></div><?php endif; ?>
      <form method="POST" data-validate>
        <div class="form-group">
          <label class="form-label">Staff Email</label>
          <div class="input-icon-wrap">
            <span class="input-icon">📧</span>
            <input type="email" name="email" class="form-control" placeholder="staff@clinic.com" required value="<?= e($_POST['email']??'') ?>">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Password</label>
          <div class="input-icon-wrap" style="position:relative;">
            <span class="input-icon">🔒</span>
            <input type="password" name="password" class="form-control" placeholder="Your secure password" required>
            <span class="password-toggle">👁</span>
          </div>
        </div>
        <button type="submit" class="btn btn-full btn-lg" style="background:linear-gradient(135deg,#1A2B4A,#2D3F6A);color:white;border:none;border-radius:50px;font-family:'Nunito',sans-serif;font-size:16px;font-weight:700;padding:14px 32px;cursor:pointer;">Staff Sign In ⚙️</button>
      </form>
      <p class="auth-link" style="margin-top:16px;"><a href="../index.php" style="color:var(--text-muted);">← Back to Home</a></p>
    </div>
  </div>
</div>
<script src="../assets/js/main.js"></script>
</body>
</html>
