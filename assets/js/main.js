/* ============================================================
   PediaCare Clinic — Main JavaScript (cleaned, chatbot removed)
   ============================================================ */

document.addEventListener('DOMContentLoaded', function () {
  initSidebar();
  initNotifications();
  initModals();
  initFormValidation();
  initPasswordToggles();
  initFlashAutoHide();
  initAppointmentBooking();
  initTooltips();
  initMobileMenu();
});

// ── Sidebar ─────────────────────────────────────────────────
function initSidebar() {
  const sidebar  = document.getElementById('sidebar');
  const overlay  = document.getElementById('sidebar-overlay');
  const toggles  = document.querySelectorAll('[data-sidebar-toggle]');
  if (!sidebar) return;
  toggles.forEach(btn => btn.addEventListener('click', () => {
    sidebar.classList.toggle('open');
    if (overlay) overlay.style.display = sidebar.classList.contains('open') ? 'block' : 'none';
  }));
  if (overlay) overlay.addEventListener('click', () => {
    sidebar.classList.remove('open');
    overlay.style.display = 'none';
  });
}

// ── Mobile Menu ──────────────────────────────────────────────
function initMobileMenu() {
  const btn     = document.getElementById('mobile-menu-btn');
  const sidebar = document.getElementById('sidebar');
  const overlay = document.getElementById('sidebar-overlay');
  if (!btn || !sidebar) return;
  btn.addEventListener('click', () => {
    sidebar.classList.toggle('open');
    if (overlay) overlay.style.display = sidebar.classList.contains('open') ? 'block' : 'none';
  });
}

// ── Notifications Panel ──────────────────────────────────────
function initNotifications() {
  const btn   = document.getElementById('notif-btn');
  const panel = document.getElementById('notif-panel');
  if (!btn || !panel) return;
  btn.addEventListener('click', (e) => {
    e.stopPropagation();
    panel.classList.toggle('open');
    if (panel.classList.contains('open')) markNotificationsRead();
  });
  document.addEventListener('click', (e) => {
    if (!panel.contains(e.target) && e.target !== btn) panel.classList.remove('open');
  });
}

function markNotificationsRead() {
  fetch('../api/mark-notifications-read.php', { method: 'POST' })
    .then(() => {
      document.querySelector('.notif-dot')?.remove();
      document.querySelector('.nav-badge')?.remove();
    }).catch(() => {});
}

// ── Modals ───────────────────────────────────────────────────
function initModals() {
  document.querySelectorAll('[data-modal]').forEach(btn => {
    btn.addEventListener('click', () => openModal(btn.dataset.modal));
  });
  document.querySelectorAll('.modal-overlay').forEach(overlay => {
    overlay.addEventListener('click', (e) => { if (e.target === overlay) closeModal(overlay.id); });
  });
  document.querySelectorAll('.modal-close').forEach(btn => {
    btn.addEventListener('click', () => {
      const m = btn.closest('.modal-overlay');
      if (m) closeModal(m.id);
    });
  });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') document.querySelectorAll('.modal-overlay.open').forEach(m => closeModal(m.id));
  });
}
function openModal(id)  { const el = document.getElementById(id); if (el) el.classList.add('open'); }
function closeModal(id) { const el = document.getElementById(id); if (el) el.classList.remove('open'); }
window.openModal  = openModal;
window.closeModal = closeModal;

// ── Password Toggles ─────────────────────────────────────────
function initPasswordToggles() {
  document.querySelectorAll('.password-toggle').forEach(btn => {
    btn.addEventListener('click', () => {
      const wrap  = btn.closest('.input-icon-wrap') || btn.parentElement;
      const input = wrap ? wrap.querySelector('input[type="password"],input[type="text"]') : btn.previousElementSibling;
      if (!input) return;
      input.type = input.type === 'password' ? 'text' : 'password';
      btn.textContent = input.type === 'password' ? '👁' : '🙈';
    });
  });
}

// ── Flash Auto-hide ──────────────────────────────────────────
function initFlashAutoHide() {
  const flash = document.querySelector('.flash');
  if (!flash) return;
  setTimeout(() => { flash.style.transition = 'opacity 0.5s'; flash.style.opacity = '0'; }, 4000);
  setTimeout(() => flash.remove(), 4600);
}

// ── Toast ────────────────────────────────────────────────────
function showToast(msg, type = 'info') {
  let container = document.getElementById('toast-container');
  if (!container) {
    container = document.createElement('div');
    container.id = 'toast-container';
    container.style.cssText = 'position:fixed;top:20px;right:20px;z-index:9999;display:flex;flex-direction:column;gap:8px;max-width:320px;';
    document.body.appendChild(container);
  }
  const palettes = {
    success: ['#D1FAE5','#065F46'],
    error:   ['#FEE2E2','#991B1B'],
    info:    ['#DBEAFE','#1E40AF'],
    warning: ['#FEF3C7','#92400E']
  };
  const [bg, color] = palettes[type] || palettes.info;
  const toast = document.createElement('div');
  toast.style.cssText = `background:${bg};color:${color};padding:12px 18px;border-radius:12px;font-size:14px;font-weight:600;box-shadow:0 4px 20px rgba(0,0,0,.1);font-family:'Nunito',sans-serif;animation:slideDown .3s ease;`;
  toast.textContent = msg;
  container.appendChild(toast);
  setTimeout(() => { toast.style.transition = 'opacity .4s'; toast.style.opacity = '0'; }, 3200);
  setTimeout(() => toast.remove(), 3700);
}
window.showToast = showToast;

// ── Form Validation ──────────────────────────────────────────
function initFormValidation() {
  document.querySelectorAll('form[data-validate]').forEach(form => {
    form.addEventListener('submit', function (e) {
      let valid = true;
      this.querySelectorAll('[required]').forEach(field => {
        const err = field.parentElement.querySelector('.form-error');
        if (!field.value.trim()) {
          valid = false;
          field.style.borderColor = 'var(--accent)';
          if (err) err.style.display = 'block';
        } else {
          field.style.borderColor = '';
          if (err) err.style.display = 'none';
        }
      });
      if (!valid) { e.preventDefault(); showToast('Please fill in all required fields.', 'error'); }
    });
  });
}

// ── Appointment Booking Wizard ───────────────────────────────
function initAppointmentBooking() {
  // Department card selection
  document.querySelectorAll('.dept-card').forEach(card => {
    card.addEventListener('click', () => {
      document.querySelectorAll('.dept-card').forEach(c => c.classList.remove('selected'));
      card.classList.add('selected');
      const inp = document.getElementById('dept-id');
      if (inp) inp.value = card.dataset.deptId;
    });
  });

  // Date picker limits
  const datePick = document.getElementById('appt-date');
  if (datePick) {
    const tomorrow = new Date(); tomorrow.setDate(tomorrow.getDate() + 1);
    datePick.min = tomorrow.toISOString().split('T')[0];
    const maxD = new Date(); maxD.setDate(maxD.getDate() + 60);
    datePick.max = maxD.toISOString().split('T')[0];
  }

  // Urgent checkbox
  const urgentChk   = document.getElementById('is-urgent');
  const urgentWrap  = document.getElementById('urgent-reason-wrap');
  if (urgentChk && urgentWrap) {
    urgentChk.addEventListener('change', () => urgentWrap.classList.toggle('hidden', !urgentChk.checked));
  }
}

// API helpers exposed globally for booking wizard inline scripts
window.loadDoctors = function (deptId) {
  const sel = document.getElementById('doctor-select');
  if (!sel) return;
  sel.innerHTML = '<option value="">Loading…</option>';
  fetch(`../api/get-doctors.php?dept_id=${deptId}`)
    .then(r => r.json())
    .then(data => {
      sel.innerHTML = '<option value="">— Choose doctor —</option>';
      (data.doctors || []).forEach(d => {
        sel.innerHTML += `<option value="${d.id}" data-name="${d.full_name}" data-spec="${d.specialization}" data-exp="${d.experience_years}">${d.full_name} — ${d.specialization}</option>`;
      });
    }).catch(() => { sel.innerHTML = '<option value="">Error loading doctors</option>'; });
};

window.loadSlots = function (doctorId, date) {
  const grid = document.getElementById('slots-grid');
  if (!grid || !doctorId || !date) return;
  grid.innerHTML = '<p style="color:var(--text-muted);font-size:14px;grid-column:1/-1">⏳ Loading slots…</p>';
  fetch(`../api/get-slots.php?doctor_id=${doctorId}&date=${date}`)
    .then(r => r.json())
    .then(data => {
      grid.innerHTML = '';
      if (!data.slots || !data.slots.length) {
        grid.innerHTML = '<p style="color:var(--text-muted);font-size:14px;grid-column:1/-1">No schedule for this day.</p>';
        return;
      }
      data.slots.forEach(slot => {
        const btn = document.createElement('div');
        btn.className = 'slot-btn' + (slot.available ? '' : ' unavailable');
        btn.textContent = fmtTime(slot.time);
        btn.dataset.time = slot.time;
        if (slot.available) {
          btn.addEventListener('click', () => {
            document.querySelectorAll('.slot-btn.selected').forEach(b => b.classList.remove('selected'));
            btn.classList.add('selected');
            const inp  = document.getElementById('appt-time');
            const disp = document.getElementById('appt-time-display');
            if (inp)  inp.value  = slot.time;
            if (disp) disp.value = fmtTime(slot.time);
          });
        }
        grid.appendChild(btn);
      });
    }).catch(() => { grid.innerHTML = '<p style="color:var(--accent);font-size:14px;grid-column:1/-1">Error loading slots.</p>'; });
};

function fmtTime(t) {
  const [h, m] = t.split(':');
  const hr = parseInt(h);
  return `${hr > 12 ? hr - 12 : (hr === 0 ? 12 : hr)}:${m} ${hr >= 12 ? 'PM' : 'AM'}`;
}

// ── Tooltips ─────────────────────────────────────────────────
function initTooltips() {
  document.querySelectorAll('[data-tooltip]').forEach(el => {
    let tip = null;
    el.addEventListener('mouseenter', () => {
      tip = document.createElement('div');
      tip.style.cssText = 'position:fixed;background:#1A2B4A;color:#fff;padding:6px 12px;border-radius:8px;font-size:12px;font-weight:600;pointer-events:none;z-index:9999;white-space:nowrap;font-family:Nunito,sans-serif;';
      tip.textContent = el.dataset.tooltip;
      document.body.appendChild(tip);
      const r = el.getBoundingClientRect();
      tip.style.top  = (r.top  - tip.offsetHeight - 8) + 'px';
      tip.style.left = (r.left + r.width / 2 - tip.offsetWidth / 2) + 'px';
    });
    el.addEventListener('mouseleave', () => { if (tip) { tip.remove(); tip = null; } });
  });
}

// ── Cancel Appointment ───────────────────────────────────────
function cancelAppointment(id) {
  if (!confirm('Are you sure you want to cancel this appointment?')) return;
  const form = document.createElement('form');
  form.method = 'POST';
  form.innerHTML = `<input type="hidden" name="cancel_id" value="${id}">`;
  document.body.appendChild(form);
  form.submit();
}
window.cancelAppointment = cancelAppointment;

// ── Delete Child ─────────────────────────────────────────────
function deleteChild(id) {
  if (!confirm('Delete this child profile? All appointment records will also be removed.')) return;
  window.location.href = `children.php?delete=${id}`;
}
window.deleteChild = deleteChild;

// ── Table search ─────────────────────────────────────────────
function initTableSearch(inputId, tableId) {
  const input = document.getElementById(inputId);
  const table = document.getElementById(tableId);
  if (!input || !table) return;
  input.addEventListener('input', () => {
    const q = input.value.toLowerCase();
    table.querySelectorAll('tbody tr').forEach(row => {
      row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
  });
}
window.initTableSearch = initTableSearch;
