<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/settings.php';
require_once __DIR__ . '/includes/ui.php';

Auth::require();
$user = auth();

$pageTitle = 'Referrals';
$currentPage = 'referrals';

// Ensure user has a referral code
if (empty($user['referral_code'])) {
    $newCode = 'TL' . str_pad($user['id'], 6, '0', STR_PAD_LEFT);
    $pdo->prepare("UPDATE users SET referral_code = ? WHERE id = ?")->execute([$newCode, $user['id']]);
    $user['referral_code'] = $newCode;
}

$refCode = $user['referral_code'];
$refLink = 'https://dashboard.techlofthq.com/v2/?ref=' . $refCode;

// Referral stats
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_referrals,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status IN ('confirmed','rewarded') THEN 1 ELSE 0 END) as confirmed,
        COALESCE(SUM(bonus_credits), 0) as total_earned
    FROM referrals WHERE referrer_id = ?
");
$stmt->execute([$user['id']]);
$stats = $stmt->fetch() ?: [];

$total     = (int)($stats['total_referrals'] ?? 0);
$pending   = (int)($stats['pending'] ?? 0);
$confirmed = (int)($stats['confirmed'] ?? 0);
$earned    = (int)($stats['total_earned'] ?? 0);

// Recent referrals
$stmt = $pdo->prepare("
    SELECT r.*, u.name, u.email, u.avatar_url
    FROM referrals r
    LEFT JOIN users u ON u.id = r.referred_id
    WHERE r.referrer_id = ?
    ORDER BY r.signup_at DESC LIMIT 20
");
$stmt->execute([$user['id']]);
$referrals = $stmt->fetchAll();

// Settings
$bonusCredits = (int)setting('referral_bonus_credits', 100);
$signupBonus  = (int)setting('referral_signup_bonus', 20);
$minPurchase  = (int)setting('referral_min_purchase_kobo', 300000);

require __DIR__ . '/includes/layout/header.php';
?>

<?= ui_page_header(
    'Referrals',
    "Invite friends and earn $bonusCredits credits per successful referral"
) ?>

<!-- HERO: SHARE LINK -->
<div class="card mb-3" style="background:linear-gradient(135deg, rgba(168,85,247,0.12), rgba(34,211,238,0.08)); border-color:var(--accent-purple);">
  <div style="display:flex; align-items:center; gap:16px; margin-bottom:24px; flex-wrap:wrap;">
    <div class="icon-box icon-box-xl icon-box-purple"><?= icon('gift', 28) ?></div>
    <div style="flex:1; min-width:200px;">
      <h2 style="font-size:var(--text-xl); margin-bottom:4px;">Your Referral Link</h2>
      <p style="color:var(--text-secondary); font-size:var(--text-sm);">
        Share with friends. When they sign up and make their first purchase, you both benefit.
      </p>
    </div>
  </div>
  
  <div style="display:flex; gap:8px; margin-bottom:16px; flex-wrap:wrap;">
    <input type="text" class="input" id="refLinkInput" value="<?= e($refLink) ?>" readonly style="font-family:var(--font-mono); font-size:var(--text-sm); flex:1; min-width:250px;">
    <button class="btn btn-primary" data-copy="<?= e($refLink) ?>">
      <?= icon('copy', 16) ?> Copy Link
    </button>
  </div>
  
  <div style="background:var(--bg-surface); border-radius:var(--radius); padding:16px; margin-bottom:16px;">
    <div style="font-size:var(--text-xs); color:var(--text-tertiary); text-transform:uppercase; letter-spacing:var(--tracking-wide); font-weight:var(--weight-semibold); margin-bottom:6px;">
      Your Referral Code
    </div>
    <div style="font-size:var(--text-3xl); font-weight:var(--weight-bold); color:var(--brand); font-family:var(--font-mono); letter-spacing:2px;">
      <?= e($refCode) ?>
    </div>
  </div>
  
  <!-- Share buttons -->
  <div style="display:flex; gap:8px; flex-wrap:wrap;">
    <a href="https://wa.me/?text=<?= urlencode('Join me on Tech Loft HQ — real-time AI video tools! ' . $refLink) ?>" target="_blank" class="btn btn-outline btn-sm">
      💬 WhatsApp
    </a>
    <a href="https://twitter.com/intent/tweet?text=<?= urlencode('Check out Tech Loft HQ for real-time AI video transformation! ' . $refLink) ?>" target="_blank" class="btn btn-outline btn-sm">
      𝕏 Twitter
    </a>
    <a href="https://www.facebook.com/sharer/sharer.php?u=<?= urlencode($refLink) ?>" target="_blank" class="btn btn-outline btn-sm">
      📘 Facebook
    </a>
    <a href="https://t.me/share/url?url=<?= urlencode($refLink) ?>&text=<?= urlencode('Join me on Tech Loft HQ!') ?>" target="_blank" class="btn btn-outline btn-sm">
      ✈️ Telegram
    </a>
    <a href="mailto:?subject=<?= urlencode('Join Tech Loft HQ') ?>&body=<?= urlencode("Check out this AI platform: $refLink") ?>" class="btn btn-outline btn-sm">
      ✉️ Email
    </a>
  </div>
</div>

<!-- Stats -->
<div class="stats">
  <?= ui_stat('Total Referred', num($total), 'users', 'brand') ?>
  <?= ui_stat('Pending', num($pending), 'alert-circle', 'warning') ?>
  <?= ui_stat('Confirmed', num($confirmed), 'check-circle', 'success') ?>
  <?= ui_stat('Credits Earned', num($earned), 'coins', 'purple') ?>
</div>

<!-- How it works -->
<div class="card mb-3">
  <div class="card-header">
    <div class="card-title">How It Works</div>
  </div>
  
  <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(240px, 1fr)); gap:20px;">
    <div style="display:flex; gap:14px;">
      <div class="icon-box icon-box-brand" style="flex-shrink:0;"><?= icon('copy') ?></div>
      <div>
        <div style="font-weight:var(--weight-semibold); margin-bottom:4px;">1. Share Your Link</div>
        <div style="font-size:var(--text-sm); color:var(--text-secondary);">
          Copy your unique link and share it with friends who'd love AI tools.
        </div>
      </div>
    </div>
    
    <div style="display:flex; gap:14px;">
      <div class="icon-box icon-box-success" style="flex-shrink:0;"><?= icon('user-plus') ?></div>
      <div>
        <div style="font-weight:var(--weight-semibold); margin-bottom:4px;">2. They Sign Up</div>
        <div style="font-size:var(--text-sm); color:var(--text-secondary);">
          Your friend signs up and gets <strong style="color:var(--success);"><?= $signupBonus ?> bonus credits</strong> — courtesy of you.
        </div>
      </div>
    </div>
    
    <div style="display:flex; gap:14px;">
      <div class="icon-box icon-box-purple" style="flex-shrink:0;"><?= icon('coins') ?></div>
      <div>
        <div style="font-weight:var(--weight-semibold); margin-bottom:4px;">3. Earn Credits</div>
        <div style="font-size:var(--text-sm); color:var(--text-secondary);">
          When they make their first purchase (min <?= money($minPurchase) ?>), you get <strong style="color:var(--brand);"><?= $bonusCredits ?> free credits!</strong>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Your Referrals List -->
<div class="card" style="padding:0;">
  <div class="card-header" style="padding:20px 24px; margin:0; border-radius:var(--radius-lg) var(--radius-lg) 0 0;">
    <div class="card-title">Your Referrals</div>
    <?php if ($total > 0): ?>
      <div class="badge badge-neutral"><?= $total ?> total</div>
    <?php endif; ?>
  </div>
  
  <?php if (empty($referrals)): ?>
    <?= ui_empty('users', 'No referrals yet', 'Share your link above to start earning credits!') ?>
  <?php else: ?>
    <!-- Desktop table -->
    <div class="desktop-only">
      <table class="table">
        <thead>
          <tr>
            <th>User</th>
            <th>Status</th>
            <th>Bonus Earned</th>
            <th>Signed Up</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($referrals as $r): ?>
            <tr>
              <td>
                <div style="display:flex; align-items:center; gap:10px;">
                  <div class="avatar avatar-sm">
                    <?php if (!empty($r['avatar_url'])): ?>
                      <img src="<?= e($r['avatar_url']) ?>" alt="">
                    <?php else: ?>
                      <?= e(strtoupper(substr($r['name'] ?? 'U', 0, 1))) ?>
                    <?php endif; ?>
                  </div>
                  <div>
                    <div style="font-weight:var(--weight-semibold); color:var(--text-primary);">
                      <?= e($r['name'] ?? 'Unknown') ?>
                    </div>
                    <div style="font-size:var(--text-xs); color:var(--text-tertiary);">
                      <?= e($r['email'] ?? '') ?>
                    </div>
                  </div>
                </div>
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
                  <span style="color:var(--brand); font-weight:var(--weight-semibold);">
                    +<?= num((int)$r['bonus_credits']) ?> credits
                  </span>
                <?php else: ?>
                  <span style="color:var(--text-muted);">—</span>
                <?php endif; ?>
              </td>
              <td style="color:var(--text-tertiary); font-size:var(--text-sm);">
                <?= time_ago($r['signup_at']) ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    
    <!-- Mobile cards -->
    <div class="mobile-only" style="padding:12px;">
      <div class="data-list">
        <?php foreach ($referrals as $r): ?>
          <div class="data-row">
            <div class="avatar avatar-sm">
              <?php if (!empty($r['avatar_url'])): ?>
                <img src="<?= e($r['avatar_url']) ?>" alt="">
              <?php else: ?>
                <?= e(strtoupper(substr($r['name'] ?? 'U', 0, 1))) ?>
              <?php endif; ?>
            </div>
            <div class="data-row-main">
              <div class="data-row-title"><?= e($r['name'] ?? 'Unknown') ?></div>
              <div class="data-row-sub">
                <?= time_ago($r['signup_at']) ?>
                <?php if ((int)$r['bonus_credits'] > 0): ?>
                  · <span style="color:var(--brand); font-weight:var(--weight-semibold);">+<?= num((int)$r['bonus_credits']) ?> credits</span>
                <?php endif; ?>
              </div>
            </div>
            <?php if (in_array($r['status'], ['confirmed', 'rewarded'])): ?>
              <?= ui_badge('Confirmed', 'success') ?>
            <?php elseif ($r['status'] === 'rejected'): ?>
              <?= ui_badge('Rejected', 'danger') ?>
            <?php else: ?>
              <?= ui_badge('Pending', 'warning') ?>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>
</div>

<style>
.desktop-only { display: block; }
.mobile-only { display: none; }
@media (max-width: 768px) {
  .desktop-only { display: none; }
  .mobile-only { display: block; }
}
</style>

<?php require __DIR__ . '/includes/layout/footer.php'; ?>