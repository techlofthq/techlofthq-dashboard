<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/settings.php';

// If already logged in, redirect
Auth::requireGuest();

$errors = [];
$email = '';
$redirect = $_GET['redirect'] ?? url('dashboard.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (!is_valid_email($email)) {
        $errors[] = 'Please enter a valid email address';
    }
    if (empty($password)) {
        $errors[] = 'Password is required';
    }
    
    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND deleted_at IS NULL LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if (!$user || !Auth::verifyPassword($password, $user['password'])) {
            $errors[] = 'Invalid email or password';
            log_activity('user.login_failed', null, 'user', null, ['email' => $email]);
        } elseif (!$user['is_active']) {
            $errors[] = 'Your account has been deactivated. Please contact support.';
        } elseif ($user['is_suspended']) {
            $errors[] = 'Your account has been suspended: ' . ($user['suspension_reason'] ?: 'Contact support');
        } else {
            Auth::login($user);
            flash('success', 'Welcome back, ' . $user['name'] . '!');
            redirect($redirect);
        }
    }
}

$flashSuccess = flash('success');
$flashError = flash('error');
$googleEnabled = setting('google_login_enabled', 0);

require __DIR__ . '/includes/layout/auth-header.php';
?>

<div class="auth-card">
  <div class="auth-header">
    <div class="auth-brand">
      <div class="brand-logo">T</div>
      <div class="brand-text">
        <div class="brand-name">Tech<span>Loft</span></div>
      </div>
    </div>
    <h1 class="auth-title">Welcome back</h1>
    <p class="auth-subtitle">Sign in to continue creating with AI</p>
  </div>
  
  <?php if ($flashSuccess): ?>
    <div class="alert alert-success">
      <div class="alert-icon"><?= icon('check-circle', 18) ?></div>
      <div class="alert-content"><?= e($flashSuccess) ?></div>
    </div>
  <?php endif; ?>
  
  <?php if ($flashError): ?>
    <div class="alert alert-danger">
      <div class="alert-icon"><?= icon('alert-circle', 18) ?></div>
      <div class="alert-content"><?= e($flashError) ?></div>
    </div>
  <?php endif; ?>
  
  <?php foreach ($errors as $err): ?>
    <div class="alert alert-danger">
      <div class="alert-icon"><?= icon('alert-circle', 18) ?></div>
      <div class="alert-content"><?= e($err) ?></div>
    </div>
  <?php endforeach; ?>
  
  <form method="POST" autocomplete="on">
    <?= csrf_field() ?>
    
    <div class="field">
      <label class="field-label">Email Address</label>
      <input type="email" name="email" class="input" value="<?= e($email) ?>" required autofocus placeholder="you@example.com">
    </div>
    
    <div class="field">
      <label class="field-label">Password</label>
      <input type="password" name="password" class="input" required placeholder="Enter your password">
    </div>
    
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:var(--space-5); font-size:var(--text-sm);">
      <label class="checkbox">
        <input type="checkbox" name="remember">
        <span style="color:var(--text-secondary);">Remember me</span>
      </label>
      <a href="<?= url('forgot-password.php') ?>">Forgot password?</a>
    </div>
    
    <button type="submit" class="btn btn-primary btn-block btn-lg">
      Sign In
      <?= icon('arrow-right', 16) ?>
    </button>
  </form>
  
  <?php if ($googleEnabled): ?>
    <div class="auth-divider">or continue with</div>
    <a href="<?= url('auth/google.php') ?>" class="btn btn-secondary btn-block btn-lg">
      <svg width="18" height="18" viewBox="0 0 24 24"><path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/><path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/><path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/><path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/></svg>
      Sign in with Google
    </a>
  <?php endif; ?>
  
  <div class="auth-footer">
    Don't have an account? <a href="<?= url('signup.php') ?>" style="font-weight:var(--weight-semibold);">Sign up free</a>
  </div>
</div>

</div><!-- .auth-shell -->

<script src="<?= asset('assets/js/app.js') ?>"></script>
</body>
</html>