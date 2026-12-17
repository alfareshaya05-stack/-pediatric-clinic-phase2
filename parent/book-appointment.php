<?php
require_once '../includes/helpers.php';
require_once '../includes/layout.php';
startSession();
requireLogin('parent');

$parentId = $_SESSION['parent_id'];
$db = getDB();

$parent   = $db->prepare("SELECT * FROM parents WHERE id=?"); $parent->execute([$parentId]); $parent=$parent->fetch();
$children = $db->prepare("SELECT * FROM children WHERE parent_id=? ORDER BY full_name"); $children->execute([$parentId]); $childList=$children->fetchAll();
$depts    = $db->query("SELECT * FROM departments ORDER BY name")->fetchAll();

// Handle booking submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $childId    = (int)($_POST['child_id'] ?? 0);
    $deptId     = (int)($_POST['dept_id'] ?? 0);
    $doctorId   = (int)($_POST['doctor_id'] ?? 0);
    $apptDate   = $_POST['appointment_date'] ?? '';
    $apptTime   = $_POST['appointment_time'] ?? '';
    $reason     = sanitize($_POST['reason_for_visit'] ?? '');
    $isUrgent   = isset($_POST['is_urgent']) ? 1 : 0;
    $urgReason  = sanitize($_POST['urgent_reason'] ?? '');

    $errors = [];
    if (!$childId)    $errors[] = 'Please select a child.';
    if (!$deptId)     $errors[] = 'Please select a department.';
    if (!$doctorId)   $errors[] = 'Please select a doctor.';
    if (!$apptDate)   $errors[] = 'Please select an appointment date.';
    if (!$apptTime)   $errors[] = 'Please select an appointment time slot.';
    if ($isUrgent && !$urgReason) $errors[] = 'Provide a reason for the urgent appointment.';

    // Verify child belongs to parent
    if ($childId) {
        $chkC = $db->prepare("SELECT id,full_name FROM children WHERE id=? AND parent_id=?");
        $chkC->execute([$childId, $parentId]);
        $childRow = $chkC->fetch();
        if (!$childRow) $errors[] = 'Invalid child selected.';
    }

    // Double-booking check
    if (!$errors && $doctorId && $apptDate && $apptTime) {
        $chkD = $db->prepare("SELECT id FROM appointments WHERE doctor_id=? AND appointment_date=? AND appointment_time=? AND status NOT IN ('cancelled')");
        $chkD->execute([$doctorId, $apptDate, $apptTime]);
        if ($chkD->fetch()) $errors[] = 'This time slot has just been taken. Please choose another.';

        // Check same child same day same doctor
        $chkSame = $db->prepare("SELECT id FROM appointments WHERE parent_id=? AND child_id=? AND doctor_id=? AND appointment_date=? AND status NOT IN ('cancelled')");
        $chkSame->execute([$parentId, $childId, $doctorId, $apptDate]);
        if ($chkSame->fetch()) $errors[] = 'This child already has an appointment with this doctor on that day.';
    }

    if (!empty($errors)) {
        setFlash('error', implode(' ', $errors));
    } else {
        $ins = $db->prepare("INSERT INTO appointments (parent_id,child_id,doctor_id,department_id,appointment_date,appointment_time,reason_for_visit,is_urgent,urgent_reason,status) VALUES (?,?,?,?,?,?,?,?,?,'pending')");
        $ins->execute([$parentId,$childId,$doctorId,$deptId,$apptDate,$apptTime,$reason,$isUrgent,$urgReason]);
        $apptId = $db->lastInsertId();

        // Notifications
        $docRow = $db->prepare("SELECT full_name FROM doctors WHERE id=?"); $docRow->execute([$doctorId]); $docRow=$docRow->fetch();
        createNotification($parentId,'parent','Appointment Booked ✅',"Your appointment with {$docRow['full_name']} on ".formatDate($apptDate)." at ".formatTime($apptTime)." is pending confirmation.",'confirmation',$apptId);
        createNotification($doctorId,'doctor','New Appointment 📅',"New appointment booked for ".date('D, M j',strtotime($apptDate))." at ".formatTime($apptTime).($isUrgent?' [URGENT]':'').'.'  ,'confirmation',$apptId);

        setFlash('success', 'Appointment booked successfully! You will be notified once confirmed.');
        header('Location: appointments.php'); exit;
    }
}

$preChildId = (int)($_GET['child_id'] ?? 0);
?>
<?php renderDashboardHeader($parent,'parent','book','Book Appointment','Choose a department, doctor & time slot'); ?>
<?= showFlash() ?>

<div class="step-indicator" style="max-width:600px;margin:0 auto 32px;">
  <div class="step active" id="step-ind-1"><div class="step-num">1</div><label>Child & Dept</label></div>
  <div class="step" id="step-ind-2"><div class="step-num">2</div><label>Doctor</label></div>
  <div class="step" id="step-ind-3"><div class="step-num">3</div><label>Date & Time</label></div>
  <div class="step" id="step-ind-4"><div class="step-num">4</div><label>Confirm</label></div>
</div>

<form method="POST" id="booking-form" action="book-appointment.php">
<input type="hidden" name="dept_id" id="dept-id" value="">
<input type="hidden" name="appointment_time" id="appt-time" value="">

<div class="card" id="step-1" style="margin-bottom:20px;">
  <div class="card-header"><h3>👶 Step 1 — Select Child & Department</h3></div>
  <div class="card-body">
    <?php if (empty($childList)): ?>
      <div class="urgent-banner">
        <div class="urgent-icon">⚠️</div>
        <div><h4>No child profiles found</h4><p>You need to add a child profile before booking an appointment.</p></div>
      </div>
      <a href="children.php?action=add" class="btn btn-secondary">+ Add Child Profile</a>
    <?php else: ?>
      <div class="form-group">
        <label class="form-label">Select Child *</label>
        <select name="child_id" id="child-select" class="form-control" required>
          <option value="">— Choose a child —</option>
          <?php foreach($childList as $c): ?>
            <option value="<?= $c['id'] ?>" <?= $preChildId==$c['id']?'selected':'' ?>>
              <?= e($c['full_name']) ?> (<?= calculateAge($c['date_of_birth']) ?>, <?= ucfirst($c['gender']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Select Department *</label>
        <div class="dept-grid">
          <?php $deptIcons=['Pediatrics'=>'🍼','ENT'=>'👂','Dental'=>'🦷','Orthopedic'=>'🦴','Dermatology'=>'🌸']; ?>
          <?php foreach($depts as $d): ?>
            <div class="dept-card" id="dept-card-<?= $d['id'] ?>" data-dept-id="<?= $d['id'] ?>" onclick="selectDept(this,<?= $d['id'] ?>)">
              <div class="d-icon"><?= $deptIcons[$d['name']] ?? '🏥' ?></div>
              <h4><?= e($d['name']) ?></h4>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
      <div style="display:flex;justify-content:flex-end;">
        <button type="button" class="btn btn-primary" onclick="goStep(2)" id="next-1">Next Step →</button>
      </div>
    <?php endif; ?>
  </div>
</div>

<div class="card" id="step-2" style="display:none;margin-bottom:20px;">
  <div class="card-header"><h3>👨‍⚕️ Step 2 — Select Doctor</h3></div>
  <div class="card-body">
    <div class="form-group">
      <label class="form-label">Available Doctors *</label>
      <select name="doctor_id" id="doctor-select" class="form-control" required>
        <option value="">— Select department first —</option>
      </select>
    </div>
    <div id="doctor-info-card" style="display:none; background:var(--surface-alt);" class="card">
      <div class="card-body" style="display:flex;gap:16px;align-items:center;">
        <div style="width:56px;height:56px;border-radius:50%;background:linear-gradient(135deg,var(--primary),var(--teal));display:flex;align-items:center;justify-content:center;color:white;font-size:22px;font-weight:800;flex-shrink:0;" id="doc-initial">D</div>
        <div>
          <h4 id="doc-name" style="font-size:16px;font-weight:800;"></h4>
          <p id="doc-spec" style="font-size:13px;color:var(--text-muted);"></p>
          <p id="doc-exp" style="font-size:12px;color:var(--text-muted);"></p>
        </div>
      </div>
    </div>
    <div style="display:flex;gap:10px;justify-content:space-between;margin-top:16px;">
      <button type="button" class="btn btn-ghost" onclick="goStep(1)">← Back</button>
      <button type="button" class="btn btn-primary" onclick="goStep(3)">Next Step →</button>
    </div>
  </div>
</div>

<div class="card" id="step-3" style="display:none;margin-bottom:20px;">
  <div class="card-header"><h3>📅 Step 3 — Choose Date & Time</h3></div>
  <div class="card-body">
    <div class="form-row">
      <div class="form-group">
        <label class="form-label">Appointment Date *</label>
        <input type="date" name="appointment_date" id="appt-date" class="form-control" required>
      </div>
      <div class="form-group">
        <label class="form-label">Selected Time</label>
        <input type="text" id="appt-time-display" class="form-control" readonly placeholder="Click a slot below">
      </div>
    </div>
    <div class="form-group">
      <label class="form-label">Available Time Slots</label>
      <div id="slots-grid" class="slots-grid">
        <p style="color:var(--text-muted);font-size:14px;grid-column:1/-1;">Select a doctor and date to see available slots.</p>
      </div>
    </div>
    <div style="display:flex;gap:10px;justify-content:space-between;margin-top:16px;">
      <button type="button" class="btn btn-ghost" onclick="goStep(2)">← Back</button>
      <button type="button" class="btn btn-primary" onclick="goStep(4)">Next Step →</button>
    </div>
  </div>
</div>

<div class="card" id="step-4" style="display:none;">
  <div class="card-header"><h3>✅ Step 4 — Confirm Appointment</h3></div>
  <div class="card-body">
    <div style="background:var(--surface-alt);border-radius:var(--radius-sm);padding:20px;margin-bottom:20px;border:1px solid var(--border);">
      <h4 style="font-size:14px;font-weight:800;color:var(--text-muted);text-transform:uppercase;letter-spacing:0.5px;margin-bottom:12px;">Appointment Summary</h4>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;" id="summary">
        <div><p style="font-size:12px;color:var(--text-muted);">Child</p><p id="sum-child" style="font-weight:700;"></p></div>
        <div><p style="font-size:12px;color:var(--text-muted);">Department</p><p id="sum-dept" style="font-weight:700;"></p></div>
        <div><p style="font-size:12px;color:var(--text-muted);">Doctor</p><p id="sum-doc" style="font-weight:700;"></p></div>
        <div><p style="font-size:12px;color:var(--text-muted);">Date & Time</p><p id="sum-datetime" style="font-weight:700;"></p></div>
      </div>
    </div>

    <div class="form-group">
      <label class="form-label">Reason for Visit</label>
      <textarea name="reason_for_visit" class="form-control" rows="3" placeholder="Describe the reason for this appointment..."></textarea>
    </div>

    <div style="background:#FFF5F5;border:2px solid #FEB2B2;border-radius:var(--radius-sm);padding:16px;margin-bottom:16px;">
      <label style="display:flex;align-items:center;gap:10px;cursor:pointer;">
        <input type="checkbox" name="is_urgent" id="is-urgent" style="width:18px;height:18px;accent-color:var(--accent);">
        <div>
          <span style="font-weight:800;color:#C53030;font-size:14px;">🚨 Mark as Urgent Appointment</span>
          <p style="font-size:12px;color:#9B2C2C;margin-top:2px;">Check this if your child needs to be seen as soon as possible.</p>
        </div>
      </label>
      <div id="urgent-reason-wrap" class="hidden" style="margin-top:12px; display:none;">
        <label class="form-label">Reason for Urgency *</label>
        <textarea name="urgent_reason" class="form-control" rows="2" placeholder="Explain why this appointment is urgent..."></textarea>
      </div>
    </div>

    <div style="display:flex;gap:10px;justify-content:space-between;">
      <button type="button" class="btn btn-ghost" onclick="goStep(3)">← Back</button>
      <button type="submit" class="btn btn-secondary btn-lg" id="submit-btn">Confirm Booking 🎉</button>
    </div>
  </div>
</div>
</form>

<script>
let currentStep = 1;
const totalSteps = 4;
let selectedDeptName = '';
let selectedDocName = '';

function goStep(step){
  // Validate before advancing
  if(step > currentStep){
    if(currentStep===1){
      if(!document.getElementById('child-select').value){ alert('Please select a child.'); return; }
      if(!document.getElementById('dept-id').value){ alert('Please select a department.'); return; }
    }
    if(currentStep===2){
      if(!document.getElementById('doctor-select').value){ alert('Please select a doctor.'); return; }
    }
    if(currentStep===3){
      if(!document.getElementById('appt-date').value){ alert('Please select a date.'); return; }
      if(!document.getElementById('appt-time').value){ alert('Please select a time slot.'); return; }
    }
  }
  document.getElementById('step-'+currentStep).style.display='none';
  document.getElementById('step-'+step).style.display='block';
  
  // Update indicators
  for(let i=1;i<=totalSteps;i++){
    const ind = document.getElementById('step-ind-'+i);
    if(ind) {
      ind.classList.remove('active','done');
      if(i<step) ind.classList.add('done');
      else if(i===step) ind.classList.add('active');
    }
  }
  currentStep=step;
  if(step===4) updateSummary();
  window.scrollTo({top:0,behavior:'smooth'});
}

function selectDept(el, deptId){
  document.querySelectorAll('.dept-card').forEach(c=>c.classList.remove('selected'));
  el.classList.add('selected');
  document.getElementById('dept-id').value=deptId;
  selectedDeptName = el.querySelector('h4').textContent;
  loadDoctors(deptId);
}

function loadDoctors(deptId){
  const sel = document.getElementById('doctor-select');
  sel.innerHTML='<option value="">Loading...</option>';
  fetch('../api/get-doctors.php?dept_id='+deptId)
    .then(r=>r.json()).then(data=>{
      sel.innerHTML='<option value="">— Choose doctor —</option>';
      if(data.doctors && data.doctors.length){
        data.doctors.forEach(d=>{
          sel.innerHTML+=`<option value="${d.id}" data-name="${d.full_name}" data-spec="${d.specialization}" data-exp="${d.experience_years}">${d.full_name} — ${d.specialization}</option>`;
        });
      } else { sel.innerHTML='<option value="">No doctors available</option>'; }
    });
}

document.getElementById('doctor-select').addEventListener('change', function(){
  const opt = this.options[this.selectedIndex];
  const card = document.getElementById('doctor-info-card');
  if(this.value){
    document.getElementById('doc-name').textContent = opt.dataset.name;
    document.getElementById('doc-spec').textContent = opt.dataset.spec;
    document.getElementById('doc-exp').textContent = opt.dataset.exp+' years experience';
    document.getElementById('doc-initial').textContent = opt.dataset.name.split(' ').map(w=>w[0]).join('').substr(0,2);
    selectedDocName = opt.dataset.name;
    card.style.display='block';
  } else { card.style.display='none'; }
});

// Date/Time slots setup
const dateInput = document.getElementById('appt-date');
if(dateInput) {
    const today = new Date();
    dateInput.min = today.toISOString().split('T')[0]; // السماح بالحجز من اليوم الحالي أيضاً لسهولة الفحص
    const maxD = new Date(); maxD.setDate(maxD.getDate()+60);
    dateInput.max = maxD.toISOString().split('T')[0];
    dateInput.addEventListener('change', loadSlotsFromPage);
}

function loadSlotsFromPage(){
  const docId = document.getElementById('doctor-select').value;
  const date  = document.getElementById('appt-date').value;
  const grid  = document.getElementById('slots-grid');
  if(!docId || !date){ grid.innerHTML='<p style="color:var(--text-muted);font-size:14px;grid-column:1/-1;">Select a doctor and date first.</p>'; return; }
  grid.innerHTML='<p style="color:var(--text-muted);font-size:14px;grid-column:1/-1;">⏳ Loading slots...</p>';
  fetch('../api/get-slots.php?doctor_id='+docId+'&date='+date)
    .then(r=>r.json()).then(data=>{
      grid.innerHTML='';
      if(!data.slots||!data.slots.length){
        grid.innerHTML='<p style="color:var(--text-muted);font-size:14px;grid-column:1/-1;">No schedule on this day. Try another date.</p>'; return;
      }
      data.slots.forEach(slot=>{
        const btn=document.createElement('div');
        btn.className='slot-btn'+(slot.available?'':' unavailable');
        btn.textContent=formatT(slot.time);
        btn.style.padding = "8px";
        btn.style.border = "1px solid var(--border)";
        btn.style.borderRadius = "4px";
        btn.style.cursor = "pointer";
        btn.style.display = "inline-block";
        btn.style.margin = "4px";
        btn.dataset.time=slot.time;
        if(slot.available) btn.addEventListener('click',()=>{
          document.querySelectorAll('.slots-grid .slot-btn').forEach(b=>b.style.background='');
          btn.style.background='var(--primary-light)';
          document.getElementById('appt-time').value=slot.time;
          document.getElementById('appt-time-display').value=formatT(slot.time);
        });
        grid.appendChild(btn);
      });
    }).catch(()=>{ grid.innerHTML='<p style="color:var(--accent);font-size:14px;grid-column:1/-1;">Error loading slots.</p>'; });
}

function formatT(t){ const[h,m]=t.split(':'); const hr=parseInt(h); return `${hr>12?hr-12:(hr===0?12:hr)}:${m} ${hr>=12?'PM':'AM'}`; }

function updateSummary(){
  const childSel = document.getElementById('child-select');
  const childOpt = childSel.options[childSel.selectedIndex];
  document.getElementById('sum-child').textContent = childOpt.text.split('(')[0].trim();
  document.getElementById('sum-dept').textContent  = selectedDeptName;
  document.getElementById('sum-doc').textContent   = selectedDocName;
  const date = document.getElementById('appt-date').value;
  const time = document.getElementById('appt-time-display').value;
  document.getElementById('sum-datetime').textContent = (date ? new Date(date+'T12:00:00').toLocaleDateString('en-US',{weekday:'short',month:'short',day:'numeric'}) : '?') + ' at ' + (time||'?');
}

// Urgent checkbox handle toggle display
document.getElementById('is-urgent').addEventListener('change',function(){
  document.getElementById('urgent-reason-wrap').style.display = this.checked ? 'block' : 'none';
});
</script>
<?php renderDashboardFooter(); ?>