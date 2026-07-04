<?php
$pageTitle = 'Activity Log';
$currentSection = 'activity';

require __DIR__ . '/includes/admin-header.php';

$filterAction = $_GET['action'] ?? '';
$search = trim($_GET['q'] ?? '');

$where = "1=1";
$params = [];

if ($filterAction) {
    $where .= " AND a.action LIKE ?";
    $params[] = $filterAction . '%';
}

if ($search) {
    $where .= " AND (u.name LIKE ? OR u.email LIKE ? OR a.action LIKE ?)";
    $s = "%$search%";
    $params[] = $s;
    $params[] = $s;
    $params[] = $s;
}

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 50;
$offset = ($page - 1) * $perPage;

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM activity_log a LEFT JOIN users u ON u.id = a.user_id WHERE $where");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$totalPages = max(1, ceil($total / $perPage));

$stmt = $pdo->prepare("
    SELECT a.*, u.name as user_name, u.email as user_email
    FROM activity_log a
    LEFT JOIN users u ON u.id = a.user_id
    WHERE $where
    ORDER BY a.created_at DESC
    LIMIT $perPage OFFSET $offset
");
$stmt->execute($params);
$logs = $stmt->fetchAll();
?>

<?= ui_page_header('Activity Log', num($total) . ' log entries') ?>

<div class="card mb-3" style="padding:16px;">
  <form method="GET" style="display:grid; grid-template-columns:2fr 1fr auto; gap:10px; align-items:end;" class="filter-grid">
    <div>
      <label class="field-label" style="margin-bottom:6px;">Search</label>
      <input type="text" name="q" class="input" placeholder="User, action..." value="<?= e($search) ?>">
    </div>
    <div>
      <label class="field-label" style="margin-bottom:6px;">Action Type</label>
      <select name="action" class="select">
        <option value="">All Actions</option>
        <option value="user." <?= $filterAction === 'user.' ? 'selected' : '' ?>>User Actions</option>
        <option value="admin." <?= $filterAction === 'admin.' ? 'selected' : '' ?>>Admin Actions</option>
        <option value="payment." <?= $filterAction === 'payment.' ? 'selected' : '' ?>>Payments</option>
      </select>
    </div>
    <button type="submit" class="btn btn-primary"><?= icon('filter', 14) ?> Filter</button>
  </form>
</div>

<?php if (empty($logs)): ?>
  <div class="card" style="padding:0;">
    <?= ui_empty('activity', 'No activity yet', '') ?>
  </div>
<?php else: ?>
  <div class="card" style="padding:0;">
    <div class="data-list" style="padding:12px;">
      <?php foreach ($logs as $log): ?>
        <div class="data-row">
          <?php
            $iconMap = [
                'user.login' => ['log-in', 'success'],
                'user.logout' => ['log-out', 'neutral'],
                'user.signup' => ['user-plus', 'brand'],
                'user.login_failed' => ['alert-circle', 'danger'],
                'user.password_changed' => ['lock', 'warning'],
                'user.profile_updated' => ['edit', 'brand'],
                'admin.credits_added' => ['plus', 'success'],
                'admin.credits_removed' => ['minus', 'danger'],
                'admin.user_suspended' => ['lock', 'danger'],
                'admin.user_unsuspended' => ['unlock', 'success'],
                'admin.payment_approved' => ['check-circle', 'success'],
                'admin.payment_refunded' => ['refresh', 'warning'],
                'admin.settings_updated' => ['settings', 'brand'],
                'payment.initiated' => ['credit-card', 'brand'],
                'payment.success' => ['check-circle', 'success'],
                'payment.failed' => ['x', 'danger'],
            ];
            [$logIcon, $logColor] = $iconMap[$log['action']] ?? ['activity', 'neutral'];
          ?>
          <div class="icon-box icon-box-sm icon-box-<?= $logColor ?>">
            <?= icon($logIcon, 14) ?>
          </div>
          <div class="data-row-main">
            <div class="data-row-title" style="color:var(--text-primary); font-size:var(--text-sm);">
              <?= e($log['action']) ?>
              <?php if ($log['entity_type']): ?>
                <span style="color:var(--text-tertiary); font-weight:var(--weight-normal); font-size:var(--text-xs);">
                  → <?= e($log['entity_type']) ?> #<?= (int)$log['entity_id'] ?>
                </span>
              <?php endif; ?>
            </div>
            <div class="data-row-sub">
              <?php if ($log['user_name']): ?>
                <?= e($log['user_name']) ?> ·
              <?php endif; ?>
              <?= e($log['ip_address'] ?? '—') ?> ·
              <?= time_ago($log['created_at']) ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
  
  <?php if ($totalPages > 1): ?>
    <?php
      $qb = $_GET;
      unset($qb['page']);
      $bq = http_build_query($qb);
    ?>
    <div style="display:flex; justify-content:center; gap:6px; margin-top:20px; flex-wrap:wrap;">
      <?php if ($page > 1): ?>
        <a href="?<?= $bq ?>&page=<?= $page - 1 ?>" class="btn btn-secondary btn-sm">← Prev</a>
      <?php endif; ?>
      <span class="btn btn-ghost btn-sm">Page <?= $page ?> of <?= $totalPages ?></span>
      <?php if ($page < $totalPages): ?>
        <a href="?<?= $bq ?>&page=<?= $page + 1 ?>" class="btn btn-secondary btn-sm">Next →</a>
      <?php endif; ?>
    </div>
  <?php endif; ?>
<?php endif; ?>

<?php require __DIR__ . '/includes/admin-footer.php'; ?>