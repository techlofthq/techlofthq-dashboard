<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/ui.php';

Auth::require();
$user = auth();

$pageTitle = 'Support';
$currentPage = 'support';

$errors = [];
$success = false;

// Create ticket
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create_ticket') {
    csrf_verify();
    
    $subject = trim($_POST['subject'] ?? '');
    $category = $_POST['category'] ?? 'general';
    $priority = $_POST['priority'] ?? 'normal';
    $message = trim($_POST['message'] ?? '');
    
    $validCategories = ['general', 'billing', 'technical', 'feature_request', 'bug_report', 'account', 'other'];
    $validPriorities = ['low', 'normal', 'high', 'urgent'];
    
    if (strlen($subject) < 5) $errors[] = 'Subject must be at least 5 characters';
    if (strlen($message) < 10) $errors[] = 'Message must be at least 10 characters';
    if (!in_array($category, $validCategories)) $category = 'general';
    if (!in_array($priority, $validPriorities)) $priority = 'normal';
    
    if (empty($errors)) {
        $ticketNumber = 'TKT-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
        
        try {
            $pdo->beginTransaction();
            
            $stmt = $pdo->prepare("INSERT INTO support_tickets (ticket_number, user_id, subject, category, priority, status, last_reply_at, last_reply_by) VALUES (?, ?, ?, ?, ?, 'open', NOW(), 'user')");
            $stmt->execute([$ticketNumber, $user['id'], $subject, $category, $priority]);
            $ticketId = (int)$pdo->lastInsertId();
            
            $stmt = $pdo->prepare("INSERT INTO support_messages (ticket_id, sender_type, sender_id, message) VALUES (?, 'user', ?, ?)");
            $stmt->execute([$ticketId, $user['id'], $message]);
            
            $pdo->commit();
            
            log_activity('support.ticket_created', $user['id'], 'ticket', $ticketId, ['category' => $category]);
            
            flash('success', 'Ticket #' . $ticketNumber . ' created successfully. We\'ll get back to you soon!');
            redirect(url('support.php'));
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Could not create ticket. Please try again.';
        }
    }
}

// Get support channels
$channels = $pdo->query("SELECT * FROM support_channels WHERE is_active = 1 ORDER BY sort_order")->fetchAll();

// Get user's tickets
$stmt = $pdo->prepare("SELECT * FROM support_tickets WHERE user_id = ? ORDER BY updated_at DESC LIMIT 20");
$stmt->execute([$user['id']]);
$tickets = $stmt->fetchAll();

$flashSuccess = flash('success');

require __DIR__ . '/includes/layout/header.php';
?>

<?= ui_page_header('Support', 'Get help from our team — we\'re here to help') ?>

<?php if ($flashSuccess): ?>
  <?= ui_alert($flashSuccess, 'success') ?>
<?php endif; ?>
<?php foreach ($errors as $err): ?>
  <?= ui_alert($err, 'danger') ?>
<?php endforeach; ?>

<!-- Contact Channels -->
<?php if (!empty($channels)): ?>
  <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(240px, 1fr)); gap:16px; margin-bottom:24px;">
    <?php foreach ($channels as $ch): ?>
      <?php
        $iconMap = [
            'email' => 'mail',
            'phone' => 'headphones',
            'whatsapp' => 'message-circle',
            'telegram' => 'external-link',
            'discord' => 'message-circle',
            'other' => 'headphones',
        ];
        $chIcon = $ch['icon'] ?: ($iconMap[$ch['type']] ?? 'headphones');
        
        $linkHref = '#';
        if ($ch['type'] === 'email') {
            $linkHref = 'mailto:' . $ch['value'];
        } elseif ($ch['type'] === 'phone') {
            $linkHref = 'tel:' . $ch['value'];
        } elseif ($ch['type'] === 'whatsapp') {
            $phone = preg_replace('/[^0-9]/', '', $ch['value']);
            $linkHref = 'https://wa.me/' . $phone;
        } elseif ($ch['type'] === 'telegram' || $ch['type'] === 'discord') {
            $linkHref = $ch['value'];
        }
        
        $colorMap = [
            'email' => 'brand',
            'phone' => 'success',
            'whatsapp' => 'success',
            'telegram' => 'info',
            'discord' => 'purple',
            'other' => 'orange',
        ];
        $color = $colorMap[$ch['type']] ?? 'brand';
      ?>
      
      <a href="<?= e($linkHref) ?>" 
         <?= in_array($ch['type'], ['whatsapp', 'telegram', 'discord']) ? 'target="_blank"' : '' ?>
         class="card card-hover" 
         style="text-decoration:none; padding:20px; display:flex; align-items:center; gap:14px;">
        <div class="icon-box icon-box-lg icon-box-<?= e($color) ?>">
          <?= icon($chIcon, 22) ?>
        </div>
        <div style="flex:1; min-width:0;">
          <div style="font-weight:var(--weight-semibold); color:var(--text-primary); margin-bottom:2px;">
            <?= e($ch['label']) ?>
          </div>
          <div style="font-size:var(--text-xs); color:var(--text-tertiary);">
            <?= e($ch['description'] ?? $ch['value']) ?>
          </div>
        </div>
        <?= icon('external-link', 14) ?>
      </a>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<div style="display:grid; grid-template-columns:1fr 1fr; gap:24px;" class="support-grid">
  
  <!-- New Ticket Form -->
  <div class="card">
    <div class="card-header">
      <div style="display:flex; align-items:center; gap:12px;">
        <div class="icon-box icon-box-brand"><?= icon('edit') ?></div>
        <div>
          <div class="card-title">Create Support Ticket</div>
          <div class="card-subtitle">We typically reply within 24 hours</div>
        </div>
      </div>
    </div>
    
    <form method="POST">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create_ticket">
      
      <div class="field">
        <label class="field-label">Category</label>
        <select name="category" class="select" required>
          <option value="general">General Question</option>
          <option value="billing">Billing & Payment</option>
          <option value="technical">Technical Issue</option>
          <option value="feature_request">Feature Request</option>
          <option value="bug_report">Bug Report</option>
          <option value="account">Account Issue</option>
          <option value="other">Other</option>
        </select>
      </div>
      
      <div class="field">
        <label class="field-label">Priority</label>
        <select name="priority" class="select">
          <option value="low">Low</option>
          <option value="normal" selected>Normal</option>
          <option value="high">High</option>
          <option value="urgent">Urgent</option>
        </select>
      </div>
      
      <div class="field">
        <label class="field-label">Subject <span class="required">*</span></label>
        <input type="text" name="subject" class="input" placeholder="Brief description of your issue" required minlength="5" maxlength="200">
      </div>
      
      <div class="field">
        <label class="field-label">Message <span class="required">*</span></label>
        <textarea name="message" class="textarea" placeholder="Describe your issue in detail. Include any error messages, steps to reproduce, or screenshots you can share..." required minlength="10" style="min-height:140px;"></textarea>
      </div>
      
      <button type="submit" class="btn btn-primary btn-block">
        <?= icon('save', 16) ?> Submit Ticket
      </button>
    </form>
  </div>
  
  <!-- FAQ / Info -->
  <div class="card">
    <div class="card-header">
      <div style="display:flex; align-items:center; gap:12px;">
        <div class="icon-box icon-box-purple"><?= icon('help-circle') ?></div>
        <div>
          <div class="card-title">Before You Ask</div>
          <div class="card-subtitle">Common questions answered</div>
        </div>
      </div>
    </div>
    
    <details style="padding:14px 0; border-bottom:1px solid var(--border); cursor:pointer;">
      <summary style="font-weight:var(--weight-semibold); color:var(--text-primary); cursor:pointer; list-style:none; display:flex; justify-content:space-between; align-items:center;">
        <span>💳 How do credits work?</span>
        <?= icon('chevron-down', 16) ?>
      </summary>
      <p style="color:var(--text-secondary); font-size:var(--text-sm); margin-top:10px; line-height:var(--leading-relaxed);">
        Credits are used to power AI tools. Different tools consume different amounts (e.g., LiveCam uses 2 credits per second). Credits never expire within the validity period of your pack.
      </p>
    </details>
    
    <details style="padding:14px 0; border-bottom:1px solid var(--border); cursor:pointer;">
      <summary style="font-weight:var(--weight-semibold); color:var(--text-primary); cursor:pointer; list-style:none; display:flex; justify-content:space-between; align-items:center;">
        <span>🎥 How do I use LiveCam?</span>
        <?= icon('chevron-down', 16) ?>
      </summary>
      <p style="color:var(--text-secondary); font-size:var(--text-sm); margin-top:10px; line-height:var(--leading-relaxed);">
        Go to <a href="<?= url('tools/livecam.php') ?>">AI LiveCam</a>, allow camera access, choose a style or upload a reference image, then click Start. Check our <a href="<?= url('tutorials.php') ?>">tutorials</a> for a full guide.
      </p>
    </details>
    
    <details style="padding:14px 0; border-bottom:1px solid var(--border); cursor:pointer;">
      <summary style="font-weight:var(--weight-semibold); color:var(--text-primary); cursor:pointer; list-style:none; display:flex; justify-content:space-between; align-items:center;">
        <span>💰 What payment methods are accepted?</span>
        <?= icon('chevron-down', 16) ?>
      </summary>
      <p style="color:var(--text-secondary); font-size:var(--text-sm); margin-top:10px; line-height:var(--leading-relaxed);">
        We accept debit/credit cards, bank transfers (via Paystack), USSD, and manual bank transfer. Cryptocurrency support is coming soon.
      </p>
    </details>
    
    <details style="padding:14px 0; border-bottom:1px solid var(--border); cursor:pointer;">
      <summary style="font-weight:var(--weight-semibold); color:var(--text-primary); cursor:pointer; list-style:none; display:flex; justify-content:space-between; align-items:center;">
        <span>🎁 How does the referral program work?</span>
        <?= icon('chevron-down', 16) ?>
      </summary>
      <p style="color:var(--text-secondary); font-size:var(--text-sm); margin-top:10px; line-height:var(--leading-relaxed);">
        Share your unique referral link. When someone signs up with it AND makes their first purchase, you both earn bonus credits. Check <a href="<?= url('referrals.php') ?>">Referrals</a> for details.
      </p>
    </details>
    
    <details style="padding:14px 0; cursor:pointer;">
      <summary style="font-weight:var(--weight-semibold); color:var(--text-primary); cursor:pointer; list-style:none; display:flex; justify-content:space-between; align-items:center;">
        <span>🔒 Is my data secure?</span>
        <?= icon('chevron-down', 16) ?>
      </summary>
      <p style="color:var(--text-secondary); font-size:var(--text-sm); margin-top:10px; line-height:var(--leading-relaxed);">
        Yes. All payments go through PCI-compliant gateways. Your data is encrypted and we never share it with third parties. Read our <a href="<?= url('privacy.php') ?>">privacy policy</a>.
      </p>
    </details>
  </div>
</div>

<!-- User's Tickets -->
<div class="card mt-3" style="padding:0;">
  <div class="card-header" style="padding:20px 24px; margin:0;">
    <div class="card-title">Your Support Tickets</div>
    <?php if (count($tickets) > 0): ?>
      <div class="badge badge-neutral"><?= count($tickets) ?> total</div>
    <?php endif; ?>
  </div>
  
  <?php if (empty($tickets)): ?>
    <?= ui_empty('message-circle', 'No tickets yet', 'When you create a support ticket, it will appear here.') ?>
  <?php else: ?>
    <div class="data-list" style="padding:12px;">
      <?php foreach ($tickets as $t): ?>
        <a href="<?= url('ticket.php?id=' . $t['id']) ?>" class="data-row" style="text-decoration:none; cursor:pointer;">
          <div class="icon-box icon-box-sm icon-box-brand">
            <?= icon('message-circle', 16) ?>
          </div>
          <div class="data-row-main">
            <div class="data-row-title" style="color:var(--text-primary);">
              <?= e($t['subject']) ?>
            </div>
            <div class="data-row-sub">
              <span style="font-family:var(--font-mono);"><?= e($t['ticket_number']) ?></span>
              · <?= e(ucwords(str_replace('_', ' ', $t['category']))) ?>
              · <?= time_ago($t['updated_at']) ?>
            </div>
          </div>
          <div style="display:flex; align-items:center; gap:8px;">
            <?php if ($t['priority'] === 'urgent'): ?>
              <?= ui_badge('URGENT', 'danger') ?>
            <?php elseif ($t['priority'] === 'high'): ?>
              <?= ui_badge('High', 'warning') ?>
            <?php endif; ?>
            <?= ui_status_badge($t['status']) ?>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<style>
@media (max-width: 900px) {
  .support-grid {
    grid-template-columns: 1fr !important;
  }
}
details summary::-webkit-details-marker { display: none; }
details[open] summary [data-lucide] { transform: rotate(180deg); }
details summary [data-lucide], details summary svg { transition: transform 0.2s; }
</style>

<?php require __DIR__ . '/includes/layout/footer.php'; ?>