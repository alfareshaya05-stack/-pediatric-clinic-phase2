<?php
// includes/layout.php — renders sidebar + topbar for dashboard pages
// Call renderDashboardHeader($user, $role, $activePage, $pageTitle) before content
// Call renderChatbot() and renderNotifPanel($notifications) as needed

function renderDashboardHeader($user, $role, $activePage, $pageTitle, $pageSubtitle = '') {
    $unread = getUnreadCount($user['id'], $role);
    $notifs = getNotifications($user['id'], $role, 15);
    $initials = strtoupper(implode('', array_map(fn($w) => $w[0], explode(' ', $user['full_name']))));
    $initials = substr($initials, 0, 2);

    // Role-based nav items
    $navItems = [];
    if ($role === 'parent') {
        $navItems = [
            ['section' => 'Main'],
            ['label'=>'Dashboard',      'icon'=>'🏠', 'href'=>'../parent/dashboard.php',     'page'=>'dashboard'],
            ['label'=>'My Children',    'icon'=>'👶', 'href'=>'../parent/children.php',      'page'=>'children'],
            ['label'=>'Book Appointment','icon'=>'📅','href'=>'../parent/book-appointment.php','page'=>'book'],
            ['label'=>'My Appointments','icon'=>'📋', 'href'=>'../parent/appointments.php',  'page'=>'appointments'],
            ['section' => 'Account'],
            ['label'=>'Notifications',  'icon'=>'🔔', 'href'=>'../parent/notifications.php', 'page'=>'notifications', 'badge'=>$unread],
            ['label'=>'Profile',        'icon'=>'👤', 'href'=>'../parent/profile.php',        'page'=>'profile'],
        ];
        $roleLabel = 'Parent';
        $roleColor = 'var(--secondary)';
    } elseif ($role === 'doctor') {
        $navItems = [
            ['section' => 'Main'],
            ['label'=>'Dashboard',    'icon'=>'🏠', 'href'=>'../doctor/dashboard.php',     'page'=>'dashboard'],
            ['label'=>'Appointments', 'icon'=>'📋', 'href'=>'../doctor/appointments.php',  'page'=>'appointments'],
            ['label'=>'My Schedule',  'icon'=>'📅', 'href'=>'../doctor/schedule.php',      'page'=>'schedule'],
            ['label'=>'Patients',     'icon'=>'👨‍👩‍👧', 'href'=>'../doctor/patients.php',   'page'=>'patients'],
            ['section' => 'Account'],
            ['label'=>'Notifications','icon'=>'🔔', 'href'=>'../doctor/notifications.php', 'page'=>'notifications', 'badge'=>$unread],
            ['label'=>'Profile',      'icon'=>'👤', 'href'=>'../doctor/profile.php',        'page'=>'profile'],
        ];
        $roleLabel = 'Doctor';
        $roleColor = 'var(--primary)';
    } else {
        $navItems = [
            ['section' => 'Main'],
            ['label'=>'Dashboard',    'icon'=>'🏠', 'href'=>'../admin/dashboard.php',      'page'=>'dashboard'],
            ['label'=>'Appointments', 'icon'=>'📋', 'href'=>'../admin/appointments.php',   'page'=>'appointments'],
            ['label'=>'Doctors',      'icon'=>'👨‍⚕️','href'=>'../admin/doctors.php',        'page'=>'doctors'],
            ['label'=>'Parents',      'icon'=>'👪', 'href'=>'../admin/parents.php',         'page'=>'parents'],
            ['label'=>'Schedules',    'icon'=>'📅', 'href'=>'../admin/schedules.php',       'page'=>'schedules'],
            ['label'=>'Departments',  'icon'=>'🏥', 'href'=>'../admin/departments.php',     'page'=>'departments'],
            ['section' => 'Account'],
            ['label'=>'Notifications','icon'=>'🔔', 'href'=>'../admin/notifications.php',  'page'=>'notifications', 'badge'=>$unread],
            ['label'=>'Settings',     'icon'=>'⚙️', 'href'=>'../admin/settings.php',        'page'=>'settings'],
        ];
        $roleLabel = $user['role'] === 'admin' ? 'Admin' : 'Receptionist';
        $roleColor = 'var(--purple)';
    }

    $logoutUrl = '../auth/logout.php';
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf" content="<?= session_id() ?>">
  <title><?= e($pageTitle) ?> — PediaCare Clinic</title>
  <link rel="stylesheet" href="../assets/css/style.css">
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🏥</text></svg>">
</head>
<body>
<div class="dashboard-layout">
  <!-- Sidebar Overlay (mobile) -->
  <div id="sidebar-overlay" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.4);z-index:99;" onclick="document.getElementById('sidebar').classList.remove('open');this.style.display='none'"></div>

  <!-- Sidebar -->
  <aside class="sidebar" id="sidebar">
    <div class="sidebar-logo">
      <div class="logo-icon">🏥</div>
      <div>
        <div class="logo-text">PediaCare</div>
        <div class="logo-sub">Pediatric Clinic</div>
      </div>
    </div>

    <nav class="sidebar-nav">
      <?php foreach ($navItems as $item): ?>
        <?php if (isset($item['section'])): ?>
          <div class="nav-section-label"><?= e($item['section']) ?></div>
        <?php else:
          $isActive = ($item['page'] === $activePage);
        ?>
          <a href="<?= e($item['href']) ?>" class="nav-item <?= $isActive ? 'active' : '' ?>">
            <span class="nav-icon"><?= $item['icon'] ?></span>
            <?= e($item['label']) ?>
            <?php if (!empty($item['badge']) && $item['badge'] > 0): ?>
              <span class="nav-badge"><?= $item['badge'] ?></span>
            <?php endif; ?>
          </a>
        <?php endif; ?>
      <?php endforeach; ?>
    </nav>

    <div class="sidebar-footer">
      <div class="user-card">
        <div class="avatar"><?= e($initials) ?></div>
        <div class="user-info">
          <div class="user-name"><?= e($user['full_name']) ?></div>
          <div class="user-role" style="color:<?= $roleColor ?>"><?= $roleLabel ?></div>
        </div>
        <a href="<?= $logoutUrl ?>" class="logout-btn" data-tooltip="Logout" title="Logout">🚪</a>
      </div>
    </div>
  </aside>

  <!-- Main Content -->
  <div class="main-content">
    <!-- Topbar -->
    <header class="topbar">
      <div style="display:flex;align-items:center;gap:16px;">
        <button id="mobile-menu-btn" style="display:none;background:none;border:none;font-size:24px;cursor:pointer;color:var(--text-muted);" data-sidebar-toggle>☰</button>
        <div>
          <div class="topbar-title"><?= e($pageTitle) ?></div>
          <?php if ($pageSubtitle): ?><div class="topbar-subtitle"><?= e($pageSubtitle) ?></div><?php endif; ?>
        </div>
      </div>
      <div class="topbar-actions">
        <button class="notif-btn" id="notif-btn" title="Notifications">
          🔔
          <?php if ($unread > 0): ?><span class="notif-dot"></span><?php endif; ?>
        </button>
        <div style="font-size:14px;color:var(--text-muted);font-weight:600;"><?= date('D, M j') ?></div>
      </div>
    </header>

    <!-- Notification Panel -->
    <div class="notif-panel" id="notif-panel">
      <div class="notif-panel-header">
        <h3>🔔 Notifications</h3>
        <button onclick="document.getElementById('notif-panel').classList.remove('open')" style="background:none;border:none;cursor:pointer;font-size:16px;color:var(--text-muted);">✕</button>
      </div>
      <div class="notif-panel-body">
        <?php if (empty($notifs)): ?>
          <div class="empty-state" style="padding:30px 20px;">
            <div style="font-size:36px;margin-bottom:8px;">🔔</div>
            <p style="font-size:14px;color:var(--text-muted);">No notifications yet.</p>
          </div>
        <?php else: ?>
          <?php foreach ($notifs as $n):
            $icons = ['confirmation'=>'✅','reminder'=>'⏰','cancellation'=>'❌','update'=>'📝','general'=>'ℹ️'];
            $colors= ['confirmation'=>'#D1FAE5','reminder'=>'#DBEAFE','cancellation'=>'#FEE2E2','update'=>'#FEF3C7','general'=>'#F3F4F6'];
            $icon  = $icons[$n['type']] ?? '🔔';
            $bg    = $colors[$n['type']] ?? '#F3F4F6';
          ?>
            <div class="notif-item <?= $n['is_read'] ? '' : 'unread' ?>">
              <div class="notif-icon" style="background:<?= $bg ?>"><?= $icon ?></div>
              <div class="notif-content">
                <h4><?= e($n['title']) ?></h4>
                <p><?= e($n['message']) ?></p>
                <div class="notif-time"><?= formatDateTime($n['created_at']) ?></div>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>

    <!-- Page Content Wrapper -->
    <div class="page-content">
<?php
}

function renderDashboardFooter() {
    // Inject user context for PediaBot into page meta
    $ctxData = [];
    if (isset($_SESSION['parent_id'])) {
        $ctxData = ['role'=>'parent','name'=>$_SESSION['parent_name']??''];
    } elseif (isset($_SESSION['doctor_id'])) {
        $ctxData = ['role'=>'doctor','name'=>$_SESSION['doctor_name']??''];
    } elseif (isset($_SESSION['admin_id'])) {
        $ctxData = ['role'=>'admin','name'=>$_SESSION['admin_name']??''];
    }
    $ctxJson = htmlspecialchars(json_encode($ctxData), ENT_QUOTES);
    ?>
    </div><!-- /page-content -->
  </div><!-- /main-content -->
</div><!-- /dashboard-layout -->

<meta name="user-context" content="<?= $ctxJson ?>">
<script src="../assets/js/main.js"></script>
<script src="../assets/js/chatbot.js"></script>
<style>
@media(max-width:768px){#mobile-menu-btn{display:flex!important;align-items:center;}}
</style>
</body>
</html>
<?php
}
?>
