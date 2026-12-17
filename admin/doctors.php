<?php
require_once '../includes/helpers.php';
require_once '../includes/layout.php';
startSession();
requireLogin('admin');

$adminId = $_SESSION['admin_id'];
$db = getDB();
$admin = $db->prepare("SELECT * FROM admins WHERE id=?"); $admin->execute([$adminId]); $admin=$admin->fetch();

// DELETE doctor
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $db->prepare("UPDATE doctors SET is_active=0 WHERE id=?")->execute([$_GET['delete']]);
    setFlash('success','Doctor deactivated successfully.');
    header('Location: doctors.php'); exit;
}

// ADD / EDIT doctor
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $docId    = (int)($_POST['doctor_id']??0);
    $name     = sanitize($_POST['full_name']??'');
    $email    = sanitize($_POST['email']??'');
    $phone    = sanitize($_POST['phone']??'');
    $deptId   = (int)($_POST['department_id']??0);
    $spec     = sanitize($_POST['specialization']??'');
    $quals    = sanitize($_POST['qualifications']??'');
    $exp      = (int)($_POST['experience_years']??0);
    $bio      = sanitize($_POST['bio']??'');
    $fee      = (float)($_POST['consultation_fee']??50);
    $pass     = $_POST['password']??'';

    if (!$name||!$email||!$deptId) { setFlash('error','Name, email and department are required.'); header('Location: doctors.php'); exit; }

    if ($docId>0) {
        $update = "UPDATE doctors SET full_name=?,email=?,phone=?,department_id=?,specialization=?,qualifications=?,experience_years=?,bio=?,consultation_fee=?";
        $params = [$name,$email,$phone,$deptId,$spec,$quals,$exp,$bio,$fee];
        if ($pass) { $update.=",password=?"; $params[]=hashPassword($pass); }
        $update.=" WHERE id=?"; $params[]=$docId;
        $db->prepare($update)->execute($params);
        setFlash('success','Doctor updated successfully.');
    } else {
        if (!$pass) { setFlash('error','Password required for new doctor.'); header('Location: doctors.php'); exit; }
        $chk=$db->prepare("SELECT id FROM doctors WHERE email=?"); $chk->execute([$email]);
        if($chk->fetch()){ setFlash('error','Email already in use.'); header('Location: doctors.php'); exit; }
        $db->prepare("INSERT INTO doctors (full_name,email,password,phone,department_id,specialization,qualifications,experience_years,bio,consultation_fee) VALUES (?,?,?,?,?,?,?,?,?,?)")->execute([$name,$email,hashPassword($pass),$phone,$deptId,$spec,$quals,$exp,$bio,$fee]);
        setFlash('success','Doctor added successfully!');
    }
    header('Location: doctors.php'); exit;
}

$doctors = $db->query("SELECT d.*,dept.name as dept_name,COUNT(a.id) as appt_count FROM doctors d JOIN departments dept ON d.department_id=dept.id LEFT JOIN appointments a ON a.doctor_id=d.id GROUP BY d.id ORDER BY d.full_name")->fetchAll();
$depts   = $db->query("SELECT * FROM departments ORDER BY name")->fetchAll();
?>
<?php renderDashboardHeader($admin,'admin','doctors','Manage Doctors','Add, edit and manage clinic doctors'); ?>
<?= showFlash() ?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;flex-wrap:wrap;gap:12px;">
  <p style="color:var(--text-muted);font-size:14px;"><?=count($doctors)?> doctor<?=count($doctors)!=1?'s':''?> registered</p>
  <button class="btn btn-primary" onclick="openModal('doctor-modal');resetDocForm()">+ Add Doctor</button>
</div>

<div class="grid-3" style="gap:20px;">
  <?php foreach($doctors as $doc): ?>
  <div class="doctor-card">
    <div class="doc-avatar"><?=strtoupper(implode('',array_map(fn($w)=>$w[0],explode(' ',$doc['full_name']))))?></div>
    <h3><?=e($doc['full_name'])?></h3>
    <div class="dept-tag"><?=e($doc['dept_name'])?></div>
    <p style="font-size:13px;color:var(--text-muted);"><?=e($doc['specialization'])?></p>
    <p style="font-size:12px;color:var(--text-muted);">⭐ <?=$doc['experience_years']?> years exp. • 📅 <?=$doc['appt_count']?> appts</p>
    <?php if($doc['phone']): ?><p style="font-size:12px;color:var(--text-muted);">📞 <?=e($doc['phone'])?></p><?php endif; ?>
    <div style="margin-top:14px;display:flex;align-items:center;justify-content:space-between;">
      <span class="tag <?=$doc['is_active']?'tag-green':'tag-red'?>"><?=$doc['is_active']?'Active':'Inactive'?></span>
      <span style="font-size:13px;font-weight:700;color:var(--primary);">$<?=number_format($doc['consultation_fee'],0)?></span>
    </div>
    <div style="display:flex;gap:8px;margin-top:12px;">
      <button class="btn btn-ghost btn-sm" style="flex:1;" onclick="editDoc(<?=htmlspecialchars(json_encode($doc),ENT_QUOTES)?>)">✏️ Edit</button>
      <button class="btn btn-danger btn-sm" onclick="if(confirm('Deactivate this doctor?'))window.location='doctors.php?delete=<?=$doc['id']?>'">🚫</button>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<!-- Add/Edit Doctor Modal -->
<div class="modal-overlay" id="doctor-modal">
  <div class="modal" style="max-width:640px;">
    <div class="modal-header">
      <h3 id="doc-modal-title">👨‍⚕️ Add New Doctor</h3>
      <button class="modal-close" onclick="closeModal('doctor-modal')">✕</button>
    </div>
    <form method="POST" data-validate>
      <input type="hidden" name="doctor_id" id="doc-id" value="0">
      <div class="form-row">
        <div class="form-group"><label class="form-label">Full Name *</label><input type="text" name="full_name" id="df-name" class="form-control" required placeholder="Dr. First Last"></div>
        <div class="form-group"><label class="form-label">Email *</label><input type="email" name="email" id="df-email" class="form-control" required></div>
      </div>
      <div class="form-row">
        <div class="form-group"><label class="form-label">Department *</label>
          <select name="department_id" id="df-dept" class="form-control" required>
            <option value="">Select dept</option>
            <?php foreach($depts as $d): ?><option value="<?=$d['id']?>"><?=e($d['name'])?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="form-group"><label class="form-label">Specialization</label><input type="text" name="specialization" id="df-spec" class="form-control"></div>
      </div>
      <div class="form-row">
        <div class="form-group"><label class="form-label">Phone</label><input type="tel" name="phone" id="df-phone" class="form-control"></div>
        <div class="form-group"><label class="form-label">Experience (years)</label><input type="number" name="experience_years" id="df-exp" class="form-control" min="0" value="0"></div>
      </div>
      <div class="form-row">
        <div class="form-group"><label class="form-label">Qualifications</label><input type="text" name="qualifications" id="df-quals" class="form-control" placeholder="MD, FAAP..."></div>
        <div class="form-group"><label class="form-label">Consultation Fee ($)</label><input type="number" name="consultation_fee" id="df-fee" class="form-control" step="0.01" value="50"></div>
      </div>
      <div class="form-group"><label class="form-label">Bio</label><textarea name="bio" id="df-bio" class="form-control" rows="2"></textarea></div>
      <div class="form-group"><label class="form-label" id="pass-label">Password *</label>
        <div style="position:relative;"><input type="password" name="password" id="df-pass" class="form-control" placeholder="Leave blank to keep existing"><span class="password-toggle" style="position:absolute;right:14px;top:50%;transform:translateY(-50%);cursor:pointer;color:var(--text-light);">👁</span></div>
      </div>
      <div style="display:flex;gap:10px;justify-content:flex-end;">
        <button type="button" class="btn btn-ghost" onclick="closeModal('doctor-modal')">Cancel</button>
        <button type="submit" class="btn btn-primary">Save Doctor 💾</button>
      </div>
    </form>
  </div>
</div>

<script>
function resetDocForm(){
  document.getElementById('doc-id').value='0';
  document.getElementById('doc-modal-title').textContent='👨‍⚕️ Add New Doctor';
  ['df-name','df-email','df-phone','df-spec','df-quals','df-bio','df-pass'].forEach(id=>document.getElementById(id).value='');
  document.getElementById('df-dept').value='';
  document.getElementById('df-exp').value='0';
  document.getElementById('df-fee').value='50';
  document.getElementById('pass-label').textContent='Password *';
}
function editDoc(d){
  document.getElementById('doc-id').value=d.id;
  document.getElementById('doc-modal-title').textContent='✏️ Edit Doctor';
  document.getElementById('df-name').value=d.full_name||'';
  document.getElementById('df-email').value=d.email||'';
  document.getElementById('df-phone').value=d.phone||'';
  document.getElementById('df-dept').value=d.department_id||'';
  document.getElementById('df-spec').value=d.specialization||'';
  document.getElementById('df-quals').value=d.qualifications||'';
  document.getElementById('df-exp').value=d.experience_years||0;
  document.getElementById('df-fee').value=d.consultation_fee||50;
  document.getElementById('df-bio').value=d.bio||'';
  document.getElementById('df-pass').value='';
  document.getElementById('pass-label').textContent='Password (leave blank to keep)';
  openModal('doctor-modal');
}
</script>
<?php renderDashboardFooter(); ?>
