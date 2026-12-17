<?php
require_once '../includes/helpers.php';
require_once '../includes/layout.php';
startSession();
requireLogin('doctor');

$docId = $_SESSION['doctor_id'];
$db = getDB();

$doctor = $db->prepare("SELECT d.*,dept.name as dept_name FROM doctors d JOIN departments dept ON d.department_id=dept.id WHERE d.id=?");
$doctor->execute([$docId]); $doctor=$doctor->fetch();

// Today's appointments
$todayQ = $db->prepare("SELECT a.*,c.full_name as child_name,c.date_of_birth,c.gender,c.allergies,p.full_name as parent_name,p.phone as parent_phone FROM appointments a JOIN children c ON a.child_id=c.id JOIN parents p ON a.parent_id=p.id WHERE a.doctor_id=? AND a.appointment_date=CURDATE() AND a.status NOT IN ('cancelled') ORDER BY a.appointment_time");
$todayQ->execute([$docId]); $todayAppts=$todayQ->fetchAll();

// Stats
$stQ = $db->prepare("SELECT status,COUNT(*) cnt FROM appointments WHERE doctor_id=? GROUP BY status");
$stQ->execute([$docId]); $stRaw=$stQ->fetchAll();
$st = ['pending'=>0,'confirmed'=>0,'completed'=>0,'cancelled'=>0];
foreach($stRaw as $r){ if(isset($st[$r['status']])) $st[$r['status']]=$r['cnt']; }

$totalPatients = $db->prepare("SELECT COUNT(DISTINCT child_id) FROM appointments WHERE doctor_id=?");
$totalPatients->execute([$docId]); $totalPat=$totalPatients->fetchColumn();

$urgentQ = $db->prepare("SELECT COUNT(*) FROM appointments WHERE doctor_id=? AND is_urgent=1 AND appointment_date>=CURDATE() AND status NOT IN ('cancelled')");
$urgentQ->execute([$docId]); $urgentCount=$urgentQ->fetchColumn();
?>
<?php renderDashboardHeader($doctor,'doctor','dashboard','Doctor Dashboard','Welcome, Dr. '.explode(' ',$doctor['full_name'])[1].'! 👋'); ?>
<?= showFlash() ?>

<!-- Stats -->
<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-icon" style="background:linear-gradient(135deg,#EBF8FF,#BEE3F8);">📅</div>
    <div class="stat-info"><h3 style="color:var(--primary)"><?= count($todayAppts) ?></h3><p>Today's Appointments</p></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:linear-gradient(135deg,#F0FFF4,#C6F6D5);">👨‍👩‍👧</div>
    <div class="stat-info"><h3 style="color:var(--secondary)"><?= $totalPat ?></h3><p>Total Patients</p></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:linear-gradient(135deg,#EBF4FF,#C3DAFE);">✅</div>
    <div class="stat-info"><h3 style="color:#5A67D8"><?= $st['completed'] ?></h3><p>Completed Visits</p></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:linear-gradient(135deg,#FFF5F5,#FED7D7);">🚨</div>
    <div class="stat-info"><h3 style="color:var(--accent)"><?= $urgentCount ?></h3><p>Urgent Pending</p></div>
  </div>
</div>

<div class="grid-2" style="gap:24px;">
  <!-- Today's Schedule -->
  <div class="card">
    <div class="card-header">
      <h3>📅 Today's Schedule — <?= date('D, M j') ?></h3>
      <a href="appointments.php" class="btn btn-ghost btn-sm">Full Schedule</a>
    </div>
    <div class="card-body" style="padding:0;">
      <?php if(empty($todayAppts)): ?>
        <div class="empty-state" style="padding:40px;">
          <div class="empty-icon">🌟</div>
          <h3>No appointments today</h3>
          <p>Enjoy your free day!</p>
        </div>
      <?php else: ?>
        <?php foreach($todayAppts as $apt): ?>
        <div style="padding:14px 20px;border-bottom:1px solid var(--border-light);display:flex;gap:14px;align-items:center;<?= $apt['is_urgent']?'background:#FFF5F5;':'' ?>">
          <div style="width:52px;text-align:center;background:<?= $apt['is_urgent']?'#FEE2E2':'var(--primary-light)' ?>;border-radius:10px;padding:8px 4px;flex-shrink:0;">
            <div style="font-size:13px;font-weight:900;color:<?= $apt['is_urgent']?'#C53030':'var(--primary)' ?>;"><?= formatTime($apt['appointment_time']) ?></div>
          </div>
          <div style="flex:1;min-width:0;">
            <div style="display:flex;align-items:center;gap:8px;">
              <span style="font-size:14px;font-weight:700;"><?= e($apt['child_name']) ?></span>
              <?php if($apt['is_urgent']): ?><span class="tag tag-red" style="font-size:11px;">🚨 Urgent</span><?php endif; ?>
              <?= statusBadge($apt['status']) ?>
            </div>
            <div style="font-size:12px;color:var(--text-muted);margin-top:2px;">
              <?= calculateAge($apt['date_of_birth']) ?> • <?= ucfirst($apt['gender']) ?> • Parent: <?= e($apt['parent_name']) ?>
            </div>
            <?php if($apt['allergies']): ?><span class="tag tag-red" style="font-size:11px;margin-top:4px;display:inline-flex;">⚠️ <?= e($apt['allergies']) ?></span><?php endif; ?>
          </div>
          <div style="display:flex;flex-direction:column;gap:6px;">
            <?php if($apt['status']==='confirmed'||$apt['status']==='pending'): ?>
              <button class="btn btn-secondary btn-sm" onclick="openNoteModal(<?= $apt['id'] ?>,'<?= e($apt['child_name']) ?>')">📝 Notes</button>
              <button class="btn btn-primary btn-sm" onclick="markComplete(<?= $apt['id'] ?>)">✅ Done</button>
            <?php endif; ?>
          </div>
        </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>

  <!-- Doctor Profile Info -->
  <div>
    <div class="card" style="margin-bottom:20px;">
      <div class="card-header"><h3>👨‍⚕️ Your Profile</h3></div>
      <div class="card-body" style="text-align:center;">
        <div style="width:80px;height:80px;border-radius:50%;background:linear-gradient(135deg,var(--primary),var(--teal));display:flex;align-items:center;justify-content:center;color:white;font-size:28px;font-weight:800;margin:0 auto 14px;">
          <?= strtoupper(implode('',array_map(fn($w)=>$w[0],explode(' ',$doctor['full_name'])))) ?>
        </div>
        <h3 style="font-size:18px;font-weight:800;"><?= e($doctor['full_name']) ?></h3>
        <div class="dept-tag" style="display:inline-block;padding:3px 12px;border-radius:20px;background:var(--primary-light);color:var(--primary);font-size:12px;font-weight:700;margin:6px 0;"><?= e($doctor['dept_name']) ?></div>
        <p style="font-size:13px;color:var(--text-muted);"><?= e($doctor['specialization']) ?> • <?= $doctor['experience_years'] ?> years exp.</p>
        <?php if($doctor['bio']): ?><p style="font-size:13px;color:var(--text-muted);margin-top:8px;line-height:1.6;"><?= e($doctor['bio']) ?></p><?php endif; ?>
      </div>
    </div>

    <!-- Upcoming Urgent -->
    <?php
    $urgQ = $db->prepare("SELECT a.*,c.full_name as child_name FROM appointments a JOIN children c ON a.child_id=c.id WHERE a.doctor_id=? AND a.is_urgent=1 AND a.appointment_date>=CURDATE() AND a.status NOT IN ('cancelled') ORDER BY a.appointment_date,a.appointment_time LIMIT 5");
    $urgQ->execute([$docId]); $urgAppts=$urgQ->fetchAll();
    if($urgAppts): ?>
    <div class="card">
      <div class="card-header"><h3>🚨 Urgent Appointments</h3></div>
      <div class="card-body" style="padding:0;">
        <?php foreach($urgAppts as $u): ?>
          <div style="padding:12px 20px;border-bottom:1px solid var(--border-light);background:#FFF5F5;">
            <div style="display:flex;justify-content:space-between;align-items:center;">
              <div>
                <p style="font-size:14px;font-weight:700;color:#C53030;"><?= e($u['child_name']) ?></p>
                <p style="font-size:12px;color:#9B2C2C;"><?= formatDate($u['appointment_date']) ?> at <?= formatTime($u['appointment_time']) ?></p>
                <?php if($u['urgent_reason']): ?><p style="font-size:12px;color:#9B2C2C;margin-top:3px;"><?= e($u['urgent_reason']) ?></p><?php endif; ?>
              </div>
              <?= statusBadge($u['status']) ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>
  </div>
</div>

<!-- Add Notes Modal -->
<div class="modal-overlay" id="note-modal">
  <div class="modal">
    <div class="modal-header">
      <h3>📝 Add Medical Notes</h3>
      <button class="modal-close" onclick="closeModal('note-modal')">✕</button>
    </div>
    <form method="POST" action="save-notes.php">
      <input type="hidden" name="appointment_id" id="note-appt-id">
      <div class="form-group">
        <label class="form-label">Patient: <span id="note-patient-name" style="color:var(--primary);font-weight:800;"></span></label>
        <textarea name="doctor_notes" class="form-control" rows="5" placeholder="Enter clinical notes, diagnosis, prescription, follow-up instructions..."></textarea>
      </div>
      <div style="display:flex;gap:10px;justify-content:flex-end;">
        <button type="button" class="btn btn-ghost" onclick="closeModal('note-modal')">Cancel</button>
        <button type="submit" class="btn btn-primary">Save Notes 💾</button>
      </div>
    </form>
  </div>
</div>

<form method="POST" action="save-notes.php" id="complete-form" style="display:none;">
  <input type="hidden" name="appointment_id" id="complete-appt-id">
  <input type="hidden" name="mark_complete" value="1">
</form>

<script>
function openNoteModal(id, name){
  document.getElementById('note-appt-id').value = id;
  document.getElementById('note-patient-name').textContent = name;
  openModal('note-modal');
}
function markComplete(id){
  if(confirm('Mark this appointment as completed?')){
    document.getElementById('complete-appt-id').value=id;
    document.getElementById('complete-form').submit();
  }
}
</script>

<?php renderDashboardFooter(); ?>
