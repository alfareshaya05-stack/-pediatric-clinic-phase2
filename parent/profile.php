<?php
require_once '../includes/helpers.php';
require_once '../includes/layout.php';
startSession();
requireLogin('parent');
$parentId = $_SESSION['parent_id'];
$db = getDB();

if ($_SERVER['REQUEST_METHOD']==='POST') {
    $name  = sanitize($_POST['full_name']??'');
    $phone = sanitize($_POST['phone']??'');
    $addr  = sanitize($_POST['address']??'');
    $db->prepare("UPDATE parents SET full_name=?,phone=?,address=? WHERE id=?")->execute([$name,$phone,$addr,$parentId]);
    if(!empty($_FILES['profile_image']['name'])){
        $up = uploadFile($_FILES['profile_image'],'profiles');
        if(isset($up['filename'])){
            $db->prepare("UPDATE parents SET profile_image=? WHERE id=?")->execute([$up['filename'],$parentId]);
        }
    }
    if(!empty($_POST['new_password'])){
        if(strlen($_POST['new_password'])<6){ setFlash('error','Password must be at least 6 characters.'); }
        else {
            $db->prepare("UPDATE parents SET password=? WHERE id=?")->execute([hashPassword($_POST['new_password']),$parentId]);
            setFlash('success','Profile and password updated!');
        }
    } else { setFlash('success','Profile updated successfully!'); }
    $_SESSION['parent_name']=$name;
    header('Location: profile.php'); exit;
}

$parent = $db->prepare("SELECT * FROM parents WHERE id=?"); $parent->execute([$parentId]); $parent=$parent->fetch();
?>
<?php renderDashboardHeader($parent,'parent','profile','My Profile','Update your account information'); ?>
<?= showFlash() ?>

<div class="grid-2" style="gap:24px;max-width:900px;">
  <div class="card">
    <div class="card-header"><h3>👤 Personal Information</h3></div>
    <div class="card-body">
      <form method="POST" enctype="multipart/form-data" data-validate>
        <div style="text-align:center;margin-bottom:24px;">
          <?php if($parent['profile_image']): ?>
            <img src="../assets/uploads/<?= e($parent['profile_image']) ?>" style="width:90px;height:90px;border-radius:50%;object-fit:cover;border:3px solid var(--primary-light);" alt="Profile">
          <?php else: ?>
            <div style="width:90px;height:90px;border-radius:50%;background:linear-gradient(135deg,var(--primary),var(--teal));display:flex;align-items:center;justify-content:center;color:white;font-size:32px;font-weight:800;margin:0 auto;border:3px solid var(--primary-light);">
              <?= strtoupper(substr($parent['full_name'],0,1)) ?>
            </div>
          <?php endif; ?>
          <div style="margin-top:10px;">
            <input type="file" name="profile_image" accept="image/*" class="form-control" style="max-width:260px;margin:0 auto;font-size:12px;">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Full Name *</label>
          <input type="text" name="full_name" class="form-control" value="<?= e($parent['full_name']) ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label">Email Address</label>
          <input type="email" class="form-control" value="<?= e($parent['email']) ?>" readonly>
          <p class="form-hint">Email cannot be changed.</p>
        </div>
        <div class="form-group">
          <label class="form-label">Phone Number</label>
          <input type="tel" name="phone" class="form-control" value="<?= e($parent['phone']??'') ?>" placeholder="+1 (555) 000-0000">
        </div>
        <div class="form-group">
          <label class="form-label">Address</label>
          <textarea name="address" class="form-control" rows="2" placeholder="Your home address"><?= e($parent['address']??'') ?></textarea>
        </div>
        <button type="submit" class="btn btn-primary btn-full">Save Changes 💾</button>
      </form>
    </div>
  </div>

  <div>
    <div class="card" style="margin-bottom:20px;">
      <div class="card-header"><h3>🔒 Change Password</h3></div>
      <div class="card-body">
        <form method="POST">
          <div class="form-group">
            <label class="form-label">New Password</label>
            <div class="input-icon-wrap" style="position:relative;">
              <input type="password" name="new_password" class="form-control" placeholder="Min. 6 characters" style="padding-left:16px;">
              <span class="password-toggle" style="right:14px;top:50%;transform:translateY(-50%);position:absolute;cursor:pointer;color:var(--text-light);">👁</span>
            </div>
          </div>
          <button type="submit" class="btn btn-outline btn-full">Update Password</button>
        </form>
      </div>
    </div>

    <div class="card">
      <div class="card-header"><h3>📊 Account Stats</h3></div>
      <div class="card-body">
        <?php
        $stats = [
          ['Children Profiles', $db->prepare("SELECT COUNT(*) FROM children WHERE parent_id=?")],
          ['Total Appointments', $db->prepare("SELECT COUNT(*) FROM appointments WHERE parent_id=?")],
          ['Completed Visits', $db->prepare("SELECT COUNT(*) FROM appointments WHERE parent_id=? AND status='completed'")],
        ];
        foreach($stats as [$label,$stmt]):
          $stmt->execute([$parentId]); $val=$stmt->fetchColumn();
        ?>
        <div style="display:flex;justify-content:space-between;padding:10px 0;border-bottom:1px solid var(--border-light);">
          <span style="font-size:14px;color:var(--text-muted);"><?= $label ?></span>
          <span style="font-size:14px;font-weight:800;color:var(--primary);"><?= $val ?></span>
        </div>
        <?php endforeach; ?>
        <p style="font-size:12px;color:var(--text-muted);margin-top:10px;">Member since <?= formatDate($parent['created_at']) ?></p>
      </div>
    </div>
  </div>
</div>

<?php renderDashboardFooter(); ?>
