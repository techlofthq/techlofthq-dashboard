<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/settings.php';

Auth::requireAdmin();
$currentAdmin = auth();

// ==================== HANDLE POST (BEFORE any output) ====================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    
    if ($action === 'save_paystack') {
        $publicKey = trim($_POST['public_key'] ?? '');
        $secretKey = trim($_POST['secret_key'] ?? '');
        $isActive = !empty($_POST['is_active']) ? 1 : 0;
        $isTest = !empty($_POST['is_test_mode']) ? 1 : 0;
        
        // If secret_key is empty, keep the existing one
        $existingSecret = '';
        $stmt = $pdo->prepare("SELECT credentials FROM api_credentials WHERE provider = 'paystack'");
        $stmt->execute();
        if ($row = $stmt->fetch()) {
            $existing = json_decode($row['credentials'], true) ?: [];
            $existingSecret = $existing['secret_key'] ?? '';
        }
        if (!$secretKey) $secretKey = $existingSecret;
        
        $creds = json_encode([
            'public_key' => $publicKey,
            'secret_key' => $secretKey,
        ]);
        
        $stmt = $pdo->prepare("SELECT id FROM api_credentials WHERE provider = 'paystack'");
        $stmt->execute();
        $exists = $stmt->fetch();
        
        if ($exists) {
            $pdo->prepare("UPDATE api_credentials SET credentials = ?, is_active = ?, is_test_mode = ?, updated_by = ? WHERE id = ?")
                ->execute([$creds, $isActive, $isTest, $currentAdmin['id'], $exists['id']]);
        } else {
            $pdo->prepare("INSERT INTO api_credentials (provider, label, credentials, is_active, is_test_mode, updated_by) VALUES (?, ?, ?, ?, ?, ?)")
                ->execute(['paystack', 'Paystack', $creds, $isActive, $isTest, $currentAdmin['id']]);
        }
        
        log_activity('admin.api_paystack_updated', $currentAdmin['id']);
        flash('success', 'Paystack credentials saved');
        redirect(BASE_URL . '/admin/api-keys.php');
    }
    
    if ($action === 'save_decart') {
        $apiKey = trim($_POST['api_key'] ?? '');
        $model = trim($_POST['model'] ?? 'lucy-2.1');
        $isActive = !empty($_POST['is_active']) ? 1 : 0;
        $isTest = !empty($_POST['is_test_mode']) ? 1 : 0;
        
        // If api_key is empty, keep existing
        $existingKey = '';
        $stmt = $pdo->prepare("SELECT credentials FROM api_credentials WHERE provider = 'decart'");
        $stmt->execute();
        if ($row = $stmt->fetch()) {
            $existing = json_decode($row['credentials'], true) ?: [];
            $existingKey = $existing['api_key'] ?? '';
        }
        if (!$apiKey) $apiKey = $existingKey;
        
        $creds = json_encode([
            'api_key' => $apiKey,
            'model' => $model,
        ]);
        
        $stmt = $pdo->prepare("SELECT id FROM api_credentials WHERE provider = 'decart'");
        $stmt->execute();
        $exists = $stmt->fetch();
        
        if ($exists) {
            $pdo->prepare("UPDATE api_credentials SET credentials = ?, is_active = ?, is_test_mode = ?, updated_by = ? WHERE id = ?")
                ->execute([$creds, $isActive, $isTest, $currentAdmin['id'], $exists['id']]);
        } else {
            $pdo->prepare("INSERT INTO api_credentials (provider, label, credentials, is_active, is_test_mode, updated_by) VALUES (?, ?, ?, ?, ?, ?)")
                ->execute(['decart', 'Decart AI', $creds, $isActive, $isTest, $currentAdmin['id']]);
        }
        
        Settings::set('decart_model', $model);
        
        log_activity('admin.api_decart_updated', $currentAdmin['id']);
        flash('success', 'Decart AI credentials saved');
        redirect(BASE_URL . '/admin/api-keys.php');
    }
}

// ==================== NOW SETUP PAGE ====================
$pageTitle = 'API Keys';
$currentSection = 'api_keys';

require __DIR__ . '/includes/admin-header.php';

// Load current credentials
$paystackCreds = [];
$decartCreds = [];
$paystackActive = 0;
$paystackTest = 1;
$decartActive = 0;
$decartTest = 1;

$stmt = $pdo->query("SELECT * FROM api_credentials WHERE provider = 'paystack' LIMIT 1");
if ($row = $stmt->fetch()) {
    $paystackCreds = json_decode($row['credentials'], true) ?: [];
    $paystackActive = (int)$row['is_active'];
    $paystackTest = (int)$row['is_test_mode'];
}

$stmt = $pdo->query("SELECT * FROM api_credentials WHERE provider = 'decart' LIMIT 1");
if ($row = $stmt->fetch()) {
    $decartCreds = json_decode($row['credentials'], true) ?: [];
    $decartActive = (int)$row['is_active'];
    $decartTest = (int)$row['is_test_mode'];
}

// Mask helper
function mask_key(string $key): string {
    if (strlen($key) < 12) return str_repeat('•', strlen($key));
    return substr($key, 0, 8) . str_repeat('•', 20) . substr($key, -4);
}
?>

<?= ui_page_header('API Keys', 'Manage credentials for external services') ?>

<?php $msg = flash('success'); if ($msg): ?>
  <?= ui_alert($msg, 'success') ?>
<?php endif; ?>

<div class="alert alert-warning">
  <div class="alert-icon"><?= icon('shield', 18) ?></div>
  <div class="alert-content">
    <div class="alert-title">🔒 Security Notice</div>
    <div>API keys are stored in your database. Never share them. When rotating keys, do it from the provider first, then update here.</div>
  </div>
</div>

<!-- Paystack -->
<div class="card mb-3">
  <div class="card-header">
    <div style="display:flex; align-items:center; gap:12px;">
      <div class="icon-box icon-box-brand"><?= icon('credit-card') ?></div>
      <div>
        <div class="card-title">Paystack</div>
        <div class="card-subtitle">Payment gateway for cards, bank transfer, USSD</div>
      </div>
    </div>
    <?= $paystackActive ? ui_badge('Active', 'success') : ui_badge('Disabled', 'neutral') ?>
  </div>
  
  <form method="POST">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save_paystack">
    
    <div class="field">
      <label class="field-label">Public Key</label>
      <input type="text" name="public_key" class="input" value="<?= e($paystackCreds['public_key'] ?? '') ?>" placeholder="pk_test_... or pk_live_..." style="font-family:var(--font-mono);">
      <div class="field-hint">
        Get it from <a href="https://dashboard.paystack.com/#/settings/developer" target="_blank">Paystack Dashboard → Settings → API Keys</a>
      </div>
    </div>
    
    <div class="field">
      <label class="field-label">Secret Key</label>
      <?php if (!empty($paystackCreds['secret_key'])): ?>
        <div style="padding:12px 16px; background:var(--bg-surface); border:1px solid var(--border); border-radius:var(--radius); margin-bottom:8px; font-family:var(--font-mono); font-size:var(--text-sm);">
          <?= e(mask_key($paystackCreds['secret_key'])) ?>
          <span style="color:var(--success); margin-left:8px;">✓ Configured</span>
        </div>
        <div class="field-hint">Enter a new key below to replace it (leave empty to keep current)</div>
      <?php endif; ?>
      <input type="password" name="secret_key" class="input" value="" placeholder="sk_test_... or sk_live_..." style="font-family:var(--font-mono);" <?= empty($paystackCreds['secret_key']) ? 'required' : '' ?>>
    </div>
    
    <div style="display:flex; gap:20px; margin-bottom:16px;">
      <label class="checkbox">
        <input type="checkbox" name="is_active" <?= $paystackActive ? 'checked' : '' ?>>
        <span>Enable Paystack</span>
      </label>
      <label class="checkbox">
        <input type="checkbox" name="is_test_mode" <?= $paystackTest ? 'checked' : '' ?>>
        <span>Test Mode</span>
      </label>
    </div>
    
    <button type="submit" class="btn btn-primary">
      <?= icon('save', 16) ?> Save Paystack Keys
    </button>
  </form>
</div>

<!-- Decart AI -->
<div class="card mb-3">
  <div class="card-header">
    <div style="display:flex; align-items:center; gap:12px;">
      <div class="icon-box icon-box-purple"><?= icon('video') ?></div>
      <div>
        <div class="card-title">Decart AI</div>
        <div class="card-subtitle">Real-time video transformation engine (LiveCam)</div>
      </div>
    </div>
    <?= $decartActive ? ui_badge('Active', 'success') : ui_badge('Disabled', 'neutral') ?>
  </div>
  
  <form method="POST">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save_decart">
    
    <div class="field">
      <label class="field-label">API Key</label>
      <?php if (!empty($decartCreds['api_key'])): ?>
        <div style="padding:12px 16px; background:var(--bg-surface); border:1px solid var(--border); border-radius:var(--radius); margin-bottom:8px; font-family:var(--font-mono); font-size:var(--text-sm);">
          <?= e(mask_key($decartCreds['api_key'])) ?>
          <span style="color:var(--success); margin-left:8px;">✓ Configured</span>
        </div>
        <div class="field-hint">Enter a new key below to replace it (leave empty to keep current)</div>
      <?php endif; ?>
      <input type="password" name="api_key" class="input" value="" placeholder="dct_test_... or dct_live_..." style="font-family:var(--font-mono);" <?= empty($decartCreds['api_key']) ? 'required' : '' ?>>
      <div class="field-hint">
        Get it from <a href="https://platform.decart.ai" target="_blank">platform.decart.ai</a>
      </div>
    </div>
    
    <div class="field">
      <label class="field-label">Model</label>
      <select name="model" class="select">
        <option value="lucy-2.1" <?= ($decartCreds['model'] ?? 'lucy-2.1') === 'lucy-2.1' ? 'selected' : '' ?>>Lucy 2.1 (Real-time video)</option>
      </select>
    </div>
    
    <div style="display:flex; gap:20px; margin-bottom:16px;">
      <label class="checkbox">
        <input type="checkbox" name="is_active" <?= $decartActive ? 'checked' : '' ?>>
        <span>Enable Decart AI</span>
      </label>
      <label class="checkbox">
        <input type="checkbox" name="is_test_mode" <?= $decartTest ? 'checked' : '' ?>>
        <span>Test Mode</span>
      </label>
    </div>
    
    <button type="submit" class="btn btn-primary">
      <?= icon('save', 16) ?> Save Decart Keys
    </button>
  </form>
</div>

<!-- Coming Soon: More Providers -->
<div class="card">
  <div class="card-header">
    <div class="card-title">More Providers</div>
    <?= ui_badge('COMING SOON', 'warning') ?>
  </div>
  
  <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:12px;">
    <div style="padding:14px; background:var(--bg-surface); border-radius:var(--radius); opacity:0.6;">
      <div style="font-weight:var(--weight-semibold);">Flutterwave</div>
      <div style="font-size:var(--text-xs); color:var(--text-tertiary);">Alternative payments</div>
    </div>
    <div style="padding:14px; background:var(--bg-surface); border-radius:var(--radius); opacity:0.6;">
      <div style="font-weight:var(--weight-semibold);">OpenAI</div>
      <div style="font-size:var(--text-xs); color:var(--text-tertiary);">GPT + DALL-E</div>
    </div>
    <div style="padding:14px; background:var(--bg-surface); border-radius:var(--radius); opacity:0.6;">
      <div style="font-weight:var(--weight-semibold);">ElevenLabs</div>
      <div style="font-size:var(--text-xs); color:var(--text-tertiary);">Voice AI</div>
    </div>
    <div style="padding:14px; background:var(--bg-surface); border-radius:var(--radius); opacity:0.6;">
      <div style="font-weight:var(--weight-semibold);">Runway</div>
      <div style="font-size:var(--text-xs); color:var(--text-tertiary);">Video generation</div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/admin-footer.php'; ?>