<?php
require_once '../includes/helpers.php';
require_once '../includes/layout.php';
startSession();
requireLogin('parent');

$parentId = $_SESSION['parent_id'];
$db = getDB();

$parent = $db->prepare("SELECT * FROM parents WHERE id=?");
$parent->execute([$parentId]);
$parent = $parent->fetch();

// Stats
$children   = $db->prepare("SELECT * FROM children WHERE parent_id=? ORDER BY full_name");
$children->execute([$parentId]);
$childList  = $children->fetchAll();
$childCount = count($childList);

$upcoming = $db->prepare("SELECT a.*,d.full_name as doc_name,dept.name as dept_name,c.full_name as child_name FROM appointments a JOIN doctors d ON a.doctor_id=d.id JOIN departments dept ON a.department_id=dept.id JOIN children c ON a.child_id=c.id WHERE a.parent_id=? AND a.appointment_date>=CURDATE() AND a.status NOT IN ('cancelled') ORDER BY a.appointment_date,a.appointment_time LIMIT 10");
$upcoming->execute([$parentId]);
$upcomingAppts = $upcoming->fetchAll();

$statsQ = $db->prepare("SELECT status, COUNT(*) as cnt FROM appointments WHERE parent_id=? GROUP BY status");
$statsQ->execute([$parentId]);
$statsRaw = $statsQ->fetchAll();
$stats = ['pending'=>0,'confirmed'=>0,'completed'=>0,'cancelled'=>0];
foreach ($statsRaw as $s) { if (isset($stats[$s['status']])) $stats[$s['status']] = $s['cnt']; }
$totalAppts = array_sum($stats);
?>
<?php renderDashboardHeader($parent, 'parent', 'dashboard', 'Dashboard', 'Good ' . (date('H') < 12 ? 'morning' : (date('H') < 17 ? 'afternoon' : 'evening')) . ', ' . explode(' ', $parent['full_name'])[0] . '! 👋'); ?>

<?= showFlash() ?>

<!-- Stats -->
<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-icon" style="background:linear-gradient(135deg,#EBF8FF,#BEE3F8);">👶</div>
    <div class="stat-info">
      <h3 style="color:var(--primary)"><?= $childCount ?></h3>
      <p>Child Profiles</p>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:linear-gradient(135deg,#F0FFF4,#C6F6D5);">📅</div>
    <div class="stat-info">
      <h3 style="color:var(--secondary)"><?= count($upcomingAppts) ?></h3>
      <p>Upcoming Appointments</p>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:linear-gradient(135deg,#EBF4FF,#C3DAFE);">✅</div>
    <div class="stat-info">
      <h3 style="color:#5A67D8"><?= $stats['completed'] ?></h3>
      <p>Completed Visits</p>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:linear-gradient(135deg,#FFFAF0,#FEEBC8);">📋</div>
    <div class="stat-info">
      <h3 style="color:var(--accent-warm)"><?= $totalAppts ?></h3>
      <p>Total Appointments</p>
    </div>
  </div>
</div>

<!-- Quick Actions -->
<div style="display:flex;gap:12px;margin-bottom:28px;flex-wrap:wrap;">
  <a href="book-appointment.php" class="btn btn-primary"><span>📅</span> Book Appointment</a>
  <a href="children.php" class="btn btn-secondary"><span>👶</span> Manage Children</a>
  <a href="appointments.php" class="btn btn-ghost"><span>📋</span> All Appointments</a>
</div>

<div class="grid-2" style="gap:24px;">
  <!-- Upcoming Appointments -->
  <div class="card">
    <div class="card-header">
      <h3>📅 Upcoming Appointments</h3>
      <a href="appointments.php" class="btn btn-ghost btn-sm">View All</a>
    </div>
    <div class="card-body" style="padding:0;">
      <?php if (empty($upcomingAppts)): ?>
        <div class="empty-state">
          <div class="empty-icon">📅</div>
          <h3>No upcoming appointments</h3>
          <p>Book an appointment to get started.</p>
          <a href="book-appointment.php" class="btn btn-primary btn-sm" style="margin-top:12px;">Book Now</a>
        </div>
      <?php else: ?>
        <?php foreach ($upcomingAppts as $apt): ?>
          <div style="padding:16px 20px;border-bottom:1px solid var(--border-light);display:flex;align-items:center;gap:14px;">
            <div style="width:48px;height:48px;border-radius:12px;background:var(--primary-light);display:flex;flex-direction:column;align-items:center;justify-content:center;flex-shrink:0;text-align:center;">
              <div style="font-size:14px;font-weight:900;color:var(--primary);line-height:1;"><?= date('d',strtotime($apt['appointment_date'])) ?></div>
              <div style="font-size:10px;font-weight:700;color:var(--primary-dark);text-transform:uppercase;"><?= date('M',strtotime($apt['appointment_date'])) ?></div>
            </div>
            <div style="flex:1;min-width:0;">
              <div style="font-size:14px;font-weight:700;color:var(--text);"><?= e($apt['child_name']) ?> — Dr. <?= e(explode(' ',$apt['doc_name'])[1] ?? $apt['doc_name']) ?></div>
              <div style="font-size:12px;color:var(--text-muted);margin-top:2px;"><?= e($apt['dept_name']) ?> • <?= formatTime($apt['appointment_time']) ?></div>
            </div>
            <div style="display:flex;align-items:center;gap:8px;">
              <?php if ($apt['is_urgent']): ?><span class="tag tag-red">🚨 Urgent</span><?php endif; ?>
              <?= statusBadge($apt['status']) ?>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>

  <!-- Child Profiles -->
  <div class="card">
    <div class="card-header">
      <h3>👶 My Children</h3>
      <a href="children.php" class="btn btn-ghost btn-sm">Manage</a>
    </div>
    <div class="card-body" style="padding:0;">
      <?php if (empty($childList)): ?>
        <div class="empty-state">
          <div class="empty-icon">👶</div>
          <h3>No children added yet</h3>
          <p>Add your child's profile to book appointments.</p>
          <a href="children.php?action=add" class="btn btn-secondary btn-sm" style="margin-top:12px;">Add Child</a>
        </div>
      <?php else: ?>
        <?php foreach ($childList as $child): ?>
          <div style="padding:16px 20px;border-bottom:1px solid var(--border-light);display:flex;align-items:center;gap:14px;">
            <div style="width:44px;height:44px;border-radius:12px;background:linear-gradient(135deg,var(--secondary),#48BB78);display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0;"><?= $child['gender']==='male'?'👦':'👧' ?></div>
            <div style="flex:1;">
              <div style="font-size:14px;font-weight:700;color:var(--text);"><?= e($child['full_name']) ?></div>
              <div style="font-size:12px;color:var(--text-muted);"><?= calculateAge($child['date_of_birth']) ?> • <?= ucfirst($child['gender']) ?><?= $child['blood_type']?' • '.$child['blood_type']:'' ?></div>
            </div>
            <a href="book-appointment.php?child_id=<?= $child['id'] ?>" class="btn btn-primary btn-sm">Book</a>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php renderDashboardFooter(); ?>
