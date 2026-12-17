<?php
require_once '../includes/helpers.php';
require_once '../includes/layout.php';
startSession();
requireLogin('admin');

$adminId = $_SESSION['admin_id'];
$db = getDB();
$admin = $db->prepare("SELECT * FROM admins WHERE id=?"); $admin->execute([$adminId]); $admin=$admin->fetch();

// Key stats
$totalAppts     = $db->query("SELECT COUNT(*) FROM appointments")->fetchColumn();
$todayAppts     = $db->query("SELECT COUNT(*) FROM appointments WHERE appointment_date=CURDATE()")->fetchColumn();
$totalDoctors   = $db->query("SELECT COUNT(*) FROM doctors WHERE is_active=1")->fetchColumn();
$totalParents   = $db->query("SELECT COUNT(*) FROM parents")->fetchColumn();
$totalChildren  = $db->query("SELECT COUNT(*) FROM children")->fetchColumn();
$pendingAppts   = $db->query("SELECT COUNT(*) FROM appointments WHERE status='pending'")->fetchColumn();
$urgentAppts    = $db->query("SELECT COUNT(*) FROM appointments WHERE is_urgent=1 AND status NOT IN ('cancelled') AND appointment_date>=CURDATE()")->fetchColumn();
$completedAppts = $db->query("SELECT COUNT(*) FROM appointments WHERE status='completed'")->fetchColumn();

// Recent appointments
$recentQ = $db->query("SELECT a.*,d.full_name as doc_name,dept.name as dept_name,c.full_name as child_name,p.full_name as parent_name FROM appointments a JOIN doctors d ON a.doctor_id=d.id JOIN departments dept ON a.department_id=dept.id JOIN children c ON a.child_id=c.id JOIN parents p ON a.parent_id=p.id ORDER BY a.created_at DESC LIMIT 10");
$recentAppts = $recentQ->fetchAll();

// Appointments by department
$deptStats = $db->query("SELECT dept.name, COUNT(a.id) as cnt FROM appointments a JOIN departments dept ON a.department_id=dept.id GROUP BY dept.id ORDER BY cnt DESC")->fetchAll();

// Monthly stats (last 6 months)
$monthStats = $db->query("SELECT DATE_FORMAT(appointment_date,'%b %Y') as month, COUNT(*) as cnt FROM appointments WHERE appointment_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH) GROUP BY DATE_FORMAT(appointment_date,'%Y-%m') ORDER BY appointment_date")->fetchAll();
?>
<?php renderDashboardHeader($admin,'admin','dashboard','Admin Dashboard','System overview & management'); ?>
<?= showFlash() ?>

<!-- Top Stats -->
<div class="stats-grid" style="margin-bottom:20px;">
  <div class="stat-card">
    <div class="stat-icon" style="background:linear-gradient(135deg,#EBF8FF,#BEE3F8);">📅</div>
    <div class="stat-info"><h3 style="color:var(--primary)"><?=number_format($totalAppts)?></h3><p>Total Appointments</p></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:linear-gradient(135deg,#FFF5F5,#FED7D7);">⏳</div>
    <div class="stat-info"><h3 style="color:var(--accent)"><?=$pendingAppts?></h3><p>Pending Confirmation</p></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:linear-gradient(135deg,#F0FFF4,#C6F6D5);">👨‍⚕️</div>
    <div class="stat-info"><h3 style="color:var(--secondary)"><?=$totalDoctors?></h3><p>Active Doctors</p></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:linear-gradient(135deg,#FEFCE8,#FEF08A);">👪</div>
    <div class="stat-info"><h3 style="color:#CA8A04"><?=$totalParents?></h3><p>Registered Parents</p></div>
  </div>
</div>

<div class="stats-grid" style="grid-template-columns:repeat(4,1fr);margin-bottom:28px;">
  <div class="stat-card">
    <div class="stat-icon" style="background:linear-gradient(135deg,#F0F0FF,#C7D2FE);">📆</div>
    <div class="stat-info"><h3 style="color:var(--purple)"><?=$todayAppts?></h3><p>Today's Appointments</p></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:linear-gradient(135deg,#ECFDF5,#A7F3D0);">✅</div>
    <div class="stat-info"><h3 style="color:#059669"><?=$completedAppts?></h3><p>Completed</p></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:linear-gradient(135deg,#FFF5F5,#FED7D7);">🚨</div>
    <div class="stat-info"><h3 style="color:#C53030"><?=$urgentAppts?></h3><p>Urgent Pending</p></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:linear-gradient(135deg,#EBF8FF,#BEE3F8);">👶</div>
    <div class="stat-info"><h3 style="color:var(--primary)"><?=$totalChildren?></h3><p>Child Profiles</p></div>
  </div>
</div>

<!-- Quick Actions -->
<div style="display:flex;gap:12px;margin-bottom:28px;flex-wrap:wrap;">
  <a href="appointments.php" class="btn btn-primary">📋 Manage Appointments</a>
  <a href="doctors.php" class="btn btn-secondary">👨‍⚕️ Manage Doctors</a>
  <a href="schedules.php" class="btn btn-ghost">📅 Schedules</a>
  <a href="parents.php" class="btn btn-ghost">👪 Parents</a>
  <?php if($pendingAppts>0): ?>
    <a href="appointments.php?status=pending" class="btn btn-danger">⏳ <?=$pendingAppts?> Pending!</a>
  <?php endif; ?>
</div>

<div class="grid-2" style="gap:24px;">
  <!-- Recent Appointments -->
  <div class="card">
    <div class="card-header">
      <h3>📋 Recent Appointments</h3>
      <a href="appointments.php" class="btn btn-ghost btn-sm">View All</a>
    </div>
    <div class="card-body" style="padding:0;">
      <table class="data-table">
        <thead><tr><th>Patient</th><th>Doctor</th><th>Date</th><th>Status</th><th>Action</th></tr></thead>
        <tbody>
        <?php foreach($recentAppts as $a): ?>
          <tr>
            <td>
              <div style="font-weight:700;font-size:13px;"><?=e($a['child_name'])?></div>
              <div style="font-size:11px;color:var(--text-muted);">👪 <?=e($a['parent_name'])?></div>
              <?php if($a['is_urgent']): ?><span class="tag tag-red" style="font-size:10px;">🚨 Urgent</span><?php endif; ?>
            </td>
            <td>
              <div style="font-size:13px;font-weight:600;"><?=e($a['doc_name'])?></div>
              <div style="font-size:11px;color:var(--text-muted);"><?=e($a['dept_name'])?></div>
            </td>
            <td>
              <div style="font-size:13px;"><?=date('M j',strtotime($a['appointment_date']))?></div>
              <div style="font-size:11px;color:var(--text-muted);"><?=formatTime($a['appointment_time'])?></div>
            </td>
            <td><?=statusBadge($a['status'])?></td>
            <td>
              <?php if($a['status']==='pending'): ?>
                <form method="POST" action="appointments.php" style="display:inline;">
                  <input type="hidden" name="confirm_id" value="<?=$a['id']?>">
                  <button type="submit" class="btn btn-secondary btn-sm">✅ Confirm</button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Sidebar Stats -->
  <div style="display:flex;flex-direction:column;gap:20px;">
    <!-- Dept Breakdown -->
    <div class="card">
      <div class="card-header"><h3>🏥 By Department</h3></div>
      <div class="card-body" style="padding:16px 20px;">
        <?php
        $deptEmojis=['Pediatrics'=>'🍼','ENT'=>'👂','Dental'=>'🦷','Orthopedic'=>'🦴','Dermatology'=>'🌸'];
        $maxCnt = max(array_column($deptStats,'cnt') ?: [1]);
        foreach($deptStats as $ds):
          $pct = round(($ds['cnt']/$maxCnt)*100);
        ?>
        <div style="margin-bottom:12px;">
          <div style="display:flex;justify-content:space-between;margin-bottom:4px;">
            <span style="font-size:13px;font-weight:600;"><?=($deptEmojis[$ds['name']]??'🏥').' '.e($ds['name'])?></span>
            <span style="font-size:13px;font-weight:800;color:var(--primary);"><?=$ds['cnt']?></span>
          </div>
          <div style="background:var(--border);border-radius:4px;height:6px;">
            <div style="background:linear-gradient(90deg,var(--primary),var(--teal));width:<?=$pct?>%;height:6px;border-radius:4px;transition:width 0.8s ease;"></div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Monthly Volume -->
    <div class="card">
      <div class="card-header"><h3>📈 Monthly Volume</h3></div>
      <div class="card-body" style="padding:16px 20px;">
        <?php if(empty($monthStats)): ?>
          <p style="color:var(--text-muted);font-size:13px;">No data yet.</p>
        <?php else:
          $maxM = max(array_column($monthStats,'cnt') ?: [1]);
          foreach($monthStats as $ms):
            $pct = round(($ms['cnt']/$maxM)*100);
        ?>
        <div style="margin-bottom:10px;">
          <div style="display:flex;justify-content:space-between;margin-bottom:3px;">
            <span style="font-size:12px;color:var(--text-muted);"><?=e($ms['month'])?></span>
            <span style="font-size:12px;font-weight:800;color:var(--secondary);"><?=$ms['cnt']?></span>
          </div>
          <div style="background:var(--border);border-radius:4px;height:5px;">
            <div style="background:linear-gradient(90deg,var(--secondary),var(--teal));width:<?=$pct?>%;height:5px;border-radius:4px;"></div>
          </div>
        </div>
        <?php endforeach; endif; ?>
      </div>
    </div>
  </div>
</div>

<?php renderDashboardFooter(); ?>
