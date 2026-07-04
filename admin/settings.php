<?php
$pageTitle = 'System Settings';
$currentSection = 'settings';

require __DIR__ . '/includes/admin-header.php';

$currentAdmin = auth();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $updates = $_POST['settings'] ?? [];
    
    foreach ($updates as $key => $value) {
        // Booleans come in as either '1' from checkbox, or missing
        Settings::set($key, $value);
    }
    
    // Handle unchecked checkboxes (they don't submit)
    $booleanKeys = ['signup_enabled', 'google_login_enabled', 'email_verification_required', 'site_maintenance', 'referral_enabled', 'show_usd_prices'];
    foreach ($booleanKeys as $bk) {
        if (!isset($updates[$bk])) {
            Settings::set($bk, '0');
        }
    }
    
    log_activity('admin.settings_updated', $currentAdmin['id']);
    flash('success', 'Settings saved successfully');
    redirect('settings.php');
}

// Group settings by category
$allSettings = $pdo->query("SELECT * FROM settings WHERE category NOT IN ('system','brand') ORDER BY category, sort_order, key_name")->fetchAll();

$grouped = [];
foreach ($allSettings as $s) {
    $grouped[$s['category']][] = $s;
}

$categoryLabels = [
    'users' => ['label' => 'Users & Signup', 'icon' => 'users', 'color' => 'brand'],
    'referrals' => ['label' => 'Referral Program', 'icon' => 'gift', 'color' => 'purple'],
    'billing' => ['label' => 'Billing & Currency', 'icon' => 'dollar-sign', 'color' => 'success'],
    'ai' => ['label' => 'AI Settings', 'icon' => 'zap', 'color' => 'orange'],
    'support' => ['label' => 'Support Contact', 'icon' => 'headphones', 'color' => 'info'],
];
?>

<?= ui_page_header('System Settings', 'Configure how your platform behaves') ?>

<?php if (flash('success')): ?>
  <?= ui_alert(flash('success'), 'success') ?>
<?php endif; ?>

<form method="POST">
  <?= csrf_field() ?>
  
  <?php foreach ($categoryLabels as $catKey => $catInfo): ?>
    <?php if (!isset($grouped[$catKey])) continue; ?>
    
    <div class="card mb-3">
      <div class="card-header">
        <div style="display:flex; align-items:center; gap:12px;">
          <div class="icon-box icon-box-<?= e($catInfo['color']) ?>"><?= icon($catInfo['icon']) ?></div>
          <div>
            <div class="card-title"><?= e($catInfo['label']) ?></div>
          </div>
        </div>
      </div>
      
      <?php foreach ($grouped[$catKey] as $s): ?>
        <?php if (!$s['is_editable']) continue; ?>
        
        <div class="field" style="padding:16px 0; border-bottom:1px solid var(--border);">
          <?php if ($s['type'] === 'boolean'): ?>
            <label class="checkbox" style="align-items:flex-start;">
              <input type="checkbox" name="settings[<?= e($s['key_name']) ?>]" value="1" <?= $s['value'] === '1' ? 'checked' : '' ?> style="margin-top:4px;">
              <div>
                <div style="font-weight:var(--weight-semibold); color:var(--text-primary);"><?= e($s['label'] ?: $s['key_name']) ?></div>
                <?php if ($s['description']): ?>
                  <div style="font-size:var(--text-xs); color:var(--text-tertiary); margin-top:4px;"><?= e($s['description']) ?></div>
                <?php endif; ?>
              </div>
            </label>
          <?php else: ?>
            <label class="field-label" style="margin-bottom:6px;">
              <?= e($s['label'] ?: $s['key_name']) ?>
            </label>
            <?php if ($s['type'] === 'integer'): ?>
              <input type="number" name="settings[<?= e($s['key_name']) ?>]" class="input" value="<?= e($s['value']) ?>" style="max-width:300px;">
            <?php elseif ($s['type'] === 'url'): ?>
              <input type="url" name="settings[<?= e($s['key_name']) ?>]" class="input" value="<?= e($s['value']) ?>">
            <?php elseif ($s['type'] === 'color'): ?>
              <div style="display:flex; gap:10px; align-items:center;">
                <input type="color" name="settings[<?= e($s['key_name']) ?>]" value="<?= e($s['value']) ?>" style="width:60px; height:42px; border:1px solid var(--border); border-radius:var(--radius); background:none;">
                <span style="font-family:var(--font-mono); color:var(--text-secondary);"><?= e($s['value']) ?></span>
              </div>
            <?php else: ?>
              <input type="text" name="settings[<?= e($s['key_name']) ?>]" class="input" value="<?= e($s['value']) ?>">
            <?php endif; ?>
            <?php if ($s['description']): ?>
              <div class="field-hint"><?= e($s['description']) ?></div>
            <?php endif; ?>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endforeach; ?>
  
  <button type="submit" class="btn btn-primary btn-lg">
    <?= icon('save', 16) ?> Save All Settings
  </button>
</form>

<?php require __DIR__ . '/includes/admin-footer.php'; ?>