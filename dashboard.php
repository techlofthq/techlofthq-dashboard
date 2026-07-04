<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/settings.php';
require_once __DIR__ . '/includes/tools.php';
require_once __DIR__ . '/includes/ui.php';

Auth::require();
$user = auth();

$pageTitle = 'Dashboard';
$currentPage = 'dashboard';

// ==================== FETCH STATS ====================

// Tool usage stats
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_sessions,
        COALESCE(SUM(credits_charged), 0) as total_credits_used,
        COUNT(DISTINCT tool_id) as tools_used
    FROM tool_usage 
    WHERE user_id = ? AND status = 'completed'
");
$stmt->execute([$user['id']]);
$usageStats = $stmt->fetch() ?: [];

$totalSessions = (int)($usageStats['total_sessions'] ?? 0);
$totalCreditsUsed = (int)($usageStats['total_credits_used'] ?? 0);
$toolsUsed = (int)($usageStats['tools_used'] ?? 0);

// Payment stats
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_purchases,
        COALESCE(SUM(credits), 0) as total_credits_bought,
        COALESCE(SUM(amount_ngn_kobo), 0) as total_spent_kobo
    FROM payments 
    WHERE user_id = ? AND status = 'success'
");
$stmt->execute([$user['id']]);
$paymentStats = $stmt->fetch() ?: [];

$totalPurchases = (int)($paymentStats['total_purchases'] ?? 0);
$totalCreditsBought = (int)($paymentStats['total_credits_bought'] ?? 0);
$totalSpentKobo = (int)($paymentStats['total_spent_kobo'] ?? 0);

// Referral stats
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_referrals,
        SUM(CASE WHEN status IN ('confirmed','rewarded') THEN 1 ELSE 0 END) as confirmed_referrals,
        COALESCE(SUM(bonus_credits), 0) as referral_earnings
    FROM referrals 
    WHERE referrer_id = ?
");
$stmt->execute([$user['id']]);
$refStats = $stmt->fetch() ?: [];

$totalReferrals = (int)($refStats['total_referrals'] ?? 0);
$refEarnings = (int)($refStats['referral_earnings'] ?? 0);

// Recent activity
$stmt = $pdo->prepare("
    SELECT tu.*, t.name as tool_name, t.icon as tool_icon, t.color as tool_color
    FROM tool_usage tu
    LEFT JOIN tools t ON t.id = tu.tool_id
    WHERE tu.user_id = ? 
    ORDER BY tu.started_at DESC LIMIT 5
");
$stmt->execute([$user['id']]);
$recentUsage = $stmt->fetchAll();

// Recent payments
$stmt = $pdo->prepare("
    SELECT p.*, pk.name as package_name, pk.icon as package_icon
    FROM payments p
    LEFT JOIN credit_packages pk ON pk.id = p.package_id
    WHERE p.user_id = ? 
    ORDER BY p.created_at DESC LIMIT 3
");
$stmt->execute([$user['id']]);
$recentPayments = $stmt->fetchAll();

// Usage percentage
$usagePercent = $totalCreditsBought > 0 
    ? min(100, round(($totalCreditsUsed / $totalCreditsBought) * 100)) 
    : 0;

// Active tools for quick launcher
$activeTools = array_slice(Tools::active(), 0, 4);

// Referral link
$refCode = $user['referral_code'] ?: 'TL' . str_pad($user['id'], 6, '0', STR_PAD_LEFT);
$refLink = 'https://dashboard.techlofthq.com/v2/?ref=' . $refCode;

$flashSuccess = flash('success');
$flashError = flash('error');

require __DIR__ . '/includes/layout/header.php';
?>

<!-- HERO WELCOME CARD -->
<div class="hero">
  <div class="hero-content">
    <div class="avatar avatar-xl avatar-online">
      <?= $user['avatar_url'] ? '<img src="' . e($user['avatar_url']) . '" alt="">' : e(strtoupper(substr($user['name'], 0, 1))) ?>
    </div>
    <div>
      <h1 style="font-size:var(--text-2xl); margin-bottom:4px;">Hi, <?= e(explode(' ', $user['name'])[0]) ?> 👋</h1>
      <p style="color:var(--text-secondary); font-size:var(--text-base);">
        <?php if ($totalCreditsBought === 0): ?>
          Welcome! You have <strong style="color:var(--brand);"><?= num($user['credits']) ?> free credits</strong> to start creating.
        <?php else: ?>
          Ready to create something amazing today?
        <?php endif; ?>
      </p>
    </div>
  </div>
  
  <div class="hero-actions">
    <a href="<?= url('tutorials.php') ?>" class="btn btn-secondary">
      <?= icon('play-circle', 16) ?> Tutorials
    </a>
    <a href="<?= url('billing.php') ?>" class="btn btn-primary">
      <?= icon('zap', 16) ?> Add Credits
    </a>
  </div>
</div>

<?php if ($flashSuccess): ?>
  <?= ui_alert($flashSuccess, 'success') ?>
<?php endif; ?>
<?php if ($flashError): ?>
  <?= ui_alert($flashError, 'danger') ?>
<?php endif; ?>

<!-- STATS -->
<div class="stats">
  <?= ui_stat(
    'Available Credits',
    num($user['credits']),
    'coins',
    $user['credits'] > 50 ? 'brand' : 'warning'
  ) ?>
  
  <?= ui_stat(
    'Total Sessions',
    num($totalSessions),
    'video',
    'orange'
  ) ?>
  
  <?= ui_stat(
    'Credits Purchased',
    num($totalCreditsBought),
    'shopping-bag',
    'success'
  ) ?>
  
  <?= ui_stat(
    'Referral Earnings',
    num($refEarnings),
    'gift',
    'purple',
    $totalReferrals > 0 ? $totalReferrals . ' referrals' : ''
  ) ?>
</div>

<!-- USAGE PROGRESS -->
<div class="card mb-3">
  <div class="card-header">
    <div style="display:flex; align-items:center; gap:12px;">
      <div class="icon-box icon-box-brand"><?= icon('bar-chart-3') ?></div>
      <div>
        <div class="card-title">Credit Usage</div>
        <div class="card-subtitle">Track your spending vs credits purchased</div>
      </div>
    </div>
    <a href="<?= url('transactions.php') ?>" class="btn btn-outline btn-sm">
      <?= icon('trending-up', 14) ?> View Details
    </a>
  </div>
  
  <div style="display:flex; justify-content:space-between; align-items:baseline; margin-bottom:12px;">
    <div style="font-size:var(--text-4xl); font-weight:var(--weight-extra); line-height:1;"><?= $usagePercent ?>%</div>
    <div style="color:var(--text-secondary); font-size:var(--text-sm); text-align:right;">
      <?php if ($totalCreditsBought > 0): ?>
        <strong style="color:var(--text-primary);"><?= num($totalCreditsUsed) ?></strong> of <strong style="color:var(--text-primary);"><?= num($totalCreditsBought) ?></strong> credits used
      <?php else: ?>
        No usage data yet
      <?php endif; ?>
    </div>
  </div>
  
  <div style="height:8px; background:var(--bg-surface); border-radius:var(--radius-full); overflow:hidden; margin-bottom:20px;">
    <div style="height:100%; width:<?= $usagePercent ?>%; background:linear-gradient(90deg, var(--brand), var(--accent-purple)); border-radius:var(--radius-full); transition:width 0.5s;"></div>
  </div>
  
  <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(140px, 1fr)); gap:16px; padding-top:16px; border-top:1px solid var(--border);">
    <div>
      <div style="font-size:var(--text-xs); color:var(--text-tertiary); text-transform:uppercase; letter-spacing:0.5px; font-weight:600;">Used</div>
      <div style="font-size:var(--text-lg); font-weight:var(--weight-bold); margin-top:2px;"><?= num($totalCreditsUsed) ?></div>
    </div>
    <div>
      <div style="font-size:var(--text-xs); color:var(--text-tertiary); text-transform:uppercase; letter-spacing:0.5px; font-weight:600;">Remaining</div>
      <div style="font-size:var(--text-lg); font-weight:var(--weight-bold); color:<?= $user['credits'] > 50 ? 'var(--success)' : 'var(--danger)' ?>; margin-top:2px;"><?= num($user['credits']) ?></div>
    </div>
    <div>
      <div style="font-size:var(--text-xs); color:var(--text-tertiary); text-transform:uppercase; letter-spacing:0.5px; font-weight:600;">Purchased</div>
      <div style="font-size:var(--text-lg); font-weight:var(--weight-bold); margin-top:2px;"><?= num($totalCreditsBought) ?></div>
    </div>
    <div>
      <div style="font-size:var(--text-xs); color:var(--text-tertiary); text-transform:uppercase; letter-spacing:0.5px; font-weight:600;">Total Spent</div>
      <div style="font-size:var(--text-lg); font-weight:var(--weight-bold); margin-top:2px;"><?= money($totalSpentKobo) ?></div>
    </div>
  </div>
</div>

<!-- QUICK LAUNCHER: AI TOOLS -->
<div class="card mb-3">
  <div class="card-header">
    <div>
      <div class="card-title">AI Studio</div>
      <div class="card-subtitle">Launch a creative tool</div>
    </div>
    <a href="<?= url('tools.php') ?>" class="btn btn-ghost btn-sm">
      View All <?= icon('arrow-right', 14) ?>
    </a>
  </div>
  
  <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:14px;">
    <?php foreach (Tools::all() as $tool): ?>
      <?php
        $isActive = $tool['status'] === 'active';
        $href = $isActive ? url(ltrim($tool['page_url'], '/') . '.php') : '#';
        $iconColor = $tool['color'] ?? '#22D3EE';
      ?>
      <a href="<?= e($href) ?>" 
         class="card <?= $isActive ? 'card-hover' : '' ?>" 
         style="text-decoration:none; padding:20px; display:flex; align-items:flex-start; gap:14px; <?= !$isActive ? 'opacity:0.6; cursor:not-allowed;' : '' ?>"
         <?= !$isActive ? 'onclick="return false;"' : '' ?>>
        <div class="icon-box icon-box-brand" style="background:<?= e($iconColor) ?>22; color:<?= e($iconColor) ?>;">
          <?= icon($tool['icon'] ?? 'zap') ?>
        </div>
        <div style="flex:1; min-width:0;">
          <div style="display:flex; align-items:center; gap:6px;">
            <div style="font-weight:var(--weight-semibold); color:var(--text-primary); font-size:var(--text-md);">
              <?= e($tool['name']) ?>
            </div>
            <?php if ($tool['status'] === 'coming_soon'): ?>
              <span class="badge badge-warning" style="font-size:9px; padding:1px 5px;">SOON</span>
            <?php elseif ($tool['status'] === 'beta'): ?>
              <span class="badge badge-purple" style="font-size:9px; padding:1px 5px;">BETA</span>
            <?php endif; ?>
          </div>
          <div style="font-size:var(--text-xs); color:var(--text-tertiary); margin-top:2px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">
            <?= e($tool['tagline']) ?>
          </div>
          <?php if ($isActive && $tool['credits_per_unit']): ?>
            <div style="font-size:var(--text-xs); color:var(--brand); margin-top:6px; font-weight:600;">
              <?= $tool['credits_per_unit'] ?> credits/<?= e($tool['credit_unit_label']) ?>
            </div>
          <?php endif; ?>
        </div>
      </a>
    <?php endforeach; ?>
  </div>
</div>

<!-- REFERRAL PROMO STRIP -->
<?php if (setting('referral_enabled', 1)): ?>
  <?php $bonus = (int)setting('referral_bonus_credits', 100); ?>
  <div class="card mb-3" style="background:linear-gradient(135deg, rgba(168,85,247,0.1), rgba(34,211,238,0.1)); border-color:var(--accent-purple);">
    <div style="display:flex; align-items:center; gap:16px; flex-wrap:wrap;">
      <div class="icon-box icon-box-purple icon-box-lg"><?= icon('gift', 24) ?></div>
      <div style="flex:1; min-width:200px;">
        <div style="font-size:var(--text-lg); font-weight:var(--weight-bold); color:var(--text-primary); margin-bottom:2px;">
          Invite friends, earn <?= $bonus ?> credits
        </div>
        <div style="font-size:var(--text-sm); color:var(--text-secondary);">
          For every friend who signs up and makes their first purchase, you get bonus credits.
        </div>
      </div>
      <div style="display:flex; gap:8px;">
        <button class="btn btn-outline btn-sm" data-copy="<?= e($refLink) ?>">
          <?= icon('copy', 14) ?> Copy Link
        </button>
        <a href="<?= url('referrals.php') ?>" class="btn btn-primary btn-sm">
          View Program <?= icon('arrow-right', 14) ?>
        </a>
      </div>
    </div>
  </div>
<?php endif; ?>

<!-- RECENT ACTIVITY -->
<div class="stats" style="grid-template-columns:1fr 1fr;">
  
  <!-- Recent Sessions -->
  <div class="card">
    <div class="card-header">
      <div class="card-title">Recent Sessions</div>
      <a href="<?= url('activity.php') ?>" class="btn btn-ghost btn-xs">View all</a>
    </div>
    
    <?php if (empty($recentUsage)): ?>
      <?= ui_empty('activity', 'No sessions yet', 'Try an AI tool to see your activity here.', '<a href="' . url('tools.php') . '" class="btn btn-primary btn-sm">' . icon('zap', 14) . ' Explore Tools</a>') ?>
    <?php else: ?>
      <div class="data-list">
        <?php foreach ($recentUsage as $usage): ?>
          <div class="data-row">
            <div class="icon-box icon-box-sm icon-box-brand" style="background:<?= e($usage['tool_color'] ?? '#22D3EE') ?>22; color:<?= e($usage['tool_color'] ?? '#22D3EE') ?>;">
              <?= icon($usage['tool_icon'] ?? 'zap', 16) ?>
            </div>
            <div class="data-row-main">
              <div class="data-row-title"><?= e($usage['tool_name'] ?? 'Unknown Tool') ?></div>
              <div class="data-row-sub">
                <?= time_ago($usage['started_at']) ?>
                <?php if ($usage['duration_ms']): ?> · <?= round($usage['duration_ms']/1000, 1) ?>s<?php endif; ?>
              </div>
            </div>
            <div style="text-align:right;">
              <?= ui_status_badge($usage['status']) ?>
              <div style="font-size:var(--text-xs); color:var(--text-muted); margin-top:4px;">
                <?= num($usage['credits_charged']) ?> credits
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
  
  <!-- Recent Purchases -->
  <div class="card">
    <div class="card-header">
      <div class="card-title">Recent Purchases</div>
      <a href="<?= url('transactions.php') ?>" class="btn btn-ghost btn-xs">View all</a>
    </div>
    
    <?php if (empty($recentPayments)): ?>
      <?= ui_empty('shopping-bag', 'No purchases yet', 'Buy your first credit pack to unlock more AI power.', '<a href="' . url('billing.php') . '" class="btn btn-primary btn-sm">' . icon('zap', 14) . ' Buy Credits</a>') ?>
    <?php else: ?>
      <div class="data-list">
        <?php foreach ($recentPayments as $payment): ?>
          <div class="data-row">
            <div class="icon-box icon-box-sm icon-box-success">
              <?= icon('credit-card', 16) ?>
            </div>
            <div class="data-row-main">
              <div class="data-row-title"><?= e($payment['package_name'] ?? 'Credits') ?></div>
              <div class="data-row-sub"><?= time_ago($payment['created_at']) ?> · <?= num($payment['credits']) ?> credits</div>
            </div>
            <div style="text-align:right;">
              <div style="font-weight:var(--weight-semibold); color:var(--brand); font-size:var(--text-sm);">
                <?= money($payment['amount_ngn_kobo']) ?>
              </div>
              <div style="margin-top:4px;"><?= ui_status_badge($payment['status']) ?></div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<style>
@media (max-width: 900px) {
  .stats[style*="grid-template-columns:1fr 1fr"] {
    grid-template-columns: 1fr !important;
  }
}
</style>

<?php require __DIR__ . '/includes/layout/footer.php'; ?>