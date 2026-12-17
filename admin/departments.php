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
    $deptId = (int)($_POST['dept_id'] ?? 0);
    $name   = sanitize($_POST['name'] ?? '');
    $desc   = sanitize($_POST['description'] ?? '');
    $icon   = sanitize($_POST['icon'] ?? '🏥');
    $color  = sanitize($_POST['color'] ?? '#4ECDC4');

    if (!$name) { setFlash('error', 'Department name is required.'); header('Location: departments.php'); exit; }

    if ($deptId > 0) {
        $db->prepare("UPDATE departments SET name=?,description=?,icon=?,color=? WHERE id=?")->execute([$name,$desc,$icon,$color,$deptId]);
        setFlash('success', 'Department updated.');
    } else {
        $db->prepare("INSERT INTO departments (name,description,icon,color) VALUES (?,?,?,?)")->execute([$name,$desc,$icon,$color]);
        setFlash('success', 'Department created.');
    }
    header('Location: departments.php'); exit;
}

$departments = $db->query("SELECT d.*, COUNT(doc.id) as doctor_count, COUNT(a.id) as appt_count FROM departments d LEFT JOIN doctors doc ON doc.department_id=d.id AND doc.is_active=1 LEFT JOIN appointments a ON a.department_id=d.id GROUP BY d.id ORDER BY d.name")->fetchAll();
$icons = ['🍼','👂','🦷','🦴','🌸','🧠','❤️','👁','🫁','🦶','💉','🩺','🏥','🧬','🩻'];
?>
<?php renderDashboardHeader($admin, 'admin', 'departments', 'Departments', 'Manage clinic departments and specialties'); ?>
<?= showFlash() ?>

<div style="display:flex;justify-content:flex-end;margin-bottom:24px;">
  <button class="btn btn-primary" onclick="resetDeptForm();openModal('dept-modal')">+ Add Department</button>
</div>

<div class="grid-3" style="gap:20px;">
  <?php foreach ($departments as $d): ?>
    <div class="card">
      <div class="card-body">
        <div style="display:flex;align-items:center;gap:14px;margin-bottom:14px;">
          <div style="width:52px;height:52px;border-radius:14px;background:<?= e($d['color']) ?>22;border:2px solid <?= e($d['color']) ?>;display:flex;align-items:center;justify-content:center;font-size:24px;flex-shrink:0;">
            <?= e($d['icon']) ?>
          </div>
          <div>
            <h3 style="font-size:16px;font-weight:800;"><?= e($d['name']) ?></h3>
            <div style="display:flex;gap:8px;margin-top:4px;">
              <span class="tag tag-blue" style="font-size:11px;">👨‍⚕️ <?= $d['doctor_count'] ?> doctor<?= $d['doctor_count'] != 1 ? 's' : '' ?></span>
              <span class="tag tag-green" style="font-size:11px;">📅 <?= $d['appt_count'] ?> appts</span>
            </div>
          </div>
        </div>
        <?php if ($d['description']): ?>
          <p style="font-size:13px;color:var(--text-muted);line-height:1.6;margin-bottom:14px;"><?= e($d['description']) ?></p>
        <?php endif; ?>
        <div style="display:flex;gap:8px;padding-top:12px;border-top:1px solid var(--border-light);">
          <button class="btn btn-ghost btn-sm" style="flex:1;" onclick="editDept(<?= htmlspecialchars(json_encode($d), ENT_QUOTES) ?>)">✏️ Edit</button>
          <button class="btn btn-primary btn-sm" style="flex:1;" onclick="window.location='appointments.php?dept=<?= $d['id'] ?>'">📋 Appts</button>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<!-- Dept Modal -->
<div class="modal-overlay" id="dept-modal">
  <div class="modal">
    <div class="modal-header">
      <h3 id="dept-modal-title">🏥 Add Department</h3>
      <button class="modal-close" onclick="closeModal('dept-modal')">✕</button>
    </div>
    <form method="POST" data-validate>
      <input type="hidden" name="dept_id" id="dept-id" value="0">
      <div class="form-group">
        <label class="form-label">Department Name *</label>
        <input type="text" name="name" id="df-dname" class="form-control" required placeholder="e.g. Pediatrics">
      </div>
      <div class="form-group">
        <label class="form-label">Description</label>
        <textarea name="description" id="df-ddesc" class="form-control" rows="2" placeholder="Brief description of this department…"></textarea>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Icon (emoji)</label>
          <div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:6px;">
            <?php foreach ($icons as $ico): ?>
              <button type="button" class="icon-pick" data-icon="<?= $ico ?>" onclick="selectIcon(this)" style="width:38px;height:38px;border-radius:8px;border:2px solid var(--border);background:var(--surface-alt);font-size:20px;cursor:pointer;transition:var(--transition);"><?= $ico ?></button>
            <?php endforeach; ?>
          </div>
          <input type="hidden" name="icon" id="df-icon" value="🏥">
        </div>
        <div class="form-group">
          <label class="form-label">Color Theme</label>
          <input type="color" name="color" id="df-color" class="form-control" value="#4ECDC4" style="height:48px;padding:4px;">
        </div>
      </div>
      <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:8px;">
        <button type="button" class="btn btn-ghost" onclick="closeModal('dept-modal')">Cancel</button>
        <button type="submit" class="btn btn-primary">Save Department 💾</button>
      </div>
    </form>
  </div>
</div>

<script>
function resetDeptForm() {
  document.getElementById('dept-id').value = '0';
  document.getElementById('dept-modal-title').textContent = '🏥 Add Department';
  document.getElementById('df-dname').value = '';
  document.getElementById('df-ddesc').value = '';
  document.getElementById('df-icon').value = '🏥';
  document.getElementById('df-color').value = '#4ECDC4';
  document.querySelectorAll('.icon-pick').forEach(b => b.style.borderColor = 'var(--border)');
}
function editDept(d) {
  document.getElementById('dept-id').value = d.id;
  document.getElementById('dept-modal-title').textContent = '✏️ Edit Department';
  document.getElementById('df-dname').value = d.name;
  document.getElementById('df-ddesc').value = d.description || '';
  document.getElementById('df-icon').value = d.icon;
  document.getElementById('df-color').value = d.color;
  openModal('dept-modal');
}
function selectIcon(btn) {
  document.querySelectorAll('.icon-pick').forEach(b => b.style.borderColor = 'var(--border)');
  btn.style.borderColor = 'var(--primary)';
  document.getElementById('df-icon').value = btn.dataset.icon;
}
</script>

<?php renderDashboardFooter(); ?>
