<?php
require_once '../includes/helpers.php';
require_once '../includes/layout.php';
startSession();
requireLogin('doctor');
$docId = $_SESSION['doctor_id'];
$db = getDB();

$doctor = $db->prepare("SELECT d.*,dept.name as dept_name FROM doctors d JOIN departments dept ON d.department_id=dept.id WHERE d.id=?");
$doctor->execute([$docId]); $doctor=$doctor->fetch();

// Build week view: current week Mon–Sun
$weekStart = date('Y-m-d', strtotime('monday this week'));
$weekDays  = [];
for($i=0;$i<7;$i++){
    $d = date('Y-m-d', strtotime($weekStart."+$i days"));
    $weekDays[] = $d;
}

// Get appointments for this week
$wQ = $db->prepare("SELECT a.*,c.full_name as child_name FROM appointments a JOIN children c ON a.child_id=c.id WHERE a.doctor_id=? AND a.appointment_date BETWEEN ? AND ? AND a.status NOT IN ('cancelled') ORDER BY a.appointment_time");
$wQ->execute([$docId,$weekDays[0],$weekDays[6]]);
$weekAppts = $wQ->fetchAll();

// Group by date
$byDate = [];
foreach($weekAppts as $wa){ $byDate[$wa['appointment_date']][] = $wa; }

// Doctor schedule
$schQ = $db->prepare("SELECT * FROM doctor_schedules WHERE doctor_id=? ORDER BY FIELD(day_of_week,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday')");
$schQ->execute([$docId]); $schedules=$schQ->fetchAll();
?>
<?php renderDashboardHeader($doctor,'doctor','schedule','My Schedule','Weekly appointment overview'); ?>

<!-- Week Navigation -->
<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:24px;flex-wrap:wrap;gap:12px;">
  <div>
    <h3 style="font-size:18px;font-weight:800;">Week of <?=date('M j',strtotime($weekStart))?> – <?=date('M j, Y',strtotime($weekDays[6]))?></h3>
    <p style="font-size:13px;color:var(--text-muted);">Your appointment calendar this week</p>
  </div>
  <div style="display:flex;gap:8px;">
    <a href="?week=<?=date('Y-m-d',strtotime($weekStart.'-7 days'))?>" class="btn btn-ghost btn-sm">← Previous</a>
    <a href="?week=" class="btn btn-ghost btn-sm">Today</a>
    <a href="?week=<?=date('Y-m-d',strtotime($weekStart.'+7 days'))?>" class="btn btn-ghost btn-sm">Next →</a>
  </div>
</div>

<!-- Weekly Grid -->
<div class="card" style="margin-bottom:24px;">
  <div class="card-body" style="padding:0;">
    <div style="display:grid;grid-template-columns:repeat(7,1fr);border-bottom:1px solid var(--border);">
      <?php foreach($weekDays as $day):
        $isToday = ($day===date('Y-m-d'));
        $dayName = date('D',$d=strtotime($day));
        $dayNum  = date('j',$d);
      ?>
      <div style="padding:12px 8px;text-align:center;border-right:1px solid var(--border-light);background:<?=$isToday?'var(--primary-light)':'var(--surface-alt)'?>;">
        <div style="font-size:11px;font-weight:700;color:var(--text-muted);text-transform:uppercase;"><?=$dayName?></div>
        <div style="font-size:20px;font-weight:900;color:<?=$isToday?'var(--primary)':'var(--text)'?>;margin-top:2px;"><?=$dayNum?></div>
      </div>
      <?php endforeach; ?>
    </div>
    <div style="display:grid;grid-template-columns:repeat(7,1fr);min-height:200px;">
      <?php foreach($weekDays as $day):
        $dayAppts = $byDate[$day] ?? [];
      ?>
      <div style="padding:8px 6px;border-right:1px solid var(--border-light);min-height:150px;">
        <?php if(empty($dayAppts)): ?>
          <p style="font-size:11px;color:var(--text-light);text-align:center;padding-top:20px;">—</p>
        <?php else: ?>
          <?php foreach($dayAppts as $da): ?>
            <div class="appt-chip <?=$da['is_urgent']?'urgent':''?>" title="<?=e($da['child_name'])?>">
              <div style="font-size:11px;"><?=formatTime($da['appointment_time'])?></div>
              <div style="font-size:12px;font-weight:700;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?=e($da['child_name'])?></div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<!-- My Schedule (working hours) -->
<div class="card">
  <div class="card-header"><h3>⏰ Working Hours</h3></div>
  <div class="card-body" style="padding:0;">
    <?php if(empty($schedules)): ?>
      <div class="empty-state" style="padding:30px;">
        <p style="color:var(--text-muted);">No schedule configured. Please contact admin.</p>
      </div>
    <?php else: ?>
      <table class="data-table">
        <thead><tr><th>Day</th><th>Start Time</th><th>End Time</th><th>Slot Duration</th><th>Max Patients</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach($schedules as $s): ?>
          <tr>
            <td style="font-weight:700;"><?=e($s['day_of_week'])?></td>
            <td><?=formatTime($s['start_time'])?></td>
            <td><?=formatTime($s['end_time'])?></td>
            <td><?=$s['slot_duration']?> min</td>
            <td><?=$s['max_appointments']?></td>
            <td><?=$s['is_active']?'<span class="tag tag-green">Active</span>':'<span class="tag">Inactive</span>'?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</div>

<?php renderDashboardFooter(); ?>
