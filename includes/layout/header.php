<?php
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../icons.php';
require_once __DIR__ . '/../tools.php';

$user = auth();
$pageTitle = $pageTitle ?? 'Dashboard';
$currentPage = $currentPage ?? '';
$pageMode = $pageMode ?? 'business'; // 'business' or 'creative'

// Unread notifications
$_unreadCount = 0;
if ($user) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE (user_id = ? OR user_id IS NULL) AND is_read = 0");
    $stmt->execute([$user['id']]);
    $_unreadCount = (int)$stmt->fetchColumn();
}

// Inner page = show back button on mobile
$_isInnerPage = !in_array($currentPage, ['dashboard', 'admin.overview']);

$brandName = setting('brand_name', 'Tech Loft HQ');
$brandLogo = setting('brand_logo_url', '');
$favicon = setting('brand_favicon_url', '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#0A0E1A">
<title><?= e($pageTitle) ?> — <?= e($brandName) ?></title>

<?php if ($favicon): ?>
  <link rel="icon" href="<?= e($favicon) ?>">
<?php else: ?>
  <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect width='100' height='100' rx='22' fill='%2322D3EE'/><text x='50' y='68' font-family='Arial' font-size='60' font-weight='bold' text-anchor='middle' fill='%230A0E1A'>T</text></svg>">
<?php endif; ?>

<link rel="stylesheet" href="<?= asset('assets/css/tokens.css') ?>">
<link rel="stylesheet" href="<?= asset('assets/css/base.css') ?>">
<link rel="stylesheet" href="<?= asset('assets/css/components.css') ?>">
<link rel="stylesheet" href="<?= asset('assets/css/layout.css') ?>">
<?php if ($pageMode === 'creative'): ?>
  <link rel="stylesheet" href="<?= asset('assets/css/creative.css') ?>">
<?php endif; ?>
</head>
<body>

<!-- Preloader -->
<div class="preloader" id="preloader">
  <div class="preloader-logo">T</div>
  <div class="preloader-brand">Tech<span>Loft</span></div>
  <div class="preloader-bar"></div>
</div>

<?php if ($user): ?>
  <!-- Mobile Top Bar -->
  <div class="mobile-topbar">
    <div class="topbar-left">
      <?php if ($_isInnerPage): ?>
        <button class="topbar-btn" onclick="history.back()" aria-label="Back">
          <?= icon('arrow-left', 18) ?>
        </button>
      <?php else: ?>
        <button class="topbar-btn" onclick="TL.toggleSidebar()" aria-label="Menu">
          <?= icon('menu', 18) ?>
        </button>
      <?php endif; ?>
      <div class="topbar-title"><?= e($pageTitle) ?></div>
    </div>
    <div class="topbar-right">
      <a href="<?= url('notifications.php') ?>" class="topbar-btn" title="Notifications">
        <?= icon('bell', 18) ?>
        <?php if ($_unreadCount > 0): ?><span class="topbar-btn-dot"></span><?php endif; ?>
      </a>
      <a href="<?= url('settings.php') ?>" class="topbar-btn" title="Settings">
        <?= icon('settings', 18) ?>
      </a>
      <a href="<?= url('logout.php') ?>" class="topbar-btn is-danger" title="Logout">
        <?= icon('log-out', 18) ?>
      </a>
    </div>
  </div>

  <!-- Sidebar overlay for mobile -->
  <div class="sidebar-overlay" id="sidebarOverlay" onclick="TL.closeSidebar()"></div>

  <div class="app-shell">
    <?php include __DIR__ . '/sidebar.php'; ?>
    
    <main class="main">
      <?php if ($pageMode === 'creative'): ?>
        <div class="creative-page">
      <?php else: ?>
        <div class="page">
      <?php endif; ?>
<?php else: ?>
  <!-- Auth pages don't get sidebar -->
<?php endif; ?>