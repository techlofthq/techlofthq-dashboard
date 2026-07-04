<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/ui.php';

Auth::require();
$user = auth();

$pageTitle = 'Settings';
$currentPage = 'settings';

$profileErrors = [];
$passwordErrors = [];
$profileSuccess = false;
$passwordSuccess = false;

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_profile') {
    csrf_verify();
    
    $name  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $bio   = trim($_POST['bio'] ?? '');
    
    if (strlen($name) < 2) $profileErrors[] = 'Name is required';
    if (!is_valid_email($email)) $profileErrors[] = 'Valid email required';
    
    if (empty($profileErrors) && $email !== $user['email']) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->execute([$email, $user['id']]);
        if ($stmt->fetch()) $profileErrors[] = 'Email already in use';
    }
    
    if (empty($profileErrors)) {
        $pdo->prepare("UPDATE users SET name = ?, email = ?, phone = ?, bio = ? WHERE id = ?")
            ->execute([$name, $email, $phone ?: null, $bio ?: null, $user['id']]);
        
        log_activity('user.profile_updated', $user['id']);
        $profileSuccess = true;
        
        // Refresh user data
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$user['id']]);
        $user = $stmt->fetch();
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'change_password') {
    csrf_verify();
    
    $current = $_POST['current_password'] ?? '';
    $new = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    
    if (!Auth::verifyPassword($current, $user['password'])) {
        $passwordErrors[] = 'Current password is incorrect';
    }
    if (strlen($new) < 8) $passwordErrors[] = 'New password must be at least 8 characters';
    if ($new !== $confirm) $passwordErrors[] = 'Passwords do not match';
    
    if (empty($passwordErrors)) {
        $hash = Auth::hashPassword($new);
        $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$hash, $user['id']]);
        
        log_activity('user.password_changed', $user['id']);
        $passwordSuccess = true;
    }
}

// Handle preferences
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_preferences') {
    csrf_verify();
    
    $currency = $_POST['currency_preference'] ?? 'NGN';
    $timezone = $_POST['timezone'] ?? 'Africa/Lagos';
    
    if (!in_array($currency, ['NGN', 'USD'])) $currency = 'NGN';
    
    $pdo->prepare("UPDATE users SET currency_preference = ?, timezone = ? WHERE id = ?")
        ->execute([$currency, $timezone, $user['id']]);
    
    flash('success', 'Preferences updated');
    redirect(url('settings.php'));
}

require __DIR__ . '/includes/layout/header.php';
?>

<?= ui_page_header('Settings', 'Manage your profile and account preferences') ?>

<?php if (flash('success')): ?>
  <?= ui_alert(flash('success'), 'success') ?>
<?php endif; ?>

<div style="display:grid; grid-template-columns:1fr 1fr; gap:24px;" class="settings-grid">
  
  <!-- Profile -->
  <div class="card">
    <div class="card-header">
      <div style="display:flex; align-items:center; gap:12px;">
        <div class="icon-box icon-box-brand"><?= icon('user') ?></div>
        <div>
          <div class="card-title">Profile Information</div>
          <div class="card-subtitle">Update your personal details</div>
        </div>
      </div>
    </div>
    
    <?php if ($profileSuccess): ?>
      <?= ui_alert('Profile updated successfully!', 'success') ?>
    <?php endif; ?>
    <?php foreach ($profileErrors as $err): ?>
      <?= ui_alert($err, 'danger') ?>
    <?php endforeach; ?>
    
    <form method="POST">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="update_profile">
      
      <div class="field">
        <label class="field-label">Full Name <span class="required">*</span></label>
        <input type="text" name="name" class="input" value="<?= e($user['name']) ?>" required>
      </div>
      
      <div class="field">
        <label class="field-label">Email <span class="required">*</span></label>
        <input type="email" name="email" class="input" value="<?= e($user['email']) ?>" required>
      </div>
      
      <div class="field">
        <label class="field-label">Phone</label>
        <input type="tel" name="phone" class="input" value="<?= e($user['phone'] ?? '') ?>" placeholder="+234...">
      </div>
      
      <div class="field">
        <label class="field-label">Bio</label>
        <textarea name="bio" class="textarea" placeholder="Tell us about yourself..." maxlength="500"><?= e($user['bio'] ?? '') ?></textarea>
      </div>
      
      <button type="submit" class="btn btn-primary">
        <?= icon('save', 16) ?> Save Profile
      </button>
    </form>
  </div>
  
  <!-- Password -->
  <div class="card">
    <div class="card-header">
      <div style="display:flex; align-items:center; gap:12px;">
        <div class="icon-box icon-box-danger"><?= icon('lock') ?></div>
        <div>
          <div class="card-title">Security</div>
          <div class="card-subtitle">Change your password</div>
        </div>
      </div>
    </div>
    
    <?php if ($passwordSuccess): ?>
      <?= ui_alert('Password changed successfully!', 'success') ?>
    <?php endif; ?>
    <?php foreach ($passwordErrors as $err): ?>
      <?= ui_alert($err, 'danger') ?>
    <?php endforeach; ?>
    
    <form method="POST">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="change_password">
      
      <div class="field">
        <label class="field-label">Current Password <span class="required">*</span></label>
        <input type="password" name="current_password" class="input" required>
      </div>
      
      <div class="field">
        <label class="field-label">New Password <span class="required">*</span></label>
        <input type="password" name="new_password" class="input" required minlength="8">
        <div class="field-hint">Minimum 8 characters</div>
      </div>
      
      <div class="field">
        <label class="field-label">Confirm New Password <span class="required">*</span></label>
        <input type="password" name="confirm_password" class="input" required minlength="8">
      </div>
      
      <button type="submit" class="btn btn-primary">
        <?= icon('lock', 16) ?> Update Password
      </button>
    </form>
  </div>
</div>

<!-- Preferences -->
<div class="card mt-3">
  <div class="card-header">
    <div style="display:flex; align-items:center; gap:12px;">
      <div class="icon-box icon-box-purple"><?= icon('sliders') ?></div>
      <div>
        <div class="card-title">Preferences</div>
        <div class="card-subtitle">Customize your experience</div>
      </div>
    </div>
  </div>
  
  <form method="POST">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="update_preferences">
    
    <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px;" class="settings-grid">
      <div class="field">
        <label class="field-label">Preferred Currency</label>
        <select name="currency_preference" class="select">
          <option value="NGN" <?= ($user['currency_preference'] ?? 'NGN') === 'NGN' ? 'selected' : '' ?>>₦ Nigerian Naira (NGN)</option>
          <option value="USD" <?= ($user['currency_preference'] ?? '') === 'USD' ? 'selected' : '' ?>>$ US Dollar (USD)</option>
        </select>
      </div>
      
      <div class="field">
        <label class="field-label">Timezone</label>
        <select name="timezone" class="select">
          <option value="Africa/Lagos" <?= ($user['timezone'] ?? '') === 'Africa/Lagos' ? 'selected' : '' ?>>Africa/Lagos (WAT)</option>
          <option value="UTC" <?= ($user['timezone'] ?? '') === 'UTC' ? 'selected' : '' ?>>UTC</option>
          <option value="America/New_York" <?= ($user['timezone'] ?? '') === 'America/New_York' ? 'selected' : '' ?>>America/New_York (EST)</option>
          <option value="Europe/London" <?= ($user['timezone'] ?? '') === 'Europe/London' ? 'selected' : '' ?>>Europe/London (GMT)</option>
          <option value="Asia/Tokyo" <?= ($user['timezone'] ?? '') === 'Asia/Tokyo' ? 'selected' : '' ?>>Asia/Tokyo (JST)</option>
        </select>
      </div>
    </div>
    
    <button type="submit" class="btn btn-primary">
      <?= icon('save', 16) ?> Save Preferences
    </button>
  </form>
</div>

<!-- Account Info -->
<div class="card mt-3">
  <div class="card-header">
    <div class="card-title">Account Information</div>
  </div>
  
  <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:16px;">
    <div style="padding:14px; background:var(--bg-surface); border-radius:var(--radius);">
      <div style="font-size:var(--text-xs); color:var(--text-tertiary); text-transform:uppercase; letter-spacing:var(--tracking-wide);">Account ID</div>
      <div style="font-weight:var(--weight-semibold); margin-top:4px; font-family:var(--font-mono); font-size:var(--text-sm);">
        #<?= $user['id'] ?>
      </div>
    </div>
    
    <div style="padding:14px; background:var(--bg-surface); border-radius:var(--radius);">
      <div style="font-size:var(--text-xs); color:var(--text-tertiary); text-transform:uppercase; letter-spacing:var(--tracking-wide);">Member Since</div>
      <div style="font-weight:var(--weight-semibold); margin-top:4px;">
        <?= date('M j, Y', strtotime($user['created_at'])) ?>
      </div>
    </div>
    
    <div style="padding:14px; background:var(--bg-surface); border-radius:var(--radius);">
      <div style="font-size:var(--text-xs); color:var(--text-tertiary); text-transform:uppercase; letter-spacing:var(--tracking-wide);">Last Login</div>
      <div style="font-weight:var(--weight-semibold); margin-top:4px;">
        <?= $user['last_login'] ? time_ago($user['last_login']) : 'First login' ?>
      </div>
    </div>
    
    <div style="padding:14px; background:var(--bg-surface); border-radius:var(--radius);">
      <div style="font-size:var(--text-xs); color:var(--text-tertiary); text-transform:uppercase; letter-spacing:var(--tracking-wide);">Current Balance</div>
      <div style="font-weight:var(--weight-semibold); margin-top:4px; color:var(--brand);">
        <?= num($user['credits']) ?> credits
      </div>
    </div>
    
    <div style="padding:14px; background:var(--bg-surface); border-radius:var(--radius);">
      <div style="font-size:var(--text-xs); color:var(--text-tertiary); text-transform:uppercase; letter-spacing:var(--tracking-wide);">Referral Code</div>
      <div style="font-weight:var(--weight-semibold); margin-top:4px; color:var(--brand); font-family:var(--font-mono);">
        <?= e($user['referral_code'] ?? 'N/A') ?>
      </div>
    </div>
    
    <div style="padding:14px; background:var(--bg-surface); border-radius:var(--radius);">
      <div style="font-size:var(--text-xs); color:var(--text-tertiary); text-transform:uppercase; letter-spacing:var(--tracking-wide);">Role</div>
      <div style="margin-top:4px;">
        <?php if ($user['role'] === 'super_admin'): ?>
          <?= ui_badge('Super Admin', 'purple') ?>
        <?php elseif ($user['role'] === 'admin'): ?>
          <?= ui_badge('Admin', 'brand') ?>
        <?php else: ?>
          <?= ui_badge('User', 'neutral') ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<style>
@media (max-width: 900px) {
  .settings-grid { grid-template-columns: 1fr !important; }
}
</style>

<?php require __DIR__ . '/includes/layout/footer.php'; ?>