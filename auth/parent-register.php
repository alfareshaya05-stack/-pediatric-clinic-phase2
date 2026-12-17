<?php
require_once '../includes/helpers.php';
startSession();
if (isLoggedIn('parent')) { header('Location: ../parent/dashboard.php'); exit; }

$error = ''; $success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = sanitize($_POST['full_name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $pass  = $_POST['password'] ?? '';
    $conf  = $_POST['confirm_password'] ?? '';

    if (!$name || !$email || !$pass) {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($pass) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($pass !== $conf) {
        $error = 'Passwords do not match.';
    } else {
        $db   = getDB();
        $chk  = $db->prepare("SELECT id FROM parents WHERE email=?");
        $chk->execute([$email]);
        if ($chk->fetch()) {
            $error = 'An account with this email already exists.';
        } else {
            $hashed = hashPassword($pass);
            $ins = $db->prepare("INSERT INTO parents (full_name, email, password, phone) VALUES (?,?,?,?)");
            $ins->execute([$name, $email, $hashed, $phone]);
            $id = $db->lastInsertId();
            createNotification($id, 'parent', 'Welcome to PediaCare! 🎉', "Hello $name! Your account has been created. Start by adding your child's profile.", 'general');
            $_SESSION['parent_id']   = $id;
            $_SESSION['parent_name'] = $name;
            $_SESSION['parent_email']= $email;
            setFlash('success', "Welcome, $name! Your account has been created.");
            header('Location: ../parent/dashboard.php'); exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Create Account — PediaCare Clinic</title>
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="auth-page">
  <div class="auth-left">
    <div class="brand-icon">👶</div>
    <h1>Join PediaCare</h1>
    <p>Create your free account and give your children access to the best pediatric care in town.</p>
    <div class="auth-features">
      <div class="auth-feature"><div class="feat-icon">✅</div><span>Free to register</span></div>
      <div class="auth-feature"><div class="feat-icon">🔒</div><span>Secure & private</span></div>
      <div class="auth-feature"><div class="feat-icon">📱</div><span>Works on all devices</span></div>
      <div class="auth-feature"><div class="feat-icon">💬</div><span>AI chatbot support</span></div>
    </div>
  </div>
  <div class="auth-right">
    <div class="auth-box">
      <div class="auth-logo">
        <div class="logo-icon">🏥</div>
        <div>
          <div style="font-family:'Quicksand',sans-serif;font-weight:700;font-size:16px;color:var(--text);">PediaCare</div>
          <div style="font-size:11px;color:var(--text-muted);">Pediatric Clinic</div>
        </div>
      </div>
      <h2>Create Account</h2>
      <p class="auth-sub">Register as a parent to start booking appointments.</p>

      <?php if ($error): ?><div class="flash flash-error"><span>✕</span><?= e($error) ?></div><?php endif; ?>

      <form method="POST" data-validate>
        <div class="form-group">
          <label class="form-label">Full Name *</label>
          <div class="input-icon-wrap">
            <span class="input-icon">👤</span>
            <input type="text" name="full_name" class="form-control" placeholder="Jane Cooper" required value="<?= e($_POST['full_name'] ?? '') ?>">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Email Address *</label>
          <div class="input-icon-wrap">
            <span class="input-icon">📧</span>
            <input type="email" name="email" class="form-control" placeholder="you@example.com" required value="<?= e($_POST['email'] ?? '') ?>">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Phone Number</label>
          <div class="input-icon-wrap">
            <span class="input-icon">📞</span>
            <input type="tel" name="phone" class="form-control" placeholder="+1 (555) 000-0000" value="<?= e($_POST['phone'] ?? '') ?>">
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Password *</label>
            <div class="input-icon-wrap" style="position:relative;">
              <span class="input-icon">🔒</span>
              <input type="password" name="password" class="form-control" placeholder="Min. 6 characters" required>
              <span class="password-toggle">👁</span>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Confirm Password *</label>
            <div class="input-icon-wrap" style="position:relative;">
              <span class="input-icon">🔒</span>
              <input type="password" name="confirm_password" class="form-control" placeholder="Repeat password" required>
              <span class="password-toggle">👁</span>
            </div>
          </div>
        </div>
        <button type="submit" class="btn btn-primary btn-full btn-lg">Create Account 🎉</button>
      </form>

      <p class="auth-link">Already have an account? <a href="parent-login.php">Sign In</a></p>
      <p class="auth-link" style="margin-top:8px;"><a href="../index.php" style="color:var(--text-muted);">← Back to Home</a></p>
    </div>
  </div>
</div>
<script src="../assets/js/main.js"></script>
</body>
</html>
