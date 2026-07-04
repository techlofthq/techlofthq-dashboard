<?php
$pageTitle = 'AI Tools';
$currentSection = 'tools';

require __DIR__ . '/includes/admin-header.php';

$currentAdmin = auth();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_tool') {
        $id = (int)($_POST['id'] ?? 0);
        $creditsPerUnit = (int)($_POST['credits_per_unit'] ?? 1);
        $minCredits = (int)($_POST['min_credits_required'] ?? 0);
        $status = $_POST['status'] ?? 'active';
        $tagline = trim($_POST['tagline'] ?? '');
        
        if ($id > 0) {
            $pdo->prepare("UPDATE tools SET credits_per_unit = ?, min_credits_required = ?, status = ?, tagline = ? WHERE id = ?")
                ->execute([$creditsPerUnit, $minCredits, $status, $tagline, $id]);
            log_activity('admin.tool_updated', $currentAdmin['id'], 'tool', $id);
            flash('success', 'Tool updated');
        }
        redirect('tools.php');
    }
}

$tools = $pdo->query("
    SELECT t.*, c.name as category_name
    FROM tools t
    LEFT JOIN tool_categories c ON c.id = t.category_id
    ORDER BY t.sort_order, t.name
")->fetchAll();
?>

<?= ui_page_header('AI Tools', 'Configure your AI tools and pricing') ?>

<?php if (flash('success')): ?>
  <?= ui_alert(flash('success'), 'success') ?>
<?php endif; ?>

<div class="alert alert-info">
  <div class="alert-icon"><?= icon('info', 18) ?></div>
  <div class="alert-content">
    <div class="alert-title">Managing AI Tools</div>
    <div>Set credit costs, minimum credits required to start, and tool status. Tools marked "coming soon" are visible but disabled for users.</div>
  </div>
</div>

<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(340px, 1fr)); gap:16px;">
  <?php foreach ($tools as $tool): ?>
    <form method="POST" class="card" style="padding:20px;">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="update_tool">
      <input type="hidden" name="id" value="<?= (int)$tool['id'] ?>">
      
      <div style="display:flex; align-items:center; gap:12px; margin-bottom:16px;">
        <div class="icon-box icon-box-lg" style="background:<?= e($tool['color'] ?? '#22D3EE') ?>22; color:<?= e($tool['color'] ?? '#22D3EE') ?>;">
          <?= icon($tool['icon'] ?? 'zap', 22) ?>
        </div>
        <div style="flex:1;">
          <div style="font-weight:var(--weight-bold); font-size:var(--text-md);"><?= e($tool['name']) ?></div>
          <div style="font-size:var(--text-xs); color:var(--text-tertiary);">
            <?= e($tool['category_name'] ?? '—') ?>
            <?php if ($tool['provider']): ?> · <?= e($tool['provider']) ?><?php endif; ?>
          </div>
        </div>
      </div>
      
      <div class="field">
        <label class="field-label">Tagline</label>
        <input type="text" name="tagline" class="input" value="<?= e($tool['tagline'] ?? '') ?>" placeholder="Short description for tool cards">
      </div>
      
      <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
        <div class="field">
          <label class="field-label">Credits per <?= e($tool['credit_unit_label'] ?? 'use') ?></label>
          <input type="number" name="credits_per_unit" class="input" value="<?= (int)$tool['credits_per_unit'] ?>" min="0">
        </div>
        
        <div class="field">
          <label class="field-label">Min Credits to Start</label>
          <input type="number" name="min_credits_required" class="input" value="<?= (int)$tool['min_credits_required'] ?>" min="0">
        </div>
      </div>
      
      <div class="field">
        <label class="field-label">Status</label>
        <select name="status" class="select">
          <option value="active" <?= $tool['status'] === 'active' ? 'selected' : '' ?>>🟢 Active</option>
          <option value="beta" <?= $tool['status'] === 'beta' ? 'selected' : '' ?>>🧪 Beta</option>
          <option value="coming_soon" <?= $tool['status'] === 'coming_soon' ? 'selected' : '' ?>>🔜 Coming Soon</option>
          <option value="maintenance" <?= $tool['status'] === 'maintenance' ? 'selected' : '' ?>>🔧 Maintenance</option>
          <option value="disabled" <?= $tool['status'] === 'disabled' ? 'selected' : '' ?>>🔴 Disabled</option>
        </select>
      </div>
      
      <div style="display:flex; justify-content:space-between; align-items:center; padding-top:12px; border-top:1px solid var(--border); margin-top:8px;">
        <div style="font-size:var(--text-xs); color:var(--text-tertiary);">
          <?= num($tool['total_uses']) ?> total uses
        </div>
        <button type="submit" class="btn btn-primary btn-sm">
          <?= icon('save', 14) ?> Save
        </button>
      </div>
    </form>
  <?php endforeach; ?>
</div>

<?php require __DIR__ . '/includes/admin-footer.php'; ?>