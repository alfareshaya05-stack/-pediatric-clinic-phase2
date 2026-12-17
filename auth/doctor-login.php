<?php
require_once '../includes/helpers.php';
startSession();
if (isLoggedIn('doctor')) { header('Location: ../doctor/dashboard.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';
    if ($email && $pass) {
        $db   = getDB();
        $stmt = $db->prepare("SELECT d.*, dept.name as dept_name FROM doctors d JOIN departments dept ON d.department_id=dept.id WHERE d.email=? AND d.is_active=1");
        $stmt->execute([$email]);
        $doc = $stmt->fetch();
        if ($doc && verifyPassword($pass, $doc['password'])) {
            $_SESSION['doctor_id']   = $doc['id'];
            $_SESSION['doctor_name'] = $doc['full_name'];
            $_SESSION['doctor_dept'] = $doc['dept_name'];
            setFlash('success', 'Welcome, Dr. ' . explode(' ',$doc['full_name'])[1] . '!');
            header('Location: ../doctor/dashboard.php'); exit;
        } else {
            $error = 'Invalid credentials or account inactive.';
        }
    } else { $error = 'Please fill in all fields.'; }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Doctor Login — PediaCare Clinic</title>
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="auth-page">
  <div class="auth-left" style="background:linear-gradient(160deg,var(--primary-dark) 0%,var(--purple) 100%);">
    <div class="brand-icon">👨‍⚕️</div>
    <h1>Doctor Portal</h1>
    <p>Access your appointments, patient records, and daily schedule from one secure dashboard.</p>
    <div class="auth-features">
      <div class="auth-feature"><div class="feat-icon">📋</div><span>View today's appointments</span></div>
      <div class="auth-feature"><div class="feat-icon">📅</div><span>Manage your schedule</span></div>
      <div class="auth-feature"><div class="feat-icon">📝</div><span>Add medical notes</span></div>
      <div class="auth-feature"><div class="feat-icon">👨‍👩‍👧</div><span>Access patient profiles</span></div>
    </div>
    <div style="margin-top:32px;padding:16px;background:rgba(255,255,255,0.1);border-radius:12px;position:relative;z-index:1;">
      <p style="font-size:13px;opacity:0.9;font-weight:700;margin-bottom:8px;">Demo Doctor Accounts:</p>
      <p style="font-size:12px;opacity:0.8;">sarah@clinic.com / password<br>james@clinic.com / password</p>
    </div>
  </div>
  <div class="auth-right">
    <div class="auth-box">
      <div class="auth-logo">
        <div class="logo-icon" style="background:linear-gradient(135deg,var(--primary-dark),var(--purple));">👨‍⚕️</div>
        <div>
          <div style="font-family:'Quicksand',sans-serif;font-weight:700;font-size:16px;color:var(--text);">Doctor Login</div>
          <div style="font-size:11px;color:var(--text-muted);">PediaCare Clinic</div>
        </div>
      </div>
      <h2>Doctor Sign In</h2>
      <p class="auth-sub">Enter your clinic credentials to access your dashboard.</p>
      <?php if ($error): ?><div class="flash flash-error"><span>✕</span><?= e($error) ?></div><?php endif; ?>
      <form method="POST" data-validate>
        <div class="form-group">
          <label class="form-label">Doctor Email</label>
          <div class="input-icon-wrap">
            <span class="input-icon">📧</span>
            <input type="email" name="email" class="form-control" placeholder="doctor@clinic.com" required value="<?= e($_POST['email']??'') ?>">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Password</label>
          <div class="input-icon-wrap" style="position:relative;">
            <span class="input-icon">🔒</span>
            <input type="password" name="password" class="form-control" placeholder="Your password" required>
            <span class="password-toggle">👁</span>
          </div>
        </div>
        <button type="submit" class="btn btn-full btn-lg" style="background:linear-gradient(135deg,var(--primary-dark),var(--purple));color:white;border:none;border-radius:50px;font-family:'Nunito',sans-serif;font-size:16px;font-weight:700;padding:14px 32px;cursor:pointer;transition:var(--transition);">Sign In as Doctor 👨‍⚕️</button>
      </form>
      <p class="auth-link" style="margin-top:16px;"><a href="../index.php" style="color:var(--text-muted);">← Back to Home</a></p>
    </div>
  </div>
</div>
<script src="../assets/js/main.js"></script>
</body>
</html>
