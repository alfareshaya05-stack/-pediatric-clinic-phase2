<?php
require_once '../includes/helpers.php';
require_once '../includes/layout.php';
startSession();
requireLogin('doctor');
$docId = $_SESSION['doctor_id'];
$db = getDB();

$doctor = $db->prepare("SELECT d.*,dept.name as dept_name FROM doctors d JOIN departments dept ON d.department_id=dept.id WHERE d.id=?");
$doctor->execute([$docId]); $doctor=$doctor->fetch();

$pQ = $db->prepare("SELECT c.*,p.full_name as parent_name,p.email as parent_email,p.phone as parent_phone,COUNT(a.id) as visit_count,MAX(a.appointment_date) as last_visit FROM children c JOIN parents p ON c.parent_id=p.id JOIN appointments a ON a.child_id=c.id AND a.doctor_id=? GROUP BY c.id ORDER BY c.full_name");
$pQ->execute([$docId]); $patients=$pQ->fetchAll();
?>
<?php renderDashboardHeader($doctor,'doctor','patients','My Patients','All patients you have seen or scheduled'); ?>

<div style="margin-bottom:16px;">
  <input type="text" id="search-input" class="form-control" placeholder="🔍 Search patients by name..." style="max-width:400px;" oninput="filterPatients(this.value)">
</div>

<?php if(empty($patients)): ?>
  <div class="card"><div class="card-body">
    <div class="empty-state" style="padding:60px;"><div class="empty-icon">👨‍👩‍👧</div><h3>No patients yet</h3><p>Patients will appear here once appointments are booked.</p></div>
  </div></div>
<?php else: ?>
<div class="grid-3" style="gap:16px;" id="patients-grid">
  <?php foreach($patients as $pat): ?>
  <div class="card patient-card" data-name="<?=strtolower(e($pat['full_name']))?>">
    <div class="card-body">
      <div style="display:flex;align-items:center;gap:12px;margin-bottom:14px;">
        <div style="width:48px;height:48px;border-radius:12px;background:linear-gradient(135deg,var(--secondary),#48BB78);display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0;">
          <?=$pat['gender']==='male'?'👦':'👧'?>
        </div>
        <div>
          <h3 style="font-size:15px;font-weight:800;"><?=e($pat['full_name'])?></h3>
          <p style="font-size:12px;color:var(--text-muted);"><?=calculateAge($pat['date_of_birth'])?> • <?=ucfirst($pat['gender'])?>
            <?php if($pat['blood_type']): ?> • <strong><?=e($pat['blood_type'])?></strong><?php endif; ?></p>
        </div>
      </div>
      <?php if($pat['allergies']): ?>
        <div style="margin-bottom:8px;"><span class="tag tag-red" style="font-size:11px;">⚠️ Allergy: <?=e($pat['allergies'])?></span></div>
      <?php endif; ?>
      <?php if($pat['medical_history']): ?>
        <p style="font-size:12px;color:var(--text-muted);line-height:1.5;margin-bottom:10px;"><?=e(mb_substr($pat['medical_history'],0,80))?><?=strlen($pat['medical_history'])>80?'...':''?></p>
      <?php endif; ?>
      <div style="border-top:1px solid var(--border-light);padding-top:10px;margin-top:4px;">
        <p style="font-size:12px;color:var(--text-muted);">👪 <?=e($pat['parent_name'])?></p>
        <p style="font-size:12px;color:var(--text-muted);">📞 <?=e($pat['parent_phone']??'—')?></p>
        <div style="display:flex;justify-content:space-between;margin-top:8px;align-items:center;">
          <span style="font-size:12px;font-weight:700;color:var(--primary);"><?=$pat['visit_count']?> visit<?=$pat['visit_count']!=1?'s':''?></span>
          <?php if($pat['last_visit']): ?><span style="font-size:11px;color:var(--text-muted);">Last: <?=formatDate($pat['last_visit'])?></span><?php endif; ?>
        </div>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<script>
function filterPatients(q){
  document.querySelectorAll('.patient-card').forEach(card=>{
    card.style.display = card.dataset.name.includes(q.toLowerCase()) ? '' : 'none';
  });
}
</script>
<?php endif; ?>
<?php renderDashboardFooter(); ?>
