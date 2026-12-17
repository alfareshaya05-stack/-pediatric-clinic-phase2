<?php
require_once '../includes/helpers.php';
require_once '../includes/layout.php';
startSession();
requireLogin('admin');

$adminId = $_SESSION['admin_id'];
$db = getDB();
$admin = $db->prepare("SELECT * FROM admins WHERE id=?");
$admin->execute([$adminId]);
$admin = $admin->fetch();

$search = trim($_GET['search'] ?? '');
$sql = "SELECT p.*, 
        COUNT(DISTINCT c.id) AS child_count,
        COUNT(DISTINCT a.id) AS appt_count,
        MAX(a.created_at) AS last_activity
        FROM parents p
        LEFT JOIN children c ON c.parent_id = p.id
        LEFT JOIN appointments a ON a.parent_id = p.id
        WHERE 1=1";
$params = [];
if ($search) {
    $sql .= " AND (p.full_name LIKE ? OR p.email LIKE ? OR p.phone LIKE ?)";
    $s = "%$search%";
    $params = [$s, $s, $s];
}
$sql .= " GROUP BY p.id ORDER BY p.created_at DESC";
$q = $db->prepare($sql);
$q->execute($params);
$parents = $q->fetchAll();
?>
<?php renderDashboardHeader($admin, 'admin', 'parents', 'Parents & Families', 'View all registered parent accounts'); ?>
<?= showFlash() ?>

<div style="display:flex;gap:12px;align-items:center;margin-bottom:24px;flex-wrap:wrap;">
  <form method="GET" style="display:flex;gap:8px;flex:1;max-width:420px;">
    <input type="text" name="search" class="form-control" placeholder="🔍 Search by name, email or phone…" value="<?= e($search) ?>" style="height:auto;padding:10px 14px;">
    <button type="submit" class="btn btn-primary btn-sm">Search</button>
    <?php if ($search): ?><a href="parents.php" class="btn btn-ghost btn-sm">✕ Clear</a><?php endif; ?>
  </form>
  <div style="margin-left:auto;font-size:14px;color:var(--text-muted);font-weight:600;"><?= count($parents) ?> parent<?= count($parents) != 1 ? 's' : '' ?> found</div>
</div>

<?php if (empty($parents)): ?>
  <div class="card"><div class="card-body">
    <div class="empty-state" style="padding:60px;">
      <div class="empty-icon">👪</div>
      <h3>No parents found</h3>
      <p><?= $search ? 'No results for "' . e($search) . '".' : 'No parents registered yet.' ?></p>
    </div>
  </div></div>
<?php else: ?>
  <div class="card">
    <div class="card-body" style="padding:0;overflow-x:auto;">
      <table class="data-table" style="min-width:800px;">
        <thead>
          <tr>
            <th>Parent</th>
            <th>Email</th>
            <th>Phone</th>
            <th>Children</th>
            <th>Appointments</th>
            <th>Last Activity</th>
            <th>Registered</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($parents as $p): ?>
            <tr>
              <td>
                <div style="display:flex;align-items:center;gap:10px;">
                  <div style="width:36px;height:36px;border-radius:10px;background:linear-gradient(135deg,var(--primary),var(--teal));display:flex;align-items:center;justify-content:center;color:white;font-size:14px;font-weight:800;flex-shrink:0;">
                    <?= strtoupper(substr($p['full_name'], 0, 1)) ?>
                  </div>
                  <span style="font-weight:700;font-size:14px;"><?= e($p['full_name']) ?></span>
                </div>
              </td>
              <td style="font-size:13px;"><?= e($p['email']) ?></td>
              <td style="font-size:13px;"><?= e($p['phone'] ?? '—') ?></td>
              <td>
                <span class="tag tag-blue"><?= $p['child_count'] ?> child<?= $p['child_count'] != 1 ? 'ren' : '' ?></span>
              </td>
              <td>
                <span class="tag tag-green"><?= $p['appt_count'] ?> appt<?= $p['appt_count'] != 1 ? 's' : '' ?></span>
              </td>
              <td style="font-size:12px;color:var(--text-muted);">
                <?= $p['last_activity'] ? date('M j, Y', strtotime($p['last_activity'])) : '—' ?>
              </td>
              <td style="font-size:12px;color:var(--text-muted);">
                <?= date('M j, Y', strtotime($p['created_at'])) ?>
              </td>
              <td>
                <div style="display:flex;gap:6px;">
                  <button class="btn btn-ghost btn-sm" onclick="viewParent(<?= htmlspecialchars(json_encode($p), ENT_QUOTES) ?>)" title="View Details">👁</button>
                  <a href="appointments.php?search=<?= urlencode($p['full_name']) ?>" class="btn btn-primary btn-sm" title="View Appointments">📅</a>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<!-- Parent Detail Modal -->
<div class="modal-overlay" id="parent-modal">
  <div class="modal" style="max-width:520px;">
    <div class="modal-header">
      <h3>👪 Parent Details</h3>
      <button class="modal-close" onclick="closeModal('parent-modal')">✕</button>
    </div>
    <div id="parent-detail-body"></div>
  </div>
</div>

<script>
function viewParent(p) {
  document.getElementById('parent-detail-body').innerHTML = `
    <div style="display:flex;align-items:center;gap:14px;margin-bottom:20px;padding:16px;background:var(--surface-alt);border-radius:var(--radius-sm);">
      <div style="width:56px;height:56px;border-radius:14px;background:linear-gradient(135deg,var(--primary),var(--teal));display:flex;align-items:center;justify-content:center;color:white;font-size:22px;font-weight:800;">${p.full_name.charAt(0).toUpperCase()}</div>
      <div>
        <h3 style="font-size:18px;font-weight:800;">${p.full_name}</h3>
        <p style="font-size:13px;color:var(--text-muted);">Member since ${new Date(p.created_at).toLocaleDateString('en-US',{month:'short',day:'numeric',year:'numeric'})}</p>
      </div>
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:16px;">
      <div style="padding:12px;background:var(--surface-alt);border-radius:var(--radius-sm);">
        <p style="font-size:11px;color:var(--text-muted);font-weight:700;text-transform:uppercase;">Email</p>
        <p style="font-size:13px;font-weight:600;margin-top:3px;">${p.email}</p>
      </div>
      <div style="padding:12px;background:var(--surface-alt);border-radius:var(--radius-sm);">
        <p style="font-size:11px;color:var(--text-muted);font-weight:700;text-transform:uppercase;">Phone</p>
        <p style="font-size:13px;font-weight:600;margin-top:3px;">${p.phone || '—'}</p>
      </div>
      <div style="padding:12px;background:var(--primary-light);border-radius:var(--radius-sm);">
        <p style="font-size:11px;color:var(--primary-dark);font-weight:700;text-transform:uppercase;">Children</p>
        <p style="font-size:20px;font-weight:900;color:var(--primary);">${p.child_count}</p>
      </div>
      <div style="padding:12px;background:#D1FAE5;border-radius:var(--radius-sm);">
        <p style="font-size:11px;color:#065F46;font-weight:700;text-transform:uppercase;">Total Appointments</p>
        <p style="font-size:20px;font-weight:900;color:#10B981;">${p.appt_count}</p>
      </div>
    </div>
    ${p.address ? `<div style="padding:12px;background:var(--surface-alt);border-radius:var(--radius-sm);"><p style="font-size:11px;color:var(--text-muted);font-weight:700;text-transform:uppercase;">Address</p><p style="font-size:13px;margin-top:3px;">${p.address}</p></div>` : ''}
  `;
  openModal('parent-modal');
}
</script>

<?php renderDashboardFooter(); ?>
