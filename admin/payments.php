<?php
$pageTitle = 'Payments';
$currentSection = 'payments';

require __DIR__ . '/includes/admin-header.php';

// Handle payment status update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    $paymentId = (int)($_POST['payment_id'] ?? 0);
    $currentAdmin = auth();
    
    if ($action === 'mark_success' && $paymentId) {
        $pdo->beginTransaction();
        try {
            // Get payment
            $stmt = $pdo->prepare("SELECT * FROM payments WHERE id = ?");
            $stmt->execute([$paymentId]);
            $payment = $stmt->fetch();
            
            if ($payment && $payment['status'] !== 'success') {
                $totalCredits = $payment['credits'] + $payment['bonus_credits'];
                
                // Update payment
                $pdo->prepare("UPDATE payments SET status = 'success', paid_at = NOW(), admin_note = ? WHERE id = ?")
                    ->execute([trim($_POST['admin_note'] ?? 'Manually confirmed by admin'), $paymentId]);
                
                // Credit user
                $pdo->prepare("UPDATE users SET credits = credits + ?, lifetime_credits_bought = lifetime_credits_bought + ?, lifetime_spent_kobo = lifetime_spent_kobo + ? WHERE id = ?")
                    ->execute([$totalCredits, $totalCredits, $payment['amount_ngn_kobo'], $payment['user_id']]);
                
                // Get new balance
                $newBalance = (int)$pdo->query("SELECT credits FROM users WHERE id = {$payment['user_id']}")->fetchColumn();
                
                // Log transaction
                $pdo->prepare("INSERT INTO credit_transactions (user_id, type, amount, balance_after, related_type, related_id, description) VALUES (?, 'purchase', ?, ?, 'payment', ?, ?)")
                    ->execute([$payment['user_id'], $totalCredits, $newBalance, $paymentId, 'Manual payment approved: ' . $payment['reference']]);
                
                // Notify user
                $pdo->prepare("INSERT INTO notifications (user_id, title, message, type, icon, sent_by_admin) VALUES (?, ?, ?, 'success', 'coins', ?)")
                    ->execute([$payment['user_id'], '💎 Payment Approved!', number_format($totalCredits) . ' credits have been added to your account.', $currentAdmin['id']]);
                
                $pdo->commit();
                log_activity('admin.payment_approved', $currentAdmin['id'], 'payment', $paymentId);
                flash('success', 'Payment approved. User credited with ' . number_format($totalCredits) . ' credits.');
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            flash('error', 'Failed: ' . $e->getMessage());
        }
        redirect('payments.php');
    }
    
    if ($action === 'mark_failed' && $paymentId) {
        $pdo->prepare("UPDATE payments SET status = 'failed', admin_note = ? WHERE id = ? AND status != 'success'")
            ->execute([trim($_POST['admin_note'] ?? 'Marked as failed by admin'), $paymentId]);
        log_activity('admin.payment_failed', $currentAdmin['id'], 'payment', $paymentId);
        flash('success', 'Payment marked as failed');
        redirect('payments.php');
    }
    
    if ($action === 'refund' && $paymentId) {
        $stmt = $pdo->prepare("SELECT * FROM payments WHERE id = ?");
        $stmt->execute([$paymentId]);
        $payment = $stmt->fetch();
        
        if ($payment && $payment['status'] === 'success') {
            $totalCredits = $payment['credits'] + $payment['bonus_credits'];
            
            $pdo->beginTransaction();
            try {
                $pdo->prepare("UPDATE payments SET status = 'refunded', admin_note = ? WHERE id = ?")
                    ->execute([trim($_POST['admin_note'] ?? 'Refunded by admin'), $paymentId]);
                
                // Deduct credits (but don't go negative)
                $pdo->prepare("UPDATE users SET credits = GREATEST(0, credits - ?) WHERE id = ?")
                    ->execute([$totalCredits, $payment['user_id']]);
                
                $newBalance = (int)$pdo->query("SELECT credits FROM users WHERE id = {$payment['user_id']}")->fetchColumn();
                
                $pdo->prepare("INSERT INTO credit_transactions (user_id, type, amount, balance_after, related_type, related_id, description) VALUES (?, 'refund', ?, ?, 'payment', ?, ?)")
                    ->execute([$payment['user_id'], -$totalCredits, $newBalance, $paymentId, 'Refunded: ' . $payment['reference']]);
                
                $pdo->prepare("INSERT INTO notifications (user_id, title, message, type, icon, sent_by_admin) VALUES (?, ?, ?, 'warning', 'alert-circle', ?)")
                    ->execute([$payment['user_id'], 'Payment Refunded', 'Your payment (' . $payment['reference'] . ') has been refunded. Credits reversed.', $currentAdmin['id']]);
                
                $pdo->commit();
                log_activity('admin.payment_refunded', $currentAdmin['id'], 'payment', $paymentId);
                flash('success', 'Payment refunded');
            } catch (Exception $e) {
                $pdo->rollBack();
                flash('error', 'Failed: ' . $e->getMessage());
            }
        }
        redirect('payments.php');
    }
}

// Filters
$filterStatus = $_GET['status'] ?? 'all';
$filterMethod = $_GET['method'] ?? 'all';
$search = trim($_GET['q'] ?? '');

$conditions = ["1=1"];
$params = [];

if ($filterStatus !== 'all') {
    $conditions[] = "p.status = ?";
    $params[] = $filterStatus;
}

if ($filterMethod !== 'all') {
    $conditions[] = "pm.slug = ?";
    $params[] = $filterMethod;
}

if ($search) {
    $conditions[] = "(p.reference LIKE ? OR u.email LIKE ? OR u.name LIKE ?)";
    $s = "%$search%";
    $params[] = $s;
    $params[] = $s;
    $params[] = $s;
}

$where = "WHERE " . implode(' AND ', $conditions);

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 30;
$offset = ($page - 1) * $perPage;

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM payments p LEFT JOIN users u ON u.id = p.user_id LEFT JOIN payment_methods pm ON pm.id = p.payment_method_id $where");
$countStmt->execute($params);
$totalPayments = (int)$countStmt->fetchColumn();
$totalPages = max(1, ceil($totalPayments / $perPage));

$stmt = $pdo->prepare("
    SELECT p.*, u.name as user_name, u.email as user_email, pk.name as package_name, pm.name as method_name, pm.slug as method_slug
    FROM payments p
    LEFT JOIN users u ON u.id = p.user_id
    LEFT JOIN credit_packages pk ON pk.id = p.package_id
    LEFT JOIN payment_methods pm ON pm.id = p.payment_method_id
    $where
    ORDER BY p.created_at DESC
    LIMIT $perPage OFFSET $offset
");
$stmt->execute($params);
$payments = $stmt->fetchAll();

// Overall stats
$revStats = $pdo->query("
    SELECT 
        COALESCE(SUM(CASE WHEN status = 'success' THEN amount_ngn_kobo ELSE 0 END), 0) as total,
        COUNT(CASE WHEN status = 'success' THEN 1 END) as success_count,
        COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_count,
        COUNT(CASE WHEN status = 'failed' THEN 1 END) as failed_count
    FROM payments
")->fetch();
?>

<?= ui_page_header('Payments', num($totalPayments) . ' total transactions') ?>

<?php if (flash('success')): ?>
  <?= ui_alert(flash('success'), 'success') ?>
<?php endif; ?>
<?php if (flash('error')): ?>
  <?= ui_alert(flash('error'), 'danger') ?>
<?php endif; ?>

<!-- Stats -->
<div class="stats">
  <?= ui_stat('Total Revenue', money((int)$revStats['total']), 'dollar-sign', 'success') ?>
  <?= ui_stat('Successful', num($revStats['success_count']), 'check-circle', 'success') ?>
  <?= ui_stat('Pending', num($revStats['pending_count']), 'alert-circle', 'warning') ?>
  <?= ui_stat('Failed', num($revStats['failed_count']), 'x', 'danger') ?>
</div>

<!-- Filters -->
<div class="card mb-3" style="padding:16px;">
  <form method="GET" style="display:grid; grid-template-columns:2fr 1fr 1fr auto; gap:10px; align-items:end;" class="filter-grid">
    <div>
      <label class="field-label" style="margin-bottom:6px;">Search</label>
      <div class="input-group">
        <span class="input-group-icon"><?= icon('search', 16) ?></span>
        <input type="text" name="q" class="input" placeholder="Reference, user email, name..." value="<?= e($search) ?>">
      </div>
    </div>
    
    <div>
      <label class="field-label" style="margin-bottom:6px;">Status</label>
      <select name="status" class="select">
        <option value="all">All Status</option>
        <option value="success" <?= $filterStatus === 'success' ? 'selected' : '' ?>>Success</option>
        <option value="pending" <?= $filterStatus === 'pending' ? 'selected' : '' ?>>Pending</option>
        <option value="failed" <?= $filterStatus === 'failed' ? 'selected' : '' ?>>Failed</option>
        <option value="refunded" <?= $filterStatus === 'refunded' ? 'selected' : '' ?>>Refunded</option>
        <option value="abandoned" <?= $filterStatus === 'abandoned' ? 'selected' : '' ?>>Abandoned</option>
      </select>
    </div>
    
    <div>
      <label class="field-label" style="margin-bottom:6px;">Method</label>
      <select name="method" class="select">
        <option value="all">All Methods</option>
        <option value="paystack" <?= $filterMethod === 'paystack' ? 'selected' : '' ?>>Paystack</option>
        <option value="bank_transfer" <?= $filterMethod === 'bank_transfer' ? 'selected' : '' ?>>Bank Transfer</option>
        <option value="crypto" <?= $filterMethod === 'crypto' ? 'selected' : '' ?>>Crypto</option>
      </select>
    </div>
    
    <div>
      <button type="submit" class="btn btn-primary"><?= icon('filter', 14) ?> Filter</button>
    </div>
  </form>
</div>

<?php if (empty($payments)): ?>
  <div class="card" style="padding:0;">
    <?= ui_empty('receipt', 'No payments found', 'Try adjusting your filters.') ?>
  </div>
<?php else: ?>
  <!-- Desktop -->
  <div class="table-wrap desktop-only">
    <table class="table">
      <thead>
        <tr>
          <th>Reference</th>
          <th>User</th>
          <th>Package</th>
          <th>Amount</th>
          <th>Method</th>
          <th>Status</th>
          <th>Date</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($payments as $p): ?>
          <tr>
            <td style="font-family:var(--font-mono); font-size:var(--text-xs); color:var(--text-tertiary);">
              <?= e($p['reference']) ?>
            </td>
            <td>
              <a href="user.php?id=<?= (int)$p['user_id'] ?>" style="text-decoration:none;">
                <div style="font-weight:var(--weight-semibold); color:var(--text-primary);">
                  <?= e($p['user_name'] ?? 'Unknown') ?>
                </div>
                <div style="font-size:var(--text-xs); color:var(--text-tertiary);">
                  <?= e($p['user_email'] ?? '') ?>
                </div>
              </a>
            </td>
            <td><?= e($p['package_name'] ?? '—') ?></td>
            <td style="font-weight:var(--weight-semibold);">
              <?= money((int)$p['amount_ngn_kobo']) ?>
              <div style="font-size:var(--text-xs); color:var(--text-tertiary);">
                <?= num((int)$p['credits'] + (int)$p['bonus_credits']) ?> credits
              </div>
            </td>
            <td>
              <?php if ($p['method_slug'] === 'paystack'): ?>
                <?= ui_badge('Paystack', 'brand') ?>
              <?php elseif ($p['method_slug'] === 'bank_transfer'): ?>
                <?= ui_badge('Bank Transfer', 'warning') ?>
              <?php elseif ($p['method_slug'] === 'crypto'): ?>
                <?= ui_badge('Crypto', 'purple') ?>
              <?php else: ?>
                <?= e($p['method_name'] ?? '—') ?>
              <?php endif; ?>
            </td>
            <td><?= ui_status_badge($p['status']) ?></td>
            <td style="color:var(--text-tertiary); font-size:var(--text-sm); white-space:nowrap;">
              <?= date('M j, Y', strtotime($p['created_at'])) ?><br>
              <span style="font-size:var(--text-xs);"><?= date('g:i a', strtotime($p['created_at'])) ?></span>
            </td>
            <td>
              <?php if ($p['status'] === 'pending'): ?>
                <div style="display:flex; gap:4px;">
                  <form method="POST" data-confirm="Approve this payment and credit the user?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="mark_success">
                    <input type="hidden" name="payment_id" value="<?= (int)$p['id'] ?>">
                    <button type="submit" class="btn btn-success btn-xs" title="Approve">
                      <?= icon('check', 12) ?>
                    </button>
                  </form>
                  <form method="POST" data-confirm="Mark this payment as failed?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="mark_failed">
                    <input type="hidden" name="payment_id" value="<?= (int)$p['id'] ?>">
                    <button type="submit" class="btn btn-danger btn-xs" title="Reject">
                      <?= icon('x', 12) ?>
                    </button>
                  </form>
                </div>
              <?php elseif ($p['status'] === 'success'): ?>
                <form method="POST" data-confirm="Refund this payment? Credits will be reversed.">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="refund">
                  <input type="hidden" name="payment_id" value="<?= (int)$p['id'] ?>">
                  <button type="submit" class="btn btn-ghost btn-xs" title="Refund" style="color:var(--warning);">
                    <?= icon('refresh', 12) ?>
                  </button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  
  <!-- Mobile -->
  <div class="mobile-only data-list">
    <?php foreach ($payments as $p): ?>
      <div class="data-row" style="flex-direction:column; align-items:stretch; gap:12px;">
        <div style="display:flex; justify-content:space-between; gap:10px;">
          <div style="flex:1; min-width:0;">
            <div style="font-weight:var(--weight-semibold); color:var(--text-primary);">
              <?= e($p['user_name'] ?? 'Unknown') ?>
            </div>
            <div style="font-size:var(--text-xs); color:var(--text-tertiary); overflow:hidden; text-overflow:ellipsis;">
              <?= e($p['user_email'] ?? '') ?>
            </div>
          </div>
          <?= ui_status_badge($p['status']) ?>
        </div>
        
        <div style="display:flex; justify-content:space-between; padding-top:10px; border-top:1px solid var(--border);">
          <div>
            <div style="font-size:var(--text-xs); color:var(--text-tertiary);">Amount</div>
            <div style="font-weight:var(--weight-semibold);"><?= money((int)$p['amount_ngn_kobo']) ?></div>
          </div>
          <div style="text-align:right;">
            <div style="font-size:var(--text-xs); color:var(--text-tertiary);">Credits</div>
            <div style="font-weight:var(--weight-semibold); color:#a855f7;">
              <?= num((int)$p['credits'] + (int)$p['bonus_credits']) ?>
            </div>
          </div>
        </div>
        
        <div style="font-size:var(--text-xs); color:var(--text-muted); font-family:var(--font-mono);">
          <?= e($p['reference']) ?>
        </div>
        
        <?php if ($p['status'] === 'pending'): ?>
          <div style="display:flex; gap:6px;">
            <form method="POST" style="flex:1;" data-confirm="Approve this payment?">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="mark_success">
              <input type="hidden" name="payment_id" value="<?= (int)$p['id'] ?>">
              <button type="submit" class="btn btn-success btn-sm btn-block">Approve</button>
            </form>
            <form method="POST" style="flex:1;" data-confirm="Mark as failed?">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="mark_failed">
              <input type="hidden" name="payment_id" value="<?= (int)$p['id'] ?>">
              <button type="submit" class="btn btn-danger btn-sm btn-block">Reject</button>
            </form>
          </div>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
  
  <!-- Pagination -->
  <?php if ($totalPages > 1): ?>
    <?php
      $queryBase = $_GET;
      unset($queryBase['page']);
      $baseQuery = http_build_query($queryBase);
    ?>
    <div style="display:flex; justify-content:center; gap:6px; margin-top:24px; flex-wrap:wrap;">
      <?php if ($page > 1): ?>
        <a href="?<?= $baseQuery ?>&page=<?= $page - 1 ?>" class="btn btn-secondary btn-sm">← Prev</a>
      <?php endif; ?>
      <?php
        $start = max(1, $page - 2);
        $end = min($totalPages, $page + 2);
        for ($i = $start; $i <= $end; $i++):
      ?>
        <a href="?<?= $baseQuery ?>&page=<?= $i ?>" class="btn <?= $i === $page ? 'btn-primary' : 'btn-secondary' ?> btn-sm" style="min-width:38px;"><?= $i ?></a>
      <?php endfor; ?>
      <?php if ($page < $totalPages): ?>
        <a href="?<?= $baseQuery ?>&page=<?= $page + 1 ?>" class="btn btn-secondary btn-sm">Next →</a>
      <?php endif; ?>
    </div>
  <?php endif; ?>
<?php endif; ?>

<style>
.desktop-only { display: block; }
.mobile-only { display: none; }
@media (max-width: 900px) {
  .desktop-only { display: none; }
  .mobile-only { display: block; }
  .filter-grid { grid-template-columns: 1fr !important; }
}
</style>

<?php require __DIR__ . '/includes/admin-footer.php'; ?>