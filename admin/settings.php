<?php
require_once '../includes/helpers.php';
require_once '../includes/layout.php';
startSession();
requireLogin('admin');

$adminId = $_SESSION['admin_id'];
$db = getDB();
$admin = $db->prepare("SELECT * FROM admins WHERE id=?");
$admin->execute([$adminId]);
$admin = $admin->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $name  = sanitize($_POST['full_name'] ?? '');
        $phone = sanitize($_POST['phone'] ?? '');
        $db->prepare("UPDATE admins SET full_name=?,phone=? WHERE id=?")->execute([$name, $phone, $adminId]);
        $_SESSION['admin_name'] = $name;
        setFlash('success', 'Profile updated.');
    }
    if (isset($_POST['update_password'])) {
        $cur = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        if (!verifyPassword($cur, $admin['password'])) {
            setFlash('error', 'Current password is incorrect.');
        } elseif (strlen($new) < 6) {
            setFlash('error', 'New password must be at least 6 characters.');
        } else {
            $db->prepare("UPDATE admins SET password=? WHERE id=?")->execute([hashPassword($new), $adminId]);
            setFlash('success', 'Password changed successfully.');
        }
    }
    header('Location: settings.php'); exit;
}

// System stats
$stats = [
    ['Total Appointments', $db->query("SELECT COUNT(*) FROM appointments")->fetchColumn(), '📅'],
    ['Active Doctors',     $db->query("SELECT COUNT(*) FROM doctors WHERE is_active=1")->fetchColumn(), '👨‍⚕️'],
    ['Registered Parents', $db->query("SELECT COUNT(*) FROM parents")->fetchColumn(), '👪'],
    ['Child Profiles',     $db->query("SELECT COUNT(*) FROM children")->fetchColumn(), '👶'],
    ['Departments',        $db->query("SELECT COUNT(*) FROM departments")->fetchColumn(), '🏥'],
    ['Schedules',          $db->query("SELECT COUNT(*) FROM doctor_schedules WHERE is_active=1")->fetchColumn(), '📆'],
];
?>
<?php renderDashboardHeader($admin, 'admin', 'settings', 'Settings', 'Manage admin account and system configuration'); ?>
<?= showFlash() ?>

<div class="grid-2" style="gap:24px;max-width:900px;">
  <!-- Profile -->
  <div>
    <div class="card" style="margin-bottom:20px;">
      <div class="card-header"><h3>👤 Admin Profile</h3></div>
      <div class="card-body">
        <form method="POST" data-validate>
          <input type="hidden" name="update_profile" value="1">
          <div style="text-align:center;margin-bottom:20px;">
            <div style="width:72px;height:72px;border-radius:50%;background:linear-gradient(135deg,#1A2B4A,#2D3F6A);display:flex;align-items:center;justify-content:center;color:white;font-size:26px;font-weight:800;margin:0 auto 8px;">
              <?= strtoupper(substr($admin['full_name'], 0, 1)) ?>
            </div>
            <span class="tag tag-purple"><?= ucfirst($admin['role']) ?></span>
          </div>
          <div class="form-group">
            <label class="form-label">Full Name</label>
            <input type="text" name="full_name" class="form-control" value="<?= e($admin['full_name']) ?>" required>
          </div>
          <div class="form-group">
            <label class="form-label">Email</label>
            <input type="email" class="form-control" value="<?= e($admin['email']) ?>" readonly>
          </div>
          <div class="form-group">
            <label class="form-label">Phone</label>
            <input type="tel" name="phone" class="form-control" value="<?= e($admin['phone'] ?? '') ?>">
          </div>
          <button type="submit" class="btn btn-primary btn-full">Update Profile</button>
        </form>
      </div>
    </div>

    <div class="card">
      <div class="card-header"><h3>🔒 Change Password</h3></div>
      <div class="card-body">
        <form method="POST" data-validate>
          <input type="hidden" name="update_password" value="1">
          <div class="form-group">
            <label class="form-label">Current Password</label>
            <input type="password" name="current_password" class="form-control" required>
          </div>
          <div class="form-group">
            <label class="form-label">New Password</label>
            <input type="password" name="new_password" class="form-control" required placeholder="Min. 6 characters">
          </div>
          <button type="submit" class="btn btn-outline btn-full">Change Password</button>
        </form>
      </div>
    </div>
  </div>

  <!-- System Stats -->
  <div>
    <div class="card" style="margin-bottom:20px;">
      <div class="card-header"><h3>📊 System Statistics</h3></div>
      <div class="card-body" style="padding:0;">
        <?php foreach ($stats as [$label, $val, $icon]): ?>
          <div style="padding:14px 20px;border-bottom:1px solid var(--border-light);display:flex;align-items:center;gap:12px;">
            <span style="font-size:22px;"><?= $icon ?></span>
            <span style="flex:1;font-size:14px;color:var(--text-muted);font-weight:600;"><?= $label ?></span>
            <span style="font-size:20px;font-weight:900;color:var(--primary);"><?= number_format($val) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="card">
      <div class="card-header"><h3>ℹ️ System Info</h3></div>
      <div class="card-body">
        <div style="display:flex;flex-direction:column;gap:10px;font-size:13px;">
          <div style="display:flex;justify-content:space-between;"><span style="color:var(--text-muted);">Application</span><strong>PediaCare Clinic v1.0</strong></div>
          <div style="display:flex;justify-content:space-between;"><span style="color:var(--text-muted);">PHP Version</span><strong><?= phpversion() ?></strong></div>
          <div style="display:flex;justify-content:space-between;"><span style="color:var(--text-muted);">Database</span><strong>MySQL (PDO)</strong></div>
          <div style="display:flex;justify-content:space-between;"><span style="color:var(--text-muted);">Server Time</span><strong><?= date('Y-m-d H:i:s') ?></strong></div>
          <div style="display:flex;justify-content:space-between;"><span style="color:var(--text-muted);">Session ID</span><strong style="font-size:11px;"><?= substr(session_id(), 0, 16) ?>…</strong></div>
        </div>
      </div>
    </div>
  </div>
</div>

<?php renderDashboardFooter(); ?>
