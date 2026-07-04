<?php
$pageTitle = 'Branding';
$currentSection = 'branding';

require __DIR__ . '/includes/admin-header.php';

$currentAdmin = auth();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    
    if ($action === 'save_brand') {
        $brandName = trim($_POST['brand_name'] ?? '');
        $brandTagline = trim($_POST['brand_tagline'] ?? '');
        $primary = trim($_POST['brand_primary_color'] ?? '#22D3EE');
        $accent = trim($_POST['brand_accent_color'] ?? '#0891B2');
        
        // Validate hex colors
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $primary)) $primary = '#22D3EE';
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $accent)) $accent = '#0891B2';
        
        Settings::set('brand_name', $brandName);
        Settings::set('brand_tagline', $brandTagline);
        Settings::set('brand_primary_color', $primary);
        Settings::set('brand_accent_color', $accent);
        
        // Handle logo upload
        if (!empty($_FILES['brand_logo']['name'])) {
            $file = $_FILES['brand_logo'];
            $allowed = ['image/png', 'image/jpeg', 'image/svg+xml', 'image/webp'];
            
            if (!in_array($file['type'], $allowed)) {
                flash('error', 'Logo must be PNG, JPG, SVG, or WEBP');
                redirect('branding.php');
            }
            
            if ($file['size'] > 5 * 1024 * 1024) {
                flash('error', 'Logo must be under 5MB');
                redirect('branding.php');
            }
            
            $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'logo_' . time() . '.' . strtolower($ext);
            $destination = PUBLIC_UPLOADS_PATH . '/branding/' . $filename;
            
            if (!is_dir(dirname($destination))) mkdir(dirname($destination), 0755, true);
            
            if (move_uploaded_file($file['tmp_name'], $destination)) {
                Settings::set('brand_logo_url', PUBLIC_UPLOADS_URL . '/branding/' . $filename);
                flash('success', 'Logo uploaded and brand saved');
            } else {
                flash('error', 'Failed to upload logo');
            }
        }
        
        // Handle favicon upload
        if (!empty($_FILES['brand_favicon']['name'])) {
            $file = $_FILES['brand_favicon'];
            $allowed = ['image/png', 'image/x-icon', 'image/vnd.microsoft.icon', 'image/svg+xml'];
            
            if (!in_array($file['type'], $allowed)) {
                flash('error', 'Favicon must be PNG, ICO, or SVG');
                redirect('branding.php');
            }
            
            if ($file['size'] > 1 * 1024 * 1024) {
                flash('error', 'Favicon must be under 1MB');
                redirect('branding.php');
            }
            
            $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'favicon_' . time() . '.' . strtolower($ext);
            $destination = PUBLIC_UPLOADS_PATH . '/branding/' . $filename;
            
            if (!is_dir(dirname($destination))) mkdir(dirname($destination), 0755, true);
            
            if (move_uploaded_file($file['tmp_name'], $destination)) {
                Settings::set('brand_favicon_url', PUBLIC_UPLOADS_URL . '/branding/' . $filename);
            }
        }
        
        log_activity('admin.brand_updated', $currentAdmin['id']);
        if (!flash('success') && !flash('error')) {
            flash('success', 'Brand settings saved');
        }
        redirect('branding.php');
    }
    
    if ($action === 'remove_logo') {
        Settings::set('brand_logo_url', '');
        flash('success', 'Logo removed');
        redirect('branding.php');
    }
    
    if ($action === 'remove_favicon') {
        Settings::set('brand_favicon_url', '');
        flash('success', 'Favicon removed');
        redirect('branding.php');
    }
}

$brandName = setting('brand_name', 'Tech Loft HQ');
$brandTagline = setting('brand_tagline', 'Real-Time AI Video Transformation');
$brandLogo = setting('brand_logo_url', '');
$brandFavicon = setting('brand_favicon_url', '');
$primaryColor = setting('brand_primary_color', '#22D3EE');
$accentColor = setting('brand_accent_color', '#0891B2');
?>

<?= ui_page_header('Branding', 'Customize your platform look and feel') ?>

<?php if (flash('success')): ?>
  <?= ui_alert(flash('success'), 'success') ?>
<?php endif; ?>
<?php if (flash('error')): ?>
  <?= ui_alert(flash('error'), 'danger') ?>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="save_brand">
  
  <!-- Brand Identity -->
  <div class="card mb-3">
    <div class="card-header">
      <div style="display:flex; align-items:center; gap:12px;">
        <div class="icon-box icon-box-brand"><?= icon('image') ?></div>
        <div>
          <div class="card-title">Brand Identity</div>
          <div class="card-subtitle">Your platform's name and description</div>
        </div>
      </div>
    </div>
    
    <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;" class="form-grid">
      <div class="field">
        <label class="field-label">Brand Name <span class="required">*</span></label>
        <input type="text" name="brand_name" class="input" value="<?= e($brandName) ?>" required>
        <div class="field-hint">Shown throughout the site</div>
      </div>
      
      <div class="field">
        <label class="field-label">Tagline</label>
        <input type="text" name="brand_tagline" class="input" value="<?= e($brandTagline) ?>">
        <div class="field-hint">A short description</div>
      </div>
    </div>
  </div>
  
  <!-- Logo -->
  <div class="card mb-3">
    <div class="card-header">
      <div style="display:flex; align-items:center; gap:12px;">
        <div class="icon-box icon-box-purple"><?= icon('image') ?></div>
        <div>
          <div class="card-title">Logo</div>
          <div class="card-subtitle">Displayed in the sidebar and auth pages</div>
        </div>
      </div>
    </div>
    
    <?php if ($brandLogo): ?>
      <div style="display:flex; align-items:center; gap:20px; padding:20px; background:var(--bg-surface); border-radius:var(--radius); margin-bottom:16px;">
        <img src="<?= e($brandLogo) ?>" alt="Current logo" style="max-height:60px; max-width:200px;">
        <div style="flex:1;">
          <div style="font-weight:var(--weight-semibold);">Current logo</div>
          <div style="font-size:var(--text-xs); color:var(--text-tertiary); word-break:break-all;"><?= e(basename($brandLogo)) ?></div>
        </div>
        <form method="POST" data-confirm="Remove current logo?" style="margin:0;">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="remove_logo">
          <button type="submit" class="btn btn-danger btn-sm"><?= icon('trash', 12) ?> Remove</button>
        </form>
      </div>
    <?php endif; ?>
    
    <div class="field">
      <label class="field-label">Upload New Logo</label>
      <input type="file" name="brand_logo" class="input" accept="image/png,image/jpeg,image/svg+xml,image/webp">
      <div class="field-hint">PNG, JPG, SVG, or WEBP. Max 5MB. Recommended: 300×80px or SVG.</div>
    </div>
  </div>
  
  <!-- Favicon -->
  <div class="card mb-3">
    <div class="card-header">
      <div style="display:flex; align-items:center; gap:12px;">
        <div class="icon-box icon-box-orange"><?= icon('star') ?></div>
        <div>
          <div class="card-title">Favicon</div>
          <div class="card-subtitle">The little icon in browser tabs</div>
        </div>
      </div>
    </div>
    
    <?php if ($brandFavicon): ?>
      <div style="display:flex; align-items:center; gap:20px; padding:20px; background:var(--bg-surface); border-radius:var(--radius); margin-bottom:16px;">
        <img src="<?= e($brandFavicon) ?>" alt="Current favicon" style="width:32px; height:32px;">
        <div style="flex:1;">
          <div style="font-weight:var(--weight-semibold);">Current favicon</div>
          <div style="font-size:var(--text-xs); color:var(--text-tertiary); word-break:break-all;"><?= e(basename($brandFavicon)) ?></div>
        </div>
        <form method="POST" data-confirm="Remove current favicon?" style="margin:0;">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="remove_favicon">
          <button type="submit" class="btn btn-danger btn-sm"><?= icon('trash', 12) ?> Remove</button>
        </form>
      </div>
    <?php endif; ?>
    
    <div class="field">
      <label class="field-label">Upload New Favicon</label>
      <input type="file" name="brand_favicon" class="input" accept="image/png,image/x-icon,image/vnd.microsoft.icon,image/svg+xml">
      <div class="field-hint">PNG (32×32 or 64×64), ICO, or SVG. Max 1MB.</div>
    </div>
  </div>
  
  <!-- Colors -->
  <div class="card mb-3">
    <div class="card-header">
      <div style="display:flex; align-items:center; gap:12px;">
        <div class="icon-box" style="background:<?= e($primaryColor) ?>22; color:<?= e($primaryColor) ?>;"><?= icon('sliders') ?></div>
        <div>
          <div class="card-title">Brand Colors</div>
          <div class="card-subtitle">Colors used across the platform</div>
        </div>
      </div>
    </div>
    
    <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;" class="form-grid">
      <div class="field">
        <label class="field-label">Primary Color</label>
        <div style="display:flex; gap:10px; align-items:center;">
          <input type="color" name="brand_primary_color" value="<?= e($primaryColor) ?>" style="width:60px; height:42px; border:1px solid var(--border); border-radius:var(--radius); cursor:pointer; background:none;">
          <input type="text" class="input" value="<?= e($primaryColor) ?>" readonly style="font-family:var(--font-mono);">
        </div>
        <div class="field-hint">Main brand color for buttons, links, highlights</div>
      </div>
      
      <div class="field">
        <label class="field-label">Accent Color</label>
        <div style="display:flex; gap:10px; align-items:center;">
          <input type="color" name="brand_accent_color" value="<?= e($accentColor) ?>" style="width:60px; height:42px; border:1px solid var(--border); border-radius:var(--radius); cursor:pointer; background:none;">
          <input type="text" class="input" value="<?= e($accentColor) ?>" readonly style="font-family:var(--font-mono);">
        </div>
        <div class="field-hint">Secondary accent for hover states</div>
      </div>
    </div>
    
    <div class="alert alert-warning" style="margin-top:16px;">
      <div class="alert-icon"><?= icon('info', 18) ?></div>
      <div class="alert-content">
        <div class="alert-title">Note about colors</div>
        <div>Color changes take effect on the <strong>user side</strong> only. The admin panel keeps its purple theme for distinction.</div>
      </div>
    </div>
  </div>
  
  <!-- Preview -->
  <div class="card mb-3">
    <div class="card-header">
      <div class="card-title">Preview</div>
    </div>
    
    <div style="padding:24px; background:var(--bg-surface); border-radius:var(--radius); text-align:center;">
      <div style="display:inline-flex; align-items:center; gap:14px; margin-bottom:20px;">
        <?php if ($brandLogo): ?>
          <img src="<?= e($brandLogo) ?>" alt="" style="max-height:44px;">
        <?php else: ?>
          <div style="width:44px; height:44px; background:<?= e($primaryColor) ?>; border-radius:10px; display:flex; align-items:center; justify-content:center; color:#0A0E1A; font-weight:800; font-size:20px;">
            <?= e(strtoupper(substr($brandName, 0, 1))) ?>
          </div>
        <?php endif; ?>
        <div style="text-align:left;">
          <div style="font-weight:var(--weight-bold); font-size:var(--text-lg);"><?= e($brandName) ?></div>
          <?php if ($brandTagline): ?>
            <div style="font-size:var(--text-xs); color:var(--text-tertiary);"><?= e($brandTagline) ?></div>
          <?php endif; ?>
        </div>
      </div>
      
      <div style="display:flex; gap:12px; justify-content:center;">
        <button type="button" style="padding:10px 20px; background:<?= e($primaryColor) ?>; color:#0A0E1A; border:none; border-radius:8px; font-weight:600;">
          Primary Button
        </button>
        <button type="button" style="padding:10px 20px; background:transparent; color:<?= e($primaryColor) ?>; border:1px solid <?= e($primaryColor) ?>; border-radius:8px; font-weight:600;">
          Outline Button
        </button>
      </div>
    </div>
  </div>
  
  <button type="submit" class="btn btn-primary btn-lg">
    <?= icon('save', 16) ?> Save Brand Settings
  </button>
</form>

<style>
@media (max-width: 700px) {
  .form-grid { grid-template-columns: 1fr !important; }
}
</style>

<?php require __DIR__ . '/includes/admin-footer.php'; ?>