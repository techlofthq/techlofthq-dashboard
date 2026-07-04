<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/settings.php';
require_once __DIR__ . '/includes/tools.php';
require_once __DIR__ . '/includes/ui.php';

Auth::require();
$user = auth();

$pageTitle = 'AI Studio';
$currentPage = 'tools';
$pageMode = 'creative'; // Use creative styling

$categories = Tools::categories();
$allTools = Tools::all();

$activeFilter = $_GET['category'] ?? 'all';

require __DIR__ . '/includes/layout/header.php';
?>

<div class="creative-hero">
  <div class="creative-hero-content">
    <div>
      <div class="live-pill is-live" style="margin-bottom:14px;">
        <span class="live-pill-dot"></span>
        <?= count(Tools::active()) ?> tool<?= count(Tools::active()) === 1 ? '' : 's' ?> live now
      </div>
      <h1 class="creative-title">AI Studio</h1>
      <p class="creative-tagline">
        Real-time video transformation, image generation, voice cloning, and more. 
        All the AI you need to create — in one platform.
      </p>
    </div>
    
    <div style="display:flex; align-items:center; gap:14px;">
      <div style="text-align:right;">
        <div style="font-size:var(--text-xs); color:var(--text-tertiary); text-transform:uppercase; letter-spacing:var(--tracking-wide); font-weight:600;">Your Balance</div>
        <div style="font-size:var(--text-2xl); font-weight:var(--weight-bold); color:var(--brand);"><?= num($user['credits']) ?> credits</div>
      </div>
      <a href="<?= url('billing.php') ?>" class="btn btn-primary">
        <?= icon('plus', 16) ?> Add Credits
      </a>
    </div>
  </div>
</div>

<div class="creative-body">
  
  <!-- Category filters -->
  <div style="display:flex; gap:8px; margin-bottom:32px; flex-wrap:wrap;">
    <a href="?category=all" class="chip <?= $activeFilter === 'all' ? 'is-active' : '' ?>">
      All Tools
    </a>
    <?php foreach ($categories as $cat): ?>
      <a href="?category=<?= e($cat['slug']) ?>" class="chip <?= $activeFilter === $cat['slug'] ? 'is-active' : '' ?>">
        <?= e($cat['name']) ?>
      </a>
    <?php endforeach; ?>
  </div>
  
  <!-- Tools Gallery -->
  <div class="tool-gallery">
    <?php 
    $filteredTools = $activeFilter === 'all' 
        ? $allTools 
        : array_filter($allTools, fn($t) => $t['category_slug'] === $activeFilter);
    ?>
    
    <?php foreach ($filteredTools as $tool): ?>
      <?php
        $isActive = $tool['status'] === 'active' || $tool['status'] === 'beta';
        $href = $isActive ? url(ltrim($tool['page_url'], '/') . '.php') : '#';
        $iconColor = $tool['color'] ?? '#22D3EE';
      ?>
      
      <a href="<?= e($href) ?>" 
         class="tool-card"
         style="<?= !$isActive ? 'opacity:0.7; cursor:not-allowed;' : '' ?>"
         <?= !$isActive ? 'onclick="return false;"' : '' ?>>
        
        <!-- Preview image / gradient hero -->
        <div class="tool-card-image" style="background:linear-gradient(135deg, <?= e($iconColor) ?>22, <?= e($iconColor) ?>08);">
          <div style="color:<?= e($iconColor) ?>; position:relative; z-index:1;">
            <?= icon($tool['icon'] ?? 'zap', 48, 1.5) ?>
          </div>
          
          <?php if ($tool['status'] === 'coming_soon'): ?>
            <div style="position:absolute; top:12px; right:12px;">
              <?= ui_badge('COMING SOON', 'warning') ?>
            </div>
          <?php elseif ($tool['status'] === 'beta'): ?>
            <div style="position:absolute; top:12px; right:12px;">
              <?= ui_badge('BETA', 'purple') ?>
            </div>
          <?php elseif ($tool['status'] === 'active'): ?>
            <div style="position:absolute; top:12px; right:12px;">
              <div class="live-pill is-live" style="font-size:10px; padding:3px 8px;">
                <span class="live-pill-dot" style="width:6px; height:6px;"></span>
                LIVE
              </div>
            </div>
          <?php endif; ?>
        </div>
        
        <div class="tool-card-content">
          <div class="tool-card-header">
            <div class="tool-card-title"><?= e($tool['name']) ?></div>
            <?php if ($tool['category_name']): ?>
              <?= ui_badge($tool['category_name'], 'neutral') ?>
            <?php endif; ?>
          </div>
          
          <div class="tool-card-tagline">
            <?= e($tool['tagline'] ?? $tool['description']) ?>
          </div>
          
          <div class="tool-card-footer">
            <div class="tool-card-cost">
              <?php if ($tool['credits_per_unit']): ?>
                <strong><?= $tool['credits_per_unit'] ?></strong> credits/<?= e($tool['credit_unit_label']) ?>
              <?php else: ?>
                Free
              <?php endif; ?>
            </div>
            
            <?php if ($isActive): ?>
              <div style="color:var(--brand); font-weight:var(--weight-semibold); font-size:var(--text-sm); display:flex; align-items:center; gap:4px;">
                Launch <?= icon('arrow-right', 14) ?>
              </div>
            <?php else: ?>
              <div style="color:var(--text-muted); font-size:var(--text-xs);">
                Notify me →
              </div>
            <?php endif; ?>
          </div>
        </div>
      </a>
    <?php endforeach; ?>
  </div>
  
  <?php if (empty($filteredTools)): ?>
    <div class="card" style="padding:0;">
      <?= ui_empty('search', 'No tools found', 'Try a different category or check back soon for new tools.') ?>
    </div>
  <?php endif; ?>
  
</div>

<?php require __DIR__ . '/includes/layout/footer.php'; ?>