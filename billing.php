<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/settings.php';
require_once __DIR__ . '/includes/ui.php';

Auth::require();
$user = auth();

$pageTitle = 'Plans & Credits';
$currentPage = 'billing';

// Get active packages
$stmt = $pdo->query("SELECT * FROM credit_packages WHERE is_active = 1 ORDER BY sort_order ASC");
$packages = $stmt->fetchAll();

// Currency preference
$showUsd = setting('show_usd_prices', 1);
$primaryCurrency = setting('primary_currency', 'NGN');
$usdRate = (int)setting('usd_to_ngn_rate', 1600);

// Get active payment methods
$stmt = $pdo->query("SELECT * FROM payment_methods WHERE is_active = 1 ORDER BY sort_order ASC");
$paymentMethods = $stmt->fetchAll();

$flashSuccess = flash('success');
$flashError = flash('error');

require __DIR__ . '/includes/layout/header.php';
?>

<?= ui_page_header(
    'Plans & Credits',
    'Top up your account to unlock more AI power',
    ['<a href="' . url('transactions.php') . '" class="btn btn-secondary">' . icon('receipt', 16) . ' View History</a>']
) ?>

<?php if ($flashSuccess): ?>
  <?= ui_alert($flashSuccess, 'success') ?>
<?php endif; ?>
<?php if ($flashError): ?>
  <?= ui_alert($flashError, 'danger') ?>
<?php endif; ?>

<!-- Current Balance Banner -->
<div class="card mb-3" style="background:linear-gradient(135deg, var(--brand-glow), transparent); border-color:var(--brand);">
  <div style="display:flex; align-items:center; justify-content:space-between; gap:20px; flex-wrap:wrap;">
    <div style="display:flex; align-items:center; gap:16px;">
      <div class="icon-box icon-box-lg icon-box-brand"><?= icon('coins', 24) ?></div>
      <div>
        <div style="font-size:var(--text-sm); color:var(--text-secondary); text-transform:uppercase; letter-spacing:0.5px; font-weight:600;">Current Balance</div>
        <div style="font-size:var(--text-3xl); font-weight:var(--weight-bold); color:var(--brand);"><?= num($user['credits']) ?> credits</div>
      </div>
    </div>
    <?php if ($showUsd): ?>
      <div style="text-align:right;">
        <div style="font-size:var(--text-xs); color:var(--text-tertiary);">Currency Preference</div>
        <div style="font-size:var(--text-sm); font-weight:var(--weight-semibold); margin-top:4px;">
          <span style="color:var(--brand);">₦ NGN</span> · <span style="color:var(--text-tertiary);">$ USD</span>
        </div>
      </div>
    <?php endif; ?>
  </div>
</div>

<!-- Promo Code -->
<div class="card mb-3">
  <div style="display:flex; align-items:center; gap:12px; margin-bottom:16px;">
    <div class="icon-box icon-box-purple"><?= icon('gift') ?></div>
    <div>
      <div class="card-title">Have a promo code?</div>
      <div class="card-subtitle">Enter it to get discounts or bonus credits</div>
    </div>
  </div>
  
  <form method="POST" action="<?= url('api/apply-promo.php') ?>" style="display:flex; gap:8px;">
    <?= csrf_field() ?>
    <input type="text" name="promo_code" class="input" placeholder="Enter promo code" style="text-transform:uppercase; font-family:var(--font-mono); flex:1;">
    <button type="submit" class="btn btn-outline">Apply</button>
  </form>
</div>

<!-- Package Cards -->
<h2 style="font-size:var(--text-xl); margin-bottom:16px;">Choose Your Pack</h2>

<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(260px, 1fr)); gap:20px; margin-bottom:32px;">
  <?php foreach ($packages as $pkg): ?>
    <?php
      $features = $pkg['features'] ? json_decode($pkg['features'], true) : [];
      $isPopular = (bool)$pkg['is_popular'];
      $isBestValue = (bool)$pkg['is_best_value'];
      $totalCredits = $pkg['credits'] + $pkg['bonus_credits'];
      $pricePerCredit = round(($pkg['price_ngn_kobo'] / 100) / $totalCredits, 2);
    ?>
    
    <div class="card <?= $isPopular ? 'card-popular' : '' ?>" style="position:relative; padding:24px; <?= $isPopular ? 'border-color:var(--brand); box-shadow:var(--shadow-glow);' : '' ?> <?= $isBestValue ? 'border-color:var(--success);' : '' ?>">
      
      <?php if ($isPopular): ?>
        <div style="position:absolute; top:-10px; right:20px; background:var(--brand); color:var(--text-inverse); padding:4px 10px; border-radius:var(--radius-sm); font-size:var(--text-xs); font-weight:var(--weight-bold); letter-spacing:0.5px;">
          🔥 POPULAR
        </div>
      <?php elseif ($isBestValue): ?>
        <div style="position:absolute; top:-10px; right:20px; background:var(--success); color:white; padding:4px 10px; border-radius:var(--radius-sm); font-size:var(--text-xs); font-weight:var(--weight-bold); letter-spacing:0.5px;">
          💎 BEST VALUE
        </div>
      <?php endif; ?>
      
      <div style="display:flex; align-items:center; gap:10px; margin-bottom:8px;">
        <div class="icon-box icon-box-sm" style="background:<?= e($pkg['color']) ?>22; color:<?= e($pkg['color']) ?>;">
          <?= icon($pkg['icon'] ?? 'zap', 16) ?>
        </div>
        <div style="font-weight:var(--weight-semibold); color:var(--text-primary);"><?= e($pkg['name']) ?></div>
      </div>
      
      <?php if ($pkg['description']): ?>
        <div style="font-size:var(--text-xs); color:var(--text-tertiary); margin-bottom:16px;">
          <?= e($pkg['description']) ?>
        </div>
      <?php endif; ?>
      
      <!-- Price -->
      <div style="margin-bottom:16px; padding-bottom:16px; border-bottom:1px solid var(--border);">
        <div style="display:flex; align-items:baseline; gap:4px;">
          <span style="font-size:var(--text-3xl); font-weight:var(--weight-extra);"><?= money($pkg['price_ngn_kobo']) ?></span>
        </div>
        <?php if ($showUsd): ?>
          <div style="font-size:var(--text-sm); color:var(--text-tertiary); margin-top:2px;">
            ≈ <?= money($pkg['price_usd_cents'], 'USD') ?>
          </div>
        <?php endif; ?>
      </div>
      
      <!-- Credits -->
      <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
        <div style="font-size:var(--text-sm); color:var(--text-secondary);">Credits</div>
        <div style="text-align:right;">
          <div style="font-size:var(--text-xl); font-weight:var(--weight-bold); color:var(--brand);">
            <?= num($pkg['credits']) ?>
          </div>
          <?php if ($pkg['bonus_credits'] > 0): ?>
            <div style="font-size:var(--text-xs); color:var(--success); font-weight:600;">
              + <?= num($pkg['bonus_credits']) ?> BONUS
            </div>
          <?php endif; ?>
        </div>
      </div>
      
      <div style="display:flex; justify-content:space-between; font-size:var(--text-xs); color:var(--text-tertiary); margin-bottom:16px;">
        <span>Validity</span>
        <span><?= $pkg['validity_days'] ?> days</span>
      </div>
      
      <!-- Features -->
      <?php if (!empty($features)): ?>
        <div style="margin-bottom:20px;">
          <?php foreach ($features as $feature): ?>
            <div style="display:flex; align-items:flex-start; gap:8px; padding:4px 0; font-size:var(--text-xs); color:var(--text-secondary);">
              <span style="color:var(--success); flex-shrink:0; margin-top:2px;"><?= icon('check', 12) ?></span>
              <span><?= e($feature) ?></span>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
      
      <form method="POST" action="<?= url('api/checkout.php') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="package_id" value="<?= $pkg['id'] ?>">
        <button type="submit" class="btn <?= $isPopular ? 'btn-primary' : 'btn-outline' ?> btn-block">
          Buy Now <?= icon('arrow-right', 14) ?>
        </button>
      </form>
    </div>
  <?php endforeach; ?>
</div>

<!-- Payment Methods -->
<div class="card mb-3">
  <div class="card-header">
    <div class="card-title">Accepted Payment Methods</div>
  </div>
  <div style="display:flex; gap:16px; flex-wrap:wrap;">
    <?php foreach ($paymentMethods as $method): ?>
      <div style="display:flex; align-items:center; gap:10px; padding:12px 16px; background:var(--bg-surface); border:1px solid var(--border); border-radius:var(--radius);">
        <div class="icon-box icon-box-sm icon-box-brand">
          <?= icon($method['icon'] ?? 'credit-card', 16) ?>
        </div>
        <div>
          <div style="font-weight:var(--weight-semibold); font-size:var(--text-sm);"><?= e($method['name']) ?></div>
          <?php if ($method['description']): ?>
            <div style="font-size:var(--text-xs); color:var(--text-tertiary);"><?= e($method['description']) ?></div>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<!-- Info Card -->
<div class="card">
  <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:20px;">
    <div style="display:flex; align-items:flex-start; gap:12px;">
      <div class="icon-box icon-box-sm icon-box-success"><?= icon('shield-check', 16) ?></div>
      <div>
        <div style="font-weight:var(--weight-semibold); font-size:var(--text-sm);">Secure Payment</div>
        <div style="font-size:var(--text-xs); color:var(--text-tertiary);">PCI-compliant checkout</div>
      </div>
    </div>
    <div style="display:flex; align-items:flex-start; gap:12px;">
      <div class="icon-box icon-box-sm icon-box-brand"><?= icon('zap', 16) ?></div>
      <div>
        <div style="font-weight:var(--weight-semibold); font-size:var(--text-sm);">Instant Credit</div>
        <div style="font-size:var(--text-xs); color:var(--text-tertiary);">Credits added immediately</div>
      </div>
    </div>
    <div style="display:flex; align-items:flex-start; gap:12px;">
      <div class="icon-box icon-box-sm icon-box-purple"><?= icon('refresh', 16) ?></div>
      <div>
        <div style="font-weight:var(--weight-semibold); font-size:var(--text-sm);">Never Expire*</div>
        <div style="font-size:var(--text-xs); color:var(--text-tertiary);">Within validity period</div>
      </div>
    </div>
    <div style="display:flex; align-items:flex-start; gap:12px;">
      <div class="icon-box icon-box-sm icon-box-orange"><?= icon('headphones', 16) ?></div>
      <div>
        <div style="font-weight:var(--weight-semibold); font-size:var(--text-sm);">Need Help?</div>
        <div style="font-size:var(--text-xs); color:var(--text-tertiary);">
          <a href="<?= url('support.php') ?>">Contact support</a>
        </div>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/layout/footer.php'; ?>