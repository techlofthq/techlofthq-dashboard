<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
Auth::requireAdmin();

$userId = (int)($_GET['id'] ?? 0);
if (!$userId) redirect(BASE_URL . '/admin/users.php');

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$targetUser = $stmt->fetch();

if (!$targetUser) {
    flash('error', 'User not found');
    redirect(BASE_URL . '/admin/users.php');
}

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    $currentAdmin = auth();
    
    if ($action === 'add_credits') {
        $amount = (int)($_POST['amount'] ?? 0);
        $note = trim($_POST['note'] ?? 'Admin credit');
        
        if ($amount > 0) {
            $pdo->beginTransaction();
            try {
                $pdo->prepare("UPDATE users SET credits = credits + ? WHERE id = ?")->execute([$amount, $userId]);
                $newBalance = (int)$pdo->query("SELECT credits FROM users WHERE id = $userId")->fetchColumn();
                
                $pdo->prepare("INSERT INTO credit_transactions (user_id, type, amount, balance_after, description) VALUES (?, 'admin_adjust', ?, ?, ?)")
                    ->execute([$userId, $amount, $newBalance, $note . ' (by ' . $currentAdmin['name'] . ')']);
                
                $pdo->prepare("INSERT INTO notifications (user_id, title, message, type, icon, sent_by_admin) VALUES (?, ?, ?, 'success', 'coins', ?)")
                    ->execute([$userId, 'Credits Added by Admin', "You've been credited $amount credits: $note", $currentAdmin['id']]);
                
                $pdo->commit();
                log_activity('admin.credits_added', $currentAdmin['id'], 'user', $userId, ['amount' => $amount]);
                flash('success', "Added $amount credits");
            } catch (Exception $e) {
                $pdo->rollBack();
                flash('error', 'Failed: ' . $e->getMessage());
            }
        }
        redirect("user.php?id=$userId");
        
    } elseif ($action === 'remove_credits') {
        $amount = (int)($_POST['amount'] ?? 0);
        $note = trim($_POST['note'] ?? 'Admin deduction');
        
        if ($amount > 0 && $targetUser['credits'] >= $amount) {
            $pdo->beginTransaction();
            try {
                $pdo->prepare("UPDATE users SET credits = credits - ? WHERE id = ?")->execute([$amount, $userId]);
                $newBalance = (int)$pdo->query("SELECT credits FROM users WHERE id = $userId")->fetchColumn();
                
                $pdo->prepare("INSERT INTO credit_transactions (user_id, type, amount, balance_after, description) VALUES (?, 'admin_adjust', ?, ?, ?)")
                    ->execute([$userId, -$amount, $newBalance, $note . ' (by ' . $currentAdmin['name'] . ')']);
                
                $pdo->commit();
                log_activity('admin.credits_removed', $currentAdmin['id'], 'user', $userId, ['amount' => $amount]);
                flash('success', "Removed $amount credits");
            } catch (Exception $e) {
                $pdo->rollBack();
                flash('error', 'Failed');
            }
        }
        redirect("user.php?id=$userId");
        
    } elseif ($action === 'suspend' && $targetUser['role'] !== 'super_admin') {
        $reason = trim($_POST['reason'] ?? 'No reason provided');
        $pdo->prepare("UPDATE users SET is_suspended = 1, suspension_reason = ? WHERE id = ?")->execute([$reason, $userId]);
        log_activity('admin.user_suspended', $currentAdmin['id'], 'user', $userId, ['reason' => $reason]);
        flash('success', 'User suspended');
        redirect("user.php?id=$userId");
        
    } elseif ($action === 'unsuspend') {
        $pdo->prepare("UPDATE users SET is_suspended = 0, suspension_reason = NULL WHERE id = ?")->execute([$userId]);
        log_activity('admin.user_unsuspended', $currentAdmin['id'], 'user', $userId);
        flash('success', 'User reactivated');
        redirect("user.php?id=$userId");
        
    } elseif ($action === 'send_notification') {
        $title = trim($_POST['title'] ?? '');
        $message = trim($_POST['message'] ?? '');
        $type = $_POST['type'] ?? 'info';
        
        if ($title && $message) {
            $pdo->prepare("INSERT INTO notifications (user_id, title, message, type, sent_by_admin) VALUES (?, ?, ?, ?, ?)")
                ->execute([$userId, $title, $message, $type, $currentAdmin['id']]);
            flash('success', 'Notification sent');
        }
        redirect("user.php?id=$userId");
    }
}

// Get user stats
$paymentStats = $pdo->prepare("SELECT COUNT(*) as c, COALESCE(SUM(amount_ngn_kobo),0) as s FROM payments WHERE user_id = ? AND status = 'success'");
$paymentStats->execute([$userId]);
$paymentData = $paymentStats->fetch();

$sessionStats = $pdo->prepare("SELECT COUNT(*) as c, COALESCE(SUM(credits_charged),0) as credits FROM tool_usage WHERE user_id = ? AND status = 'completed'");
$sessionStats->execute([$userId]);
$sessionData = $sessionStats->fetch();

// Recent credit transactions
$recentTx = $pdo->prepare("SELECT * FROM credit_transactions WHERE user_id = ? ORDER BY created_at DESC LIMIT 15");
$recentTx->execute([$userId]);
$transactions = $recentTx->fetchAll();

$pageTitle = 'User: ' . $targetUser['name'];
$currentSection = 'users';

require __DIR__ . '/includes/admin-header.php';
?>

<div style="margin-bottom:16px;">
  <a href="users.php" style="font-size:var(--text-sm); display:inline-flex; align-items:center; gap:6px;">
    <?= icon('arrow-left', 14) ?> Back to Users
  </a>
</div>

<?php if (flash('success')): ?>
  <?= ui_alert(flash('success'), 'success') ?>
<?php endif; ?>
<?php if (flash('error')): ?>
  <?= ui_alert(flash('error'), 'danger') ?>
<?php endif; ?>

<!-- User Header -->
<div class="card mb-3">
  <div style="display:flex; align-items:center; gap:16px; flex-wrap:wrap;">
    <div class="avatar avatar-xl">
      <?php if (!empty($targetUser['avatar_url'])): ?>
        <img src="<?= e($targetUser['avatar_url']) ?>" alt="">
      <?php else: ?>
        <?= e(strtoupper(substr($targetUser['name'], 0, 1))) ?>
      <?php endif; ?>
    </div>
    <div style="flex:1; min-width:200px;">
      <div style="display:flex; align-items:center; gap:10px; margin-bottom:4px; flex-wrap:wrap;">
        <h1 style="font-size:var(--text-2xl); margin:0;"><?= e($targetUser['name']) ?></h1>
        <?php if ($targetUser['role'] === 'super_admin'): ?>
          <?= ui_badge('SUPER ADMIN', 'purple') ?>
        <?php elseif ($targetUser['role'] === 'admin'): ?>
          <?= ui_badge('ADMIN', 'purple') ?>
        <?php endif; ?>
        <?php if ($targetUser['is_suspended']): ?>
          <?= ui_badge('SUSPENDED', 'danger') ?>
        <?php elseif ($targetUser['is_active']): ?>
          <?= ui_badge('ACTIVE', 'success') ?>
        <?php else: ?>
          <?= ui_badge('INACTIVE', 'neutral') ?>
        <?php endif; ?>
      </div>
      <div style="color:var(--text-secondary); font-size:var(--text-sm);">
        <?= e($targetUser['email']) ?>
        <?php if ($targetUser['phone']): ?> · <?= e($targetUser['phone']) ?><?php endif; ?>
      </div>
      <div style="color:var(--text-tertiary); font-size:var(--text-xs); margin-top:4px;">
        Joined <?= date('M j, Y', strtotime($targetUser['created_at'])) ?>
        · ID #<?= $targetUser['id'] ?>
        · Ref: <?= e($targetUser['referral_code'] ?? 'N/A') ?>
      </div>
    </div>
  </div>
  
  <?php if ($targetUser['is_suspended'] && $targetUser['suspension_reason']): ?>
    <div class="alert alert-danger" style="margin-top:16px; margin-bottom:0;">
      <div class="alert-icon"><?= icon('alert-triangle', 18) ?></div>
      <div class="alert-content">
        <div class="alert-title">Suspension Reason</div>
        <div><?= e($targetUser['suspension_reason']) ?></div>
      </div>
    </div>
  <?php endif; ?>
</div>

<!-- Stats -->
<div class="stats">
  <?= ui_stat('Current Balance', num($targetUser['credits']), 'coins', 'brand') ?>
  <?= ui_stat('Total Spent', money((int)$paymentData['s']), 'dollar-sign', 'success', $paymentData['c'] . ' payments') ?>
  <?= ui_stat('Sessions', num($sessionData['c']), 'video', 'orange', num($sessionData['credits']) . ' credits used') ?>
  <?= ui_stat('Referrals', num($targetUser['referral_earnings'] ?? 0) . ' earned', 'gift', 'purple') ?>
</div>

<div style="display:grid; grid-template-columns:1fr 1fr; gap:20px;" class="admin-grid">
  
  <!-- Manage Credits -->
  <div class="card">
    <div class="card-header">
      <div style="display:flex; align-items:center; gap:12px;">
        <div class="icon-box icon-box-brand"><?= icon('coins') ?></div>
        <div class="card-title">Manage Credits</div>
      </div>
    </div>
    
    <form method="POST" style="margin-bottom:16px;">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add_credits">
      <div class="field">
        <label class="field-label">Add Credits</label>
        <input type="number" name="amount" class="input" placeholder="e.g. 500" min="1" required>
      </div>
      <div class="field">
        <label class="field-label">Reason / Note</label>
        <input type="text" name="note" class="input" placeholder="Bonus, refund, etc.">
      </div>
      <button type="submit" class="btn btn-success btn-block">
        <?= icon('plus', 16) ?> Add Credits
      </button>
    </form>
    
    <div class="divider"></div>
    
    <form method="POST" data-confirm="Deduct credits from this user?">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="remove_credits">
      <div class="field">
        <label class="field-label">Remove Credits</label>
        <input type="number" name="amount" class="input" placeholder="e.g. 100" min="1" required max="<?= (int)$targetUser['credits'] ?>">
      </div>
      <div class="field">
        <label class="field-label">Reason / Note</label>
        <input type="text" name="note" class="input" placeholder="Reason...">
      </div>
      <button type="submit" class="btn btn-danger btn-block">
        <?= icon('minus', 16) ?> Remove Credits
      </button>
    </form>
  </div>
  
  <!-- Account Actions -->
  <div class="card">
    <div class="card-header">
      <div style="display:flex; align-items:center; gap:12px;">
        <div class="icon-box icon-box-warning"><?= icon('shield') ?></div>
        <div class="card-title">Account Actions</div>
      </div>
    </div>
    
    <?php if ($targetUser['role'] === 'super_admin'): ?>
      <?= ui_alert('Cannot modify super admin accounts.', 'warning') ?>
    <?php else: ?>
      <?php if ($targetUser['is_suspended']): ?>
        <form method="POST" data-confirm="Reactivate this user's account?">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="unsuspend">
          <button type="submit" class="btn btn-success btn-block">
            <?= icon('check', 16) ?> Reactivate Account
          </button>
        </form>
      <?php else: ?>
        <form method="POST" data-confirm="Suspend this user's account?">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="suspend">
          <div class="field">
            <label class="field-label">Suspension Reason</label>
            <input type="text" name="reason" class="input" placeholder="Reason for suspension" required>
          </div>
          <button type="submit" class="btn btn-danger btn-block">
            <?= icon('lock', 16) ?> Suspend Account
          </button>
        </form>
      <?php endif; ?>
    <?php endif; ?>
    
    <div class="divider"></div>
    
    <div style="font-weight:var(--weight-semibold); margin-bottom:12px;">Send Notification</div>
    <form method="POST">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="send_notification">
      <div class="field">
        <label class="field-label">Title</label>
        <input type="text" name="title" class="input" required>
      </div>
      <div class="field">
        <label class="field-label">Message</label>
        <textarea name="message" class="textarea" required style="min-height:80px;"></textarea>
      </div>
      <div class="field">
        <label class="field-label">Type</label>
        <select name="type" class="select">
          <option value="info">Info</option>
          <option value="success">Success</option>
          <option value="warning">Warning</option>
          <option value="error">Error</option>
        </select>
      </div>
      <button type="submit" class="btn btn-primary btn-block">
        <?= icon('mail', 16) ?> Send Notification
      </button>
    </form>
  </div>
</div>

<!-- Credit History -->
<div class="card mt-3" style="padding:0;">
  <div class="card-header" style="padding:20px 24px; margin:0;">
    <div class="card-title">Credit History</div>
  </div>
  
  <?php if (empty($transactions)): ?>
    <?= ui_empty('activity', 'No credit activity yet', '') ?>
  <?php else: ?>
    <div style="padding:12px;">
      <div class="data-list">
        <?php foreach ($transactions as $tx): ?>
          <div class="data-row">
            <?php
              $isCredit = $tx['amount'] > 0;
              $iconColor = $isCredit ? 'success' : 'danger';
              $iconName = $isCredit ? 'plus' : 'minus';
            ?>
            <div class="icon-box icon-box-sm icon-box-<?= $iconColor ?>">
              <?= icon($iconName, 14) ?>
            </div>
            <div class="data-row-main">
              <div class="data-row-title" style="color:var(--text-primary);">
                <?= e($tx['description'] ?? ucfirst($tx['type'])) ?>
              </div>
              <div class="data-row-sub">
                <?= e(ucfirst(str_replace('_', ' ', $tx['type']))) ?>
                · <?= time_ago($tx['created_at']) ?>
              </div>
            </div>
            <div style="text-align:right;">
              <div style="font-weight:var(--weight-semibold); color:<?= $isCredit ? 'var(--success)' : 'var(--danger)' ?>;">
                <?= $isCredit ? '+' : '' ?><?= num((int)$tx['amount']) ?>
              </div>
              <div style="font-size:var(--text-xs); color:var(--text-tertiary);">
                Bal: <?= num((int)$tx['balance_after']) ?>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>
</div>

<style>
@media (max-width: 900px) {
  .admin-grid { grid-template-columns: 1fr !important; }
}
</style>

<?php require __DIR__ . '/includes/admin-footer.php'; ?>