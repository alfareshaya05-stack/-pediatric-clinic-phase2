<?php
require_once '../includes/helpers.php';
require_once '../includes/layout.php';
startSession();
requireLogin('admin');

$adminId = $_SESSION['admin_id'];
$db = getDB();
$admin = $db->prepare("SELECT * FROM admins WHERE id=?"); $admin->execute([$adminId]); $admin=$admin->fetch();

// Handle actions
if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (isset($_POST['confirm_id'])) {
        $id = (int)$_POST['confirm_id'];
        $appt = $db->prepare("SELECT * FROM appointments WHERE id=?"); $appt->execute([$id]); $appt=$appt->fetch();
        if ($appt && $appt['status']==='pending') {
            $db->prepare("UPDATE appointments SET status='confirmed' WHERE id=?")->execute([$id]);
            createNotification($appt['parent_id'],'parent','Appointment Confirmed ✅','Your appointment on '.formatDate($appt['appointment_date']).' at '.formatTime($appt['appointment_time']).' has been confirmed!','confirmation',$id);
            createNotification($appt['doctor_id'],'doctor','Appointment Confirmed','Appointment on '.date('D M j',strtotime($appt['appointment_date'])).' has been confirmed.','confirmation',$id);
            setFlash('success','Appointment confirmed and parent notified.');
        }
    }
    if (isset($_POST['cancel_id'])) {
        $id = (int)$_POST['cancel_id'];
        $appt = $db->prepare("SELECT * FROM appointments WHERE id=?"); $appt->execute([$id]); $appt=$appt->fetch();
        if ($appt) {
            $db->prepare("UPDATE appointments SET status='cancelled' WHERE id=?")->execute([$id]);
            createNotification($appt['parent_id'],'parent','Appointment Cancelled','Your appointment on '.formatDate($appt['appointment_date']).' has been cancelled by the clinic.','cancellation',$id);
            setFlash('success','Appointment cancelled.');
        }
    }
    if (isset($_POST['complete_id'])) {
        $id = (int)$_POST['complete_id'];
        $db->prepare("UPDATE appointments SET status='completed' WHERE id=?")->execute([$id]);
        setFlash('success','Appointment marked as completed.');
    }
    header('Location: appointments.php?status='.($_GET['status']??'all')); exit;
}

$filter = $_GET['status'] ?? 'all';
$search = $_GET['search'] ?? '';
$sql = "SELECT a.*,d.full_name as doc_name,dept.name as dept_name,c.full_name as child_name,p.full_name as parent_name,p.phone as parent_phone FROM appointments a JOIN doctors d ON a.doctor_id=d.id JOIN departments dept ON a.department_id=dept.id JOIN children c ON a.child_id=c.id JOIN parents p ON a.parent_id=p.id WHERE 1=1";
$params=[];
if($filter!=='all'){ $sql.=" AND a.status=?"; $params[]=$filter; }
if($search){ $sql.=" AND (c.full_name LIKE ? OR p.full_name LIKE ? OR d.full_name LIKE ?)"; $s="%$search%"; $params=array_merge($params,[$s,$s,$s]); }
$sql.=" ORDER BY CASE a.status WHEN 'pending' THEN 0 WHEN 'confirmed' THEN 1 ELSE 2 END, a.appointment_date DESC, a.appointment_time";
$q=$db->prepare($sql); $q->execute($params); $appts=$q->fetchAll();

$counts=$db->query("SELECT status,COUNT(*) cnt FROM appointments GROUP BY status")->fetchAll();
$cts=['all'=>0,'pending'=>0,'confirmed'=>0,'completed'=>0,'cancelled'=>0];
foreach($counts as $r){ $cts['all']+=$r['cnt']; $cts[$r['status']]=($cts[$r['status']]??0)+$r['cnt']; }
?>
<?php renderDashboardHeader($admin,'admin','appointments','Appointments','Confirm, manage & track all appointments'); ?>
<?= showFlash() ?>

<!-- Filter -->
<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px;align-items:center;">
  <?php foreach(['all'=>'All','pending'=>'⏳ Pending','confirmed'=>'✅ Confirmed','completed'=>'🏁 Completed','cancelled'=>'❌ Cancelled'] as $k=>$l): ?>
    <a href="?status=<?=$k?>" class="btn <?=$filter===$k?'btn-primary':'btn-ghost'?> btn-sm">
      <?=$l?> <span style="background:rgba(255,255,255,0.25);padding:1px 7px;border-radius:10px;font-size:11px;"><?=$cts[$k]?></span>
    </a>
  <?php endforeach; ?>
  <form method="GET" style="display:flex;gap:6px;margin-left:auto;">
    <input type="hidden" name="status" value="<?=e($filter)?>">
    <input type="text" name="search" placeholder="🔍 Search..." class="form-control" style="width:200px;padding:8px 12px;font-size:13px;height:auto;" value="<?=e($search)?>">
    <button type="submit" class="btn btn-ghost btn-sm">Search</button>
  </form>
</div>

<?php if(empty($appts)): ?>
  <div class="card"><div class="card-body"><div class="empty-state" style="padding:60px;"><div class="empty-icon">📋</div><h3>No appointments found</h3></div></div></div>
<?php else: ?>
  <div class="card">
    <div class="card-body" style="padding:0;overflow-x:auto;">
      <table class="data-table" style="min-width:900px;">
        <thead><tr>
          <th>#</th><th>Patient / Child</th><th>Doctor</th><th>Department</th>
          <th>Date & Time</th><th>Status</th><th>Flags</th><th>Actions</th>
        </tr></thead>
        <tbody>
        <?php foreach($appts as $a): ?>
          <tr>
            <td style="font-size:12px;color:var(--text-muted);">#<?=$a['id']?></td>
            <td>
              <div style="font-weight:700;font-size:13px;"><?=e($a['child_name'])?></div>
              <div style="font-size:11px;color:var(--text-muted);">👪 <?=e($a['parent_name'])?></div>
              <div style="font-size:11px;color:var(--text-muted);">📞 <?=e($a['parent_phone']??'')?></div>
            </td>
            <td style="font-size:13px;font-weight:600;"><?=e($a['doc_name'])?></td>
            <td><span class="tag tag-blue" style="font-size:11px;"><?=e($a['dept_name'])?></span></td>
            <td>
              <div style="font-weight:700;font-size:13px;"><?=formatDate($a['appointment_date'])?></div>
              <div style="font-size:12px;color:var(--text-muted);"><?=formatTime($a['appointment_time'])?></div>
            </td>
            <td><?=statusBadge($a['status'])?></td>
            <td>
              <?php if($a['is_urgent']): ?><span class="tag tag-red" style="font-size:11px;">🚨 Urgent</span><?php endif; ?>
            </td>
            <td>
              <div style="display:flex;gap:4px;flex-wrap:wrap;">
                <?php if($a['status']==='pending'): ?>
                  <form method="POST" style="display:inline;">
                    <input type="hidden" name="confirm_id" value="<?=$a['id']?>">
                    <button type="submit" class="btn btn-secondary btn-sm" title="Confirm">✅</button>
                  </form>
                <?php endif; ?>
                <?php if(in_array($a['status'],['pending','confirmed'])): ?>
                  <form method="POST" style="display:inline;">
                    <input type="hidden" name="complete_id" value="<?=$a['id']?>">
                    <button type="submit" class="btn btn-primary btn-sm" onclick="return confirm('Mark as completed?')" title="Complete">🏁</button>
                  </form>
                  <form method="POST" style="display:inline;">
                    <input type="hidden" name="cancel_id" value="<?=$a['id']?>">
                    <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Cancel this appointment?')" title="Cancel">❌</button>
                  </form>
                <?php endif; ?>
                <button class="btn btn-ghost btn-sm" onclick="viewDetail(<?=htmlspecialchars(json_encode($a),ENT_QUOTES)?>)" title="View Details">👁</button>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<!-- Detail Modal -->
<div class="modal-overlay" id="detail-modal">
  <div class="modal" style="max-width:580px;">
    <div class="modal-header"><h3>📋 Appointment Details</h3><button class="modal-close" onclick="closeModal('detail-modal')">✕</button></div>
    <div id="detail-body"></div>
  </div>
</div>

<script>
function viewDetail(a){
  document.getElementById('detail-body').innerHTML=`
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:16px;">
      <div><p style="font-size:11px;color:var(--text-muted);text-transform:uppercase;font-weight:700;">Child</p><p style="font-weight:700;">${a.child_name}</p></div>
      <div><p style="font-size:11px;color:var(--text-muted);text-transform:uppercase;font-weight:700;">Parent</p><p style="font-weight:700;">${a.parent_name}</p></div>
      <div><p style="font-size:11px;color:var(--text-muted);text-transform:uppercase;font-weight:700;">Doctor</p><p style="font-weight:700;">${a.doc_name}</p></div>
      <div><p style="font-size:11px;color:var(--text-muted);text-transform:uppercase;font-weight:700;">Department</p><p style="font-weight:700;">${a.dept_name}</p></div>
      <div><p style="font-size:11px;color:var(--text-muted);text-transform:uppercase;font-weight:700;">Date</p><p style="font-weight:700;">${a.appointment_date}</p></div>
      <div><p style="font-size:11px;color:var(--text-muted);text-transform:uppercase;font-weight:700;">Time</p><p style="font-weight:700;">${a.appointment_time}</p></div>
    </div>
    ${a.reason_for_visit?`<div style="background:var(--surface-alt);border-radius:8px;padding:12px;margin-bottom:10px;"><p style="font-size:12px;font-weight:700;color:var(--text-muted);">Reason for Visit</p><p style="font-size:14px;">${a.reason_for_visit}</p></div>`:''}
    ${a.is_urgent?`<div style="background:#FEE2E2;border-radius:8px;padding:12px;margin-bottom:10px;"><p style="font-size:12px;font-weight:700;color:#C53030;">🚨 Urgent Reason</p><p style="font-size:14px;color:#9B2C2C;">${a.urgent_reason||'Not specified'}</p></div>`:''}
    ${a.doctor_notes?`<div style="background:var(--primary-light);border-radius:8px;padding:12px;"><p style="font-size:12px;font-weight:700;color:var(--primary-dark);">🩺 Doctor Notes</p><p style="font-size:14px;">${a.doctor_notes}</p></div>`:''}
  `;
  openModal('detail-modal');
}
</script>
<?php renderDashboardFooter(); ?>
