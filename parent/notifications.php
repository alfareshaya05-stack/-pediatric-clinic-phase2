<?php
require_once '../includes/helpers.php';
require_once '../includes/layout.php';
startSession();
requireLogin('parent');
$parentId = $_SESSION['parent_id'];
$db = getDB();

// Mark all read
if (isset($_GET['mark_read'])) {
    $db->prepare("UPDATE notifications SET is_read=1 WHERE user_id=? AND user_type='parent'")->execute([$parentId]);
    header('Location: notifications.php'); exit;
}

$parent = $db->prepare("SELECT * FROM parents WHERE id=?"); $parent->execute([$parentId]); $parent=$parent->fetch();
$notifs = getNotifications($parentId,'parent',50);
$unread = getUnreadCount($parentId,'parent');

// Mark all as read on page visit
$db->prepare("UPDATE notifications SET is_read=1 WHERE user_id=? AND user_type='parent'")->execute([$parentId]);
?>
<?php renderDashboardHeader($parent,'parent','notifications','Notifications','Stay updated on your appointments'); ?>

<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:24px;">
  <div>
    <?php if($unread>0): ?><span class="tag tag-red"><?= $unread ?> unread</span><?php endif; ?>
  </div>
  <?php if(!empty($notifs)): ?>
    <a href="?mark_read=1" class="btn btn-ghost btn-sm">✓ Mark All Read</a>
  <?php endif; ?>
</div>

<?php if(empty($notifs)): ?>
  <div class="card"><div class="card-body">
    <div class="empty-state" style="padding:60px;">
      <div class="empty-icon">🔔</div>
      <h3>No notifications yet</h3>
      <p>You'll receive notifications for appointment confirmations, reminders, and updates.</p>
    </div>
  </div></div>
<?php else: ?>
  <div style="display:flex;flex-direction:column;gap:10px;">
    <?php
    $icons  = ['confirmation'=>'✅','reminder'=>'⏰','cancellation'=>'❌','update'=>'📝','general'=>'ℹ️'];
    $bgs    = ['confirmation'=>'#D1FAE5','reminder'=>'#DBEAFE','cancellation'=>'#FEE2E2','update'=>'#FEF3C7','general'=>'#F3F4F6'];
    foreach($notifs as $n):
      $icon = $icons[$n['type']] ?? '🔔';
      $bg   = $bgs[$n['type']] ?? '#F3F4F6';
    ?>
    <div class="card" style="<?= !$n['is_read']?'border-left:4px solid var(--primary);':'' ?>">
      <div class="card-body" style="padding:16px 20px;display:flex;gap:14px;align-items:flex-start;">
        <div style="width:42px;height:42px;border-radius:12px;background:<?= $bg ?>;display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0;"><?= $icon ?></div>
        <div style="flex:1;">
          <h4 style="font-size:14px;font-weight:800;<?= !$n['is_read']?'color:var(--primary)':'' ?>"><?= e($n['title']) ?></h4>
          <p style="font-size:13px;color:var(--text-muted);margin-top:3px;line-height:1.5;"><?= e($n['message']) ?></p>
          <p style="font-size:11px;color:var(--text-light);margin-top:6px;"><?= formatDateTime($n['created_at']) ?></p>
        </div>
        <?php if(!$n['is_read']): ?>
          <div style="width:8px;height:8px;border-radius:50%;background:var(--primary);flex-shrink:0;margin-top:6px;"></div>
        <?php endif; ?>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php renderDashboardFooter(); ?>
