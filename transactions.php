<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/ui.php';

Auth::require();
$user = auth();

$pageTitle = 'Transactions';
$currentPage = 'transactions';

// Filter
$filter = $_GET['status'] ?? 'all';
$validFilters = ['all', 'success', 'pending', 'failed'];
if (!in_array($filter, $validFilters)) $filter = 'all';

// Query
$where = "user_id = ?";
$params = [$user['id']];
if ($filter !== 'all') {
    $where .= " AND status = ?";
    $params[] = $filter;
}

$stmt = $pdo->prepare("
    SELECT p.*, pk.name as package_name, pk.icon as package_icon, pm.name as method_name
    FROM payments p
    LEFT JOIN credit_packages pk ON pk.id = p.package_id
    LEFT JOIN payment_methods pm ON pm.id = p.payment_method_id
    WHERE $where
    ORDER BY p.created_at DESC 
    LIMIT 100
");
$stmt->execute($params);
$payments = $stmt->fetchAll();

// Stats
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_count,
        SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) as success_count,
        COALESCE(SUM(CASE WHEN status = 'success' THEN amount_ngn_kobo ELSE 0 END), 0) as total_spent,
        COALESCE(SUM(CASE WHEN status = 'success' THEN credits + bonus_credits ELSE 0 END), 0) as total_credits
    FROM payments WHERE user_id = ?
");
$stmt->execute([$user['id']]);
$stats = $stmt->fetch() ?: [];

$flashSuccess = flash('success');
$flashError = flash('error');

require __DIR__ . '/includes/layout/header.php';
?>

<?= ui_page_header(
    'Transactions',
    'Your payment history and receipts',
    ['<a href="' . url('billing.php') . '" class="btn btn-primary">' . icon('plus', 16) . ' Buy Credits</a>']
) ?>

<?php if ($flashSuccess): ?>
  <?= ui_alert($flashSuccess, 'success') ?>
<?php endif; ?>
<?php if ($flashError): ?>
  <?= ui_alert($flashError, 'danger') ?>
<?php endif; ?>

<!-- Stats -->
<div class="stats">
  <?= ui_stat('Total Payments', num($stats['total_count'] ?? 0), 'receipt', 'brand') ?>
  <?= ui_stat('Successful', num($stats['success_count'] ?? 0), 'check-circle', 'success') ?>
  <?= ui_stat('Total Spent', money((int)($stats['total_spent'] ?? 0)), 'dollar-sign', 'purple') ?>
  <?= ui_stat('Credits Bought', num($stats['total_credits'] ?? 0), 'coins', 'orange') ?>
</div>

<!-- Filter Tabs -->
<div style="display:flex; gap:8px; margin-bottom:20px; flex-wrap:wrap;">
  <a href="?status=all" class="btn <?= $filter === 'all' ? 'btn-primary' : 'btn-ghost' ?> btn-sm">All</a>
  <a href="?status=success" class="btn <?= $filter === 'success' ? 'btn-primary' : 'btn-ghost' ?> btn-sm">Successful</a>
  <a href="?status=pending" class="btn <?= $filter === 'pending' ? 'btn-primary' : 'btn-ghost' ?> btn-sm">Pending</a>
  <a href="?status=failed" class="btn <?= $filter === 'failed' ? 'btn-primary' : 'btn-ghost' ?> btn-sm">Failed</a>
</div>

<!-- MOBILE: Card view / DESKTOP: Table view -->

<?php if (empty($payments)): ?>
  <div class="card" style="padding:0;">
    <?= ui_empty('receipt', 'No transactions yet', 'Buy your first credit pack to see your payment history here.', '<a href="' . url('billing.php') . '" class="btn btn-primary">' . icon('zap', 16) . ' Buy Credits</a>') ?>
  </div>
<?php else: ?>
  
  <!-- Desktop Table -->
  <div class="table-wrap desktop-only">
    <table class="table">
      <thead>
        <tr>
          <th>Reference</th>
          <th>Package</th>
          <th>Amount</th>
          <th>Credits</th>
          <th>Method</th>
          <th>Status</th>
          <th>Date</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($payments as $p): ?>
          <tr>
            <td style="font-family:var(--font-mono); font-size:var(--text-xs); color:var(--text-tertiary);">
              <?= e($p['reference']) ?>
            </td>
            <td>
              <div style="display:flex; align-items:center; gap:10px;">
                <div class="icon-box icon-box-sm icon-box-brand">
                  <?= icon($p['package_icon'] ?? 'zap', 14) ?>
                </div>
                <div style="font-weight:var(--weight-semibold); color:var(--text-primary);">
                  <?= e($p['package_name'] ?? 'Credits') ?>
                </div>
              </div>
            </td>
            <td style="font-weight:var(--weight-semibold); color:var(--text-primary);">
              <?= money($p['amount_ngn_kobo']) ?>
            </td>
            <td style="color:var(--brand); font-weight:var(--weight-semibold);">
              <?= num($p['credits'] + $p['bonus_credits']) ?>
              <?php if ($p['bonus_credits'] > 0): ?>
                <span style="color:var(--success); font-size:var(--text-xs);"> (+<?= $p['bonus_credits'] ?>)</span>
              <?php endif; ?>
            </td>
            <td style="color:var(--text-secondary); font-size:var(--text-sm);">
              <?= e($p['method_name'] ?? '—') ?>
            </td>
            <td><?= ui_status_badge($p['status']) ?></td>
            <td style="color:var(--text-tertiary); font-size:var(--text-sm); white-space:nowrap;">
              <?= date('M j, Y', strtotime($p['created_at'])) ?><br>
              <span style="font-size:var(--text-xs);"><?= date('g:i a', strtotime($p['created_at'])) ?></span>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  
  <!-- Mobile Cards -->
  <div class="mobile-only data-list">
    <?php foreach ($payments as $p): ?>
      <div class="data-row" style="flex-direction:column; align-items:stretch; gap:12px;">
        <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:12px;">
          <div style="display:flex; align-items:center; gap:10px; flex:1; min-width:0;">
            <div class="icon-box icon-box-sm icon-box-brand"><?= icon($p['package_icon'] ?? 'zap', 14) ?></div>
            <div style="min-width:0;">
              <div class="data-row-title"><?= e($p['package_name'] ?? 'Credits') ?></div>
              <div class="data-row-sub"><?= time_ago($p['created_at']) ?></div>
            </div>
          </div>
          <?= ui_status_badge($p['status']) ?>
        </div>
        <div style="display:flex; justify-content:space-between; padding-top:10px; border-top:1px solid var(--border);">
          <div>
            <div style="font-size:var(--text-xs); color:var(--text-tertiary);">Amount</div>
            <div style="font-weight:var(--weight-semibold);"><?= money($p['amount_ngn_kobo']) ?></div>
          </div>
          <div style="text-align:right;">
            <div style="font-size:var(--text-xs); color:var(--text-tertiary);">Credits</div>
            <div style="font-weight:var(--weight-semibold); color:var(--brand);">
              <?= num($p['credits'] + $p['bonus_credits']) ?>
              <?php if ($p['bonus_credits'] > 0): ?>
                <span style="color:var(--success); font-size:var(--text-xs);">(+<?= $p['bonus_credits'] ?>)</span>
              <?php endif; ?>
            </div>
          </div>
        </div>
        <div style="font-size:var(--text-xs); color:var(--text-muted); font-family:var(--font-mono);">
          <?= e($p['reference']) ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<style>
.desktop-only { display: block; }
.mobile-only { display: none; }
@media (max-width: 768px) {
  .desktop-only { display: none; }
  .mobile-only { display: flex; }
}
</style>

<?php require __DIR__ . '/includes/layout/footer.php'; ?>