<?php
$_userInitial = strtoupper(substr($user['name'] ?? 'U', 0, 1));
$_userAvatar = $user['avatar_url'] ?? '';
?>
<aside class="sidebar" id="sidebar">
  <div class="sidebar-brand">
    <div class="brand-logo">T</div>
    <div class="brand-text">
      <div class="brand-name">Tech<span>Loft</span></div>
      <div class="brand-suffix">Studios</div>
    </div>
    <button class="sidebar-close" onclick="TL.closeSidebar()" aria-label="Close menu">
      <?= icon('x', 18) ?>
    </button>
  </div>
  
  <nav class="sidebar-nav">
    <!-- HOME -->
    <div class="nav-section">Home</div>
    <a href="<?= url('dashboard.php') ?>" class="nav-item <?= $currentPage === 'dashboard' ? 'is-active' : '' ?>">
      <span class="nav-icon"><?= icon('layout-dashboard') ?></span>
      <span class="nav-label">Dashboard</span>
    </a>
    
    <!-- AI STUDIO -->
    <div class="nav-section">AI Studio</div>
    <?php foreach (Tools::all() as $tool): ?>
      <?php
        $isActive = $tool['status'] === 'active';
        $isDisabled = !$isActive;
        $href = $isActive ? url(ltrim($tool['page_url'], '/') . '.php') : '#';
        $isCurrent = $currentPage === 'tool.' . $tool['slug'];
      ?>
      <a href="<?= e($href) ?>" class="nav-item <?= $isCurrent ? 'is-active' : '' ?> <?= $isDisabled ? 'is-disabled' : '' ?>">
        <span class="nav-icon"><?= icon($tool['icon'] ?: 'zap') ?></span>
        <span class="nav-label"><?= e($tool['name']) ?></span>
        <?php if ($tool['status'] === 'beta'): ?>
          <span class="nav-badge badge-new">BETA</span>
        <?php elseif ($tool['status'] === 'coming_soon'): ?>
          <span class="nav-badge badge-soon">SOON</span>
        <?php endif; ?>
      </a>
    <?php endforeach; ?>
    
    <!-- BUSINESS -->
    <div class="nav-section">Business</div>
    <a href="<?= url('billing.php') ?>" class="nav-item <?= $currentPage === 'billing' ? 'is-active' : '' ?>">
      <span class="nav-icon"><?= icon('zap') ?></span>
      <span class="nav-label">Plans & Credits</span>
    </a>
    <a href="<?= url('transactions.php') ?>" class="nav-item <?= $currentPage === 'transactions' ? 'is-active' : '' ?>">
      <span class="nav-icon"><?= icon('receipt') ?></span>
      <span class="nav-label">Transactions</span>
    </a>
    <a href="<?= url('referrals.php') ?>" class="nav-item <?= $currentPage === 'referrals' ? 'is-active' : '' ?>">
      <span class="nav-icon"><?= icon('gift') ?></span>
      <span class="nav-label">Referrals</span>
      <span class="nav-badge badge-earn">EARN</span>
    </a>
    
    <!-- LEARNING -->
    <div class="nav-section">Learning</div>
    <a href="<?= url('tutorials.php') ?>" class="nav-item <?= $currentPage === 'tutorials' ? 'is-active' : '' ?>">
      <span class="nav-icon"><?= icon('graduation-cap') ?></span>
      <span class="nav-label">Tutorials</span>
    </a>
    <a href="<?= url('changelog.php') ?>" class="nav-item <?= $currentPage === 'changelog' ? 'is-active' : '' ?>">
      <span class="nav-icon"><?= icon('flag') ?></span>
      <span class="nav-label">Changelog</span>
    </a>
    
    <!-- ACCOUNT -->
    <div class="nav-section">Account</div>
    <a href="<?= url('notifications.php') ?>" class="nav-item <?= $currentPage === 'notifications' ? 'is-active' : '' ?>">
      <span class="nav-icon"><?= icon('bell') ?></span>
      <span class="nav-label">Notifications</span>
      <?php if ($_unreadCount > 0): ?><span class="nav-badge badge-count"><?= $_unreadCount ?></span><?php endif; ?>
    </a>
    <a href="<?= url('support.php') ?>" class="nav-item <?= $currentPage === 'support' ? 'is-active' : '' ?>">
      <span class="nav-icon"><?= icon('headphones') ?></span>
      <span class="nav-label">Support</span>
    </a>
    <a href="<?= url('settings.php') ?>" class="nav-item <?= $currentPage === 'settings' ? 'is-active' : '' ?>">
      <span class="nav-icon"><?= icon('settings') ?></span>
      <span class="nav-label">Settings</span>
    </a>
    
    <!-- ADMIN -->
    <?php if (is_admin()): ?>
      <div class="nav-section">Admin</div>
      <a href="<?= url('admin/') ?>" class="nav-item <?= str_starts_with($currentPage, 'admin.') ? 'is-active' : '' ?>">
        <span class="nav-icon"><?= icon('shield') ?></span>
        <span class="nav-label">Admin Panel</span>
      </a>
    <?php endif; ?>
  </nav>
  
  <div class="sidebar-user">
    <div class="avatar avatar-sm">
      <?php if ($_userAvatar): ?>
        <img src="<?= e($_userAvatar) ?>" alt="">
      <?php else: ?>
        <?= e($_userInitial) ?>
      <?php endif; ?>
    </div>
    <div class="sidebar-user-info">
      <div class="sidebar-user-name"><?= e($user['name']) ?></div>
      <div class="sidebar-user-email"><?= e($user['email']) ?></div>
    </div>
    <a href="<?= url('logout.php') ?>" class="sidebar-user-logout" title="Logout">
      <?= icon('log-out', 14) ?>
    </a>
  </div>
</aside>