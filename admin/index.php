<?php
$pageTitle = 'Admin Overview';
$currentSection = 'overview';

require __DIR__ . '/includes/admin-header.php';

// ==================== METRICS ====================

$userStats = $pdo->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN DATE(created_at) = CURDATE() THEN 1 ELSE 0 END) as today,
        SUM(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 1 ELSE 0 END) as week,
        SUM(CASE WHEN is_active = 1 AND deleted_at IS NULL THEN 1 ELSE 0 END) as active,
        SUM(CASE WHEN role IN ('admin','super_admin') THEN 1 ELSE 0 END) as admins
    FROM users
")->fetch() ?: [];

$revStats = $pdo->query("
    SELECT 
        COALESCE(SUM(CASE WHEN status = 'success' THEN amount_ngn_kobo ELSE 0 END), 0) as total,
        COALESCE(SUM(CASE WHEN status = 'success' AND DATE(paid_at) = CURDATE() THEN amount_ngn_kobo ELSE 0 END), 0) as today,
        COALESCE(SUM(CASE WHEN status = 'success' AND paid_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN amount_ngn_kobo ELSE 0 END), 0) as week,
        COALESCE(SUM(CASE WHEN status = 'success' AND paid_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN amount_ngn_kobo ELSE 0 END), 0) as month,
        COUNT(CASE WHEN status = 'success' THEN 1 END) as success_count,
        COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_count
    FROM payments
")->fetch() ?: [];

$usageStats = $pdo->query("
    SELECT 
        COUNT(*) as total_sessions,
        COUNT(CASE WHEN status = 'started' THEN 1 END) as active_sessions,
        COALESCE(SUM(credits_charged), 0) as total_credits_used,
        COALESCE(SUM(duration_ms) / 1000, 0) as total_seconds
    FROM tool_usage
")->fetch() ?: [];

$creditsStats = $pdo->query("
    SELECT COALESCE(SUM(credits + bonus_credits), 0) as total_sold
    FROM payments WHERE status = 'success'
")->fetch() ?: [];

$supportStats = $pdo->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'open' THEN 1 ELSE 0 END) as open,
        SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
        SUM(CASE WHEN priority = 'urgent' AND status NOT IN ('resolved','closed') THEN 1 ELSE 0 END) as urgent
    FROM support_tickets
")->fetch() ?: [];

// Safe accessors
$totalUsers      = (int)($userStats['total'] ?? 0);
$todayUsers      = (int)($userStats['today'] ?? 0);
$weekUsers       = (int)($userStats['week'] ?? 0);
$activeUsers     = (int)($userStats['active'] ?? 0);
$adminCount      = (int)($userStats['admins'] ?? 0);

$totalRevenue    = (int)($revStats['total'] ?? 0);
$todayRevenue    = (int)($revStats['today'] ?? 0);
$weekRevenue     = (int)($revStats['week'] ?? 0);
$monthRevenue    = (int)($revStats['month'] ?? 0);
$successCount    = (int)($revStats['success_count'] ?? 0);
$pendingCount    = (int)($revStats['pending_count'] ?? 0);

$totalSessions   = (int)($usageStats['total_sessions'] ?? 0);
$activeSessions  = (int)($usageStats['active_sessions'] ?? 0);
$totalCreditsUsed= (int)($usageStats['total_credits_used'] ?? 0);
$totalSeconds    = (int)($usageStats['total_seconds'] ?? 0);

$creditsSold     = (int)($creditsStats['total_sold'] ?? 0);

$openTickets     = (int)($supportStats['open'] ?? 0);
$urgentTickets   = (int)($supportStats['urgent'] ?? 0);

$usagePercent = $creditsSold > 0 ? round(($totalCreditsUsed / $creditsSold) * 100, 1) : 0;

// Recent activity
$recentUsers = $pdo->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 5")->fetchAll();

$recentPayments = $pdo->query("
    SELECT p.*, u.name as user_name, u.email as user_email, pk.name as package_name
    FROM payments p
    LEFT JOIN users u ON u.id = p.user_id
    LEFT JOIN credit_packages pk ON pk.id = p.package_id
    ORDER BY p.created_at DESC LIMIT 5
")->fetchAll();
?>

<?= ui_page_header('Admin Overview', 'Real-time business metrics and activity') ?>

<!-- Revenue Hero -->
<div class="card mb-3" style="background:linear-gradient(135deg, rgba(168,85,247,0.15), rgba(34,211,238,0.08)); border-color:#a855f7;">
  <div style="display:grid; grid-template-columns:1fr 1fr; gap:32px;" class="hero-metrics">
    <div>
      <div style="font-size:var(--text-xs); color:var(--text-tertiary); text-transform:uppercase; letter-spacing:var(--tracking-wide); font-weight:var(--weight-semibold);">Total Revenue</div>
      <div style="font-size:var(--text-5xl); font-weight:var(--weight-extra); color:#a855f7; margin:4px 0; line-height:1;">
        <?= money($totalRevenue) ?>
      </div>
      <div style="display:flex; gap:16px; color:var(--text-secondary); font-size:var(--text-sm); margin-top:8px; flex-wrap:wrap;">
        <div>Today: <strong style="color:var(--success);"><?= money($todayRevenue) ?></strong></div>
        <div>7d: <strong><?= money($weekRevenue) ?></strong></div>
        <div>30d: <strong><?= money($monthRevenue) ?></strong></div>
      </div>
    </div>
    <div>
      <div style="font-size:var(--text-xs); color:var(--text-tertiary); text-transform:uppercase; letter-spacing:var(--tracking-wide); font-weight:var(--weight-semibold);">Total Users</div>
      <div style="font-size:var(--text-5xl); font-weight:var(--weight-extra); color:var(--text-primary); margin:4px 0; line-height:1;">
        <?= num($totalUsers) ?>
      </div>
      <div style="display:flex; gap:16px; color:var(--text-secondary); font-size:var(--text-sm); margin-top:8px; flex-wrap:wrap;">
        <div>Today: <strong style="color:var(--success);">+<?= num($todayUsers) ?></strong></div>
        <div>7d: <strong>+<?= num($weekUsers) ?></strong></div>
        <div>Admins: <strong><?= num($adminCount) ?></strong></div>
      </div>
    </div>
  </div>
</div>

<!-- Stats -->
<div class="stats">
  <?php
    $activeText = $activeSessions > 0 ? $activeSessions . ' active now' : '';
    echo ui_stat('AI Sessions', num($totalSessions), 'video', 'orange', $activeText);
    echo ui_stat('Compute Time', seconds_to_human($totalSeconds), 'activity', 'brand');
    echo ui_stat('Credits Sold', num($creditsSold), 'coins', 'success');
    
    $usageText = $creditsSold > 0 ? $usagePercent . '% of sold' : '';
    echo ui_stat('Credits Used', num($totalCreditsUsed), 'zap', 'purple', $usageText);
  ?>
</div>

<!-- Quick Actions Grid -->
<div class="card mb-3">
  <div class="card-header">
    <div class="card-title">Admin Tools</div>
  </div>
  
  <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(160px, 1fr)); gap:14px;">
    <a href="users.php" class="card card-hover" style="text-decoration:none; padding:20px; text-align:center; border:1px solid var(--border);">
      <div class="icon-box icon-box-brand" style="margin:0 auto 10px;"><?= icon('users', 24) ?></div>
      <div style="font-weight:var(--weight-semibold); color:var(--text-primary);">Users</div>
      <div style="font-size:var(--text-xs); color:var(--text-tertiary); margin-top:2px;"><?= num($activeUsers) ?> active</div>
    </a>
    
    <a href="payments.php" class="card card-hover" style="text-decoration:none; padding:20px; text-align:center; border:1px solid var(--border);">
      <div class="icon-box icon-box-success" style="margin:0 auto 10px;"><?= icon('receipt', 24) ?></div>
      <div style="font-weight:var(--weight-semibold); color:var(--text-primary);">Payments</div>
      <div style="font-size:var(--text-xs); color:var(--text-tertiary); margin-top:2px;"><?= num($pendingCount) ?> pending</div>
    </a>
    
    <a href="tickets.php" class="card card-hover" style="text-decoration:none; padding:20px; text-align:center; border:1px solid var(--border);">
      <div class="icon-box icon-box-warning" style="margin:0 auto 10px;"><?= icon('headphones', 24) ?></div>
      <div style="font-weight:var(--weight-semibold); color:var(--text-primary);">Support</div>
      <div style="font-size:var(--text-xs); color:var(--text-tertiary); margin-top:2px;">
        <?= num($openTickets) ?> open
        <?php if ($urgentTickets > 0): ?>
          · <span style="color:var(--danger); font-weight:600;"><?= $urgentTickets ?> urgent</span>
        <?php endif; ?>
      </div>
    </a>
    
    <a href="tutorials.php" class="card card-hover" style="text-decoration:none; padding:20px; text-align:center; border:1px solid var(--border);">
      <div class="icon-box icon-box-purple" style="margin:0 auto 10px;"><?= icon('graduation-cap', 24) ?></div>
      <div style="font-weight:var(--weight-semibold); color:var(--text-primary);">Tutorials</div>
      <div style="font-size:var(--text-xs); color:var(--text-tertiary); margin-top:2px;">Manage content</div>
    </a>
    
    <a href="tools.php" class="card card-hover" style="text-decoration:none; padding:20px; text-align:center; border:1px solid var(--border);">
      <div class="icon-box icon-box-orange" style="margin:0 auto 10px;"><?= icon('zap', 24) ?></div>
      <div style="font-weight:var(--weight-semibold); color:var(--text-primary);">AI Tools</div>
      <div style="font-size:var(--text-xs); color:var(--text-tertiary); margin-top:2px;">Configure</div>
    </a>
    
    <a href="branding.php" class="card card-hover" style="text-decoration:none; padding:20px; text-align:center; border:1px solid var(--border);">
      <div class="icon-box icon-box-info" style="margin:0 auto 10px;"><?= icon('image', 24) ?></div>
      <div style="font-weight:var(--weight-semibold); color:var(--text-primary);">Branding</div>
      <div style="font-size:var(--text-xs); color:var(--text-tertiary); margin-top:2px;">Colors, logo</div>
    </a>
    
    <a href="api-keys.php" class="card card-hover" style="text-decoration:none; padding:20px; text-align:center; border:1px solid var(--border);">
      <div class="icon-box icon-box-danger" style="margin:0 auto 10px;"><?= icon('key', 24) ?></div>
      <div style="font-weight:var(--weight-semibold); color:var(--text-primary);">API Keys</div>
      <div style="font-size:var(--text-xs); color:var(--text-tertiary); margin-top:2px;">Providers</div>
    </a>
    
    <a href="settings.php" class="card card-hover" style="text-decoration:none; padding:20px; text-align:center; border:1px solid var(--border);">
      <div class="icon-box" style="margin:0 auto 10px; background:var(--bg-hover); color:var(--text-secondary);"><?= icon('settings', 24) ?></div>
      <div style="font-weight:var(--weight-semibold); color:var(--text-primary);">Settings</div>
      <div style="font-size:var(--text-xs); color:var(--text-tertiary); margin-top:2px;">System</div>
    </a>
  </div>
</div>

<!-- Recent Activity Grid -->
<div style="display:grid; grid-template-columns:1fr 1fr; gap:20px;" class="activity-grid">
  
  <!-- Recent Signups -->
  <div class="card">
    <div class="card-header">
      <div class="card-title">Recent Signups</div>
      <a href="users.php" class="btn btn-ghost btn-xs">View all</a>
    </div>
    
    <?php if (empty($recentUsers)): ?>
      <?= ui_empty('users', 'No users yet', '') ?>
    <?php else: ?>
      <div class="data-list">
        <?php foreach ($recentUsers as $u): ?>
          <a href="user.php?id=<?= (int)$u['id'] ?>" class="data-row" style="text-decoration:none;">
            <div class="avatar avatar-sm">
              <?php if (!empty($u['avatar_url'])): ?>
                <img src="<?= e($u['avatar_url']) ?>" alt="">
              <?php else: ?>
                <?= e(strtoupper(substr($u['name'] ?? 'U', 0, 1))) ?>
              <?php endif; ?>
            </div>
            <div class="data-row-main">
              <div class="data-row-title">
                <?= e($u['name'] ?? 'Unknown') ?>
                <?php if (($u['role'] ?? '') === 'super_admin'): ?>
                  <?= ui_badge('SUPER', 'purple') ?>
                <?php elseif (($u['role'] ?? '') === 'admin'): ?>
                  <?= ui_badge('ADMIN', 'purple') ?>
                <?php endif; ?>
              </div>
              <div class="data-row-sub"><?= e($u['email'] ?? '') ?></div>
            </div>
            <div style="text-align:right; font-size:var(--text-xs); color:var(--text-tertiary);">
              <?= time_ago($u['created_at']) ?>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
  
  <!-- Recent Payments -->
  <div class="card">
    <div class="card-header">
      <div class="card-title">Recent Payments</div>
      <a href="payments.php" class="btn btn-ghost btn-xs">View all</a>
    </div>
    
    <?php if (empty($recentPayments)): ?>
      <?= ui_empty('receipt', 'No payments yet', '') ?>
    <?php else: ?>
      <div class="data-list">
        <?php foreach ($recentPayments as $p): ?>
          <div class="data-row">
            <div class="icon-box icon-box-sm icon-box-success">
              <?= icon('credit-card', 16) ?>
            </div>
            <div class="data-row-main">
              <div class="data-row-title"><?= e($p['user_name'] ?? 'Unknown') ?></div>
              <div class="data-row-sub"><?= e($p['package_name'] ?? '—') ?> · <?= time_ago($p['created_at']) ?></div>
            </div>
            <div style="text-align:right;">
              <div style="font-weight:var(--weight-semibold); color:#a855f7;"><?= money((int)$p['amount_ngn_kobo']) ?></div>
              <div style="margin-top:2px;"><?= ui_status_badge($p['status']) ?></div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<style>
@media (max-width: 900px) {
  .hero-metrics, .activity-grid { grid-template-columns: 1fr !important; }
}
</style>

<?php require __DIR__ . '/includes/admin-footer.php'; ?>