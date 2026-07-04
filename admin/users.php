<?php
$pageTitle = 'Users';
$currentSection = 'users';

require __DIR__ . '/includes/admin-header.php';

// Filters
$search = trim($_GET['q'] ?? '');
$filterRole = $_GET['role'] ?? 'all';
$filterStatus = $_GET['status'] ?? 'all';
$sort = $_GET['sort'] ?? 'newest';

// Pagination
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 25;
$offset = ($page - 1) * $perPage;

// Build query
$conditions = ["deleted_at IS NULL"];
$params = [];

if ($search) {
    $conditions[] = "(name LIKE ? OR email LIKE ? OR phone LIKE ? OR referral_code LIKE ?)";
    $searchLike = "%$search%";
    $params[] = $searchLike;
    $params[] = $searchLike;
    $params[] = $searchLike;
    $params[] = $searchLike;
}

if ($filterRole !== 'all') {
    if ($filterRole === 'admin') {
        $conditions[] = "role IN ('admin','super_admin')";
    } else {
        $conditions[] = "role = ?";
        $params[] = $filterRole;
    }
}

if ($filterStatus === 'active') {
    $conditions[] = "is_active = 1 AND is_suspended = 0";
} elseif ($filterStatus === 'suspended') {
    $conditions[] = "is_suspended = 1";
} elseif ($filterStatus === 'inactive') {
    $conditions[] = "is_active = 0";
}

$where = "WHERE " . implode(' AND ', $conditions);

// Sort
$orderBy = match($sort) {
    'oldest'      => 'created_at ASC',
    'name_asc'    => 'name ASC',
    'name_desc'   => 'name DESC',
    'credits_desc'=> 'credits DESC',
    'credits_asc' => 'credits ASC',
    default       => 'created_at DESC',
};

// Total count
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM users $where");
$countStmt->execute($params);
$totalUsers = (int)$countStmt->fetchColumn();
$totalPages = max(1, ceil($totalUsers / $perPage));

// Get users
$stmt = $pdo->prepare("SELECT * FROM users $where ORDER BY $orderBy LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$users = $stmt->fetchAll();
?>

<?= ui_page_header(
    'Users',
    num($totalUsers) . ' total users',
    ['<a href="' . BASE_URL . '/signup.php" target="_blank" class="btn btn-secondary btn-sm">' . icon('external-link', 14) . ' View Signup Page</a>']
) ?>

<!-- Filters -->
<div class="card mb-3" style="padding:16px;">
  <form method="GET" style="display:grid; grid-template-columns:2fr 1fr 1fr 1fr auto; gap:10px; align-items:end;" class="filter-grid">
    <div>
      <label class="field-label" style="margin-bottom:6px;">Search</label>
      <div class="input-group">
        <span class="input-group-icon"><?= icon('search', 16) ?></span>
        <input type="text" name="q" class="input" placeholder="Name, email, phone, referral code..." value="<?= e($search) ?>">
      </div>
    </div>
    
    <div>
      <label class="field-label" style="margin-bottom:6px;">Role</label>
      <select name="role" class="select">
        <option value="all" <?= $filterRole === 'all' ? 'selected' : '' ?>>All Roles</option>
        <option value="user" <?= $filterRole === 'user' ? 'selected' : '' ?>>Users</option>
        <option value="admin" <?= $filterRole === 'admin' ? 'selected' : '' ?>>Admins</option>
      </select>
    </div>
    
    <div>
      <label class="field-label" style="margin-bottom:6px;">Status</label>
      <select name="status" class="select">
        <option value="all" <?= $filterStatus === 'all' ? 'selected' : '' ?>>All Status</option>
        <option value="active" <?= $filterStatus === 'active' ? 'selected' : '' ?>>Active</option>
        <option value="suspended" <?= $filterStatus === 'suspended' ? 'selected' : '' ?>>Suspended</option>
        <option value="inactive" <?= $filterStatus === 'inactive' ? 'selected' : '' ?>>Inactive</option>
      </select>
    </div>
    
    <div>
      <label class="field-label" style="margin-bottom:6px;">Sort</label>
      <select name="sort" class="select">
        <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest</option>
        <option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>>Oldest</option>
        <option value="name_asc" <?= $sort === 'name_asc' ? 'selected' : '' ?>>Name A-Z</option>
        <option value="name_desc" <?= $sort === 'name_desc' ? 'selected' : '' ?>>Name Z-A</option>
        <option value="credits_desc" <?= $sort === 'credits_desc' ? 'selected' : '' ?>>Most Credits</option>
        <option value="credits_asc" <?= $sort === 'credits_asc' ? 'selected' : '' ?>>Least Credits</option>
      </select>
    </div>
    
    <div>
      <button type="submit" class="btn btn-primary"><?= icon('filter', 14) ?> Filter</button>
    </div>
  </form>
</div>

<!-- Users list -->
<?php if (empty($users)): ?>
  <div class="card" style="padding:0;">
    <?= ui_empty('users', 'No users found', 'Try adjusting your filters.') ?>
  </div>
<?php else: ?>
  
  <!-- DESKTOP TABLE -->
  <div class="table-wrap desktop-only">
    <table class="table">
      <thead>
        <tr>
          <th>User</th>
          <th>Credits</th>
          <th>Lifetime Value</th>
          <th>Status</th>
          <th>Joined</th>
          <th>Last Login</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($users as $u): ?>
          <tr>
            <td>
              <div style="display:flex; align-items:center; gap:10px;">
                <div class="avatar avatar-sm">
                  <?php if (!empty($u['avatar_url'])): ?>
                    <img src="<?= e($u['avatar_url']) ?>" alt="">
                  <?php else: ?>
                    <?= e(strtoupper(substr($u['name'], 0, 1))) ?>
                  <?php endif; ?>
                </div>
                <div>
                  <div style="font-weight:var(--weight-semibold); color:var(--text-primary); display:flex; gap:6px; align-items:center;">
                    <?= e($u['name']) ?>
                    <?php if ($u['role'] === 'super_admin'): ?>
                      <?= ui_badge('SUPER', 'purple') ?>
                    <?php elseif ($u['role'] === 'admin'): ?>
                      <?= ui_badge('ADMIN', 'purple') ?>
                    <?php endif; ?>
                  </div>
                  <div style="font-size:var(--text-xs); color:var(--text-tertiary);"><?= e($u['email']) ?></div>
                </div>
              </div>
            </td>
            <td>
              <div style="font-weight:var(--weight-semibold); color:#a855f7;"><?= num($u['credits']) ?></div>
            </td>
            <td>
              <div style="font-weight:var(--weight-semibold);"><?= money((int)$u['lifetime_spent_kobo']) ?></div>
              <div style="font-size:var(--text-xs); color:var(--text-tertiary);"><?= num($u['lifetime_credits_bought']) ?> credits bought</div>
            </td>
            <td>
              <?php if ($u['is_suspended']): ?>
                <?= ui_badge('Suspended', 'danger') ?>
              <?php elseif (!$u['is_active']): ?>
                <?= ui_badge('Inactive', 'neutral') ?>
              <?php else: ?>
                <?= ui_badge('Active', 'success') ?>
              <?php endif; ?>
            </td>
            <td style="color:var(--text-tertiary); font-size:var(--text-sm);">
              <?= date('M j, Y', strtotime($u['created_at'])) ?>
            </td>
            <td style="color:var(--text-tertiary); font-size:var(--text-sm);">
              <?= $u['last_login'] ? time_ago($u['last_login']) : '—' ?>
            </td>
            <td>
              <a href="user.php?id=<?= $u['id'] ?>" class="btn btn-outline btn-sm">
                Manage <?= icon('arrow-right', 12) ?>
              </a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  
  <!-- MOBILE CARDS -->
  <div class="mobile-only data-list">
    <?php foreach ($users as $u): ?>
      <a href="user.php?id=<?= $u['id'] ?>" class="data-row" style="text-decoration:none; flex-direction:column; align-items:stretch; gap:12px;">
        <div style="display:flex; gap:10px; align-items:center;">
          <div class="avatar avatar-sm">
            <?php if (!empty($u['avatar_url'])): ?>
              <img src="<?= e($u['avatar_url']) ?>" alt="">
            <?php else: ?>
              <?= e(strtoupper(substr($u['name'], 0, 1))) ?>
            <?php endif; ?>
          </div>
          <div style="flex:1; min-width:0;">
            <div style="font-weight:var(--weight-semibold); color:var(--text-primary); display:flex; gap:6px; align-items:center;">
              <?= e($u['name']) ?>
              <?php if ($u['role'] === 'super_admin' || $u['role'] === 'admin'): ?>
                <?= ui_badge('ADMIN', 'purple') ?>
              <?php endif; ?>
            </div>
            <div style="font-size:var(--text-xs); color:var(--text-tertiary); overflow:hidden; text-overflow:ellipsis;"><?= e($u['email']) ?></div>
          </div>
          <?php if ($u['is_suspended']): ?>
            <?= ui_badge('Suspended', 'danger') ?>
          <?php elseif ($u['is_active']): ?>
            <?= ui_badge('Active', 'success') ?>
          <?php else: ?>
            <?= ui_badge('Inactive', 'neutral') ?>
          <?php endif; ?>
        </div>
        
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; padding-top:10px; border-top:1px solid var(--border);">
          <div>
            <div style="font-size:var(--text-xs); color:var(--text-tertiary); text-transform:uppercase;">Credits</div>
            <div style="font-weight:var(--weight-semibold); color:#a855f7;"><?= num($u['credits']) ?></div>
          </div>
          <div style="text-align:right;">
            <div style="font-size:var(--text-xs); color:var(--text-tertiary); text-transform:uppercase;">Spent</div>
            <div style="font-weight:var(--weight-semibold);"><?= money((int)$u['lifetime_spent_kobo']) ?></div>
          </div>
        </div>
        
        <div style="display:flex; justify-content:space-between; font-size:var(--text-xs); color:var(--text-tertiary);">
          <span>Joined <?= date('M j, Y', strtotime($u['created_at'])) ?></span>
          <span><?= $u['last_login'] ? time_ago($u['last_login']) : 'Never logged in' ?></span>
        </div>
      </a>
    <?php endforeach; ?>
  </div>
  
  <!-- Pagination -->
  <?php if ($totalPages > 1): ?>
    <?php
      $queryBase = $_GET;
      unset($queryBase['page']);
      $baseQuery = http_build_query($queryBase);
    ?>
    <div style="display:flex; justify-content:center; align-items:center; gap:6px; margin-top:24px; flex-wrap:wrap;">
      <?php if ($page > 1): ?>
        <a href="?<?= $baseQuery ?>&page=<?= $page - 1 ?>" class="btn btn-secondary btn-sm">
          <?= icon('chevron-left', 14) ?> Previous
        </a>
      <?php endif; ?>
      
      <?php
        $start = max(1, $page - 2);
        $end = min($totalPages, $page + 2);
        for ($i = $start; $i <= $end; $i++):
      ?>
        <a href="?<?= $baseQuery ?>&page=<?= $i ?>" class="btn <?= $i === $page ? 'btn-primary' : 'btn-secondary' ?> btn-sm" style="min-width:38px;">
          <?= $i ?>
        </a>
      <?php endfor; ?>
      
      <?php if ($page < $totalPages): ?>
        <a href="?<?= $baseQuery ?>&page=<?= $page + 1 ?>" class="btn btn-secondary btn-sm">
          Next <?= icon('chevron-right', 14) ?>
        </a>
      <?php endif; ?>
    </div>
    
    <div style="text-align:center; color:var(--text-tertiary); font-size:var(--text-xs); margin-top:8px;">
      Showing <?= (($page - 1) * $perPage) + 1 ?>–<?= min($page * $perPage, $totalUsers) ?> of <?= num($totalUsers) ?>
    </div>
  <?php endif; ?>
  
<?php endif; ?>

<style>
.desktop-only { display: block; }
.mobile-only { display: none; }
@media (max-width: 900px) {
  .desktop-only { display: none; }
  .mobile-only { display: block; }
  .filter-grid { grid-template-columns: 1fr !important; gap:12px !important; }
}
</style>

<?php require __DIR__ . '/includes/admin-footer.php'; ?>