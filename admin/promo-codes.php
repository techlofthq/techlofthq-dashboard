<?php
$pageTitle = 'Promo Codes';
$currentSection = 'promo_codes';

require __DIR__ . '/includes/admin-header.php';

$currentAdmin = auth();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    
    if ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $code = strtoupper(trim($_POST['code'] ?? ''));
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $type = $_POST['type'] ?? 'percentage';
        $value = (int)($_POST['value'] ?? 0);
        $minPurchase = (int)round((float)($_POST['min_purchase'] ?? 0) * 100);
        $maxDiscount = !empty($_POST['max_discount']) ? (int)round((float)$_POST['max_discount'] * 100) : null;
        $usageLimit = !empty($_POST['usage_limit']) ? (int)$_POST['usage_limit'] : null;
        $usagePerUser = (int)($_POST['usage_per_user'] ?? 1);
        $appliesTo = $_POST['applies_to'] ?? 'all';
        $startsAt = !empty($_POST['starts_at']) ? $_POST['starts_at'] : null;
        $expiresAt = !empty($_POST['expires_at']) ? $_POST['expires_at'] : null;
        $isActive = !empty($_POST['is_active']) ? 1 : 0;
        
        if (!$code || $value < 1) {
            flash('error', 'Code and value are required');
            redirect('promo-codes.php');
        }
        
        // Validate percentage
        if ($type === 'percentage' && $value > 100) {
            flash('error', 'Percentage cannot exceed 100');
            redirect('promo-codes.php');
        }
        
        // Convert fixed amount to kobo
        if ($type === 'fixed') {
            $value = (int)round((float)$_POST['value'] * 100);
        }
        
        try {
            if ($id > 0) {
                $stmt = $pdo->prepare("UPDATE promo_codes SET code=?, name=?, description=?, type=?, value=?, min_purchase_kobo=?, max_discount_kobo=?, usage_limit=?, usage_per_user=?, applies_to=?, starts_at=?, expires_at=?, is_active=? WHERE id=?");
                $stmt->execute([$code, $name, $description, $type, $value, $minPurchase, $maxDiscount, $usageLimit, $usagePerUser, $appliesTo, $startsAt, $expiresAt, $isActive, $id]);
                flash('success', 'Promo code updated');
            } else {
                $stmt = $pdo->prepare("INSERT INTO promo_codes (code, name, description, type, value, min_purchase_kobo, max_discount_kobo, usage_limit, usage_per_user, applies_to, starts_at, expires_at, is_active, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$code, $name, $description, $type, $value, $minPurchase, $maxDiscount, $usageLimit, $usagePerUser, $appliesTo, $startsAt, $expiresAt, $isActive, $currentAdmin['id']]);
                flash('success', 'Promo code created');
            }
            log_activity('admin.promo_saved', $currentAdmin['id']);
        } catch (Exception $e) {
            if (strpos($e->getMessage(), 'Duplicate') !== false) {
                flash('error', 'Code already exists. Choose a different code.');
            } else {
                flash('error', 'Failed: ' . $e->getMessage());
            }
        }
        redirect('promo-codes.php');
    }
    
    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("DELETE FROM promo_codes WHERE id = ?")->execute([$id]);
        log_activity('admin.promo_deleted', $currentAdmin['id']);
        flash('success', 'Promo code deleted');
        redirect('promo-codes.php');
    }
    
    if ($action === 'toggle') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("UPDATE promo_codes SET is_active = NOT is_active WHERE id = ?")->execute([$id]);
        flash('success', 'Status toggled');
        redirect('promo-codes.php');
    }
}

$editing = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM promo_codes WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editing = $stmt->fetch();
}
if (isset($_GET['new'])) {
    $editing = ['id' => 0, 'is_active' => 1, 'type' => 'percentage', 'usage_per_user' => 1, 'applies_to' => 'all'];
}

$codes = $pdo->query("SELECT * FROM promo_codes ORDER BY created_at DESC")->fetchAll();
?>

<?= ui_page_header(
    'Promo Codes',
    count($codes) . ' codes total',
    $editing === null ? ['<a href="?new=1" class="btn btn-primary">' . icon('plus', 16) . ' New Code</a>'] : []
) ?>

<?php if (flash('success')): ?>
  <?= ui_alert(flash('success'), 'success') ?>
<?php endif; ?>
<?php if (flash('error')): ?>
  <?= ui_alert(flash('error'), 'danger') ?>
<?php endif; ?>

<?php if ($editing !== null): ?>
  
  <!-- EDIT/NEW FORM -->
  <div class="card mb-3">
    <div class="card-header">
      <div class="card-title"><?= $editing['id'] ? 'Edit Promo Code' : 'New Promo Code' ?></div>
      <a href="promo-codes.php" class="btn btn-ghost btn-sm">Cancel</a>
    </div>
    
    <form method="POST">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" value="<?= (int)($editing['id'] ?? 0) ?>">
      
      <div style="display:grid; grid-template-columns:1fr 2fr; gap:16px;" class="form-grid">
        <div class="field">
          <label class="field-label">Code <span class="required">*</span></label>
          <input type="text" name="code" class="input" value="<?= e($editing['code'] ?? '') ?>" required style="text-transform:uppercase; font-family:var(--font-mono);" placeholder="e.g. SUMMER20">
          <div class="field-hint">Letters and numbers only</div>
        </div>
        
        <div class="field">
          <label class="field-label">Campaign Name (internal)</label>
          <input type="text" name="name" class="input" value="<?= e($editing['name'] ?? '') ?>" placeholder="e.g. Summer Sale 2026">
        </div>
      </div>
      
      <div class="field">
        <label class="field-label">Description</label>
        <input type="text" name="description" class="input" value="<?= e($editing['description'] ?? '') ?>" placeholder="What is this code for?">
      </div>
      
      <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;" class="form-grid">
        <div class="field">
          <label class="field-label">Discount Type <span class="required">*</span></label>
          <select name="type" class="select" id="typeSelect" onchange="updateValueLabel()">
            <option value="percentage" <?= ($editing['type'] ?? '') === 'percentage' ? 'selected' : '' ?>>Percentage Off (%)</option>
            <option value="fixed" <?= ($editing['type'] ?? '') === 'fixed' ? 'selected' : '' ?>>Fixed Amount Off (₦)</option>
            <option value="bonus_credits" <?= ($editing['type'] ?? '') === 'bonus_credits' ? 'selected' : '' ?>>Bonus Credits</option>
            <option value="free_credits" <?= ($editing['type'] ?? '') === 'free_credits' ? 'selected' : '' ?>>Free Credits (no purchase)</option>
          </select>
        </div>
        
        <div class="field">
          <label class="field-label" id="valueLabel">Value <span class="required">*</span></label>
          <?php 
            $currentType = $editing['type'] ?? 'percentage';
            $displayValue = $editing['value'] ?? '';
            if ($currentType === 'fixed' && $displayValue) {
                $displayValue = number_format($displayValue / 100, 2, '.', '');
            }
          ?>
          <input type="number" name="value" class="input" value="<?= e($displayValue) ?>" required min="1" step="<?= $currentType === 'fixed' ? '0.01' : '1' ?>">
        </div>
      </div>
      
      <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;" class="form-grid">
        <div class="field">
          <label class="field-label">Min Purchase (₦)</label>
          <input type="number" name="min_purchase" class="input" value="<?= isset($editing['min_purchase_kobo']) && $editing['min_purchase_kobo'] > 0 ? number_format($editing['min_purchase_kobo']/100, 2, '.', '') : '0' ?>" min="0" step="0.01">
          <div class="field-hint">0 = no minimum</div>
        </div>
        
        <div class="field">
          <label class="field-label">Max Discount Cap (₦)</label>
          <input type="number" name="max_discount" class="input" value="<?= !empty($editing['max_discount_kobo']) ? number_format($editing['max_discount_kobo']/100, 2, '.', '') : '' ?>" min="0" step="0.01" placeholder="Leave empty for no cap">
          <div class="field-hint">Only applies to percentage discounts</div>
        </div>
      </div>
      
      <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:16px;" class="form-grid">
        <div class="field">
          <label class="field-label">Total Usage Limit</label>
          <input type="number" name="usage_limit" class="input" value="<?= (int)($editing['usage_limit'] ?? 0) ?: '' ?>" min="1" placeholder="Unlimited">
          <div class="field-hint">Max total uses across all users</div>
        </div>
        
        <div class="field">
          <label class="field-label">Uses Per User</label>
          <input type="number" name="usage_per_user" class="input" value="<?= (int)($editing['usage_per_user'] ?? 1) ?>" min="1">
        </div>
        
        <div class="field">
          <label class="field-label">Applies To</label>
          <select name="applies_to" class="select">
            <option value="all" <?= ($editing['applies_to'] ?? 'all') === 'all' ? 'selected' : '' ?>>All Packages</option>
            <option value="new_users_only" <?= ($editing['applies_to'] ?? '') === 'new_users_only' ? 'selected' : '' ?>>New Users Only</option>
          </select>
        </div>
      </div>
      
      <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;" class="form-grid">
        <div class="field">
          <label class="field-label">Starts At (optional)</label>
          <input type="datetime-local" name="starts_at" class="input" value="<?= $editing['starts_at'] ? date('Y-m-d\TH:i', strtotime($editing['starts_at'])) : '' ?>">
        </div>
        
        <div class="field">
          <label class="field-label">Expires At (optional)</label>
          <input type="datetime-local" name="expires_at" class="input" value="<?= $editing['expires_at'] ? date('Y-m-d\TH:i', strtotime($editing['expires_at'])) : '' ?>">
        </div>
      </div>
      
      <label class="checkbox" style="margin-bottom:16px;">
        <input type="checkbox" name="is_active" <?= ($editing['is_active'] ?? 1) ? 'checked' : '' ?>>
        <span>Active</span>
      </label>
      
      <div style="display:flex; gap:10px;">
        <button type="submit" class="btn btn-primary"><?= icon('save', 16) ?> Save Code</button>
        <a href="promo-codes.php" class="btn btn-secondary">Cancel</a>
      </div>
    </form>
  </div>
  
  <script>
    function updateValueLabel() {
      const type = document.getElementById('typeSelect').value;
      const label = document.getElementById('valueLabel');
      const input = document.querySelector('input[name="value"]');
      if (type === 'percentage') {
        label.innerHTML = 'Percentage (%) <span class="required">*</span>';
        input.step = '1';
      } else if (type === 'fixed') {
        label.innerHTML = 'Fixed Amount (₦) <span class="required">*</span>';
        input.step = '0.01';
      } else {
        label.innerHTML = 'Number of Credits <span class="required">*</span>';
        input.step = '1';
      }
    }
    updateValueLabel();
  </script>
  
<?php else: ?>
  
  <!-- CODES LIST -->
  <?php if (empty($codes)): ?>
    <div class="card" style="padding:0;">
      <?= ui_empty('gift', 'No promo codes yet', 'Create promo codes to reward users or run campaigns.', '<a href="?new=1" class="btn btn-primary">' . icon('plus', 16) . ' Create First Code</a>') ?>
    </div>
  <?php else: ?>
    <div class="table-wrap desktop-only">
      <table class="table">
        <thead>
          <tr>
            <th>Code</th>
            <th>Type & Value</th>
            <th>Usage</th>
            <th>Validity</th>
            <th>Status</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($codes as $c): ?>
            <?php
              $isExpired = $c['expires_at'] && strtotime($c['expires_at']) < time();
              $isNotStarted = $c['starts_at'] && strtotime($c['starts_at']) > time();
              $isMaxedOut = $c['usage_limit'] && $c['usage_count'] >= $c['usage_limit'];
              
              $valueDisplay = match($c['type']) {
                  'percentage' => $c['value'] . '% off',
                  'fixed' => money((int)$c['value']) . ' off',
                  'bonus_credits' => '+' . num($c['value']) . ' credits',
                  'free_credits' => num($c['value']) . ' free credits',
                  default => $c['value']
              };
            ?>
            <tr>
              <td>
                <div style="font-weight:var(--weight-bold); color:#a855f7; font-family:var(--font-mono); font-size:var(--text-md);">
                  <?= e($c['code']) ?>
                </div>
                <?php if ($c['name']): ?>
                  <div style="font-size:var(--text-xs); color:var(--text-tertiary);"><?= e($c['name']) ?></div>
                <?php endif; ?>
              </td>
              <td>
                <div style="font-weight:var(--weight-semibold);"><?= e($valueDisplay) ?></div>
                <?php if ($c['min_purchase_kobo'] > 0): ?>
                  <div style="font-size:var(--text-xs); color:var(--text-tertiary);">Min: <?= money((int)$c['min_purchase_kobo']) ?></div>
                <?php endif; ?>
              </td>
              <td>
                <div style="font-weight:var(--weight-semibold);"><?= num($c['usage_count']) ?><?= $c['usage_limit'] ? ' / ' . num($c['usage_limit']) : '' ?></div>
                <div style="font-size:var(--text-xs); color:var(--text-tertiary);"><?= $c['usage_per_user'] ?> per user</div>
              </td>
              <td>
                <?php if ($c['starts_at']): ?>
                  <div style="font-size:var(--text-xs);">From <?= date('M j, Y', strtotime($c['starts_at'])) ?></div>
                <?php endif; ?>
                <?php if ($c['expires_at']): ?>
                  <div style="font-size:var(--text-xs); color:<?= $isExpired ? 'var(--danger)' : 'var(--text-tertiary)' ?>;">
                    <?= $isExpired ? 'Expired ' : 'Until ' ?><?= date('M j, Y', strtotime($c['expires_at'])) ?>
                  </div>
                <?php else: ?>
                  <div style="font-size:var(--text-xs); color:var(--text-tertiary);">Never expires</div>
                <?php endif; ?>
              </td>
              <td>
                <?php if (!$c['is_active']): ?>
                  <?= ui_badge('Disabled', 'neutral') ?>
                <?php elseif ($isExpired): ?>
                  <?= ui_badge('Expired', 'danger') ?>
                <?php elseif ($isMaxedOut): ?>
                  <?= ui_badge('Used Up', 'warning') ?>
                <?php elseif ($isNotStarted): ?>
                  <?= ui_badge('Scheduled', 'info') ?>
                <?php else: ?>
                  <?= ui_badge('Active', 'success') ?>
                <?php endif; ?>
              </td>
              <td>
                <div style="display:flex; gap:4px;">
                  <a href="?edit=<?= (int)$c['id'] ?>" class="btn btn-outline btn-xs"><?= icon('edit', 12) ?></a>
                  <form method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="toggle">
                    <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                    <button type="submit" class="btn btn-ghost btn-xs" title="Toggle"><?= icon('eye', 12) ?></button>
                  </form>
                  <form method="POST" data-confirm="Delete this code?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                    <button type="submit" class="btn btn-danger btn-xs"><?= icon('trash', 12) ?></button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    
    <!-- Mobile cards -->
    <div class="mobile-only data-list">
      <?php foreach ($codes as $c): ?>
        <div class="data-row" style="flex-direction:column; align-items:stretch; gap:10px;">
          <div style="display:flex; justify-content:space-between; align-items:center;">
            <div style="font-weight:var(--weight-bold); color:#a855f7; font-family:var(--font-mono);"><?= e($c['code']) ?></div>
            <?= $c['is_active'] ? ui_badge('Active', 'success') : ui_badge('Off', 'neutral') ?>
          </div>
          <div style="font-size:var(--text-sm); color:var(--text-secondary);">
            <?php
              echo match($c['type']) {
                  'percentage' => $c['value'] . '% off',
                  'fixed' => money((int)$c['value']) . ' off',
                  'bonus_credits' => '+' . num($c['value']) . ' credits',
                  'free_credits' => num($c['value']) . ' free credits',
                  default => $c['value']
              };
            ?>
          </div>
          <div style="font-size:var(--text-xs); color:var(--text-tertiary);">
            Used: <?= num($c['usage_count']) ?><?= $c['usage_limit'] ? ' / ' . num($c['usage_limit']) : '' ?>
          </div>
          <div style="display:flex; gap:6px;">
            <a href="?edit=<?= (int)$c['id'] ?>" class="btn btn-outline btn-sm" style="flex:1;">Edit</a>
            <form method="POST" data-confirm="Delete this code?">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
              <button type="submit" class="btn btn-danger btn-sm"><?= icon('trash', 12) ?></button>
            </form>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
<?php endif; ?>

<style>
.desktop-only { display: block; }
.mobile-only { display: none; }
@media (max-width: 900px) {
  .desktop-only { display: none; }
  .mobile-only { display: block; }
  .form-grid { grid-template-columns: 1fr !important; }
}
</style>

<?php require __DIR__ . '/includes/admin-footer.php'; ?>