<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/settings.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/icons.php';
require_once __DIR__ . '/../../includes/tools.php';
require_once __DIR__ . '/../../includes/ui.php';

Auth::requireAdmin();
$user = auth();

$pageTitle = $pageTitle ?? 'Admin';
$currentSection = $currentSection ?? '';
$currentPage = $currentPage ?? '';

// Quick stats for topbar
$_pendingTickets = (int)$pdo->query("SELECT COUNT(*) FROM support_tickets WHERE status IN ('open', 'pending_user')")->fetchColumn();

$_isInnerPage = !in_array($currentSection, ['overview']);

$brandName = setting('brand_name', 'Tech Loft HQ');
$favicon = setting('brand_favicon_url', '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#0A0E1A">
<title><?= e($pageTitle) ?> — Admin — <?= e($brandName) ?></title>

<?php if ($favicon): ?>
  <link rel="icon" href="<?= e($favicon) ?>">
<?php else: ?>
  <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect width='100' height='100' rx='22' fill='%23a855f7'/><text x='50' y='68' font-family='Arial' font-size='60' font-weight='bold' text-anchor='middle' fill='%230A0E1A'>A</text></svg>">
<?php endif; ?>

<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/tokens.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/base.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/components.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/layout.css">
<style>
  :root { --brand: #a855f7; --brand-hover: #9333ea; --brand-pressed: #7e22ce; --brand-glow: rgba(168,85,247,0.18); --brand-glow-lg: rgba(168,85,247,0.35); --brand-subtle: rgba(168,85,247,0.08); }
  .brand-logo { background: #a855f7 !important; box-shadow: 0 0 20px rgba(168,85,247,0.35) !important; }
  .btn-primary { background: #a855f7 !important; color: #fff !important; box-shadow: 0 0 0 1px #7e22ce, 0 1px 3px rgba(0,0,0,0.4), 0 0 24px rgba(168,85,247,0.35) !important; }
  .btn-primary:hover { background: #9333ea !important; }
  .nav-item.is-active { background: rgba(168,85,247,0.15) !important; color: #a855f7 !important; }
  .nav-item.is-active::before { background: #a855f7 !important; }
  .stat-value[style*="color:var(--brand)"] { color: #a855f7 !important; }
  .icon-box-brand { background: rgba(168,85,247,0.15) !important; color: #a855f7 !important; }
</style>
</head>
<body>

<div class="preloader is-hidden" id="preloader">
  <div class="preloader-logo">A</div>
  <div class="preloader-brand">Tech<span>Loft</span> Admin</div>
</div>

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
    <a href="<?= url('dashboard.php') ?>" class="topbar-btn" title="Exit admin">
      <?= icon('external-link', 18) ?>
    </a>
    <a href="<?= url('logout.php') ?>" class="topbar-btn is-danger" title="Logout">
      <?= icon('log-out', 18) ?>
    </a>
  </div>
</div>

<div class="sidebar-overlay" id="sidebarOverlay" onclick="TL.closeSidebar()"></div>

<div class="app-shell">
  <?php include __DIR__ . '/admin-sidebar.php'; ?>
  
  <main class="main">
    <div class="page">