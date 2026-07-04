<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/settings.php';

Auth::requireGuest();

// Check if signups are enabled
if (!setting('signup_enabled', 1)) {
    require __DIR__ . '/includes/layout/auth-header.php';
    echo '<div class="auth-card">';
    echo '<div class="auth-header"><div class="auth-brand"><div class="brand-logo">T</div><div class="brand-text"><div class="brand-name">Tech<span>Loft</span></div></div></div>';
    echo '<h1 class="auth-title">Signups Closed</h1>';
    echo '<p class="auth-subtitle">New registrations are temporarily disabled. Please check back later.</p></div>';
    echo '<a href="' . url('login.php') . '" class="btn btn-secondary btn-block">Back to Login</a></div></div>';
    exit;
}

$errors = [];
$name = $email = $phone = '';
$freeCredits = (int)setting('signup_free_credits', 20);

// Handle referral capture
$refCode = $_COOKIE['ref_code'] ?? $_GET['ref'] ?? null;
if ($refCode) {
    $refCode = preg_replace('/[^A-Z0-9]/', '', strtoupper($refCode));
    if ($refCode) {
        setcookie('ref_code', $refCode, time() + 2592000, '/'); // 30 days
    }
}

$referrer = null;
if ($refCode) {
    $stmt = $pdo->prepare("SELECT id, name FROM users WHERE referral_code = ? AND is_active = 1 LIMIT 1");
    $stmt->execute([$refCode]);
    $referrer = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    
    $name    = trim($_POST['name'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $phone   = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm'] ?? '';
    $terms   = !empty($_POST['terms']);
    
    if (strlen($name) < 2) $errors[] = 'Please enter your full name';
    if (!is_valid_email($email)) $errors[] = 'Please enter a valid email';
    if (strlen($password) < 8) $errors[] = 'Password must be at least 8 characters';
    if ($password !== $confirm) $errors[] = 'Passwords do not match';
    if (!$terms) $errors[] = 'You must accept the Terms of Service';
    
    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = 'An account with this email already exists';
        }
    }
    
    if (empty($errors)) {
        $hash = Auth::hashPassword($password);
        $uuid = generate_uuid();
        
        // Referral signup bonus
        $refBonus = $referrer ? (int)setting('referral_signup_bonus', 20) : 0;
        $totalWelcomeCredits = $freeCredits + $refBonus;
        
        try {
            $pdo->beginTransaction();
            
            // Create user
            $stmt = $pdo->prepare("INSERT INTO users (uuid, name, email, phone, password, credits, email_verified, referred_by) VALUES (?, ?, ?, ?, ?, ?, 1, ?)");
            $stmt->execute([$uuid, $name, $email, $phone ?: null, $hash, $totalWelcomeCredits, $referrer['id'] ?? null]);
            $userId = (int)$pdo->lastInsertId();
            
            // Generate referral code
            $newRefCode = 'TL' . str_pad($userId, 6, '0', STR_PAD_LEFT);
            $pdo->prepare("UPDATE users SET referral_code = ? WHERE id = ?")->execute([$newRefCode, $userId]);
            
            // Credit log
            if ($totalWelcomeCredits > 0) {
                $stmt = $pdo->prepare("INSERT INTO credit_transactions (user_id, type, amount, balance_after, description) VALUES (?, 'signup', ?, ?, ?)");
                $stmt->execute([$userId, $totalWelcomeCredits, $totalWelcomeCredits, 'Welcome bonus' . ($refBonus ? " + referral bonus" : '')]);
            }
            
            // Welcome notification
            $welcomeMsg = "You've received $totalWelcomeCredits free credits to try our AI. Start creating now!";
            if ($referrer) {
                $welcomeMsg = "You signed up via {$referrer['name']}'s referral link — enjoy your $totalWelcomeCredits credits (including {$refBonus} bonus)!";
            }
            $stmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message, type, icon) VALUES (?, ?, ?, 'success', 'gift')");
            $stmt->execute([$userId, 'Welcome to Tech Loft HQ! 🎉', $welcomeMsg]);
            
            // Create referral entry
            if ($referrer) {
                $stmt = $pdo->prepare("INSERT INTO referrals (referrer_id, referred_id, status) VALUES (?, ?, 'pending')");
                $stmt->execute([$referrer['id'], $userId]);
                
                // Notify referrer
                $stmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message, type, icon) VALUES (?, ?, ?, 'info', 'user-plus')");
                $stmt->execute([$referrer['id'], 'New Referral Signup! 🎁', "$name just signed up using your link. You'll earn bonus credits when they make their first purchase!"]);
            }
            
            $pdo->commit();
            
            // Clear referral cookie
            setcookie('ref_code', '', time() - 3600, '/');
            
            // Log user in
            $user = $pdo->query("SELECT * FROM users WHERE id = $userId")->fetch();
            Auth::login($user);
            
            log_activity('user.signup', $userId, 'user', $userId, ['referrer' => $referrer['id'] ?? null]);
            
            flash('success', "🎉 Welcome aboard! You got $totalWelcomeCredits free credits to start.");
            redirect(url('dashboard.php'));
            
        } catch (Exception $ex) {
            $pdo->rollBack();
            $errors[] = 'Registration failed. Please try again.';
            error_log('Signup error: ' . $ex->getMessage());
        }
    }
}

$pageTitle = 'Sign Up';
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
    <h1 class="auth-title">Create your account</h1>
    <p class="auth-subtitle">
      Get <strong style="color:var(--brand);"><?= $freeCredits ?> free credits</strong> to start
      <?php if ($referrer): ?>
        <br><small style="color:var(--success);">🎁 Referred by <?= e($referrer['name']) ?> — extra <?= (int)setting('referral_signup_bonus', 20) ?> credits!</small>
      <?php endif; ?>
    </p>
  </div>
  
  <?php foreach ($errors as $err): ?>
    <div class="alert alert-danger">
      <div class="alert-icon"><?= icon('alert-circle', 18) ?></div>
      <div class="alert-content"><?= e($err) ?></div>
    </div>
  <?php endforeach; ?>
  
  <form method="POST" autocomplete="on">
    <?= csrf_field() ?>
    
    <div class="field">
      <label class="field-label">Full Name</label>
      <input type="text" name="name" class="input" value="<?= e($name) ?>" required autofocus placeholder="Your name">
    </div>
    
    <div class="field">
      <label class="field-label">Email Address</label>
      <input type="email" name="email" class="input" value="<?= e($email) ?>" required placeholder="you@example.com">
    </div>
    
    <div class="field">
      <label class="field-label">Phone <span style="color:var(--text-tertiary); font-weight:normal;">(optional)</span></label>
      <input type="tel" name="phone" class="input" value="<?= e($phone) ?>" placeholder="+234...">
    </div>
    
    <div class="field">
      <label class="field-label">Password</label>
      <input type="password" name="password" class="input" required minlength="8" placeholder="At least 8 characters">
    </div>
    
    <div class="field">
      <label class="field-label">Confirm Password</label>
      <input type="password" name="confirm" class="input" required minlength="8" placeholder="Re-enter password">
    </div>
    
    <div class="field">
      <label class="checkbox" style="align-items:flex-start;">
        <input type="checkbox" name="terms" required style="margin-top:3px;">
        <span style="color:var(--text-secondary); font-size:var(--text-sm);">
          I agree to the <a href="<?= url('terms.php') ?>">Terms of Service</a> and <a href="<?= url('privacy.php') ?>">Privacy Policy</a>
        </span>
      </label>
    </div>
    
    <button type="submit" class="btn btn-primary btn-block btn-lg">
      Create Account
      <?= icon('arrow-right', 16) ?>
    </button>
  </form>
  
  <div class="auth-footer">
    Already have an account? <a href="<?= url('login.php') ?>" style="font-weight:var(--weight-semibold);">Sign in</a>
  </div>
</div>

</div><!-- .auth-shell -->

<script src="<?= asset('assets/js/app.js') ?>"></script>
</body>
</html>