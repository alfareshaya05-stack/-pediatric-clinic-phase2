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

// Handle save schedule
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $doctorId   = (int)($_POST['doctor_id'] ?? 0);
    $day        = $_POST['day_of_week'] ?? '';
    $startTime  = $_POST['start_time'] ?? '';
    $endTime    = $_POST['end_time'] ?? '';
    $slotDur    = (int)($_POST['slot_duration'] ?? 30);
    $maxAppts   = (int)($_POST['max_appointments'] ?? 10);
    $schedId    = (int)($_POST['schedule_id'] ?? 0);
    $isActive   = isset($_POST['is_active']) ? 1 : 0;

    $validDays = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'];
    if (!$doctorId || !in_array($day, $validDays) || !$startTime || !$endTime) {
        setFlash('error', 'All fields are required.');
    } elseif ($endTime <= $startTime) {
        setFlash('error', 'End time must be after start time.');
    } else {
        if ($schedId > 0) {
            $db->prepare("UPDATE doctor_schedules SET doctor_id=?,day_of_week=?,start_time=?,end_time=?,slot_duration=?,max_appointments=?,is_active=? WHERE id=?")
               ->execute([$doctorId, $day, $startTime, $endTime, $slotDur, $maxAppts, $isActive, $schedId]);
            setFlash('success', 'Schedule updated successfully.');
        } else {
            // Upsert
            $db->prepare("INSERT INTO doctor_schedules (doctor_id,day_of_week,start_time,end_time,slot_duration,max_appointments,is_active) VALUES (?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE start_time=VALUES(start_time),end_time=VALUES(end_time),slot_duration=VALUES(slot_duration),max_appointments=VALUES(max_appointments),is_active=VALUES(is_active)")
               ->execute([$doctorId, $day, $startTime, $endTime, $slotDur, $maxAppts, $isActive]);
            setFlash('success', 'Schedule added successfully.');
        }
    }
    header('Location: schedules.php'); exit;
}

// Handle delete
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $db->prepare("DELETE FROM doctor_schedules WHERE id=?")->execute([$_GET['delete']]);
    setFlash('success', 'Schedule removed.');
    header('Location: schedules.php'); exit;
}

$doctors   = $db->query("SELECT d.*, dept.name as dept_name FROM doctors d JOIN departments dept ON d.department_id=dept.id WHERE d.is_active=1 ORDER BY d.full_name")->fetchAll();
$schedules = $db->query("SELECT ds.*, d.full_name as doc_name, dept.name as dept_name FROM doctor_schedules ds JOIN doctors d ON ds.doctor_id=d.id JOIN departments dept ON d.department_id=dept.id ORDER BY d.full_name, FIELD(ds.day_of_week,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday')")->fetchAll();
$days      = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'];
?>
<?php renderDashboardHeader($admin, 'admin', 'schedules', 'Doctor Schedules', 'Manage working hours and availability'); ?>
<?= showFlash() ?>

<div style="display:flex;justify-content:flex-end;margin-bottom:24px;">
  <button class="btn btn-primary" onclick="resetSchedForm();openModal('sched-modal')">+ Add Schedule</button>
</div>

<?php if (empty($schedules)): ?>
  <div class="card"><div class="card-body">
    <div class="empty-state" style="padding:60px;">
      <div class="empty-icon">📅</div>
      <h3>No schedules configured</h3>
      <p>Add working hours for doctors so parents can book appointments.</p>
      <button class="btn btn-primary" style="margin-top:16px;" onclick="resetSchedForm();openModal('sched-modal')">Add First Schedule</button>
    </div>
  </div></div>
<?php else: ?>

<!-- Group by Doctor -->
<?php
$byDoctor = [];
foreach ($schedules as $s) { $byDoctor[$s['doc_name']][] = $s; }
?>
<?php foreach ($byDoctor as $docName => $docSchedules): ?>
  <div class="card" style="margin-bottom:20px;">
    <div class="card-header">
      <div style="display:flex;align-items:center;gap:12px;">
        <div style="width:38px;height:38px;border-radius:10px;background:linear-gradient(135deg,var(--primary),var(--teal));display:flex;align-items:center;justify-content:center;color:white;font-weight:800;font-size:14px;">
          <?= strtoupper(implode('', array_map(fn($w) => $w[0], explode(' ', $docName)))) ?>
        </div>
        <div>
          <h3><?= e($docName) ?></h3>
          <p style="font-size:12px;color:var(--text-muted);"><?= e($docSchedules[0]['dept_name']) ?></p>
        </div>
      </div>
      <button class="btn btn-primary btn-sm" onclick="addSchedForDoctor(<?= $docSchedules[0]['doctor_id'] ?>,'<?= e($docName) ?>')">+ Add Day</button>
    </div>
    <div class="card-body" style="padding:0;overflow-x:auto;">
      <table class="data-table">
        <thead>
          <tr><th>Day</th><th>Start</th><th>End</th><th>Slot</th><th>Max Patients</th><th>Status</th><th>Actions</th></tr>
        </thead>
        <tbody>
          <?php foreach ($docSchedules as $sch): ?>
            <tr>
              <td style="font-weight:700;"><?= e($sch['day_of_week']) ?></td>
              <td><?= formatTime($sch['start_time']) ?></td>
              <td><?= formatTime($sch['end_time']) ?></td>
              <td><?= $sch['slot_duration'] ?> min</td>
              <td><?= $sch['max_appointments'] ?></td>
              <td>
                <span class="tag <?= $sch['is_active'] ? 'tag-green' : 'tag-red' ?>">
                  <?= $sch['is_active'] ? '● Active' : '● Off' ?>
                </span>
              </td>
              <td>
                <div style="display:flex;gap:6px;">
                  <button class="btn btn-ghost btn-sm" onclick="editSched(<?= htmlspecialchars(json_encode($sch), ENT_QUOTES) ?>)">✏️</button>
                  <a href="schedules.php?delete=<?= $sch['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Remove this schedule?')">🗑️</a>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endforeach; ?>
<?php endif; ?>

<!-- Schedule Modal -->
<div class="modal-overlay" id="sched-modal">
  <div class="modal">
    <div class="modal-header">
      <h3 id="sched-modal-title">📅 Add Schedule</h3>
      <button class="modal-close" onclick="closeModal('sched-modal')">✕</button>
    </div>
    <form method="POST" data-validate>
      <input type="hidden" name="schedule_id" id="sched-id" value="0">
      <div class="form-group">
        <label class="form-label">Doctor *</label>
        <select name="doctor_id" id="sf-doctor" class="form-control" required>
          <option value="">Select doctor</option>
          <?php foreach ($doctors as $d): ?>
            <option value="<?= $d['id'] ?>"><?= e($d['full_name']) ?> — <?= e($d['dept_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Day of Week *</label>
        <select name="day_of_week" id="sf-day" class="form-control" required>
          <option value="">Select day</option>
          <?php foreach ($days as $day): ?>
            <option value="<?= $day ?>"><?= $day ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Start Time *</label>
          <input type="time" name="start_time" id="sf-start" class="form-control" required>
        </div>
        <div class="form-group">
          <label class="form-label">End Time *</label>
          <input type="time" name="end_time" id="sf-end" class="form-control" required>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Slot Duration (min)</label>
          <select name="slot_duration" id="sf-slot" class="form-control">
            <option value="15">15 minutes</option>
            <option value="20">20 minutes</option>
            <option value="30" selected>30 minutes</option>
            <option value="45">45 minutes</option>
            <option value="60">60 minutes</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Max Appointments</label>
          <input type="number" name="max_appointments" id="sf-max" class="form-control" min="1" max="50" value="10">
        </div>
      </div>
      <div class="form-group">
        <label style="display:flex;align-items:center;gap:10px;cursor:pointer;">
          <input type="checkbox" name="is_active" id="sf-active" checked style="width:18px;height:18px;accent-color:var(--primary);">
          <span style="font-weight:700;color:var(--text);">Active (accepting appointments)</span>
        </label>
      </div>
      <div style="display:flex;gap:10px;justify-content:flex-end;">
        <button type="button" class="btn btn-ghost" onclick="closeModal('sched-modal')">Cancel</button>
        <button type="submit" class="btn btn-primary">Save Schedule 💾</button>
      </div>
    </form>
  </div>
</div>

<script>
function resetSchedForm() {
  document.getElementById('sched-id').value = '0';
  document.getElementById('sched-modal-title').textContent = '📅 Add Schedule';
  document.getElementById('sf-doctor').value = '';
  document.getElementById('sf-day').value = '';
  document.getElementById('sf-start').value = '';
  document.getElementById('sf-end').value = '';
  document.getElementById('sf-slot').value = '30';
  document.getElementById('sf-max').value = '10';
  document.getElementById('sf-active').checked = true;
}
function addSchedForDoctor(docId, docName) {
  resetSchedForm();
  document.getElementById('sf-doctor').value = docId;
  document.getElementById('sched-modal-title').textContent = '📅 Add Schedule — ' + docName;
  openModal('sched-modal');
}
function editSched(s) {
  document.getElementById('sched-id').value = s.id;
  document.getElementById('sched-modal-title').textContent = '✏️ Edit Schedule';
  document.getElementById('sf-doctor').value = s.doctor_id;
  document.getElementById('sf-day').value = s.day_of_week;
  document.getElementById('sf-start').value = s.start_time;
  document.getElementById('sf-end').value = s.end_time;
  document.getElementById('sf-slot').value = s.slot_duration;
  document.getElementById('sf-max').value = s.max_appointments;
  document.getElementById('sf-active').checked = s.is_active == 1;
  openModal('sched-modal');
}
</script>

<?php renderDashboardFooter(); ?>
