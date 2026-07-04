<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/ui.php';

Auth::require();
$user = auth();

$pageTitle = 'Notifications';
$currentPage = 'notifications';

// Handle mark all as read
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'mark_all_read') {
    csrf_verify();
    $pdo->prepare("UPDATE notifications SET is_read = 1, read_at = NOW() WHERE (user_id = ? OR user_id IS NULL) AND is_read = 0")
        ->execute([$user['id']]);
    flash('success', 'All notifications marked as read');
    redirect(url('notifications.php'));
}

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    csrf_verify();
    $notifId = (int)($_POST['notif_id'] ?? 0);
    $pdo->prepare("DELETE FROM notifications WHERE id = ? AND (user_id = ? OR user_id IS NULL)")
        ->execute([$notifId, $user['id']]);
    flash('success', 'Notification deleted');
    redirect(url('notifications.php'));
}

// Auto-mark all as read when viewing
$pdo->prepare("UPDATE notifications SET is_read = 1, read_at = NOW() WHERE (user_id = ? OR user_id IS NULL) AND is_read = 0")
    ->execute([$user['id']]);

// Get all notifications for this user + broadcasts
$stmt = $pdo->prepare("
    SELECT * FROM notifications 
    WHERE (user_id = ? OR user_id IS NULL) 
      AND (expires_at IS NULL OR expires_at > NOW())
    ORDER BY created_at DESC 
    LIMIT 100
");
$stmt->execute([$user['id']]);
$notifications = $stmt->fetchAll();

// Count stats
$stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE (user_id = ? OR user_id IS NULL)");
$stmt->execute([$user['id']]);
$totalNotifs = (int)$stmt->fetchColumn();

$flashSuccess = flash('success');

require __DIR__ . '/includes/layout/header.php';
?>

<?php
$actions = [];
if ($totalNotifs > 0) {
    $actions[] = '
    <form method="POST" style="display:inline;">
      ' . csrf_field() . '
      <input type="hidden" name="action" value="mark_all_read">
      <button type="submit" class="btn btn-secondary btn-sm">
        ' . icon('check', 14) . ' Mark all read
      </button>
    </form>';
}
?>

<?= ui_page_header('Notifications', 'Updates, alerts, and announcements', $actions) ?>

<?php if ($flashSuccess): ?>
  <?= ui_alert($flashSuccess, 'success') ?>
<?php endif; ?>

<?php if (empty($notifications)): ?>
  <div class="card" style="padding:0;">
    <?= ui_empty('bell', 'You are all caught up', "We'll notify you here when there's something new.") ?>
  </div>
<?php else: ?>
  
  <div class="data-list">
    <?php foreach ($notifications as $n): ?>
      <?php
        $iconName = $n['icon'] ?? 'info';
        $type = $n['type'] ?? 'info';
        $colorMap = [
            'info' => 'brand',
            'success' => 'success',
            'warning' => 'warning',
            'error' => 'danger',
            'announcement' => 'purple',
        ];
        $color = $colorMap[$type] ?? 'brand';
      ?>
      
      <div class="data-row" style="align-items:flex-start; padding:18px;">
        <div class="icon-box icon-box-<?= e($color) ?>" style="flex-shrink:0;">
          <?= icon($iconName, 18) ?>
        </div>
        
        <div class="data-row-main" style="min-width:0;">
          <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:10px; margin-bottom:4px; flex-wrap:wrap;">
            <div style="font-weight:var(--weight-semibold); color:var(--text-primary); font-size:var(--text-md);">
              <?= e($n['title']) ?>
            </div>
            <div style="font-size:var(--text-xs); color:var(--text-tertiary); white-space:nowrap;">
              <?= time_ago($n['created_at']) ?>
            </div>
          </div>
          
          <div style="color:var(--text-secondary); font-size:var(--text-sm); line-height:var(--leading-relaxed); margin-bottom:8px;">
            <?= nl2br(e($n['message'])) ?>
          </div>
          
          <div style="display:flex; align-items:center; gap:8px; margin-top:8px;">
            <?php if (!empty($n['link_url'])): ?>
              <a href="<?= e($n['link_url']) ?>" class="btn btn-outline btn-xs">
                <?= e($n['link_label'] ?? 'View') ?>
                <?= icon('arrow-right', 12) ?>
              </a>
            <?php endif; ?>
            
            <?php if ($n['user_id'] === null): ?>
              <?= ui_badge('Broadcast', 'purple') ?>
            <?php endif; ?>
            
            <form method="POST" style="display:inline; margin-left:auto;" data-confirm="Delete this notification?">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="notif_id" value="<?= $n['id'] ?>">
              <button type="submit" class="btn btn-ghost btn-xs" title="Delete" style="color:var(--text-muted);">
                <?= icon('trash', 12) ?>
              </button>
            </form>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
  
<?php endif; ?>

<?php require __DIR__ . '/includes/layout/footer.php'; ?>