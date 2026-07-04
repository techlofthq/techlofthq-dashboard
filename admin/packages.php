<?php
$pageTitle = 'Credit Packages';
$currentSection = 'packages';

require __DIR__ . '/includes/admin-header.php';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    $currentAdmin = auth();
    
    if ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $slug = trim($_POST['slug'] ?? '');
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $credits = (int)($_POST['credits'] ?? 0);
        $bonus = (int)($_POST['bonus_credits'] ?? 0);
        $priceNgn = (int)round((float)($_POST['price_ngn'] ?? 0) * 100); // convert to kobo
        $priceUsd = (int)round((float)($_POST['price_usd'] ?? 0) * 100); // convert to cents
        $validity = (int)($_POST['validity_days'] ?? 30);
        $sortOrder = (int)($_POST['sort_order'] ?? 0);
        $isActive = !empty($_POST['is_active']) ? 1 : 0;
        $isPopular = !empty($_POST['is_popular']) ? 1 : 0;
        $isBestValue = !empty($_POST['is_best_value']) ? 1 : 0;
        $color = trim($_POST['color'] ?? '#22D3EE');
        $icon = trim($_POST['icon'] ?? 'zap');
        
        $features = array_filter(array_map('trim', explode("\n", $_POST['features'] ?? '')));
        $featuresJson = json_encode(array_values($features));
        
        if (!$name || !$slug || $credits < 1 || $priceNgn < 1) {
            flash('error', 'Name, slug, credits, and NGN price are required');
            redirect('packages.php');
        }
        
        try {
            if ($id > 0) {
                $stmt = $pdo->prepare("UPDATE credit_packages SET slug=?, name=?, description=?, credits=?, bonus_credits=?, price_ngn_kobo=?, price_usd_cents=?, validity_days=?, sort_order=?, is_active=?, is_popular=?, is_best_value=?, color=?, icon=?, features=? WHERE id=?");
                $stmt->execute([$slug, $name, $description, $credits, $bonus, $priceNgn, $priceUsd, $validity, $sortOrder, $isActive, $isPopular, $isBestValue, $color, $icon, $featuresJson, $id]);
                flash('success', 'Package updated');
            } else {
                $stmt = $pdo->prepare("INSERT INTO credit_packages (slug, name, description, credits, bonus_credits, price_ngn_kobo, price_usd_cents, validity_days, sort_order, is_active, is_popular, is_best_value, color, icon, features) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$slug, $name, $description, $credits, $bonus, $priceNgn, $priceUsd, $validity, $sortOrder, $isActive, $isPopular, $isBestValue, $color, $icon, $featuresJson]);
                flash('success', 'Package created');
            }
            log_activity('admin.package_saved', $currentAdmin['id'], 'package', $id ?: null);
        } catch (Exception $e) {
            flash('error', 'Failed: ' . $e->getMessage());
        }
        redirect('packages.php');
    }
    
    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("DELETE FROM credit_packages WHERE id = ?")->execute([$id]);
        log_activity('admin.package_deleted', $currentAdmin['id'], 'package', $id);
        flash('success', 'Package deleted');
        redirect('packages.php');
    }
    
    if ($action === 'toggle') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("UPDATE credit_packages SET is_active = NOT is_active WHERE id = ?")->execute([$id]);
        flash('success', 'Package status toggled');
        redirect('packages.php');
    }
}

$editing = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM credit_packages WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editing = $stmt->fetch();
    if ($editing && $editing['features']) {
        $editing['features_text'] = implode("\n", json_decode($editing['features'], true) ?: []);
    }
}

$packages = $pdo->query("SELECT * FROM credit_packages ORDER BY sort_order ASC, price_ngn_kobo ASC")->fetchAll();
?>

<?= ui_page_header(
    'Credit Packages',
    count($packages) . ' packages configured',
    $editing ? [] : ['<a href="?edit=new" class="btn btn-primary">' . icon('plus', 16) . ' New Package</a>']
) ?>

<?php if (flash('success')): ?>
  <?= ui_alert(flash('success'), 'success') ?>
<?php endif; ?>
<?php if (flash('error')): ?>
  <?= ui_alert(flash('error'), 'danger') ?>
<?php endif; ?>

<?php if (isset($_GET['edit'])): ?>
  <!-- EDIT FORM -->
  <div class="card mb-3">
    <div class="card-header">
      <div class="card-title"><?= $editing ? 'Edit Package: ' . e($editing['name']) : 'New Package' ?></div>
      <a href="packages.php" class="btn btn-ghost btn-sm">Cancel</a>
    </div>
    
    <form method="POST">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" value="<?= (int)($editing['id'] ?? 0) ?>">
      
      <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;" class="form-grid">
        <div class="field">
          <label class="field-label">Slug (URL identifier) <span class="required">*</span></label>
          <input type="text" name="slug" class="input" value="<?= e($editing['slug'] ?? '') ?>" required pattern="[a-z0-9-]+" placeholder="e.g. creator">
          <div class="field-hint">Lowercase, no spaces. Use hyphens.</div>
        </div>
        
        <div class="field">
          <label class="field-label">Name <span class="required">*</span></label>
          <input type="text" name="name" class="input" value="<?= e($editing['name'] ?? '') ?>" required placeholder="e.g. Creator Pack">
        </div>
      </div>
      
      <div class="field">
        <label class="field-label">Description</label>
        <input type="text" name="description" class="input" value="<?= e($editing['description'] ?? '') ?>" placeholder="Short description shown on the package card">
      </div>
      
      <div style="display:grid; grid-template-columns:1fr 1fr 1fr 1fr; gap:16px;" class="form-grid">
        <div class="field">
          <label class="field-label">Credits <span class="required">*</span></label>
          <input type="number" name="credits" class="input" value="<?= (int)($editing['credits'] ?? 0) ?>" required min="1">
        </div>
        
        <div class="field">
          <label class="field-label">Bonus Credits</label>
          <input type="number" name="bonus_credits" class="input" value="<?= (int)($editing['bonus_credits'] ?? 0) ?>" min="0">
        </div>
        
        <div class="field">
          <label class="field-label">Price NGN (₦) <span class="required">*</span></label>
          <input type="number" name="price_ngn" class="input" value="<?= isset($editing['price_ngn_kobo']) ? number_format($editing['price_ngn_kobo']/100, 2, '.', '') : '' ?>" required min="0" step="0.01">
        </div>
        
        <div class="field">
          <label class="field-label">Price USD ($)</label>
          <input type="number" name="price_usd" class="input" value="<?= isset($editing['price_usd_cents']) ? number_format($editing['price_usd_cents']/100, 2, '.', '') : '' ?>" min="0" step="0.01">
        </div>
      </div>
      
      <div style="display:grid; grid-template-columns:1fr 1fr 1fr 1fr; gap:16px;" class="form-grid">
        <div class="field">
          <label class="field-label">Validity (days)</label>
          <input type="number" name="validity_days" class="input" value="<?= (int)($editing['validity_days'] ?? 30) ?>" min="1">
        </div>
        
        <div class="field">
          <label class="field-label">Sort Order</label>
          <input type="number" name="sort_order" class="input" value="<?= (int)($editing['sort_order'] ?? 0) ?>">
        </div>
        
        <div class="field">
          <label class="field-label">Color</label>
          <input type="color" name="color" class="input" value="<?= e($editing['color'] ?? '#22D3EE') ?>" style="height:42px;">
        </div>
        
        <div class="field">
          <label class="field-label">Icon</label>
          <select name="icon" class="select">
            <?php foreach (['zap', 'coins', 'gift', 'star', 'shield', 'briefcase', 'package'] as $iconOpt): ?>
              <option value="<?= $iconOpt ?>" <?= ($editing['icon'] ?? 'zap') === $iconOpt ? 'selected' : '' ?>><?= ucfirst($iconOpt) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      
      <div class="field">
        <label class="field-label">Features (one per line)</label>
        <textarea name="features" class="textarea" style="min-height:120px;" placeholder="300 credits&#10;30 days validity&#10;All tools access&#10;Priority support"><?= e($editing['features_text'] ?? '') ?></textarea>
        <div class="field-hint">Each line becomes a bullet point with a checkmark on the package card.</div>
      </div>
      
      <div style="display:flex; gap:20px; flex-wrap:wrap;" class="checkbox-row">
        <label class="checkbox">
          <input type="checkbox" name="is_active" <?= ($editing['is_active'] ?? 1) ? 'checked' : '' ?>>
          <span>Active (visible to users)</span>
        </label>
        
        <label class="checkbox">
          <input type="checkbox" name="is_popular" <?= ($editing['is_popular'] ?? 0) ? 'checked' : '' ?>>
          <span>🔥 Mark as Popular</span>
        </label>
        
        <label class="checkbox">
          <input type="checkbox" name="is_best_value" <?= ($editing['is_best_value'] ?? 0) ? 'checked' : '' ?>>
          <span>💎 Mark as Best Value</span>
        </label>
      </div>
      
      <div style="margin-top:20px; display:flex; gap:10px;">
        <button type="submit" class="btn btn-primary"><?= icon('save', 16) ?> Save Package</button>
        <a href="packages.php" class="btn btn-secondary">Cancel</a>
      </div>
    </form>
  </div>
<?php else: ?>
  
  <!-- PACKAGES LIST -->
  <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(280px, 1fr)); gap:16px;">
    <?php foreach ($packages as $pkg): ?>
      <?php $features = json_decode($pkg['features'] ?? '[]', true) ?: []; ?>
      <div class="card" style="position:relative; padding:20px; <?= $pkg['is_popular'] ? 'border-color:#a855f7;' : '' ?>">
        <?php if ($pkg['is_popular']): ?>
          <div style="position:absolute; top:-8px; right:16px;"><?= ui_badge('🔥 POPULAR', 'purple') ?></div>
        <?php elseif ($pkg['is_best_value']): ?>
          <div style="position:absolute; top:-8px; right:16px;"><?= ui_badge('💎 BEST VALUE', 'success') ?></div>
        <?php endif; ?>
        
        <div style="display:flex; align-items:center; gap:10px; margin-bottom:8px;">
          <div class="icon-box icon-box-sm" style="background:<?= e($pkg['color']) ?>22; color:<?= e($pkg['color']) ?>;">
            <?= icon($pkg['icon'] ?? 'zap', 16) ?>
          </div>
          <div>
            <div style="font-weight:var(--weight-semibold);"><?= e($pkg['name']) ?></div>
            <div style="font-size:var(--text-xs); color:var(--text-tertiary); font-family:var(--font-mono);"><?= e($pkg['slug']) ?></div>
          </div>
          <div style="margin-left:auto;">
            <?= $pkg['is_active'] ? ui_badge('Active', 'success') : ui_badge('Hidden', 'neutral') ?>
          </div>
        </div>
        
        <div style="display:flex; justify-content:space-between; align-items:baseline; margin:12px 0;">
          <div style="font-size:var(--text-2xl); font-weight:var(--weight-bold);"><?= money((int)$pkg['price_ngn_kobo']) ?></div>
          <div style="color:var(--text-tertiary); font-size:var(--text-sm);">≈ <?= money((int)$pkg['price_usd_cents'], 'USD') ?></div>
        </div>
        
        <div style="display:flex; justify-content:space-between; font-size:var(--text-sm); color:var(--text-secondary); margin-bottom:8px;">
          <span>Credits: <strong style="color:#a855f7;"><?= num($pkg['credits']) ?></strong> <?php if ($pkg['bonus_credits'] > 0): ?><span style="color:var(--success);">+<?= $pkg['bonus_credits'] ?></span><?php endif; ?></span>
          <span><?= $pkg['validity_days'] ?> days</span>
        </div>
        
        <div style="font-size:var(--text-xs); color:var(--text-tertiary); margin-bottom:14px;">
          Sold: <?= num($pkg['total_sold']) ?> · Order: <?= $pkg['sort_order'] ?>
        </div>
        
        <div style="display:flex; gap:6px;">
          <a href="?edit=<?= (int)$pkg['id'] ?>" class="btn btn-outline btn-sm" style="flex:1;">
            <?= icon('edit', 12) ?> Edit
          </a>
          <form method="POST" style="flex:1;">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="toggle">
            <input type="hidden" name="id" value="<?= (int)$pkg['id'] ?>">
            <button type="submit" class="btn btn-secondary btn-sm btn-block">
              <?= $pkg['is_active'] ? 'Hide' : 'Show' ?>
            </button>
          </form>
          <form method="POST" data-confirm="Delete this package? This cannot be undone.">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= (int)$pkg['id'] ?>">
            <button type="submit" class="btn btn-danger btn-sm">
              <?= icon('trash', 12) ?>
            </button>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
  
  <?php if (empty($packages)): ?>
    <div class="card" style="padding:0;">
      <?= ui_empty('package', 'No packages yet', 'Create your first credit package.', '<a href="?edit=new" class="btn btn-primary">' . icon('plus', 16) . ' New Package</a>') ?>
    </div>
  <?php endif; ?>
<?php endif; ?>

<style>
@media (max-width: 700px) {
  .form-grid { grid-template-columns: 1fr !important; }
}
</style>

<?php require __DIR__ . '/includes/admin-footer.php'; ?>