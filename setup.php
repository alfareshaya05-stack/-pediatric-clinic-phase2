<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1.0">
  <title>Setup — PediaCare Clinic</title>
  <link rel="stylesheet" href="assets/css/style.css">
  <style>
    body { background:linear-gradient(135deg,#EBF8FF 0%,#F0F7FF 60%,#E8F5E9 100%); min-height:100vh; display:flex; align-items:center; justify-content:center; padding:20px; }
    .setup-card { background:#fff; border-radius:24px; box-shadow:0 20px 60px rgba(91,155,213,.15); padding:48px; max-width:640px; width:100%; }
    .step-badge { display:inline-flex; align-items:center; gap:8px; background:var(--primary-light); color:var(--primary); padding:6px 16px; border-radius:20px; font-size:13px; font-weight:700; margin-bottom:20px; }
    .check-item { display:flex; align-items:center; gap:12px; padding:12px 16px; border-radius:10px; margin-bottom:8px; font-size:14px; font-weight:600; }
    .check-ok   { background:#D1FAE5; color:#065F46; }
    .check-warn { background:#FEF3C7; color:#92400E; }
    .check-fail { background:#FEE2E2; color:#991B1B; }
    .sql-box { background:var(--surface-alt); border:1px solid var(--border); border-radius:10px; padding:16px; font-size:12px; font-family:monospace; max-height:200px; overflow-y:auto; color:var(--text-muted); white-space:pre-wrap; word-break:break-all; }
    .cred-table { width:100%; border-collapse:collapse; font-size:14px; }
    .cred-table td { padding:8px 12px; border-bottom:1px solid var(--border-light); }
    .cred-table td:first-child { font-weight:700; color:var(--text-muted); width:160px; }
  </style>
</head>
<body>
<?php
$dbOk = false; $dbError = ''; $installed = false;

// Test DB connection
try {
    require_once 'includes/config.php';
    $pdo = new PDO("mysql:host=".DB_HOST.";charset=utf8mb4", DB_USER, DB_PASS, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    // Check if DB + tables exist
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `".DB_NAME."` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `".DB_NAME."`");
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    $installed = in_array('parents', $tables) && in_array('appointments', $tables);
    $dbOk = true;
} catch (PDOException $e) {
    $dbError = $e->getMessage();
}

// Run install
$installMsg = ''; $installOk = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['install']) && $dbOk) {
    try {
        $sql = file_get_contents('database.sql');
        foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) {
            if ($stmt) $pdo->exec($stmt);
        }
        $installOk = true;
        $installMsg = '✅ Database installed successfully! All tables created and demo data seeded.';
        $installed  = true;
    } catch (PDOException $e) {
        $installMsg = '❌ Install error: ' . $e->getMessage();
    }
}

// Environment checks
$phpOk    = version_compare(PHP_VERSION, '7.4.0', '>=');
$pdoOk    = extension_loaded('pdo_mysql');
$curlOk   = extension_loaded('curl');
$uploadOk = is_writable('assets/uploads') || mkdir('assets/uploads/children', 0755, true);
$jsonOk   = function_exists('json_encode');
?>

<div class="setup-card">
  <!-- Header -->
  <div style="text-align:center;margin-bottom:32px;">
    <div style="width:72px;height:72px;background:linear-gradient(135deg,var(--primary),var(--teal));border-radius:18px;display:flex;align-items:center;justify-content:center;font-size:32px;margin:0 auto 16px;">🏥</div>
    <h1 style="font-size:28px;font-weight:900;color:var(--text);font-family:'Quicksand',sans-serif;">PediaCare Setup</h1>
    <p style="color:var(--text-muted);font-size:14px;margin-top:6px;">Pediatric Clinic Appointment Management System</p>
  </div>

  <!-- Flash message -->
  <?php if ($installMsg): ?>
    <div class="flash <?= $installOk ? 'flash-success' : 'flash-error' ?>" style="margin-bottom:24px;">
      <span><?= $installOk ? '✓' : '✕' ?></span><?= htmlspecialchars($installMsg) ?>
    </div>
  <?php endif; ?>

  <!-- System Checks -->
  <div class="step-badge">⚙️ System Requirements</div>
  <div style="margin-bottom:24px;">
    <div class="check-item <?= $phpOk ? 'check-ok' : 'check-fail' ?>">
      <?= $phpOk ? '✅' : '❌' ?> PHP Version: <strong><?= PHP_VERSION ?></strong> <?= $phpOk ? '(Required: ≥7.4)' : '— Requires PHP 7.4+' ?>
    </div>
    <div class="check-item <?= $pdoOk ? 'check-ok' : 'check-fail' ?>">
      <?= $pdoOk ? '✅' : '❌' ?> PDO MySQL Extension <?= $pdoOk ? '— Installed' : '— MISSING (enable pdo_mysql in php.ini)' ?>
    </div>
    <div class="check-item <?= $curlOk ? 'check-ok' : 'check-warn' ?>">
      <?= $curlOk ? '✅' : '⚠️' ?> cURL Extension <?= $curlOk ? '— Installed (AI chatbot enabled)' : '— Not found (AI chatbot disabled — install cURL)' ?>
    </div>
    <div class="check-item <?= $jsonOk ? 'check-ok' : 'check-fail' ?>">
      <?= $jsonOk ? '✅' : '❌' ?> JSON Extension — <?= $jsonOk ? 'Available' : 'MISSING' ?>
    </div>
    <div class="check-item <?= $uploadOk ? 'check-ok' : 'check-warn' ?>">
      <?= $uploadOk ? '✅' : '⚠️' ?> Uploads Directory — <?= $uploadOk ? 'Writable' : 'Not writable (chmod 755 assets/uploads)' ?>
    </div>
    <div class="check-item <?= $dbOk ? 'check-ok' : 'check-fail' ?>">
      <?= $dbOk ? '✅' : '❌' ?> Database Connection
      <?php if (!$dbOk): ?><br><small style="font-size:11px;opacity:.8;"><?= htmlspecialchars($dbError) ?></small><?php endif; ?>
    </div>
  </div>

  <!-- DB Config -->
  <div class="step-badge">🗄️ Database Configuration</div>
  <div style="margin-bottom:24px;">
    <p style="font-size:13px;color:var(--text-muted);margin-bottom:12px;">Current settings in <code style="background:var(--surface-alt);padding:2px 6px;border-radius:4px;">includes/config.php</code>:</p>
    <table class="cred-table">
      <tr><td>Host</td><td><?= DB_HOST ?></td></tr>
      <tr><td>Database</td><td><?= DB_NAME ?></td></tr>
      <tr><td>Username</td><td><?= DB_USER ?></td></tr>
      <tr><td>Password</td><td><?= DB_PASS ? '••••••' : '(empty)' ?></td></tr>
    </table>
    <?php if (!$dbOk): ?>
      <p style="font-size:13px;color:var(--accent);margin-top:10px;">⚠️ Edit <code>includes/config.php</code> with your XAMPP MySQL credentials.</p>
    <?php endif; ?>
  </div>

  <!-- Install -->
  <div class="step-badge">🚀 Database Installation</div>
  <?php if ($installed): ?>
    <div class="check-item check-ok" style="margin-bottom:16px;">✅ Database tables are installed and ready!</div>
  <?php else: ?>
    <p style="font-size:13px;color:var(--text-muted);margin-bottom:16px;">Click the button below to create all database tables and seed demo data.</p>
  <?php endif; ?>

  <?php if ($dbOk && !$installed): ?>
    <form method="POST" style="margin-bottom:24px;">
      <button type="submit" name="install" class="btn btn-primary btn-full btn-lg" onclick="this.textContent='Installing…';this.disabled=true;this.form.submit();">
        🗄️ Install Database & Seed Data
      </button>
    </form>
  <?php elseif ($installed): ?>
    <form method="POST" style="margin-bottom:24px;">
      <button type="submit" name="install" class="btn btn-ghost btn-full" onclick="return confirm('Re-run installation? This will reset all data!')">
        🔄 Re-install / Reset Database
      </button>
    </form>
  <?php endif; ?>

  <!-- Demo Credentials -->
  <?php if ($installed): ?>
    <div class="step-badge">🔑 Demo Login Credentials</div>
    <p style="font-size:13px;color:var(--text-muted);margin-bottom:12px;">All demo accounts use the password: <code style="background:var(--surface-alt);padding:2px 8px;border-radius:4px;font-weight:700;">password</code></p>
    <table class="cred-table" style="margin-bottom:24px;">
      <tr><td>👪 Parent</td><td>jane@example.com</td></tr>
      <tr><td>👨‍⚕️ Pediatrician</td><td>sarah@clinic.com</td></tr>
      <tr><td>👂 ENT Doctor</td><td>priya@clinic.com</td></tr>
      <tr><td>⚙️ Admin</td><td>admin@clinic.com</td></tr>
      <tr><td>📋 Reception</td><td>reception@clinic.com</td></tr>
    </table>

    <!-- AI Chatbot config -->
    <div class="step-badge">🤖 AI Chatbot (Optional)</div>
    <p style="font-size:13px;color:var(--text-muted);margin-bottom:12px;">To enable the full AI chatbot powered by Claude, add your Anthropic API key to <code style="background:var(--surface-alt);padding:2px 6px;border-radius:4px;">api/chatbot.php</code>:</p>
    <div class="sql-box">// In api/chatbot.php, line ~54:
$apiKey = 'sk-ant-YOUR_API_KEY_HERE';

// Get your key at: https://console.anthropic.com</div>
    <p style="font-size:12px;color:var(--text-muted);margin-top:8px;">Without the API key, PediaBot uses its intelligent built-in response engine.</p>

    <!-- Launch -->
    <div style="margin-top:28px;text-align:center;padding-top:24px;border-top:1px solid var(--border);">
      <p style="font-size:14px;color:var(--text-muted);margin-bottom:16px;">🎉 Everything is ready! Launch the application:</p>
      <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;">
        <a href="index.php" class="btn btn-primary btn-lg">🏠 Go to Homepage</a>
        <a href="auth/parent-login.php" class="btn btn-secondary">👪 Parent Login</a>
        <a href="auth/admin-login.php" class="btn btn-ghost">⚙️ Admin Login</a>
      </div>
    </div>
  <?php endif; ?>
</div>

<script src="assets/js/main.js"></script>
</body>
</html>
