<?php
$_userInitial = strtoupper(substr($user['name'] ?? 'A', 0, 1));
$adminBase = BASE_URL . '/admin';
?>
<aside class="sidebar" id="sidebar">
  <div class="sidebar-brand">
    <div class="brand-logo">A</div>
    <div class="brand-text">
      <div class="brand-name">Admin<span> Panel</span></div>
      <div class="brand-suffix">TechLoft</div>
    </div>
    <button class="sidebar-close" onclick="TL.closeSidebar()">
      <?= icon('x', 18) ?>
    </button>
  </div>
  
  <nav class="sidebar-nav">
    
    <!-- OVERVIEW -->
    <div class="nav-section">Overview</div>
    <a href="<?= $adminBase ?>/" class="nav-item <?= $currentSection === 'overview' ? 'is-active' : '' ?>">
      <span class="nav-icon"><?= icon('layout-dashboard') ?></span>
      <span class="nav-label">Dashboard</span>
    </a>
    <a href="<?= $adminBase ?>/activity.php" class="nav-item <?= $currentSection === 'activity' ? 'is-active' : '' ?>">
      <span class="nav-icon"><?= icon('activity') ?></span>
      <span class="nav-label">Activity Log</span>
    </a>
    
    <!-- USERS -->
    <div class="nav-section">Users</div>
    <a href="<?= $adminBase ?>/users.php" class="nav-item <?= $currentSection === 'users' ? 'is-active' : '' ?>">
      <span class="nav-icon"><?= icon('users') ?></span>
      <span class="nav-label">All Users</span>
    </a>
    <a href="<?= $adminBase ?>/referrals.php" class="nav-item <?= $currentSection === 'referrals' ? 'is-active' : '' ?>">
      <span class="nav-icon"><?= icon('gift') ?></span>
      <span class="nav-label">Referrals</span>
    </a>
    
    <!-- FINANCE -->
    <div class="nav-section">Finance</div>
    <a href="<?= $adminBase ?>/payments.php" class="nav-item <?= $currentSection === 'payments' ? 'is-active' : '' ?>">
      <span class="nav-icon"><?= icon('receipt') ?></span>
      <span class="nav-label">Payments</span>
    </a>
    <a href="<?= $adminBase ?>/packages.php" class="nav-item <?= $currentSection === 'packages' ? 'is-active' : '' ?>">
      <span class="nav-icon"><?= icon('package') ?></span>
      <span class="nav-label">Packages</span>
    </a>
    <a href="<?= $adminBase ?>/payment-methods.php" class="nav-item <?= $currentSection === 'payment_methods' ? 'is-active' : '' ?>">
      <span class="nav-icon"><?= icon('credit-card') ?></span>
      <span class="nav-label">Payment Methods</span>
    </a>
    <a href="<?= $adminBase ?>/promo-codes.php" class="nav-item <?= $currentSection === 'promo_codes' ? 'is-active' : '' ?>">
      <span class="nav-icon"><?= icon('zap') ?></span>
      <span class="nav-label">Promo Codes</span>
    </a>
    
    <!-- CONTENT -->
    <div class="nav-section">Content</div>
    <a href="<?= $adminBase ?>/tutorials.php" class="nav-item <?= $currentSection === 'tutorials' ? 'is-active' : '' ?>">
      <span class="nav-icon"><?= icon('graduation-cap') ?></span>
      <span class="nav-label">Tutorials</span>
    </a>
    <a href="<?= $adminBase ?>/changelog.php" class="nav-item <?= $currentSection === 'changelog' ? 'is-active' : '' ?>">
      <span class="nav-icon"><?= icon('flag') ?></span>
      <span class="nav-label">Changelog</span>
    </a>
    <a href="<?= $adminBase ?>/notifications.php" class="nav-item <?= $currentSection === 'notifications' ? 'is-active' : '' ?>">
      <span class="nav-icon"><?= icon('megaphone') ?></span>
      <span class="nav-label">Broadcasts</span>
    </a>
    
    <!-- AI -->
    <div class="nav-section">AI Tools</div>
    <a href="<?= $adminBase ?>/tools.php" class="nav-item <?= $currentSection === 'tools' ? 'is-active' : '' ?>">
      <span class="nav-icon"><?= icon('zap') ?></span>
      <span class="nav-label">Manage Tools</span>
    </a>
    <a href="<?= $adminBase ?>/tool-usage.php" class="nav-item <?= $currentSection === 'tool_usage' ? 'is-active' : '' ?>">
      <span class="nav-icon"><?= icon('activity') ?></span>
      <span class="nav-label">Usage Log</span>
    </a>
    
    <!-- SYSTEM -->
    <div class="nav-section">System</div>
    <a href="<?= $adminBase ?>/branding.php" class="nav-item <?= $currentSection === 'branding' ? 'is-active' : '' ?>">
      <span class="nav-icon"><?= icon('image') ?></span>
      <span class="nav-label">Branding</span>
    </a>
    <a href="<?= $adminBase ?>/api-keys.php" class="nav-item <?= $currentSection === 'api_keys' ? 'is-active' : '' ?>">
      <span class="nav-icon"><?= icon('key') ?></span>
      <span class="nav-label">API Keys</span>
    </a>
    <a href="<?= $adminBase ?>/settings.php" class="nav-item <?= $currentSection === 'settings' ? 'is-active' : '' ?>">
      <span class="nav-icon"><?= icon('settings') ?></span>
      <span class="nav-label">Settings</span>
    </a>
    
    <!-- SUPPORT -->
    <div class="nav-section">Support</div>
    <a href="<?= $adminBase ?>/tickets.php" class="nav-item <?= $currentSection === 'tickets' ? 'is-active' : '' ?>">
      <span class="nav-icon"><?= icon('headphones') ?></span>
      <span class="nav-label">Tickets</span>
      <?php if ($_pendingTickets > 0): ?>
        <span class="nav-badge badge-count"><?= $_pendingTickets ?></span>
      <?php endif; ?>
    </a>
    <a href="<?= $adminBase ?>/support-channels.php" class="nav-item <?= $currentSection === 'support_channels' ? 'is-active' : '' ?>">
      <span class="nav-icon"><?= icon('message-circle') ?></span>
      <span class="nav-label">Contact Channels</span>
    </a>
    
    <!-- EXIT -->
    <div style="margin-top:16px; padding-top:12px; border-top:1px solid var(--border);">
      <a href="<?= url('dashboard.php') ?>" class="nav-item">
        <span class="nav-icon"><?= icon('external-link') ?></span>
        <span class="nav-label">Exit to User Dashboard</span>
      </a>
    </div>
  </nav>
  
  <div class="sidebar-user">
    <div class="avatar avatar-sm" style="background:#a855f7;">
      <?= e($_userInitial) ?>
    </div>
    <div class="sidebar-user-info">
      <div class="sidebar-user-name"><?= e($user['name']) ?></div>
      <div class="sidebar-user-email" style="color:#a855f7;">
        <?= $user['role'] === 'super_admin' ? 'Super Admin' : 'Admin' ?>
      </div>
    </div>
    <a href="<?= url('logout.php') ?>" class="sidebar-user-logout" title="Logout">
      <?= icon('log-out', 14) ?>
    </a>
  </div>
</aside>