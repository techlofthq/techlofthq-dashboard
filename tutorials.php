<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/ui.php';

Auth::require();
$user = auth();

$pageTitle = 'Tutorials';
$currentPage = 'tutorials';

// Filter by category
$activeCategory = $_GET['category'] ?? 'all';

// Get categories
$categories = $pdo->query("SELECT * FROM tutorial_categories WHERE is_active = 1 ORDER BY sort_order")->fetchAll();

// Get tutorials
$where = "t.is_active = 1";
$params = [];
if ($activeCategory !== 'all') {
    $where .= " AND t.category_id = (SELECT id FROM tutorial_categories WHERE slug = ?)";
    $params[] = $activeCategory;
}

$stmt = $pdo->prepare("
    SELECT t.*, c.name as category_name, c.slug as category_slug
    FROM tutorials t
    LEFT JOIN tutorial_categories c ON c.id = t.category_id
    WHERE $where
    ORDER BY t.is_featured DESC, t.sort_order ASC, t.published_at DESC
");
$stmt->execute($params);
$tutorials = $stmt->fetchAll();

// Featured tutorial (first one marked featured, or first overall)
$featured = null;
foreach ($tutorials as $t) {
    if ($t['is_featured']) {
        $featured = $t;
        break;
    }
}
if (!$featured && !empty($tutorials)) {
    $featured = $tutorials[0];
}

require __DIR__ . '/includes/layout/header.php';
?>

<?= ui_page_header('Tutorials', 'Learn how to use our AI tools like a pro') ?>

<!-- Featured Video -->
<?php if ($featured): ?>
  <?php
    $videoUrl = $featured['video_url'];
    // Convert YouTube URLs to embed
    if (strpos($videoUrl, 'youtube.com/watch') !== false || strpos($videoUrl, 'youtu.be/') !== false) {
        preg_match('/(?:youtube\.com\/(?:.*v=|.*\/embed\/|.*\/)|youtu\.be\/)([^&\?\/]+)/', $videoUrl, $matches);
        if (!empty($matches[1])) {
            $videoUrl = 'https://www.youtube.com/embed/' . $matches[1];
        }
    } elseif (strpos($videoUrl, 'vimeo.com/') !== false) {
        preg_match('/vimeo\.com\/(\d+)/', $videoUrl, $matches);
        if (!empty($matches[1])) {
            $videoUrl = 'https://player.vimeo.com/video/' . $matches[1];
        }
    }
  ?>
  <div class="card mb-3" style="padding:0; overflow:hidden;">
    <div style="display:grid; grid-template-columns:1.3fr 1fr; gap:0;" class="featured-grid">
      <div style="background:#000; aspect-ratio:16/9; position:relative;">
        <?php if ($featured['video_source'] === 'upload'): ?>
          <video src="<?= e($videoUrl) ?>" controls style="width:100%; height:100%; object-fit:cover;"></video>
        <?php else: ?>
          <iframe src="<?= e($videoUrl) ?>" style="width:100%; height:100%; border:none;" allowfullscreen></iframe>
        <?php endif; ?>
      </div>
      <div style="padding:32px; display:flex; flex-direction:column; justify-content:center;">
        <div style="display:flex; align-items:center; gap:8px; margin-bottom:12px;">
          <?= ui_badge('⭐ Featured', 'brand') ?>
          <?php if ($featured['category_name']): ?>
            <?= ui_badge($featured['category_name'], 'neutral') ?>
          <?php endif; ?>
          <?= ui_badge(ucfirst($featured['difficulty'] ?? 'beginner'), $featured['difficulty'] === 'advanced' ? 'danger' : ($featured['difficulty'] === 'intermediate' ? 'warning' : 'success')) ?>
        </div>
        
        <h2 style="font-size:var(--text-2xl); margin-bottom:12px; line-height:1.3;">
          <?= e($featured['title']) ?>
        </h2>
        
        <?php if ($featured['description']): ?>
          <p style="color:var(--text-secondary); margin-bottom:20px; line-height:var(--leading-relaxed);">
            <?= e($featured['description']) ?>
          </p>
        <?php endif; ?>
        
        <div style="display:flex; gap:16px; color:var(--text-tertiary); font-size:var(--text-sm);">
          <?php if ($featured['duration_seconds']): ?>
            <div style="display:flex; align-items:center; gap:6px;">
              <?= icon('play-circle', 14) ?>
              <?= seconds_to_human((int)$featured['duration_seconds']) ?>
            </div>
          <?php endif; ?>
          <div style="display:flex; align-items:center; gap:6px;">
            <?= icon('eye', 14) ?>
            <?= num($featured['views']) ?> views
          </div>
        </div>
      </div>
    </div>
  </div>
<?php endif; ?>

<!-- Category Filter -->
<div style="display:flex; gap:8px; margin-bottom:24px; flex-wrap:wrap;">
  <a href="?category=all" class="chip <?= $activeCategory === 'all' ? 'is-active' : '' ?>">
    All Tutorials
  </a>
  <?php foreach ($categories as $cat): ?>
    <a href="?category=<?= e($cat['slug']) ?>" class="chip <?= $activeCategory === $cat['slug'] ? 'is-active' : '' ?>">
      <?= e($cat['name']) ?>
    </a>
  <?php endforeach; ?>
</div>

<!-- Tutorial Grid -->
<?php if (empty($tutorials)): ?>
  <div class="card" style="padding:0;">
    <?= ui_empty('graduation-cap', 'No tutorials yet', 'Check back soon — we\'re adding new content regularly!') ?>
  </div>
<?php else: ?>
  <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(300px, 1fr)); gap:20px;">
    <?php foreach ($tutorials as $t): ?>
      <?php
        $tutVideoUrl = $t['video_url'];
        if (strpos($tutVideoUrl, 'youtube.com/watch') !== false || strpos($tutVideoUrl, 'youtu.be/') !== false) {
            preg_match('/(?:youtube\.com\/(?:.*v=|.*\/embed\/|.*\/)|youtu\.be\/)([^&\?\/]+)/', $tutVideoUrl, $matches);
            if (!empty($matches[1])) {
                $tutVideoUrl = 'https://www.youtube.com/embed/' . $matches[1];
                if (!$t['thumbnail_url']) {
                    $t['thumbnail_url'] = 'https://img.youtube.com/vi/' . $matches[1] . '/maxresdefault.jpg';
                }
            }
        }
      ?>
      
      <div class="card card-hover" style="padding:0; overflow:hidden;">
        <div style="aspect-ratio:16/9; background:#000; position:relative;">
          <?php if ($t['thumbnail_url']): ?>
            <img src="<?= e($t['thumbnail_url']) ?>" alt="<?= e($t['title']) ?>" style="width:100%; height:100%; object-fit:cover;">
            <div style="position:absolute; inset:0; background:linear-gradient(180deg, transparent 60%, rgba(0,0,0,0.8)); display:flex; align-items:center; justify-content:center;">
              <div style="width:56px; height:56px; background:rgba(0,0,0,0.7); border:2px solid white; border-radius:50%; display:flex; align-items:center; justify-content:center; color:white;">
                <?= icon('play', 24) ?>
              </div>
            </div>
          <?php else: ?>
            <iframe src="<?= e($tutVideoUrl) ?>" style="width:100%; height:100%; border:none;" allowfullscreen></iframe>
          <?php endif; ?>
          
          <?php if ($t['duration_seconds']): ?>
            <div style="position:absolute; bottom:8px; right:8px; background:rgba(0,0,0,0.75); color:white; padding:2px 8px; border-radius:var(--radius-xs); font-size:var(--text-xs); font-weight:var(--weight-semibold);">
              <?= seconds_to_human((int)$t['duration_seconds']) ?>
            </div>
          <?php endif; ?>
          
          <?php if ($t['is_featured']): ?>
            <div style="position:absolute; top:8px; left:8px;">
              <?= ui_badge('⭐ Featured', 'brand') ?>
            </div>
          <?php endif; ?>
        </div>
        
        <div style="padding:18px;">
          <div style="display:flex; align-items:center; gap:6px; margin-bottom:8px;">
            <?php if ($t['category_name']): ?>
              <?= ui_badge($t['category_name'], 'neutral') ?>
            <?php endif; ?>
            <?= ui_badge(ucfirst($t['difficulty'] ?? 'beginner'), $t['difficulty'] === 'advanced' ? 'danger' : ($t['difficulty'] === 'intermediate' ? 'warning' : 'success')) ?>
          </div>
          
          <h3 style="font-size:var(--text-md); font-weight:var(--weight-semibold); margin-bottom:6px; line-height:1.3;">
            <?= e($t['title']) ?>
          </h3>
          
          <?php if ($t['description']): ?>
            <p style="font-size:var(--text-xs); color:var(--text-tertiary); line-height:var(--leading-normal); display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden;">
              <?= e($t['description']) ?>
            </p>
          <?php endif; ?>
          
          <div style="display:flex; justify-content:space-between; align-items:center; margin-top:12px; padding-top:12px; border-top:1px solid var(--border);">
            <div style="font-size:var(--text-xs); color:var(--text-muted); display:flex; align-items:center; gap:4px;">
              <?= icon('eye', 12) ?> <?= num($t['views']) ?> views
            </div>
            <a href="<?= url('tutorial.php?slug=' . $t['slug']) ?>" style="font-size:var(--text-sm); font-weight:var(--weight-semibold); display:flex; align-items:center; gap:4px;">
              Watch <?= icon('arrow-right', 12) ?>
            </a>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<style>
@media (max-width: 768px) {
  .featured-grid {
    grid-template-columns: 1fr !important;
  }
}
</style>

<?php require __DIR__ . '/includes/layout/footer.php'; ?>