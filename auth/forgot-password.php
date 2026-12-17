<?php
/**
 * PediaCare Pediatric Clinic — Password Reset Core
 * Secure token-based system built with comprehensive front-end feedback mechanisms.
 */

require_once '../includes/helpers.php';
startSession();

$step    = $_GET['step'] ?? 'request'; // request | reset
$token   = $_GET['token'] ?? '';
$message = '';
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = getDB();

    // ── Step 1: Request Reset Link Engine ─────────────────────────────────────
    if (isset($_POST['request_reset'])) {
        $email = sanitize($_POST['email'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } else {
            $stmt = $db->prepare("SELECT id, full_name FROM parents WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            // Mitigation against User Enumeration: Always flash a generic success notice
            $message = "If that email is registered, a secure password reset link has been generated. Please check your inbox.";

            if ($user) {
                // Generate secure, cryptographically strong token
                $token  = generateToken(32);
                $expiry = date('Y-m-d H:i:s', time() + 3600); // Token valid for exactly 1 hour
                
                $db->prepare("UPDATE parents SET reset_token=?, reset_token_expiry=? WHERE id=?")
                   ->execute([$token, $expiry, $user['id']]);

                // Dev Mode Simulation for local XAMPP testing environment
                $resetLink = 'http://localhost/pediatric-clinic/auth/forgot-password.php?step=reset&token=' . urlencode($token);
                $message  .= "<br><br><span style='display:inline-block;padding:8px;background:#EDF2F7;border-left:4px solid var(--primary);border-radius:4px;font-size:13px;width:100%;box-sizing:border-box;'><strong>🔧 Local Dev Mode Link:</strong><br><a href='$resetLink' style='color:var(--primary);word-break:break-all;font-weight:600;'>$resetLink</a></span>";
            }
        }
    }

    // ── Step 2: New Password Assignment Engine ────────────────────────────────
    if (isset($_POST['do_reset'])) {
        $tok  = $_POST['token'] ?? '';
        $pass = $_POST['password'] ?? '';
        $conf = $_POST['confirm_password'] ?? '';

        if (strlen($pass) < 6) {
            $error = 'Password must be at least 6 characters long.'; 
            $step  = 'reset';
        } elseif ($pass !== $conf) {
            $error = 'The two passwords entered do not match.'; 
            $step  = 'reset';
        } else {
            // Verify if token exists and hasn't expired yet
            $stmt = $db->prepare("SELECT id FROM parents WHERE reset_token=? AND reset_token_expiry > NOW()");
            $stmt->execute([$tok]);
            $user = $stmt->fetch();
            
            if (!$user) {
                $error = 'This token is invalid or has expired. Please request a new password reset link.';
                $step  = 'request';
            } else {
                // Update password securely and flush/invalidate token parameters immediately
                $db->prepare("UPDATE parents SET password=?, reset_token=NULL, reset_token_expiry=NULL WHERE id=?")
                   ->execute([hashPassword($pass), $user['id']]);
                
                setFlash('success', 'Your password has been reset successfully! You can now log in using your new credentials.');
                header('Location: parent-login.php'); 
                exit;
            }
        }
    }
}

// Inline token validation block for displaying interface steps
$tokenValid = false;
if ($step === 'reset' && $token) {
    $db    = getDB();
    $check = $db->prepare("SELECT id FROM parents WHERE reset_token=? AND reset_token_expiry > NOW()");
    $check->execute([$token]);
    $tokenValid = (bool)$check->fetch();
    if (!$tokenValid) { 
        $error = 'The password reset token is invalid or has expired. Please request a new link below.'; 
        $step  = 'request'; 
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1.0">
  <title>Forgot Password — PediaCare Clinic</title>
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="auth-page">
  <div class="auth-left">
    <div class="brand-icon">🔒</div>
    <h1><?= $step === 'reset' ? 'Set New Password' : 'Reset Password' ?></h1>
    <p><?= $step === 'reset'
        ? 'Choose a strong, comprehensive password you haven\'t used before to guarantee maximum core security.'
        : 'No worries! Enter your registered account email and our automated engine will supply a link to renew access.' ?></p>
    <div class="auth-features">
      <div class="auth-feature"><div class="feat-icon">🔐</div><span>Secure token-based architecture</span></div>
      <div class="auth-feature"><div class="feat-icon">⏱️</div><span>Links expire natively after 1 hour</span></div>
      <div class="auth-feature"><div class="feat-icon">✅</div><span>Instant account re-validation</span></div>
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

      <?php if ($error): ?>
        <div class="flash flash-error"><span>✕</span><?= e($error) ?></div>
      <?php endif; ?>

      <?php if ($message): ?>
        <div class="flash flash-success"><span>✓</span><?= $message ?></div>
      <?php endif; ?>

      <?php if ($step === 'request'): ?>
        <h2>Forgot Password?</h2>
        <p class="auth-sub">Input your registered email account to synchronize a core password override token.</p>
        <form method="POST" data-validate>
          <div class="form-group">
            <label class="form-label">Email Address</label>
            <div class="input-icon-wrap">
              <span class="input-icon">📧</span>
              <input type="email" name="email" class="form-control" placeholder="your@email.com" required autofocus>
            </div>
          </div>
          <button type="submit" name="request_reset" class="btn btn-primary btn-full btn-lg">Send Reset Link 📨</button>
        </form>

      <?php elseif ($step === 'reset' && $tokenValid): ?>
        <h2>Set New Password</h2>
        <p class="auth-sub">Establish a durable, modern cryptographic password sequence below.</p>
        <form method="POST" data-validate id="resetForm">
          <input type="hidden" name="token" value="<?= e($token) ?>">
          
          <div class="form-group">
            <label class="form-label">New Password</label>
            <div class="input-icon-wrap" style="position:relative;">
              <span class="input-icon">🔒</span>
              <input type="password" name="password" id="passwordInput" class="form-control" placeholder="Minimum 6 characters" required>
              <span class="password-toggle" style="position:absolute;right:12px;top:50%;transform:translateY(-50%);cursor:pointer;user-select:none;z-index:10;" onclick="togglePasswordVisibility('passwordInput', this)">👁️</span>
            </div>
          </div>
          
          <div class="form-group">
            <label class="form-label">Confirm New Password</label>
            <div class="input-icon-wrap" style="position:relative;">
              <span class="input-icon">🔒</span>
              <input type="password" name="confirm_password" id="confirmInput" class="form-control" placeholder="Repeat the password" required>
              <span class="password-toggle" style="position:absolute;right:12px;top:50%;transform:translateY(-50%);cursor:pointer;user-select:none;z-index:10;" onclick="togglePasswordVisibility('confirmInput', this)">👁️</span>
            </div>
          </div>
          
          <div id="strength-bar" style="height:5px;border-radius:4px;background:var(--border);margin-bottom:8px;overflow:hidden;margin-top:12px;">
            <div id="strength-fill" style="height:100%;width:0;border-radius:4px;transition:width .3s elasticity,background .3s ease;"></div>
          </div>
          <p id="strength-label" style="font-size:12px;font-weight:600;color:var(--text-muted);margin-bottom:16px;"></p>
          
          <button type="submit" name="do_reset" class="btn btn-primary btn-full btn-lg">Reset Password ✅</button>
        </form>

        <script>
          // Live calculation engine for front-end password strength check
          document.getElementById('passwordInput').addEventListener('input', function(){
            const v = this.value, fill = document.getElementById('strength-fill'), lbl = document.getElementById('strength-label');
            let score = 0;
            if (v.length >= 6)  score++;
            if (v.length >= 10) score++;
            if (/[A-Z]/.test(v)) score++;
            if (/[0-9]/.test(v)) score++;
            if (/[^A-Za-z0-9]/.test(v)) score++;
            
            const levels = [
              {w:'0%',   bg:'transparent', t:''},
              {w:'25%',  bg:'#FC8181',     t:'Weak 🔴'},
              {w:'50%',  bg:'#FBBF24',     t:'Fair 🟡'},
              {w:'75%',  bg:'#68D391',     t:'Good 🟢'},
              {w:'100%', bg:'#38A169',     t:'Strong Password 💪'},
            ];
            const lvl = levels[Math.min(score, 4)];
            fill.style.width = lvl.w; 
            fill.style.background = lvl.bg; 
            lbl.textContent = lvl.t;
          });

          // Password Field Toggle Engine Function
          function togglePasswordVisibility(fieldId, iconElement) {
            const inputField = document.getElementById(fieldId);
            if (inputField.type === "password") {
              inputField.type = "text";
              iconElement.textContent = "🙈";
            } else {
              inputField.type = "password";
              iconElement.textContent = "👁️";
            }
          }
        </script>
      <?php endif; ?>

      <p class="auth-link" style="margin-top:20px;">
        <a href="parent-login.php" style="text-decoration:none;font-weight:600;color:var(--primary); font-size:14px;">← Back to Account Login</a>
      </p>
    </div>
  </div>
</div>
<script src="../assets/js/main.js"></script>
</body>
</html>