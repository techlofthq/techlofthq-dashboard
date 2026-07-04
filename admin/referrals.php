<?php
$pageTitle = 'Referrals';
$currentSection = 'referrals';

require __DIR__ . '/includes/admin-header.php';

// Stats
$stats = $pdo->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status IN ('confirmed','rewarded') THEN 1 ELSE 0 END) as confirmed,
        COALESCE(SUM(bonus_credits), 0) as total_paid
    FROM referrals
")->fetch() ?: [];

// Top referrers
$topReferrers = $pdo->query("
    SELECT 
        u.id, u.name, u.email, u.avatar_url, u.referral_code,
        COUNT(r.id) as ref_count,
        SUM(CASE WHEN r.status IN ('confirmed','rewarded') THEN 1 ELSE 0 END) as confirmed_count,
        COALESCE(SUM(r.bonus_credits), 0) as total_earned
    FROM users u
    LEFT JOIN referrals r ON r.referrer_id = u.id
    WHERE u.deleted_at IS NULL
    GROUP BY u.id
    HAVING ref_count > 0
    ORDER BY confirmed_count DESC, ref_count DESC
    LIMIT 10
")->fetchAll();

// Recent referrals
$recentRefs = $pdo->query("
    SELECT r.*, 
           u1.name as referrer_name, u1.email as referrer_email,
           u2.name as referred_name, u2.email as referred_email
    FROM referrals r
    LEFT JOIN users u1 ON u1.id = r.referrer_id
    LEFT JOIN users u2 ON u2.id = r.referred_id
    ORDER BY r.signup_at DESC LIMIT 30
")->fetchAll();
?>

<?= ui_page_header('Referrals Program', 'Track and manage the referral system') ?>

<div class="stats">
  <?= ui_stat('Total Referrals', num((int)($stats['total'] ?? 0)), 'users', 'brand') ?>
  <?= ui_stat('Pending', num((int)($stats['pending'] ?? 0)), 'alert-circle', 'warning') ?>
  <?= ui_stat('Confirmed', num((int)($stats['confirmed'] ?? 0)), 'check-circle', 'success') ?>
  <?= ui_stat('Credits Paid Out', num((int)($stats['total_paid'] ?? 0)), 'coins', 'purple') ?>
</div>

<div style="display:grid; grid-template-columns:1fr 1fr; gap:20px;" class="admin-grid">
  
  <!-- Top Referrers -->
  <div class="card">
    <div class="card-header">
      <div class="card-title">🏆 Top Referrers</div>
    </div>
    
    <?php if (empty($topReferrers)): ?>
      <?= ui_empty('users', 'No referrals yet', 'When users start referring, top performers will appear here.') ?>
    <?php else: ?>
      <div class="data-list">
        <?php foreach ($topReferrers as $i => $ref): ?>
          <a href="user.php?id=<?= (int)$ref['id'] ?>" class="data-row" style="text-decoration:none;">
            <div style="font-weight:var(--weight-bold); color:<?= $i === 0 ? '#F59E0B' : ($i === 1 ? '#94A3B8' : ($i === 2 ? '#F97316' : 'var(--text-muted)')) ?>; width:24px;">
              #<?= $i + 1 ?>
            </div>
            <div class="avatar avatar-sm">
              <?php if (!empty($ref['avatar_url'])): ?>
                <img src="<?= e($ref['avatar_url']) ?>" alt="">
              <?php else: ?>
                <?= e(strtoupper(substr($ref['name'] ?? 'U', 0, 1))) ?>
              <?php endif; ?>
            </div>
            <div class="data-row-main">
              <div class="data-row-title" style="color:var(--text-primary);"><?= e($ref['name']) ?></div>
              <div class="data-row-sub">
                <?= num((int)$ref['ref_count']) ?> referrals · 
                <span style="color:var(--success);"><?= num((int)$ref['confirmed_count']) ?> confirmed</span>
              </div>
            </div>
            <div style="text-align:right;">
              <div style="font-weight:var(--weight-semibold); color:#a855f7;">
                +<?= num((int)$ref['total_earned']) ?>
              </div>
              <div style="font-size:var(--text-xs); color:var(--text-tertiary);">credits</div>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
  
  <!-- Settings Quick View -->
  <div class="card">
    <div class="card-header">
      <div class="card-title">⚙️ Program Settings</div>
      <a href="settings.php" class="btn btn-outline btn-xs">Edit</a>
    </div>
    
    <?php
      $enabled = (bool)setting('referral_enabled', 1);
      $bonus = (int)setting('referral_bonus_credits', 100);
      $signupBonus = (int)setting('referral_signup_bonus', 20);
      $minPurchase = (int)setting('referral_min_purchase_kobo', 300000);
    ?>
    
    <div class="data-list">
      <div class="data-row">
        <div class="icon-box icon-box-sm <?= $enabled ? 'icon-box-success' : '' ?>" style="<?= !$enabled ? 'background:var(--bg-hover); color:var(--text-muted);' : '' ?>">
          <?= icon('gift', 16) ?>
        </div>
        <div class="data-row-main">
          <div class="data-row-title">Program Status</div>
          <div class="data-row-sub">Enable or disable referral program</div>
        </div>
        <?= $enabled ? ui_badge('Enabled', 'success') : ui_badge('Disabled', 'neutral') ?>
      </div>
      
      <div class="data-row">
        <div class="icon-box icon-box-sm icon-box-brand"><?= icon('coins', 16) ?></div>
        <div class="data-row-main">
          <div class="data-row-title">Referrer Reward</div>
          <div class="data-row-sub">Credits when referral makes purchase</div>
        </div>
        <div style="font-weight:var(--weight-bold); color:#a855f7;"><?= num($bonus) ?></div>
      </div>
      
      <div class="data-row">
        <div class="icon-box icon-box-sm icon-box-success"><?= icon('user-plus', 16) ?></div>
        <div class="data-row-main">
          <div class="data-row-title">Signup Bonus</div>
          <div class="data-row-sub">Extra credits for referred user</div>
        </div>
        <div style="font-weight:var(--weight-bold); color:var(--success);"><?= num($signupBonus) ?></div>
      </div>
      
      <div class="data-row">
        <div class="icon-box icon-box-sm icon-box-warning"><?= icon('dollar-sign', 16) ?></div>
        <div class="data-row-main">
          <div class="data-row-title">Min Purchase</div>
          <div class="data-row-sub">Required to unlock bonus</div>
        </div>
        <div style="font-weight:var(--weight-bold);"><?= money($minPurchase) ?></div>
      </div>
    </div>
  </div>
</div>

<!-- Recent Referrals -->
<div class="card mt-3" style="padding:0;">
  <div class="card-header" style="padding:20px 24px; margin:0;">
    <div class="card-title">Recent Referrals</div>
  </div>
  
  <?php if (empty($recentRefs)): ?>
    <?= ui_empty('gift', 'No referrals yet', 'Referrals will appear here as users sign up via referral links.') ?>
  <?php else: ?>
    <div class="table-wrap desktop-only">
      <table class="table">
        <thead>
          <tr>
            <th>Referrer</th>
            <th>Referred User</th>
            <th>Status</th>
            <th>Bonus</th>
            <th>Signed Up</th>
            <th>Confirmed</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($recentRefs as $r): ?>
            <tr>
              <td>
                <a href="user.php?id=<?= (int)$r['referrer_id'] ?>" style="text-decoration:none;">
                  <div style="font-weight:var(--weight-semibold);"><?= e($r['referrer_name']) ?></div>
                  <div style="font-size:var(--text-xs); color:var(--text-tertiary);"><?= e($r['referrer_email']) ?></div>
                </a>
              </td>
              <td>
                <a href="user.php?id=<?= (int)$r['referred_id'] ?>" style="text-decoration:none;">
                  <div style="font-weight:var(--weight-semibold);"><?= e($r['referred_name']) ?></div>
                  <div style="font-size:var(--text-xs); color:var(--text-tertiary);"><?= e($r['referred_email']) ?></div>
                </a>
              </td>
              <td>
                <?php if (in_array($r['status'], ['confirmed', 'rewarded'])): ?>
                  <?= ui_badge('Confirmed', 'success') ?>
                <?php elseif ($r['status'] === 'rejected'): ?>
                  <?= ui_badge('Rejected', 'danger') ?>
                <?php else: ?>
                  <?= ui_badge('Pending', 'warning') ?>
                <?php endif; ?>
              </td>
              <td>
                <?php if ((int)$r['bonus_credits'] > 0): ?>
                  <span style="color:#a855f7; font-weight:var(--weight-semibold);">+<?= num((int)$r['bonus_credits']) ?></span>
                <?php else: ?>
                  <span style="color:var(--text-muted);">—</span>
                <?php endif; ?>
              </td>
              <td style="color:var(--text-tertiary); font-size:var(--text-sm);"><?= time_ago($r['signup_at']) ?></td>
              <td style="color:var(--text-tertiary); font-size:var(--text-sm);"><?= $r['confirmed_at'] ? time_ago($r['confirmed_at']) : '—' ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    
    <div class="mobile-only" style="padding:12px;">
      <div class="data-list">
        <?php foreach ($recentRefs as $r): ?>
          <div class="data-row" style="flex-direction:column; align-items:stretch; gap:8px;">
            <div style="display:flex; justify-content:space-between; align-items:center;">
              <div style="font-size:var(--text-xs); color:var(--text-tertiary);">Referrer</div>
              <?php if (in_array($r['status'], ['confirmed', 'rewarded'])): ?>
                <?= ui_badge('Confirmed', 'success') ?>
              <?php else: ?>
                <?= ui_badge('Pending', 'warning') ?>
              <?php endif; ?>
            </div>
            <div style="font-weight:var(--weight-semibold);"><?= e($r['referrer_name']) ?></div>
            
            <div style="font-size:var(--text-xs); color:var(--text-tertiary); padding-top:8px; border-top:1px solid var(--border);">Referred</div>
            <div style="font-weight:var(--weight-semibold);"><?= e($r['referred_name']) ?></div>
            
            <div style="display:flex; justify-content:space-between; font-size:var(--text-xs); color:var(--text-tertiary);">
              <span><?= time_ago($r['signup_at']) ?></span>
              <?php if ((int)$r['bonus_credits'] > 0): ?>
                <span style="color:#a855f7; font-weight:var(--weight-semibold);">+<?= num((int)$r['bonus_credits']) ?> credits</span>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>
</div>

<style>
.desktop-only { display: block; }
.mobile-only { display: none; }
@media (max-width: 900px) {
  .desktop-only { display: none; }
  .mobile-only { display: block; }
  .admin-grid { grid-template-columns: 1fr !important; }
}
</style>

<?php require __DIR__ . '/includes/admin-footer.php'; ?>