<?php
$pageTitle = 'Support Channels';
$currentSection = 'support_channels';

require __DIR__ . '/includes/admin-header.php';

$currentAdmin = auth();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    
    if ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $label = trim($_POST['label'] ?? '');
        $type = $_POST['type'] ?? 'email';
        $value = trim($_POST['value'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $icon = trim($_POST['icon'] ?? '');
        $isActive = !empty($_POST['is_active']) ? 1 : 0;
        $sortOrder = (int)($_POST['sort_order'] ?? 0);
        
        if (!$label || !$value) {
            flash('error', 'Label and value are required');
            redirect('support-channels.php');
        }
        
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE support_channels SET label=?, type=?, value=?, description=?, icon=?, is_active=?, sort_order=? WHERE id=?");
            $stmt->execute([$label, $type, $value, $description ?: null, $icon ?: null, $isActive, $sortOrder, $id]);
            flash('success', 'Channel updated');
        } else {
            $stmt = $pdo->prepare("INSERT INTO support_channels (label, type, value, description, icon, is_active, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$label, $type, $value, $description ?: null, $icon ?: null, $isActive, $sortOrder]);
            flash('success', 'Channel added');
        }
        log_activity('admin.support_channel_saved', $currentAdmin['id']);
        redirect('support-channels.php');
    }
    
    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("DELETE FROM support_channels WHERE id = ?")->execute([$id]);
        flash('success', 'Channel deleted');
        redirect('support-channels.php');
    }
    
    if ($action === 'toggle') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("UPDATE support_channels SET is_active = NOT is_active WHERE id = ?")->execute([$id]);
        flash('success', 'Status toggled');
        redirect('support-channels.php');
    }
}

$editing = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM support_channels WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editing = $stmt->fetch();
}
if (isset($_GET['new'])) {
    $editing = ['id' => 0, 'is_active' => 1, 'type' => 'email'];
}

$channels = $pdo->query("SELECT * FROM support_channels ORDER BY sort_order")->fetchAll();
?>

<?= ui_page_header(
    'Support Channels',
    'Contact methods shown to users on the support page',
    $editing === null ? ['<a href="?new=1" class="btn btn-primary">' . icon('plus', 16) . ' New Channel</a>'] : []
) ?>

<?php if (flash('success')): ?>
  <?= ui_alert(flash('success'), 'success') ?>
<?php endif; ?>
<?php if (flash('error')): ?>
  <?= ui_alert(flash('error'), 'danger') ?>
<?php endif; ?>

<?php if ($editing !== null): ?>
  
  <div class="card mb-3">
    <div class="card-header">
      <div class="card-title"><?= $editing['id'] ? 'Edit Channel' : 'New Channel' ?></div>
      <a href="support-channels.php" class="btn btn-ghost btn-sm">Cancel</a>
    </div>
    
    <form method="POST">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" value="<?= (int)($editing['id'] ?? 0) ?>">
      
      <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;" class="form-grid">
        <div class="field">
          <label class="field-label">Display Label <span class="required">*</span></label>
          <input type="text" name="label" class="input" value="<?= e($editing['label'] ?? '') ?>" required placeholder="e.g. Email Support">
        </div>
        
        <div class="field">
          <label class="field-label">Type <span class="required">*</span></label>
          <select name="type" class="select">
            <option value="email" <?= ($editing['type'] ?? '') === 'email' ? 'selected' : '' ?>>Email</option>
            <option value="phone" <?= ($editing['type'] ?? '') === 'phone' ? 'selected' : '' ?>>Phone</option>
            <option value="whatsapp" <?= ($editing['type'] ?? '') === 'whatsapp' ? 'selected' : '' ?>>WhatsApp</option>
            <option value="telegram" <?= ($editing['type'] ?? '') === 'telegram' ? 'selected' : '' ?>>Telegram</option>
            <option value="discord" <?= ($editing['type'] ?? '') === 'discord' ? 'selected' : '' ?>>Discord</option>
            <option value="other" <?= ($editing['type'] ?? '') === 'other' ? 'selected' : '' ?>>Other</option>
          </select>
        </div>
      </div>
      
      <div class="field">
        <label class="field-label">Value <span class="required">*</span></label>
        <input type="text" name="value" class="input" value="<?= e($editing['value'] ?? '') ?>" required placeholder="e.g. hello@techlofthq.com or +2348012345678 or https://t.me/username">
        <div class="field-hint">Email address, phone number, or URL depending on type</div>
      </div>
      
      <div class="field">
        <label class="field-label">Description</label>
        <input type="text" name="description" class="input" value="<?= e($editing['description'] ?? '') ?>" placeholder="e.g. Response within 24 hours">
      </div>
      
      <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;" class="form-grid">
        <div class="field">
          <label class="field-label">Icon</label>
          <select name="icon" class="select">
            <option value="">Auto (based on type)</option>
            <option value="mail" <?= ($editing['icon'] ?? '') === 'mail' ? 'selected' : '' ?>>📧 Mail</option>
            <option value="headphones" <?= ($editing['icon'] ?? '') === 'headphones' ? 'selected' : '' ?>>🎧 Headphones</option>
            <option value="message-circle" <?= ($editing['icon'] ?? '') === 'message-circle' ? 'selected' : '' ?>>💬 Chat</option>
            <option value="external-link" <?= ($editing['icon'] ?? '') === 'external-link' ? 'selected' : '' ?>>🔗 Link</option>
          </select>
        </div>
        
        <div class="field">
          <label class="field-label">Sort Order</label>
          <input type="number" name="sort_order" class="input" value="<?= (int)($editing['sort_order'] ?? 0) ?>">
        </div>
      </div>
      
      <label class="checkbox" style="margin-bottom:16px;">
        <input type="checkbox" name="is_active" <?= ($editing['is_active'] ?? 1) ? 'checked' : '' ?>>
        <span>Active (visible to users)</span>
      </label>
      
      <div style="display:flex; gap:10px;">
        <button type="submit" class="btn btn-primary"><?= icon('save', 16) ?> Save Channel</button>
        <a href="support-channels.php" class="btn btn-secondary">Cancel</a>
      </div>
    </form>
  </div>
  
<?php else: ?>
  
  <?php if (empty($channels)): ?>
    <div class="card" style="padding:0;">
      <?= ui_empty('message-circle', 'No support channels', 'Add channels users can use to reach you.', '<a href="?new=1" class="btn btn-primary">' . icon('plus', 16) . ' Add First Channel</a>') ?>
    </div>
  <?php else: ?>
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(300px, 1fr)); gap:16px;">
      <?php foreach ($channels as $ch): ?>
        <div class="card" style="padding:20px;">
          <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:12px;">
            <div style="display:flex; align-items:center; gap:12px;">
              <div class="icon-box icon-box-brand">
                <?= icon($ch['icon'] ?: (['email' => 'mail', 'phone' => 'headphones', 'whatsapp' => 'message-circle', 'telegram' => 'external-link', 'discord' => 'message-circle'][$ch['type']] ?? 'headphones')) ?>
              </div>
              <div>
                <div style="font-weight:var(--weight-semibold);"><?= e($ch['label']) ?></div>
                <div style="font-size:var(--text-xs); color:var(--text-tertiary); text-transform:uppercase;"><?= e($ch['type']) ?></div>
              </div>
            </div>
            <?= $ch['is_active'] ? ui_badge('Active', 'success') : ui_badge('Hidden', 'neutral') ?>
          </div>
          
          <div style="background:var(--bg-surface); padding:12px; border-radius:var(--radius); margin-bottom:12px; font-family:var(--font-mono); font-size:var(--text-sm); word-break:break-all;">
            <?= e($ch['value']) ?>
          </div>
          
          <?php if ($ch['description']): ?>
            <div style="font-size:var(--text-xs); color:var(--text-tertiary); margin-bottom:12px;"><?= e($ch['description']) ?></div>
          <?php endif; ?>
          
          <div style="display:flex; gap:6px;">
            <a href="?edit=<?= (int)$ch['id'] ?>" class="btn btn-outline btn-sm" style="flex:1;">
              <?= icon('edit', 12) ?> Edit
            </a>
            <form method="POST">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="toggle">
              <input type="hidden" name="id" value="<?= (int)$ch['id'] ?>">
              <button type="submit" class="btn btn-ghost btn-sm"><?= icon('eye', 12) ?></button>
            </form>
            <form method="POST" data-confirm="Delete this channel?">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int)$ch['id'] ?>">
              <button type="submit" class="btn btn-danger btn-sm"><?= icon('trash', 12) ?></button>
            </form>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
<?php endif; ?>

<style>
@media (max-width: 700px) {
  .form-grid { grid-template-columns: 1fr !important; }
}
</style>

<?php require __DIR__ . '/includes/admin-footer.php'; ?>