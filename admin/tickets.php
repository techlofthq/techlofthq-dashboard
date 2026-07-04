<?php
$pageTitle = 'Support Tickets';
$currentSection = 'tickets';

require __DIR__ . '/includes/admin-header.php';

$currentAdmin = auth();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    
    if ($action === 'reply') {
        $ticketId = (int)($_POST['ticket_id'] ?? 0);
        $message = trim($_POST['message'] ?? '');
        $newStatus = $_POST['new_status'] ?? '';
        $isInternal = !empty($_POST['is_internal']) ? 1 : 0;
        
        if ($ticketId && strlen($message) >= 3) {
            $pdo->beginTransaction();
            try {
                // Add message
                $pdo->prepare("INSERT INTO support_messages (ticket_id, sender_type, sender_id, message, is_internal_note) VALUES (?, 'admin', ?, ?, ?)")
                    ->execute([$ticketId, $currentAdmin['id'], $message, $isInternal]);
                
                // Update ticket
                if (!$isInternal) {
                    $updateFields = "last_reply_at = NOW(), last_reply_by = 'admin', assigned_to = ?";
                    $params = [$currentAdmin['id']];
                    
                    if ($newStatus && in_array($newStatus, ['open','pending_user','in_progress','resolved','closed'])) {
                        $updateFields .= ", status = ?";
                        $params[] = $newStatus;
                        if (in_array($newStatus, ['resolved', 'closed'])) {
                            $updateFields .= ", resolved_at = NOW()";
                        }
                    }
                    
                    $params[] = $ticketId;
                    $pdo->prepare("UPDATE support_tickets SET $updateFields WHERE id = ?")->execute($params);
                    
                    // Notify user
                    $ticket = $pdo->prepare("SELECT user_id, ticket_number FROM support_tickets WHERE id = ?");
                    $ticket->execute([$ticketId]);
                    $t = $ticket->fetch();
                    
                    $pdo->prepare("INSERT INTO notifications (user_id, title, message, type, icon, link_url, link_label, sent_by_admin) VALUES (?, ?, ?, 'info', 'headphones', ?, ?, ?)")
                        ->execute([
                            $t['user_id'],
                            'New reply on your ticket',
                            'Support responded to your ticket ' . $t['ticket_number'],
                            BASE_URL . '/ticket.php?id=' . $ticketId,
                            'View reply',
                            $currentAdmin['id']
                        ]);
                }
                
                $pdo->commit();
                log_activity('admin.ticket_replied', $currentAdmin['id'], 'ticket', $ticketId);
                flash('success', $isInternal ? 'Internal note added' : 'Reply sent to user');
            } catch (Exception $e) {
                $pdo->rollBack();
                flash('error', 'Failed: ' . $e->getMessage());
            }
        }
        redirect('tickets.php?view=' . $ticketId);
    }
    
    if ($action === 'change_status') {
        $ticketId = (int)($_POST['ticket_id'] ?? 0);
        $newStatus = $_POST['new_status'] ?? '';
        
        if ($ticketId && in_array($newStatus, ['open','pending_user','in_progress','resolved','closed'])) {
            $extraSql = '';
            if (in_array($newStatus, ['resolved', 'closed'])) {
                $extraSql = ', resolved_at = NOW()';
            }
            $pdo->prepare("UPDATE support_tickets SET status = ?, assigned_to = ? $extraSql WHERE id = ?")
                ->execute([$newStatus, $currentAdmin['id'], $ticketId]);
            log_activity('admin.ticket_status_changed', $currentAdmin['id'], 'ticket', $ticketId, ['status' => $newStatus]);
            flash('success', 'Status updated');
        }
        redirect('tickets.php?view=' . $ticketId);
    }
    
    if ($action === 'change_priority') {
        $ticketId = (int)($_POST['ticket_id'] ?? 0);
        $priority = $_POST['priority'] ?? '';
        
        if ($ticketId && in_array($priority, ['low','normal','high','urgent'])) {
            $pdo->prepare("UPDATE support_tickets SET priority = ? WHERE id = ?")
                ->execute([$priority, $ticketId]);
            flash('success', 'Priority updated');
        }
        redirect('tickets.php?view=' . $ticketId);
    }
}

$viewingTicket = null;
$messages = [];

if (isset($_GET['view'])) {
    $stmt = $pdo->prepare("
        SELECT t.*, u.name as user_name, u.email as user_email, u.avatar_url as user_avatar
        FROM support_tickets t
        LEFT JOIN users u ON u.id = t.user_id
        WHERE t.id = ?
    ");
    $stmt->execute([(int)$_GET['view']]);
    $viewingTicket = $stmt->fetch();
    
    if ($viewingTicket) {
        $msgStmt = $pdo->prepare("
            SELECT m.*, 
                   u.name as sender_name, u.avatar_url as sender_avatar
            FROM support_messages m
            LEFT JOIN users u ON u.id = m.sender_id
            WHERE m.ticket_id = ?
            ORDER BY m.created_at ASC
        ");
        $msgStmt->execute([(int)$_GET['view']]);
        $messages = $msgStmt->fetchAll();
    }
}

// Filters for list view
$filterStatus = $_GET['status'] ?? 'active';

$where = "1=1";
$params = [];
if ($filterStatus === 'active') {
    $where = "status IN ('open','in_progress','pending_user')";
} elseif ($filterStatus !== 'all') {
    $where = "status = ?";
    $params[] = $filterStatus;
}

$tickets = [];
if (!$viewingTicket) {
    $stmt = $pdo->prepare("
        SELECT t.*, u.name as user_name, u.email as user_email
        FROM support_tickets t
        LEFT JOIN users u ON u.id = t.user_id
        WHERE $where
        ORDER BY 
            CASE t.priority WHEN 'urgent' THEN 1 WHEN 'high' THEN 2 WHEN 'normal' THEN 3 ELSE 4 END,
            t.updated_at DESC
        LIMIT 100
    ");
    $stmt->execute($params);
    $tickets = $stmt->fetchAll();
}

$stats = $pdo->query("
    SELECT
        COUNT(*) as total,
        SUM(CASE WHEN status = 'open' THEN 1 ELSE 0 END) as open,
        SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
        SUM(CASE WHEN status IN ('resolved','closed') THEN 1 ELSE 0 END) as closed,
        SUM(CASE WHEN priority = 'urgent' AND status NOT IN ('resolved','closed') THEN 1 ELSE 0 END) as urgent
    FROM support_tickets
")->fetch();
?>

<?php if ($viewingTicket): ?>
  
  <!-- SINGLE TICKET VIEW -->
  <div style="margin-bottom:16px;">
    <a href="tickets.php" style="font-size:var(--text-sm); display:inline-flex; align-items:center; gap:6px;">
      <?= icon('arrow-left', 14) ?> Back to Tickets
    </a>
  </div>
  
  <?php if (flash('success')): ?>
    <?= ui_alert(flash('success'), 'success') ?>
  <?php endif; ?>
  <?php if (flash('error')): ?>
    <?= ui_alert(flash('error'), 'danger') ?>
  <?php endif; ?>
  
  <!-- Ticket header -->
  <div class="card mb-3">
    <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:16px; flex-wrap:wrap;">
      <div style="flex:1; min-width:200px;">
        <div style="font-family:var(--font-mono); font-size:var(--text-xs); color:var(--text-tertiary); margin-bottom:4px;">
          <?= e($viewingTicket['ticket_number']) ?>
        </div>
        <h1 style="font-size:var(--text-2xl); margin-bottom:8px;"><?= e($viewingTicket['subject']) ?></h1>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
          <?= ui_status_badge($viewingTicket['status']) ?>
          <?php if ($viewingTicket['priority'] === 'urgent'): ?>
            <?= ui_badge('URGENT', 'danger') ?>
          <?php elseif ($viewingTicket['priority'] === 'high'): ?>
            <?= ui_badge('High Priority', 'warning') ?>
          <?php endif; ?>
          <?= ui_badge(ucwords(str_replace('_', ' ', $viewingTicket['category'])), 'neutral') ?>
        </div>
      </div>
      
      <div style="display:flex; gap:8px; flex-wrap:wrap;">
        <form method="POST" style="display:inline;">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="change_status">
          <input type="hidden" name="ticket_id" value="<?= (int)$viewingTicket['id'] ?>">
          <select name="new_status" class="select btn-sm" onchange="this.form.submit()" style="height:34px;">
            <option value="open" <?= $viewingTicket['status'] === 'open' ? 'selected' : '' ?>>Open</option>
            <option value="in_progress" <?= $viewingTicket['status'] === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
            <option value="pending_user" <?= $viewingTicket['status'] === 'pending_user' ? 'selected' : '' ?>>Pending User</option>
            <option value="resolved" <?= $viewingTicket['status'] === 'resolved' ? 'selected' : '' ?>>Resolved</option>
            <option value="closed" <?= $viewingTicket['status'] === 'closed' ? 'selected' : '' ?>>Closed</option>
          </select>
        </form>
        
        <form method="POST" style="display:inline;">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="change_priority">
          <input type="hidden" name="ticket_id" value="<?= (int)$viewingTicket['id'] ?>">
          <select name="priority" class="select btn-sm" onchange="this.form.submit()" style="height:34px;">
            <option value="low" <?= $viewingTicket['priority'] === 'low' ? 'selected' : '' ?>>Low</option>
            <option value="normal" <?= $viewingTicket['priority'] === 'normal' ? 'selected' : '' ?>>Normal</option>
            <option value="high" <?= $viewingTicket['priority'] === 'high' ? 'selected' : '' ?>>High</option>
            <option value="urgent" <?= $viewingTicket['priority'] === 'urgent' ? 'selected' : '' ?>>Urgent</option>
          </select>
        </form>
      </div>
    </div>
    
    <div style="display:flex; align-items:center; gap:12px; margin-top:16px; padding-top:16px; border-top:1px solid var(--border);">
      <div class="avatar avatar-sm">
        <?php if (!empty($viewingTicket['user_avatar'])): ?>
          <img src="<?= e($viewingTicket['user_avatar']) ?>" alt="">
        <?php else: ?>
          <?= e(strtoupper(substr($viewingTicket['user_name'] ?? 'U', 0, 1))) ?>
        <?php endif; ?>
      </div>
      <div style="flex:1;">
        <a href="user.php?id=<?= (int)$viewingTicket['user_id'] ?>" style="text-decoration:none;">
          <div style="font-weight:var(--weight-semibold);"><?= e($viewingTicket['user_name']) ?></div>
        </a>
        <div style="font-size:var(--text-xs); color:var(--text-tertiary);"><?= e($viewingTicket['user_email']) ?></div>
      </div>
      <div style="font-size:var(--text-xs); color:var(--text-tertiary); text-align:right;">
        Opened <?= time_ago($viewingTicket['created_at']) ?><br>
        Updated <?= time_ago($viewingTicket['updated_at']) ?>
      </div>
    </div>
  </div>
  
  <!-- Messages Thread -->
  <div class="card mb-3">
    <div class="card-header">
      <div class="card-title">Conversation (<?= count($messages) ?>)</div>
    </div>
    
    <div style="display:flex; flex-direction:column; gap:16px;">
      <?php foreach ($messages as $m): ?>
        <?php $isAdmin = $m['sender_type'] === 'admin'; ?>
        <div style="display:flex; gap:12px; <?= $isAdmin ? 'flex-direction:row-reverse;' : '' ?>">
          <div class="avatar avatar-sm" style="<?= $isAdmin ? 'background:#a855f7;' : '' ?>">
            <?php if (!empty($m['sender_avatar'])): ?>
              <img src="<?= e($m['sender_avatar']) ?>" alt="">
            <?php else: ?>
              <?= e(strtoupper(substr($m['sender_name'] ?? ($isAdmin ? 'A' : 'U'), 0, 1))) ?>
            <?php endif; ?>
          </div>
          
          <div style="flex:1; max-width:80%;">
            <div style="background:<?= $isAdmin ? 'rgba(168,85,247,0.1)' : 'var(--bg-surface)' ?>; padding:14px 16px; border-radius:var(--radius-lg); border:1px solid <?= $isAdmin ? 'rgba(168,85,247,0.2)' : 'var(--border)' ?>; <?= $m['is_internal_note'] ? 'border-left:3px solid var(--warning);' : '' ?>">
              <div style="display:flex; align-items:center; justify-content:space-between; gap:8px; margin-bottom:6px; flex-wrap:wrap;">
                <div style="font-weight:var(--weight-semibold); font-size:var(--text-sm);">
                  <?= e($m['sender_name'] ?? ($isAdmin ? 'Admin' : 'User')) ?>
                  <?php if ($isAdmin): ?>
                    <span class="badge badge-purple" style="margin-left:4px;">ADMIN</span>
                  <?php endif; ?>
                  <?php if ($m['is_internal_note']): ?>
                    <span class="badge badge-warning" style="margin-left:4px;">INTERNAL</span>
                  <?php endif; ?>
                </div>
                <div style="font-size:var(--text-xs); color:var(--text-tertiary);"><?= time_ago($m['created_at']) ?></div>
              </div>
              <div style="color:var(--text-primary); line-height:var(--leading-relaxed); font-size:var(--text-sm); white-space:pre-wrap;"><?= e($m['message']) ?></div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
  
  <!-- Reply Form -->
  <div class="card">
    <div class="card-header">
      <div class="card-title">Reply</div>
    </div>
    
    <form method="POST">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="reply">
      <input type="hidden" name="ticket_id" value="<?= (int)$viewingTicket['id'] ?>">
      
      <div class="field">
        <textarea name="message" class="textarea" required minlength="3" style="min-height:140px;" placeholder="Type your reply..."></textarea>
      </div>
      
      <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap;">
        <div style="display:flex; align-items:center; gap:14px; flex-wrap:wrap;">
          <label class="checkbox">
            <input type="checkbox" name="is_internal">
            <span>🔒 Internal note (not sent to user)</span>
          </label>
          
          <div style="display:flex; align-items:center; gap:8px;">
            <label style="font-size:var(--text-sm); color:var(--text-secondary);">Set status:</label>
            <select name="new_status" class="select btn-sm" style="height:34px; padding:0 12px;">
              <option value="">— No change —</option>
              <option value="in_progress">In Progress</option>
              <option value="pending_user">Pending User</option>
              <option value="resolved">Resolved</option>
              <option value="closed">Closed</option>
            </select>
          </div>
        </div>
        
        <button type="submit" class="btn btn-primary">
          <?= icon('mail', 16) ?> Send Reply
        </button>
      </div>
    </form>
  </div>
  
<?php else: ?>
  
  <!-- TICKETS LIST -->
  <?= ui_page_header('Support Tickets', num((int)$stats['total']) . ' total tickets') ?>
  
  <?php if (flash('success')): ?>
    <?= ui_alert(flash('success'), 'success') ?>
  <?php endif; ?>
  
  <div class="stats">
    <?= ui_stat('Open', num((int)$stats['open']), 'alert-circle', 'warning') ?>
    <?= ui_stat('In Progress', num((int)$stats['in_progress']), 'refresh', 'info') ?>
    <?= ui_stat('Urgent', num((int)$stats['urgent']), 'alert-triangle', 'danger') ?>
    <?= ui_stat('Resolved', num((int)$stats['closed']), 'check-circle', 'success') ?>
  </div>
  
  <!-- Filter tabs -->
  <div style="display:flex; gap:8px; margin-bottom:20px; flex-wrap:wrap;">
    <a href="?status=active" class="btn <?= $filterStatus === 'active' ? 'btn-primary' : 'btn-secondary' ?> btn-sm">Active</a>
    <a href="?status=all" class="btn <?= $filterStatus === 'all' ? 'btn-primary' : 'btn-secondary' ?> btn-sm">All</a>
    <a href="?status=open" class="btn <?= $filterStatus === 'open' ? 'btn-primary' : 'btn-secondary' ?> btn-sm">Open</a>
    <a href="?status=in_progress" class="btn <?= $filterStatus === 'in_progress' ? 'btn-primary' : 'btn-secondary' ?> btn-sm">In Progress</a>
    <a href="?status=resolved" class="btn <?= $filterStatus === 'resolved' ? 'btn-primary' : 'btn-secondary' ?> btn-sm">Resolved</a>
    <a href="?status=closed" class="btn <?= $filterStatus === 'closed' ? 'btn-primary' : 'btn-secondary' ?> btn-sm">Closed</a>
  </div>
  
  <?php if (empty($tickets)): ?>
    <div class="card" style="padding:0;">
      <?= ui_empty('headphones', 'No tickets in this view', 'When users need help, tickets appear here.') ?>
    </div>
  <?php else: ?>
    <div class="data-list">
      <?php foreach ($tickets as $t): ?>
        <a href="?view=<?= (int)$t['id'] ?>" class="data-row" style="text-decoration:none;">
          <div class="icon-box icon-box-sm <?= $t['priority'] === 'urgent' ? 'icon-box-danger' : ($t['priority'] === 'high' ? 'icon-box-warning' : 'icon-box-brand') ?>">
            <?= icon('message-circle', 16) ?>
          </div>
          
          <div class="data-row-main">
            <div style="display:flex; gap:8px; align-items:center; margin-bottom:2px; flex-wrap:wrap;">
              <div style="font-weight:var(--weight-semibold); color:var(--text-primary);"><?= e($t['subject']) ?></div>
              <?php if ($t['priority'] === 'urgent'): ?>
                <?= ui_badge('URGENT', 'danger') ?>
              <?php elseif ($t['priority'] === 'high'): ?>
                <?= ui_badge('High', 'warning') ?>
              <?php endif; ?>
            </div>
            <div class="data-row-sub">
              <span style="font-family:var(--font-mono);"><?= e($t['ticket_number']) ?></span> ·
              <?= e($t['user_name'] ?? 'Unknown') ?> ·
              <?= ucwords(str_replace('_', ' ', $t['category'])) ?> ·
              Last update <?= time_ago($t['updated_at']) ?>
            </div>
          </div>
          
          <div><?= ui_status_badge($t['status']) ?></div>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
<?php endif; ?>

<?php require __DIR__ . '/includes/admin-footer.php'; ?>