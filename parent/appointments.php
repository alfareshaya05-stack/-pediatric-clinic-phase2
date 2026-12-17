<?php
require_once '../includes/helpers.php';
require_once '../includes/layout.php';
startSession();
requireLogin('parent');

$parentId = $_SESSION['parent_id'];
$db = getDB();

// Cancel appointment
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['cancel_id'])) {
    $id = (int)$_POST['cancel_id'];
    $chk = $db->prepare("SELECT * FROM appointments WHERE id=? AND parent_id=? AND status NOT IN ('cancelled','completed')");
    $chk->execute([$id,$parentId]);
    $appt = $chk->fetch();
    if ($appt) {
        $db->prepare("UPDATE appointments SET status='cancelled' WHERE id=?")->execute([$id]);
        createNotification($parentId,'parent','Appointment Cancelled','Your appointment on '.formatDate($appt['appointment_date']).' has been cancelled.','cancellation',$id);
        createNotification($appt['doctor_id'],'doctor','Appointment Cancelled','An appointment for '.date('D, M j',strtotime($appt['appointment_date'])).' has been cancelled.','cancellation',$id);
        setFlash('success','Appointment cancelled successfully.');
    }
    header('Location: appointments.php'); exit;
}

$parent = $db->prepare("SELECT * FROM parents WHERE id=?"); $parent->execute([$parentId]); $parent=$parent->fetch();

$filter = $_GET['status'] ?? 'all';
$sql = "SELECT a.*,d.full_name as doc_name,dept.name as dept_name,c.full_name as child_name,d.specialization FROM appointments a JOIN doctors d ON a.doctor_id=d.id JOIN departments dept ON a.department_id=dept.id JOIN children c ON a.child_id=c.id WHERE a.parent_id=?";
$params = [$parentId];
if ($filter !== 'all') { $sql .= " AND a.status=?"; $params[]=$filter; }
$sql .= " ORDER BY a.appointment_date DESC, a.appointment_time DESC";
$q = $db->prepare($sql); $q->execute($params); $appts = $q->fetchAll();

$counts = $db->prepare("SELECT status, COUNT(*) as cnt FROM appointments WHERE parent_id=? GROUP BY status");
$counts->execute([$parentId]); $cRaw=$counts->fetchAll();
$cts = ['all'=>0,'pending'=>0,'confirmed'=>0,'completed'=>0,'cancelled'=>0];
foreach($cRaw as $r){ $cts['all']+=$r['cnt']; $cts[$r['status']]=($cts[$r['status']]??0)+$r['cnt']; }
?>
<?php renderDashboardHeader($parent,'parent','appointments','My Appointments','Track and manage all appointments'); ?>
<?= showFlash() ?>

<!-- Filter Tabs -->
<div style="display:flex;gap:6px;margin-bottom:24px;flex-wrap:wrap;">
  <?php foreach(['all'=>'All','pending'=>'⏳ Pending','confirmed'=>'✅ Confirmed','completed'=>'🏁 Completed','cancelled'=>'❌ Cancelled'] as $k=>$label): ?>
    <a href="?status=<?= $k ?>" class="btn <?= $filter===$k?'btn-primary':'btn-ghost' ?> btn-sm">
      <?= $label ?> <?php if($cts[$k]>0): ?><span style="background:rgba(255,255,255,0.3);padding:1px 7px;border-radius:10px;font-size:11px;"><?= $cts[$k] ?></span><?php endif; ?>
    </a>
  <?php endforeach; ?>
  <a href="book-appointment.php" class="btn btn-secondary btn-sm" style="margin-left:auto;">+ Book New</a>
</div>

<?php if(empty($appts)): ?>
  <div class="card"><div class="card-body">
    <div class="empty-state" style="padding:60px;">
      <div class="empty-icon">📅</div>
      <h3>No appointments found</h3>
      <p><?= $filter==='all'?'You have no appointments yet.':'No '.$filter.' appointments.' ?></p>
      <a href="book-appointment.php" class="btn btn-primary" style="margin-top:16px;">Book Appointment</a>
    </div>
  </div></div>
<?php else: ?>
  <div style="display:flex;flex-direction:column;gap:14px;">
    <?php foreach($appts as $a):
      $isPast = strtotime($a['appointment_date']) < strtotime(date('Y-m-d'));
      $canCancel = in_array($a['status'],['pending','confirmed']) && !$isPast;
    ?>
    <div class="card" style="<?= $a['is_urgent']?'border-left:4px solid var(--accent);':'' ?>">
      <div class="card-body" style="display:flex;gap:18px;align-items:flex-start;padding:20px;">
        <!-- Date Box -->
        <div style="width:60px;flex-shrink:0;text-align:center;background:var(--primary-light);border-radius:12px;padding:10px 8px;">
          <div style="font-size:22px;font-weight:900;color:var(--primary);line-height:1;"><?= date('d',strtotime($a['appointment_date'])) ?></div>
          <div style="font-size:11px;font-weight:700;color:var(--primary-dark);text-transform:uppercase;"><?= date('M',strtotime($a['appointment_date'])) ?></div>
          <div style="font-size:10px;color:var(--text-muted);margin-top:2px;"><?= date('Y',strtotime($a['appointment_date'])) ?></div>
        </div>
        <!-- Info -->
        <div style="flex:1;min-width:0;">
          <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:6px;">
            <h3 style="font-size:16px;font-weight:800;"><?= e($a['child_name']) ?></h3>
            <?= statusBadge($a['status']) ?>
            <?php if($a['is_urgent']): ?><span class="tag tag-red">🚨 Urgent</span><?php endif; ?>
          </div>
          <div style="display:flex;flex-wrap:wrap;gap:12px;font-size:13px;color:var(--text-muted);">
            <span>👨‍⚕️ <?= e($a['doc_name']) ?></span>
            <span>🏥 <?= e($a['dept_name']) ?></span>
            <span>⏰ <?= formatTime($a['appointment_time']) ?></span>
          </div>
          <?php if($a['reason_for_visit']): ?>
            <p style="font-size:13px;color:var(--text-muted);margin-top:8px;">📝 <?= e($a['reason_for_visit']) ?></p>
          <?php endif; ?>
          <?php if($a['doctor_notes']): ?>
            <div style="background:var(--primary-light);border-radius:8px;padding:10px 14px;margin-top:10px;">
              <p style="font-size:12px;font-weight:700;color:var(--primary-dark);margin-bottom:4px;">🩺 Doctor Notes</p>
              <p style="font-size:13px;color:var(--text);"><?= e($a['doctor_notes']) ?></p>
            </div>
          <?php endif; ?>
        </div>
        <!-- Actions -->
        <div style="display:flex;flex-direction:column;gap:8px;flex-shrink:0;">
          <?php if($canCancel): ?>
            <form method="POST" style="display:inline;">
              <input type="hidden" name="cancel_id" value="<?= $a['id'] ?>">
              <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Cancel this appointment?')">❌ Cancel</button>
            </form>
          <?php endif; ?>
          <a href="book-appointment.php" class="btn btn-ghost btn-sm">📅 Rebook</a>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php renderDashboardFooter(); ?>
