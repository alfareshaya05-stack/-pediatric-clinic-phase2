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

$db->prepare("UPDATE notifications SET is_read=1 WHERE user_id=? AND user_type='admin'")->execute([$adminId]);
$notifs = getNotifications($adminId, 'admin', 60);
?>
<?php renderDashboardHeader($admin, 'admin', 'notifications', 'Notifications', 'System alerts and updates'); ?>

<div style="display:flex;flex-direction:column;gap:10px;">
  <?php if (empty($notifs)): ?>
    <div class="card"><div class="card-body">
      <div class="empty-state" style="padding:60px;">
        <div class="empty-icon">🔔</div>
        <h3>No notifications</h3>
      </div>
    </div></div>
  <?php else:
    $icons = ['confirmation'=>'✅','reminder'=>'⏰','cancellation'=>'❌','update'=>'📝','general'=>'ℹ️'];
    $bgs   = ['confirmation'=>'#D1FAE5','reminder'=>'#DBEAFE','cancellation'=>'#FEE2E2','update'=>'#FEF3C7','general'=>'#F3F4F6'];
    foreach ($notifs as $n): ?>
      <div class="card"><div class="card-body" style="padding:16px 20px;display:flex;gap:14px;align-items:flex-start;">
        <div style="width:42px;height:42px;border-radius:12px;background:<?= $bgs[$n['type']] ?? '#F3F4F6' ?>;display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0;"><?= $icons[$n['type']] ?? '🔔' ?></div>
        <div style="flex:1;">
          <h4 style="font-size:14px;font-weight:800;"><?= e($n['title']) ?></h4>
          <p style="font-size:13px;color:var(--text-muted);margin-top:3px;"><?= e($n['message']) ?></p>
          <p style="font-size:11px;color:var(--text-light);margin-top:6px;"><?= formatDateTime($n['created_at']) ?></p>
        </div>
      </div></div>
    <?php endforeach;
  endif; ?>
</div>

<?php renderDashboardFooter(); ?>
