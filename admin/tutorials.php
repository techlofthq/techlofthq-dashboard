<?php
$pageTitle = 'Tutorials';
$currentSection = 'tutorials';

require __DIR__ . '/includes/admin-header.php';

$currentAdmin = auth();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    
    if ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $categoryId = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
        $videoSource = $_POST['video_source'] ?? 'youtube';
        $videoUrl = trim($_POST['video_url'] ?? '');
        $duration = (int)($_POST['duration_seconds'] ?? 0);
        $difficulty = $_POST['difficulty'] ?? 'beginner';
        $isFeatured = !empty($_POST['is_featured']) ? 1 : 0;
        $isActive = !empty($_POST['is_active']) ? 1 : 0;
        $sortOrder = (int)($_POST['sort_order'] ?? 0);
        
        if (!$title) {
            flash('error', 'Title is required');
            redirect('tutorials.php');
        }
        
        // Handle video file upload
        if ($videoSource === 'upload' && !empty($_FILES['video_file']['name'])) {
            $file = $_FILES['video_file'];
            $allowedTypes = ['video/mp4', 'video/webm', 'video/quicktime'];
            
            if (!in_array($file['type'], $allowedTypes)) {
                flash('error', 'Video must be MP4, WEBM, or MOV');
                redirect('tutorials.php');
            }
            
            if ($file['size'] > 200 * 1024 * 1024) {
                flash('error', 'Video must be under 200MB');
                redirect('tutorials.php');
            }
            
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $filename = 'tut_' . time() . '_' . uniqid() . '.' . $ext;
            $destination = PUBLIC_UPLOADS_PATH . '/tutorials/' . $filename;
            
            if (!is_dir(dirname($destination))) mkdir(dirname($destination), 0755, true);
            
            if (move_uploaded_file($file['tmp_name'], $destination)) {
                $videoUrl = PUBLIC_UPLOADS_URL . '/tutorials/' . $filename;
            } else {
                flash('error', 'Failed to upload video');
                redirect('tutorials.php');
            }
        }
        
        if (!$videoUrl) {
            flash('error', 'Video URL or file is required');
            redirect('tutorials.php');
        }
        
        // Handle thumbnail upload
        $thumbnailUrl = trim($_POST['existing_thumbnail'] ?? '');
        if (!empty($_FILES['thumbnail']['name'])) {
            $thumb = $_FILES['thumbnail'];
            if (in_array($thumb['type'], ['image/jpeg', 'image/png', 'image/webp'])) {
                $ext = strtolower(pathinfo($thumb['name'], PATHINFO_EXTENSION));
                $thumbName = 'thumb_' . time() . '_' . uniqid() . '.' . $ext;
                $thumbDest = PUBLIC_UPLOADS_PATH . '/thumbnails/' . $thumbName;
                if (!is_dir(dirname($thumbDest))) mkdir(dirname($thumbDest), 0755, true);
                if (move_uploaded_file($thumb['tmp_name'], $thumbDest)) {
                    $thumbnailUrl = PUBLIC_UPLOADS_URL . '/thumbnails/' . $thumbName;
                }
            }
        }
        
        // Generate slug
        $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $title));
        $slug = trim($slug, '-');
        if ($id > 0) {
            // Keep existing slug if editing
            $existing = $pdo->prepare("SELECT slug FROM tutorials WHERE id = ?");
            $existing->execute([$id]);
            $currentSlug = $existing->fetchColumn();
            if ($currentSlug) $slug = $currentSlug;
        }
        
        try {
            if ($id > 0) {
                $stmt = $pdo->prepare("UPDATE tutorials SET title=?, description=?, category_id=?, video_source=?, video_url=?, thumbnail_url=?, duration_seconds=?, difficulty=?, is_featured=?, is_active=?, sort_order=? WHERE id=?");
                $stmt->execute([$title, $description, $categoryId, $videoSource, $videoUrl, $thumbnailUrl ?: null, $duration, $difficulty, $isFeatured, $isActive, $sortOrder, $id]);
                flash('success', 'Tutorial updated');
            } else {
                $stmt = $pdo->prepare("INSERT INTO tutorials (slug, title, description, category_id, video_source, video_url, thumbnail_url, duration_seconds, difficulty, is_featured, is_active, sort_order, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$slug, $title, $description, $categoryId, $videoSource, $videoUrl, $thumbnailUrl ?: null, $duration, $difficulty, $isFeatured, $isActive, $sortOrder, $currentAdmin['id']]);
                flash('success', 'Tutorial created');
            }
            log_activity('admin.tutorial_saved', $currentAdmin['id']);
        } catch (Exception $e) {
            if (strpos($e->getMessage(), 'Duplicate') !== false) {
                flash('error', 'A tutorial with this slug already exists');
            } else {
                flash('error', 'Failed: ' . $e->getMessage());
            }
        }
        redirect('tutorials.php');
    }
    
    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("DELETE FROM tutorials WHERE id = ?")->execute([$id]);
        flash('success', 'Tutorial deleted');
        redirect('tutorials.php');
    }
    
    if ($action === 'toggle') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("UPDATE tutorials SET is_active = NOT is_active WHERE id = ?")->execute([$id]);
        flash('success', 'Status toggled');
        redirect('tutorials.php');
    }
    
    if ($action === 'toggle_featured') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("UPDATE tutorials SET is_featured = NOT is_featured WHERE id = ?")->execute([$id]);
        flash('success', 'Featured status toggled');
        redirect('tutorials.php');
    }
}

$editing = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM tutorials WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editing = $stmt->fetch();
}
if (isset($_GET['new'])) {
    $editing = ['id' => 0, 'is_active' => 1, 'video_source' => 'youtube', 'difficulty' => 'beginner'];
}

$categories = $pdo->query("SELECT * FROM tutorial_categories WHERE is_active = 1 ORDER BY sort_order")->fetchAll();

$tutorials = $pdo->query("
    SELECT t.*, c.name as category_name
    FROM tutorials t
    LEFT JOIN tutorial_categories c ON c.id = t.category_id
    ORDER BY t.is_featured DESC, t.sort_order ASC, t.created_at DESC
")->fetchAll();
?>

<?= ui_page_header(
    'Tutorials',
    count($tutorials) . ' tutorials total',
    $editing === null ? ['<a href="?new=1" class="btn btn-primary">' . icon('plus', 16) . ' New Tutorial</a>'] : []
) ?>

<?php if (flash('success')): ?>
  <?= ui_alert(flash('success'), 'success') ?>
<?php endif; ?>
<?php if (flash('error')): ?>
  <?= ui_alert(flash('error'), 'danger') ?>
<?php endif; ?>

<?php if ($editing !== null): ?>
  
  <!-- EDIT/NEW FORM -->
  <div class="card mb-3">
    <div class="card-header">
      <div class="card-title"><?= $editing['id'] ? 'Edit Tutorial' : 'New Tutorial' ?></div>
      <a href="tutorials.php" class="btn btn-ghost btn-sm">Cancel</a>
    </div>
    
    <form method="POST" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" value="<?= (int)($editing['id'] ?? 0) ?>">
      <input type="hidden" name="existing_thumbnail" value="<?= e($editing['thumbnail_url'] ?? '') ?>">
      
      <div class="field">
        <label class="field-label">Title <span class="required">*</span></label>
        <input type="text" name="title" class="input" value="<?= e($editing['title'] ?? '') ?>" required maxlength="200" placeholder="e.g. Getting Started with AI LiveCam">
      </div>
      
      <div class="field">
        <label class="field-label">Description</label>
        <textarea name="description" class="textarea" placeholder="Brief description of what users will learn..."><?= e($editing['description'] ?? '') ?></textarea>
      </div>
      
      <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:16px;" class="form-grid">
        <div class="field">
          <label class="field-label">Category</label>
          <select name="category_id" class="select">
            <option value="">— None —</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= (int)$cat['id'] ?>" <?= (int)($editing['category_id'] ?? 0) === (int)$cat['id'] ? 'selected' : '' ?>>
                <?= e($cat['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        
        <div class="field">
          <label class="field-label">Difficulty</label>
          <select name="difficulty" class="select">
            <option value="beginner" <?= ($editing['difficulty'] ?? '') === 'beginner' ? 'selected' : '' ?>>🟢 Beginner</option>
            <option value="intermediate" <?= ($editing['difficulty'] ?? '') === 'intermediate' ? 'selected' : '' ?>>🟡 Intermediate</option>
            <option value="advanced" <?= ($editing['difficulty'] ?? '') === 'advanced' ? 'selected' : '' ?>>🔴 Advanced</option>
          </select>
        </div>
        
        <div class="field">
          <label class="field-label">Duration (seconds)</label>
          <input type="number" name="duration_seconds" class="input" value="<?= (int)($editing['duration_seconds'] ?? 0) ?>" min="0">
          <div class="field-hint">e.g. 180 = 3 minutes</div>
        </div>
      </div>
      
      <!-- Video Source -->
      <div class="field">
        <label class="field-label">Video Source <span class="required">*</span></label>
        <div style="display:flex; gap:8px; margin-bottom:12px;">
          <button type="button" class="btn btn-outline btn-sm video-tab" data-tab="youtube" onclick="switchVideoTab('youtube')">🎬 YouTube / URL</button>
          <button type="button" class="btn btn-outline btn-sm video-tab" data-tab="upload" onclick="switchVideoTab('upload')">📤 Upload File</button>
        </div>
        
        <div id="tab-youtube" class="video-tab-content" <?= ($editing['video_source'] ?? 'youtube') === 'upload' ? 'style="display:none;"' : '' ?>>
          <input type="hidden" name="video_source" value="<?= ($editing['video_source'] ?? 'youtube') === 'upload' ? 'upload' : 'youtube' ?>" id="videoSourceInput">
          <input type="url" name="video_url" class="input" value="<?= e($editing['video_url'] ?? '') ?>" placeholder="https://www.youtube.com/watch?v=... or https://vimeo.com/...">
          <div class="field-hint">Paste a YouTube, Vimeo, or direct video URL</div>
        </div>
        
        <div id="tab-upload" class="video-tab-content" style="<?= ($editing['video_source'] ?? '') === 'upload' ? '' : 'display:none;' ?>">
          <div style="border:2px dashed var(--border-strong); border-radius:var(--radius); padding:24px; text-align:center;">
            <?= icon('upload', 32) ?>
            <div style="margin-top:8px; font-weight:var(--weight-semibold);">Click to upload video</div>
            <div style="font-size:var(--text-xs); color:var(--text-tertiary); margin-top:4px;">MP4, WEBM, MOV · Max 200MB</div>
            <input type="file" name="video_file" accept="video/mp4,video/webm,video/quicktime" style="margin-top:12px;">
          </div>
          <?php if (!empty($editing['video_url']) && ($editing['video_source'] ?? '') === 'upload'): ?>
            <div style="font-size:var(--text-xs); color:var(--text-tertiary); margin-top:8px;">
              Current file: <?= e(basename($editing['video_url'])) ?>
            </div>
          <?php endif; ?>
        </div>
      </div>
      
      <div class="field">
        <label class="field-label">Custom Thumbnail (optional)</label>
        <?php if (!empty($editing['thumbnail_url'])): ?>
          <div style="margin-bottom:8px;">
            <img src="<?= e($editing['thumbnail_url']) ?>" alt="Current thumbnail" style="max-width:200px; border-radius:var(--radius); border:1px solid var(--border);">
          </div>
        <?php endif; ?>
        <input type="file" name="thumbnail" class="input" accept="image/jpeg,image/png,image/webp">
        <div class="field-hint">JPG, PNG, or WEBP. Auto-generated from YouTube if left blank.</div>
      </div>
      
      <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;" class="form-grid">
        <div class="field">
          <label class="field-label">Sort Order</label>
          <input type="number" name="sort_order" class="input" value="<?= (int)($editing['sort_order'] ?? 0) ?>">
          <div class="field-hint">Lower numbers appear first</div>
        </div>
        
        <div class="field">
          <label class="field-label">Options</label>
          <div style="display:flex; flex-direction:column; gap:10px; padding:10px; background:var(--bg-surface); border-radius:var(--radius);">
            <label class="checkbox">
              <input type="checkbox" name="is_active" <?= ($editing['is_active'] ?? 1) ? 'checked' : '' ?>>
              <span>Active (visible to users)</span>
            </label>
            <label class="checkbox">
              <input type="checkbox" name="is_featured" <?= ($editing['is_featured'] ?? 0) ? 'checked' : '' ?>>
              <span>⭐ Feature this tutorial</span>
            </label>
          </div>
        </div>
      </div>
      
      <div style="display:flex; gap:10px;">
        <button type="submit" class="btn btn-primary"><?= icon('save', 16) ?> Save Tutorial</button>
        <a href="tutorials.php" class="btn btn-secondary">Cancel</a>
      </div>
    </form>
  </div>
  
  <script>
    function switchVideoTab(tab) {
      document.querySelectorAll('.video-tab').forEach(b => b.classList.remove('btn-primary'));
      document.querySelector(`[data-tab="${tab}"]`).classList.remove('btn-outline');
      document.querySelector(`[data-tab="${tab}"]`).classList.add('btn-primary');
      document.querySelectorAll('.video-tab-content').forEach(c => c.style.display = 'none');
      document.getElementById(`tab-${tab}`).style.display = 'block';
      document.getElementById('videoSourceInput').value = tab;
    }
    // Init
    document.querySelectorAll('.video-tab').forEach(b => b.classList.add('btn-outline'));
    const initialTab = document.getElementById('videoSourceInput').value || 'youtube';
    document.querySelector(`[data-tab="${initialTab}"]`).classList.remove('btn-outline');
    document.querySelector(`[data-tab="${initialTab}"]`).classList.add('btn-primary');
  </script>
  
<?php else: ?>
  
  <!-- TUTORIALS LIST -->
  <?php if (empty($tutorials)): ?>
    <div class="card" style="padding:0;">
      <?= ui_empty('graduation-cap', 'No tutorials yet', 'Create your first tutorial to help users learn.', '<a href="?new=1" class="btn btn-primary">' . icon('plus', 16) . ' Create Tutorial</a>') ?>
    </div>
  <?php else: ?>
    <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(280px, 1fr)); gap:16px;">
      <?php foreach ($tutorials as $t): ?>
        <?php
          $thumb = $t['thumbnail_url'];
          if (!$thumb && strpos($t['video_url'], 'youtube') !== false) {
              preg_match('/(?:youtube\.com\/(?:.*v=|.*\/embed\/|.*\/)|youtu\.be\/)([^&\?\/]+)/', $t['video_url'], $m);
              if (!empty($m[1])) $thumb = "https://img.youtube.com/vi/{$m[1]}/hqdefault.jpg";
          }
        ?>
        <div class="card" style="padding:0; overflow:hidden;">
          <div style="aspect-ratio:16/9; background:#000; position:relative;">
            <?php if ($thumb): ?>
              <img src="<?= e($thumb) ?>" alt="" style="width:100%; height:100%; object-fit:cover;">
            <?php else: ?>
              <div style="width:100%; height:100%; display:flex; align-items:center; justify-content:center; color:var(--text-muted);">
                <?= icon('video', 40) ?>
              </div>
            <?php endif; ?>
            
            <div style="position:absolute; top:8px; left:8px; display:flex; gap:4px; flex-wrap:wrap;">
              <?php if ($t['is_featured']): ?>
                <?= ui_badge('⭐ FEATURED', 'brand') ?>
              <?php endif; ?>
              <?= $t['is_active'] ? ui_badge('Active', 'success') : ui_badge('Hidden', 'neutral') ?>
            </div>
            
            <?php if ($t['duration_seconds']): ?>
              <div style="position:absolute; bottom:8px; right:8px; background:rgba(0,0,0,0.75); color:white; padding:2px 8px; border-radius:var(--radius-xs); font-size:var(--text-xs); font-weight:var(--weight-semibold);">
                <?= seconds_to_human((int)$t['duration_seconds']) ?>
              </div>
            <?php endif; ?>
          </div>
          
          <div style="padding:14px;">
            <div style="display:flex; align-items:center; gap:6px; margin-bottom:6px;">
              <?php if ($t['category_name']): ?>
                <?= ui_badge($t['category_name'], 'neutral') ?>
              <?php endif; ?>
              <?= ui_badge(ucfirst($t['difficulty']), $t['difficulty'] === 'advanced' ? 'danger' : ($t['difficulty'] === 'intermediate' ? 'warning' : 'success')) ?>
            </div>
            
            <div style="font-weight:var(--weight-semibold); font-size:var(--text-md); margin-bottom:4px;">
              <?= e($t['title']) ?>
            </div>
            
            <div style="font-size:var(--text-xs); color:var(--text-tertiary); margin-bottom:12px;">
              <?= num($t['views']) ?> views · Order: <?= $t['sort_order'] ?>
            </div>
            
            <div style="display:flex; gap:6px;">
              <a href="?edit=<?= (int)$t['id'] ?>" class="btn btn-outline btn-sm" style="flex:1;">
                <?= icon('edit', 12) ?> Edit
              </a>
              <form method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="toggle_featured">
                <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                <button type="submit" class="btn btn-ghost btn-sm" title="Toggle Featured" style="color:<?= $t['is_featured'] ? '#F59E0B' : 'var(--text-muted)' ?>;">
                  <?= icon('star', 12) ?>
                </button>
              </form>
              <form method="POST" data-confirm="Delete this tutorial?">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                <button type="submit" class="btn btn-danger btn-sm"><?= icon('trash', 12) ?></button>
              </form>
            </div>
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