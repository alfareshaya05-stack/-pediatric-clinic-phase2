<?php
require_once '../includes/helpers.php';
require_once '../includes/layout.php';
startSession();
requireLogin('doctor');
$docId = $_SESSION['doctor_id'];
$db = getDB();

$doctor = $db->prepare("SELECT d.*,dept.name as dept_name FROM doctors d JOIN departments dept ON d.department_id=dept.id WHERE d.id=?");
$doctor->execute([$docId]); $doctor=$doctor->fetch();

$filter = $_GET['status'] ?? 'all';
$dateFilter = $_GET['date'] ?? '';
$sql = "SELECT a.*,c.full_name as child_name,c.date_of_birth,c.gender,c.allergies,c.blood_type,p.full_name as parent_name,p.phone as parent_phone,p.email as parent_email FROM appointments a JOIN children c ON a.child_id=c.id JOIN parents p ON a.parent_id=p.id WHERE a.doctor_id=?";
$params = [$docId];
if($filter!=='all'){ $sql.=" AND a.status=?"; $params[]=$filter; }
if($dateFilter){ $sql.=" AND a.appointment_date=?"; $params[]=$dateFilter; }
$sql.=" ORDER BY a.appointment_date DESC,a.appointment_time";
$q=$db->prepare($sql); $q->execute($params); $appts=$q->fetchAll();
?>
<?php renderDashboardHeader($doctor,'doctor','appointments','All Appointments','Manage your patient schedule'); ?>

<div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:20px;align-items:center;">
  <?php foreach(['all'=>'All','pending'=>'⏳ Pending','confirmed'=>'✅ Confirmed','completed'=>'🏁 Completed'] as $k=>$l): ?>
    <a href="?status=<?=$k?><?=$dateFilter?'&date='.$dateFilter:''?>" class="btn <?=$filter===$k?'btn-primary':'btn-ghost'?> btn-sm"><?=$l?></a>
  <?php endforeach; ?>
  <input type="date" onchange="window.location='?status=<?=$filter?>&date='+this.value" value="<?=e($dateFilter)?>" class="form-control" style="width:180px;padding:8px 12px;font-size:13px;height:auto;">
  <?php if($dateFilter): ?><a href="?status=<?=$filter?>" class="btn btn-ghost btn-sm">✕ Clear Date</a><?php endif; ?>
</div>

<?php if(empty($appts)): ?>
  <div class="card"><div class="card-body">
    <div class="empty-state" style="padding:60px;"><div class="empty-icon">📋</div><h3>No appointments found</h3></div>
  </div></div>
<?php else: ?>
  <div class="card">
    <div class="card-body" style="padding:0;">
      <table class="data-table">
        <thead><tr>
          <th>Patient</th><th>Date & Time</th><th>Parent Contact</th><th>Status</th><th>Notes</th><th>Actions</th>
        </tr></thead>
        <tbody>
        <?php foreach($appts as $a): ?>
          <tr>
            <td>
              <div style="font-weight:700;"><?=e($a['child_name'])?></div>
              <div style="font-size:12px;color:var(--text-muted);"><?=calculateAge($a['date_of_birth'])?> • <?=ucfirst($a['gender'])?>
                <?php if($a['blood_type']): ?> • <?=e($a['blood_type'])?><?php endif; ?>
              </div>
              <?php if($a['allergies']): ?><span class="tag tag-red" style="font-size:11px;">⚠️ <?=e($a['allergies'])?></span><?php endif; ?>
              <?php if($a['is_urgent']): ?><span class="tag tag-red" style="font-size:11px;">🚨 Urgent</span><?php endif; ?>
            </td>
            <td>
              <div style="font-weight:700;"><?=formatDate($a['appointment_date'])?></div>
              <div style="font-size:13px;color:var(--text-muted);"><?=formatTime($a['appointment_time'])?></div>
            </td>
            <td>
              <div style="font-size:13px;"><?=e($a['parent_name'])?></div>
              <div style="font-size:12px;color:var(--text-muted);"><?=e($a['parent_phone']??'')?></div>
            </td>
            <td><?=statusBadge($a['status'])?></td>
            <td>
              <?php if($a['doctor_notes']): ?>
                <p style="font-size:12px;color:var(--text-muted);max-width:180px;"><?=e(mb_substr($a['doctor_notes'],0,60))?><?=strlen($a['doctor_notes'])>60?'...':''?></p>
              <?php else: ?><span style="font-size:12px;color:var(--text-light);">No notes</span><?php endif; ?>
            </td>
            <td>
              <div style="display:flex;gap:6px;">
                <button class="btn btn-ghost btn-sm" onclick="openNoteModal(<?=$a['id']?>,'<?=e($a['child_name'])?>','<?=addslashes($a['doctor_notes']??'')?>')">📝</button>
                <?php if(in_array($a['status'],['pending','confirmed'])): ?>
                  <form method="POST" action="save-notes.php" style="display:inline;">
                    <input type="hidden" name="appointment_id" value="<?=$a['id']?>">
                    <input type="hidden" name="mark_complete" value="1">
                    <button type="submit" class="btn btn-secondary btn-sm" onclick="return confirm('Mark as completed?')">✅</button>
                  </form>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<div class="modal-overlay" id="note-modal">
  <div class="modal">
    <div class="modal-header">
      <h3>📝 Medical Notes — <span id="note-patient-name" style="color:var(--primary);"></span></h3>
      <button class="modal-close" onclick="closeModal('note-modal')">✕</button>
    </div>
    <form method="POST" action="save-notes.php">
      <input type="hidden" name="appointment_id" id="note-appt-id">
      <div class="form-group">
        <textarea name="doctor_notes" id="note-text" class="form-control" rows="6" placeholder="Clinical notes, diagnosis, treatment plan..."></textarea>
      </div>
      <div style="display:flex;gap:10px;justify-content:flex-end;">
        <button type="button" class="btn btn-ghost" onclick="closeModal('note-modal')">Cancel</button>
        <button type="submit" class="btn btn-primary">Save Notes 💾</button>
      </div>
    </form>
  </div>
</div>

<script>
function openNoteModal(id,name,notes){
  document.getElementById('note-appt-id').value=id;
  document.getElementById('note-patient-name').textContent=name;
  document.getElementById('note-text').value=notes||'';
  openModal('note-modal');
}
</script>
<?php renderDashboardFooter(); ?>
