<?php
$pageTitle = 'Broadcasts';
$currentSection = 'notifications';

require __DIR__ . '/includes/admin-header.php';

$currentAdmin = auth();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    
    if ($action === 'send_broadcast') {
        $title = trim($_POST['title'] ?? '');
        $message = trim($_POST['message'] ?? '');
        $type = $_POST['type'] ?? 'info';
        $target = $_POST['target'] ?? 'all';
        $linkUrl = trim($_POST['link_url'] ?? '');
        $linkLabel = trim($_POST['link_label'] ?? '');
        $icon = trim($_POST['icon'] ?? 'megaphone');
        
        if (!$title || !$message) {
            flash('error', 'Title and message are required');
            redirect('notifications.php');
        }
        
        $validTypes = ['info', 'success', 'warning', 'error', 'announcement'];
        if (!in_array($type, $validTypes)) $type = 'info';
        
        if ($target === 'all') {
            // Single broadcast (user_id = NULL means everyone)
            $stmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message, type, icon, link_url, link_label, sent_by_admin) VALUES (NULL, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$title, $message, $type, $icon, $linkUrl ?: null, $linkLabel ?: null, $currentAdmin['id']]);
            
            $count = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE is_active = 1 AND deleted_at IS NULL")->fetchColumn();
            flash('success', "Broadcast sent to $count active users");
        } elseif ($target === 'admins') {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE role IN ('admin','super_admin') AND is_active = 1");
            $stmt->execute();
            $admins = $stmt->fetchAll();
            
            foreach ($admins as $a) {
                $ins = $pdo->prepare("INSERT INTO notifications (user_id, title, message, type, icon, link_url, link_label, sent_by_admin) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $ins->execute([$a['id'], $title, $message, $type, $icon, $linkUrl ?: null, $linkLabel ?: null, $currentAdmin['id']]);
            }
            flash('success', 'Sent to ' . count($admins) . ' admins');
        } elseif ($target === 'active_paying') {
            // Users who have made at least one successful payment
            $stmt = $pdo->prepare("SELECT DISTINCT user_id FROM payments WHERE status = 'success'");
            $stmt->execute();
            $userIds = array_column($stmt->fetchAll(), 'user_id');
            
            foreach ($userIds as $uid) {
                $ins = $pdo->prepare("INSERT INTO notifications (user_id, title, message, type, icon, link_url, link_label, sent_by_admin) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $ins->execute([$uid, $title, $message, $type, $icon, $linkUrl ?: null, $linkLabel ?: null, $currentAdmin['id']]);
            }
            flash('success', 'Sent to ' . count($userIds) . ' paying customers');
        }
        
        log_activity('admin.broadcast_sent', $currentAdmin['id'], null, null, ['title' => $title, 'target' => $target]);
        redirect('notifications.php');
    }
    
    if ($action === 'delete_broadcast') {
        $id = (int)($_POST['id'] ?? 0);
        // Delete the broadcast (only affects the broadcast one with user_id = null)
        $pdo->prepare("DELETE FROM notifications WHERE id = ? AND user_id IS NULL")->execute([$id]);
        flash('success', 'Broadcast deleted');
        redirect('notifications.php');
    }
}

// Get recent broadcasts (user_id IS NULL)
$broadcasts = $pdo->query("
    SELECT n.*, u.name as admin_name
    FROM notifications n
    LEFT JOIN users u ON u.id = n.sent_by_admin
    WHERE n.user_id IS NULL
    ORDER BY n.created_at DESC
    LIMIT 30
")->fetchAll();

// Stats
$totalNotifs = (int)$pdo->query("SELECT COUNT(*) FROM notifications")->fetchColumn();
$totalBroadcasts = (int)$pdo->query("SELECT COUNT(*) FROM notifications WHERE user_id IS NULL")->fetchColumn();
$totalUsers = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE is_active = 1 AND deleted_at IS NULL")->fetchColumn();
?>

<?= ui_page_header('Broadcasts', 'Send announcements to your users') ?>

<?php if (flash('success')): ?>
  <?= ui_alert(flash('success'), 'success') ?>
<?php endif; ?>
<?php if (flash('error')): ?>
  <?= ui_alert(flash('error'), 'danger') ?>
<?php endif; ?>

<div class="stats">
  <?= ui_stat('Total Notifications', num($totalNotifs), 'bell', 'brand') ?>
  <?= ui_stat('Broadcasts Sent', num($totalBroadcasts), 'megaphone', 'purple') ?>
  <?= ui_stat('Active Users', num($totalUsers), 'users', 'success') ?>
</div>

<!-- New Broadcast Form -->
<div class="card mb-3">
  <div class="card-header">
    <div style="display:flex; align-items:center; gap:12px;">
      <div class="icon-box icon-box-purple"><?= icon('megaphone') ?></div>
      <div>
        <div class="card-title">Send New Broadcast</div>
        <div class="card-subtitle">Reach your users with important announcements</div>
      </div>
    </div>
  </div>
  
  <form method="POST">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="send_broadcast">
    
    <div style="display:grid; grid-template-columns:2fr 1fr; gap:16px;" class="form-grid">
      <div class="field">
        <label class="field-label">Title <span class="required">*</span></label>
        <input type="text" name="title" class="input" required maxlength="200" placeholder="e.g. New Feature: AI Image Editor is Live!">
      </div>
      
      <div class="field">
        <label class="field-label">Type</label>
        <select name="type" class="select">
          <option value="info">ℹ️ Info</option>
          <option value="success">✅ Success</option>
          <option value="warning">⚠️ Warning</option>
          <option value="error">❌ Alert</option>
          <option value="announcement">📢 Announcement</option>
        </select>
      </div>
    </div>
    
    <div class="field">
      <label class="field-label">Message <span class="required">*</span></label>
      <textarea name="message" class="textarea" required style="min-height:120px;" placeholder="What would you like to tell your users?"></textarea>
    </div>
    
    <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:16px;" class="form-grid">
      <div class="field">
        <label class="field-label">Icon</label>
        <select name="icon" class="select">
          <option value="megaphone">📢 Megaphone</option>
          <option value="bell">🔔 Bell</option>
          <option value="star">⭐ Star</option>
          <option value="gift">🎁 Gift</option>
          <option value="zap">⚡ Zap</option>
          <option value="alert-triangle">⚠️ Warning</option>
          <option value="check-circle">✅ Check</option>
          <option value="info">ℹ️ Info</option>
        </select>
      </div>
      
      <div class="field">
        <label class="field-label">Action Link (optional)</label>
        <input type="url" name="link_url" class="input" placeholder="https://... or relative /billing.php">
      </div>
      
      <div class="field">
        <label class="field-label">Link Button Label</label>
        <input type="text" name="link_label" class="input" placeholder="e.g. Learn more" maxlength="50">
      </div>
    </div>
    
    <div class="field">
      <label class="field-label">Send To</label>
      <select name="target" class="select">
        <option value="all">👥 All Active Users (<?= num($totalUsers) ?>)</option>
        <option value="active_paying">💳 Paying Customers Only</option>
        <option value="admins">🛡️ Admins Only</option>
      </select>
    </div>
    
    <button type="submit" class="btn btn-primary btn-lg" data-confirm="Send this broadcast to selected users? This cannot be undone.">
      <?= icon('megaphone', 16) ?> Send Broadcast
    </button>
  </form>
</div>

<!-- Recent Broadcasts -->
<div class="card" style="padding:0;">
  <div class="card-header" style="padding:20px 24px; margin:0;">
    <div class="card-title">Recent Broadcasts</div>
  </div>
  
  <?php if (empty($broadcasts)): ?>
    <?= ui_empty('megaphone', 'No broadcasts sent yet', 'Send your first announcement using the form above.') ?>
  <?php else: ?>
    <div class="data-list" style="padding:12px;">
      <?php foreach ($broadcasts as $b): ?>
        <?php
          $colorMap = [
              'info' => 'brand',
              'success' => 'success',
              'warning' => 'warning',
              'error' => 'danger',
              'announcement' => 'purple',
          ];
          $color = $colorMap[$b['type']] ?? 'brand';
        ?>
        <div class="data-row" style="align-items:flex-start; padding:16px;">
          <div class="icon-box icon-box-<?= e($color) ?>" style="flex-shrink:0;">
            <?= icon($b['icon'] ?? 'megaphone', 18) ?>
          </div>
          <div class="data-row-main">
            <div style="display:flex; justify-content:space-between; gap:10px; margin-bottom:4px; flex-wrap:wrap;">
              <div style="font-weight:var(--weight-semibold); color:var(--text-primary);">
                <?= e($b['title']) ?>
              </div>
              <div style="font-size:var(--text-xs); color:var(--text-tertiary);">
                <?= time_ago($b['created_at']) ?>
              </div>
            </div>
            <div style="color:var(--text-secondary); font-size:var(--text-sm); line-height:var(--leading-relaxed); margin-bottom:8px;">
              <?= nl2br(e($b['message'])) ?>
            </div>
            <div style="display:flex; align-items:center; gap:8px; font-size:var(--text-xs); color:var(--text-tertiary); flex-wrap:wrap;">
              <?= ui_badge(ucfirst($b['type']), $color) ?>
              <?php if ($b['admin_name']): ?>
                <span>By <?= e($b['admin_name']) ?></span>
              <?php endif; ?>
              <form method="POST" style="margin-left:auto;" data-confirm="Delete this broadcast?">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete_broadcast">
                <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                <button type="submit" class="btn btn-ghost btn-xs" style="color:var(--danger);">
                  <?= icon('trash', 12) ?>
                </button>
              </form>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<style>
@media (max-width: 700px) {
  .form-grid { grid-template-columns: 1fr !important; }
}
</style>

<?php require __DIR__ . '/includes/admin-footer.php'; ?>