<?php
require_once '../includes/helpers.php';
require_once '../includes/layout.php';
startSession();
requireLogin('doctor');
$docId = $_SESSION['doctor_id'];
$db = getDB();

if($_SERVER['REQUEST_METHOD']==='POST'){
    $name = sanitize($_POST['full_name']??'');
    $phone= sanitize($_POST['phone']??'');
    $bio  = sanitize($_POST['bio']??'');
    $spec = sanitize($_POST['specialization']??'');
    $db->prepare("UPDATE doctors SET full_name=?,phone=?,bio=?,specialization=? WHERE id=?")->execute([$name,$phone,$bio,$spec,$docId]);
    if(!empty($_FILES['profile_image']['name'])){
        $up=uploadFile($_FILES['profile_image'],'profiles');
        if(isset($up['filename'])) $db->prepare("UPDATE doctors SET profile_image=? WHERE id=?")->execute([$up['filename'],$docId]);
    }
    if(!empty($_POST['new_password'])){
        $db->prepare("UPDATE doctors SET password=? WHERE id=?")->execute([hashPassword($_POST['new_password']),$docId]);
    }
    setFlash('success','Profile updated successfully.');
    header('Location: profile.php'); exit;
}
$doctor = $db->prepare("SELECT d.*,dept.name as dept_name FROM doctors d JOIN departments dept ON d.department_id=dept.id WHERE d.id=?");
$doctor->execute([$docId]); $doctor=$doctor->fetch();
?>
<?php renderDashboardHeader($doctor,'doctor','profile','My Profile','Update your doctor information'); ?>
<?= showFlash() ?>
<div class="grid-2" style="gap:24px;max-width:900px;">
  <div class="card">
    <div class="card-header"><h3>👨‍⚕️ Professional Information</h3></div>
    <div class="card-body">
      <form method="POST" enctype="multipart/form-data" data-validate>
        <div style="text-align:center;margin-bottom:20px;">
          <div style="width:80px;height:80px;border-radius:50%;background:linear-gradient(135deg,var(--primary),var(--teal));display:flex;align-items:center;justify-content:center;color:white;font-size:28px;font-weight:800;margin:0 auto 10px;">
            <?=strtoupper(implode('',array_map(fn($w)=>$w[0],explode(' ',$doctor['full_name']))))?>
          </div>
          <input type="file" name="profile_image" accept="image/*" class="form-control" style="max-width:260px;margin:0 auto;font-size:12px;">
        </div>
        <div class="form-group"><label class="form-label">Full Name *</label><input type="text" name="full_name" class="form-control" value="<?=e($doctor['full_name'])?>" required></div>
        <div class="form-group"><label class="form-label">Email</label><input type="email" class="form-control" value="<?=e($doctor['email'])?>" readonly></div>
        <div class="form-group"><label class="form-label">Phone</label><input type="tel" name="phone" class="form-control" value="<?=e($doctor['phone']??'')?>"></div>
        <div class="form-group"><label class="form-label">Specialization</label><input type="text" name="specialization" class="form-control" value="<?=e($doctor['specialization']??'')?>"></div>
        <div class="form-group"><label class="form-label">Bio</label><textarea name="bio" class="form-control" rows="3"><?=e($doctor['bio']??'')?></textarea></div>
        <button type="submit" class="btn btn-primary btn-full">Save Changes 💾</button>
      </form>
    </div>
  </div>
  <div>
    <div class="card" style="margin-bottom:20px;">
      <div class="card-header"><h3>🔒 Change Password</h3></div>
      <div class="card-body">
        <form method="POST">
          <div class="form-group"><label class="form-label">New Password</label>
            <div style="position:relative;"><input type="password" name="new_password" class="form-control" placeholder="Min. 6 characters"><span class="password-toggle" style="position:absolute;right:14px;top:50%;transform:translateY(-50%);cursor:pointer;color:var(--text-light);">👁</span></div>
          </div>
          <button type="submit" class="btn btn-outline btn-full">Update Password</button>
        </form>
      </div>
    </div>
    <div class="card">
      <div class="card-header"><h3>📊 Stats</h3></div>
      <div class="card-body">
        <?php
        foreach([
          ['Total Appointments',$db->prepare("SELECT COUNT(*) FROM appointments WHERE doctor_id=?")],
          ['Completed',$db->prepare("SELECT COUNT(*) FROM appointments WHERE doctor_id=? AND status='completed'")],
          ['Unique Patients',$db->prepare("SELECT COUNT(DISTINCT child_id) FROM appointments WHERE doctor_id=?")],
        ] as [$l,$s]): $s->execute([$docId]); $v=$s->fetchColumn(); ?>
        <div style="display:flex;justify-content:space-between;padding:10px 0;border-bottom:1px solid var(--border-light);">
          <span style="font-size:14px;color:var(--text-muted);"><?=$l?></span>
          <span style="font-size:14px;font-weight:800;color:var(--primary);"><?=$v?></span>
        </div>
        <?php endforeach; ?>
        <p style="font-size:12px;color:var(--text-muted);margin-top:10px;">Department: <?=e($doctor['dept_name'])?></p>
      </div>
    </div>
  </div>
</div>
<?php renderDashboardFooter(); ?>
