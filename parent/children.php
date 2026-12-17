<?php
require_once '../includes/helpers.php';
require_once '../includes/layout.php';
startSession();
requireLogin('parent');

$parentId = $_SESSION['parent_id'];
$db = getDB();

// Handle DELETE
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $chk = $db->prepare("SELECT id FROM children WHERE id=? AND parent_id=?");
    $chk->execute([$_GET['delete'], $parentId]);
    if ($chk->fetch()) {
        $db->prepare("DELETE FROM children WHERE id=?")->execute([$_GET['delete']]);
        setFlash('success', 'Child profile deleted successfully.');
    }
    header('Location: children.php'); exit;
}

// Handle ADD / EDIT
$editing = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $q = $db->prepare("SELECT * FROM children WHERE id=? AND parent_id=?");
    $q->execute([$_GET['edit'], $parentId]);
    $editing = $q->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $childId   = (int)($_POST['child_id'] ?? 0);
    $name      = sanitize($_POST['full_name'] ?? '');
    $dob       = $_POST['date_of_birth'] ?? '';
    $gender    = $_POST['gender'] ?? '';
    $blood     = sanitize($_POST['blood_type'] ?? '');
    $allergies = sanitize($_POST['allergies'] ?? '');
    $history   = sanitize($_POST['medical_history'] ?? '');
    $meds      = sanitize($_POST['current_medications'] ?? '');
    $imageFile = null;

    if (!$name || !$dob || !$gender) {
        setFlash('error', 'Name, date of birth and gender are required.');
    } else {
        // Handle image upload
        if (!empty($_FILES['medical_image']['name'])) {
            $upload = uploadFile($_FILES['medical_image'], 'children');
            if (isset($upload['error'])) {
                setFlash('error', $upload['error']);
                header('Location: children.php'); exit;
            }
            $imageFile = $upload['filename'];
        }

        if ($childId > 0) {
            // Edit existing
            $chk = $db->prepare("SELECT id,medical_image FROM children WHERE id=? AND parent_id=?");
            $chk->execute([$childId, $parentId]);
            $existing = $chk->fetch();
            if ($existing) {
                $img = $imageFile ?? $existing['medical_image'];
                $db->prepare("UPDATE children SET full_name=?,date_of_birth=?,gender=?,blood_type=?,allergies=?,medical_history=?,current_medications=?,medical_image=? WHERE id=?")->execute([$name,$dob,$gender,$blood,$allergies,$history,$meds,$img,$childId]);
                setFlash('success', 'Child profile updated successfully.');
            }
        } else {
            // Add new
            $db->prepare("INSERT INTO children (parent_id,full_name,date_of_birth,gender,blood_type,allergies,medical_history,current_medications,medical_image) VALUES (?,?,?,?,?,?,?,?,?)")->execute([$parentId,$name,$dob,$gender,$blood,$allergies,$history,$meds,$imageFile]);
            $newId = $db->lastInsertId();
            
            // FIX: Pass null for appointment_id because this is a general notification
            createNotification($parentId,'parent','Child Profile Added','Profile for '.$name.' has been added successfully.','general', null);
            
            setFlash('success', 'Child profile added successfully!');}
        header('Location: children.php'); exit;
    }
}

$parent   = $db->prepare("SELECT * FROM parents WHERE id=?"); $parent->execute([$parentId]); $parent=$parent->fetch();
$children = $db->prepare("SELECT * FROM children WHERE parent_id=? ORDER BY full_name"); $children->execute([$parentId]); $childList=$children->fetchAll();
?>
<?php renderDashboardHeader($parent,'parent','children','My Children','Manage child health profiles'); ?>
<?= showFlash() ?>

<div class="page-header" style="display:flex;align-items:center;justify-content:space-between;margin-bottom:24px;">
  <div><h2>👶 Child Profiles</h2><p>Add and manage your children's health information</p></div>
  <button class="btn btn-secondary" onclick="openModal('child-modal');resetForm()">+ Add Child</button>
</div>

<?php if (empty($childList)): ?>
<div class="card"><div class="card-body">
  <div class="empty-state" style="padding:60px 20px;">
    <div class="empty-icon">👶</div>
    <h3>No child profiles yet</h3>
    <p>Add your first child's profile to start booking appointments.</p>
    <button class="btn btn-secondary" style="margin-top:16px;" onclick="openModal('child-modal');resetForm()">Add First Child</button>
  </div>
</div></div>
<?php else: ?>
<div class="grid-3" style="gap:20px;">
  <?php foreach ($childList as $child):
    $apptQ = $db->prepare("SELECT COUNT(*) FROM appointments WHERE child_id=? AND status NOT IN ('cancelled')");
    $apptQ->execute([$child['id']]);
    $apptCount = $apptQ->fetchColumn();
  ?>
  <div class="child-card">
    <?php if ($child['medical_image']): ?>
      <img src="../assets/uploads/<?= e($child['medical_image']) ?>" alt="Medical" style="width:52px;height:52px;border-radius:14px;object-fit:cover;margin-bottom:14px;">
    <?php else: ?>
      <div class="child-icon"><?= $child['gender']==='male'?'👦':'👧' ?></div>
    <?php endif; ?>
    <h3><?= e($child['full_name']) ?></h3>
    <div class="child-meta">
      <?= calculateAge($child['date_of_birth']) ?> • <?= ucfirst($child['gender']) ?>
      <?php if ($child['blood_type']): ?> • <strong><?= e($child['blood_type']) ?></strong><?php endif; ?>
    </div>
    <?php if ($child['allergies']): ?>
      <div style="margin-top:8px;"><span class="tag tag-red">⚠️ <?= e($child['allergies']) ?></span></div>
    <?php endif; ?>
    <?php if ($child['medical_history']): ?>
      <p style="font-size:12px;color:var(--text-muted);margin-top:8px;line-height:1.5;"><?= e(mb_substr($child['medical_history'],0,80)) ?><?= strlen($child['medical_history'])>80?'...':'' ?></p>
    <?php endif; ?>
    <div style="margin-top:12px;padding-top:12px;border-top:1px solid var(--border-light);display:flex;align-items:center;justify-content:space-between;">
      <span style="font-size:12px;color:var(--text-muted);">📅 <?= $apptCount ?> appointment<?= $apptCount!=1?'s':'' ?></span>
    </div>
    <div class="card-actions">
      <a href="book-appointment.php?child_id=<?= $child['id'] ?>" class="btn btn-primary btn-sm" style="flex:1;justify-content:center;">📅 Book</a>
      <button class="btn btn-ghost btn-sm" onclick="editChild(<?= htmlspecialchars(json_encode($child),ENT_QUOTES) ?>)">✏️</button>
      <button class="btn btn-danger btn-sm" onclick="if(confirm('Delete <?= e($child['full_name']) ?>?'))window.location='children.php?delete=<?= $child['id'] ?>'">🗑️</button>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- Add/Edit Child Modal -->
<div class="modal-overlay" id="child-modal">
  <div class="modal" style="max-width:620px;">
    <div class="modal-header">
      <h3 id="modal-title">👶 Add Child Profile</h3>
      <button class="modal-close" onclick="closeModal('child-modal')">✕</button>
    </div>
    <form method="POST" enctype="multipart/form-data" data-validate>
      <input type="hidden" name="child_id" id="child-id" value="0">
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Full Name *</label>
          <input type="text" name="full_name" id="f-name" class="form-control" placeholder="Child's full name" required>
        </div>
        <div class="form-group">
          <label class="form-label">Date of Birth *</label>
          <input type="date" name="date_of_birth" id="f-dob" class="form-control" required max="<?= date('Y-m-d') ?>">
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Gender *</label>
          <select name="gender" id="f-gender" class="form-control" required>
            <option value="">Select gender</option>
            <option value="male">Male</option>
            <option value="female">Female</option>
            <option value="other">Other</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Blood Type</label>
          <select name="blood_type" id="f-blood" class="form-control">
            <option value="">Unknown</option>
            <?php foreach(['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $bt): ?>
              <option value="<?= $bt ?>"><?= $bt ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Known Allergies</label>
        <input type="text" name="allergies" id="f-allergies" class="form-control" placeholder="e.g. Penicillin, Peanuts, Latex">
      </div>
      <div class="form-group">
        <label class="form-label">Medical History</label>
        <textarea name="medical_history" id="f-history" class="form-control" rows="3" placeholder="Previous conditions, surgeries, vaccinations..."></textarea>
      </div>
      <div class="form-group">
        <label class="form-label">Current Medications</label>
        <input type="text" name="current_medications" id="f-meds" class="form-control" placeholder="List any current medications">
      </div>
      <div class="form-group">
        <label class="form-label">Medical Image / Report (optional)</label>
        <input type="file" name="medical_image" class="form-control" accept="image/*,.pdf" style="padding:10px;">
        <p class="form-hint">Upload a medical image or scan (JPG, PNG, max 5MB)</p>
      </div>
      <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:8px;">
        <button type="button" class="btn btn-ghost" onclick="closeModal('child-modal')">Cancel</button>
        <button type="submit" class="btn btn-secondary">Save Profile 💾</button>
      </div>
    </form>
  </div>
</div>

<script>
function resetForm(){
  document.getElementById('child-id').value='0';
  document.getElementById('modal-title').textContent='👶 Add Child Profile';
  ['f-name','f-dob','f-allergies','f-history','f-meds'].forEach(id=>document.getElementById(id).value='');
  document.getElementById('f-gender').value='';
  document.getElementById('f-blood').value='';
}
function editChild(c){
  document.getElementById('child-id').value=c.id;
  document.getElementById('modal-title').textContent='✏️ Edit Child Profile';
  document.getElementById('f-name').value=c.full_name||'';
  document.getElementById('f-dob').value=c.date_of_birth||'';
  document.getElementById('f-gender').value=c.gender||'';
  document.getElementById('f-blood').value=c.blood_type||'';
  document.getElementById('f-allergies').value=c.allergies||'';
  document.getElementById('f-history').value=c.medical_history||'';
  document.getElementById('f-meds').value=c.current_medications||'';
  openModal('child-modal');
}
// Auto-open if action=add
<?php if (isset($_GET['action']) && $_GET['action']==='add'): ?>
window.addEventListener('DOMContentLoaded',()=>{ resetForm(); openModal('child-modal'); });
<?php endif; ?>
</script>

<?php renderDashboardFooter(); ?>
