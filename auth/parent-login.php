<?php
require_once '../includes/helpers.php';
startSession();
if (isLoggedIn('parent')) { header('Location: ../parent/dashboard.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';
    if ($email && $pass) {
        $db   = getDB();
        $stmt = $db->prepare("SELECT * FROM parents WHERE email = ?");
        $stmt->execute([$email]);
        $parent = $stmt->fetch();
        if ($parent && verifyPassword($pass, $parent['password'])) {
            $_SESSION['parent_id']   = $parent['id'];
            $_SESSION['parent_name'] = $parent['full_name'];
            $_SESSION['parent_email']= $parent['email'];
            setFlash('success', 'Welcome back, ' . $parent['full_name'] . '!');
            header('Location: ../parent/dashboard.php'); exit;
        } else {
            $error = 'Invalid email or password. Please try again.';
        }
    } else {
        $error = 'Please fill in all fields.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Parent Login — PediaCare Clinic</title>
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="auth-page">
  <!-- Left Panel -->
  <div class="auth-left">
    <div class="brand-icon">👪</div>
    <h1>Parent Portal</h1>
    <p>Book appointments, manage your children's health records, and stay connected with our specialists.</p>
    <div class="auth-features">
      <div class="auth-feature"><div class="feat-icon">📅</div><span>Easy appointment booking</span></div>
      <div class="auth-feature"><div class="feat-icon">👶</div><span>Manage child profiles</span></div>
      <div class="auth-feature"><div class="feat-icon">🔔</div><span>Appointment reminders</span></div>
      <div class="auth-feature"><div class="feat-icon">📋</div><span>Medical history tracking</span></div>
    </div>
  </div>

  <!-- Right Panel -->
  <div class="auth-right">
    <div class="auth-box">
      <div class="auth-logo">
        <div class="logo-icon">🏥</div>
        <div>
          <div style="font-family:'Quicksand',sans-serif;font-weight:700;font-size:16px;color:var(--text);">PediaCare</div>
          <div style="font-size:11px;color:var(--text-muted);">Pediatric Clinic</div>
        </div>
      </div>
      <h2>Welcome Back!</h2>
      <p class="auth-sub">Sign in to your parent account to continue.</p>

      <?php if ($error): ?>
        <div class="flash flash-error"><span>✕</span><?= e($error) ?></div>
      <?php endif; ?>

      <form method="POST" action="" data-validate>
        <div class="form-group">
          <label class="form-label">Email Address</label>
          <div class="input-icon-wrap">
            <span class="input-icon">📧</span>
            <input type="email" name="email" class="form-control" placeholder="your@email.com" required value="<?= e($_POST['email'] ?? '') ?>">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Password</label>
          <div class="input-icon-wrap" style="position:relative;">
            <span class="input-icon">🔒</span>
            <input type="password" name="password" class="form-control" placeholder="Enter your password" required>
            <span class="password-toggle">👁</span>
          </div>
        </div>
        <div style="text-align:right;margin-bottom:20px;">
          <a href="forgot-password.php" style="font-size:13px;color:var(--primary);font-weight:600;">Forgot Password?</a>
        </div>
        <button type="submit" class="btn btn-primary btn-full btn-lg">Sign In 🚀</button>
      </form>

      <p class="auth-link">New to PediaCare? <a href="parent-register.php">Create an Account</a></p>
      <p class="auth-link" style="margin-top:8px;"><a href="../index.php" style="color:var(--text-muted);">← Back to Home</a></p>

      <div style="margin-top:20px;padding:14px;background:var(--surface-alt);border-radius:var(--radius-sm);border:1px solid var(--border);">
        <p style="font-size:12px;color:var(--text-muted);margin-bottom:6px;font-weight:700;">Demo Account:</p>
        <p style="font-size:12px;color:var(--text-muted);">Email: jane@example.com<br>Password: password</p>
      </div>
    </div>
  </div>
</div>
<script src="../assets/js/main.js"></script>
</body>
</html>
