<?php
$pageTitle = 'Payment Methods';
$currentSection = 'payment_methods';

require __DIR__ . '/includes/admin-header.php';

$currentAdmin = auth();

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    
    // Toggle payment method
    if ($action === 'toggle_method') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("UPDATE payment_methods SET is_active = NOT is_active WHERE id = ?")->execute([$id]);
        flash('success', 'Payment method status updated');
        redirect('payment-methods.php');
    }
    
    // Save bank account
    if ($action === 'save_bank') {
        $id = (int)($_POST['id'] ?? 0);
        $label = trim($_POST['label'] ?? '');
        $bankName = trim($_POST['bank_name'] ?? '');
        $accountName = trim($_POST['account_name'] ?? '');
        $accountNumber = trim($_POST['account_number'] ?? '');
        $currency = trim($_POST['currency'] ?? 'NGN');
        $swift = trim($_POST['swift_code'] ?? '');
        $notes = trim($_POST['notes'] ?? '');
        $isActive = !empty($_POST['is_active']) ? 1 : 0;
        $sortOrder = (int)($_POST['sort_order'] ?? 0);
        
        if (!$label || !$bankName || !$accountName || !$accountNumber) {
            flash('error', 'All bank fields are required');
            redirect('payment-methods.php');
        }
        
        try {
            if ($id > 0) {
                $stmt = $pdo->prepare("UPDATE bank_accounts SET label=?, bank_name=?, account_name=?, account_number=?, currency=?, swift_code=?, notes=?, is_active=?, sort_order=? WHERE id=?");
                $stmt->execute([$label, $bankName, $accountName, $accountNumber, $currency, $swift ?: null, $notes ?: null, $isActive, $sortOrder, $id]);
                flash('success', 'Bank account updated');
            } else {
                $stmt = $pdo->prepare("INSERT INTO bank_accounts (label, bank_name, account_name, account_number, currency, swift_code, notes, is_active, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$label, $bankName, $accountName, $accountNumber, $currency, $swift ?: null, $notes ?: null, $isActive, $sortOrder]);
                flash('success', 'Bank account added');
            }
            log_activity('admin.bank_saved', $currentAdmin['id']);
        } catch (Exception $e) {
            flash('error', 'Failed: ' . $e->getMessage());
        }
        redirect('payment-methods.php');
    }
    
    // Delete bank account
    if ($action === 'delete_bank') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("DELETE FROM bank_accounts WHERE id = ?")->execute([$id]);
        flash('success', 'Bank account deleted');
        redirect('payment-methods.php');
    }
    
    // Save crypto wallet
    if ($action === 'save_crypto') {
        $id = (int)($_POST['id'] ?? 0);
        $label = trim($_POST['label'] ?? '');
        $currency = trim($_POST['currency'] ?? '');
        $network = trim($_POST['network'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $isActive = !empty($_POST['is_active']) ? 1 : 0;
        $sortOrder = (int)($_POST['sort_order'] ?? 0);
        
        if (!$label || !$currency || !$address) {
            flash('error', 'Label, currency, and address are required');
            redirect('payment-methods.php');
        }
        
        try {
            if ($id > 0) {
                $stmt = $pdo->prepare("UPDATE crypto_wallets SET label=?, currency=?, network=?, address=?, is_active=?, sort_order=? WHERE id=?");
                $stmt->execute([$label, $currency, $network ?: null, $address, $isActive, $sortOrder, $id]);
                flash('success', 'Crypto wallet updated');
            } else {
                $stmt = $pdo->prepare("INSERT INTO crypto_wallets (label, currency, network, address, is_active, sort_order) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$label, $currency, $network ?: null, $address, $isActive, $sortOrder]);
                flash('success', 'Crypto wallet added');
            }
            log_activity('admin.crypto_saved', $currentAdmin['id']);
        } catch (Exception $e) {
            flash('error', 'Failed: ' . $e->getMessage());
        }
        redirect('payment-methods.php');
    }
    
    // Delete crypto wallet
    if ($action === 'delete_crypto') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("DELETE FROM crypto_wallets WHERE id = ?")->execute([$id]);
        flash('success', 'Crypto wallet deleted');
        redirect('payment-methods.php');
    }
}

// Determine which tab to show
$tab = $_GET['tab'] ?? 'methods';

// Handle edit modes
$editBank = null;
$editCrypto = null;

if (isset($_GET['edit_bank'])) {
    $stmt = $pdo->prepare("SELECT * FROM bank_accounts WHERE id = ?");
    $stmt->execute([(int)$_GET['edit_bank']]);
    $editBank = $stmt->fetch();
    $tab = 'banks';
}

if (isset($_GET['new_bank'])) {
    $editBank = ['id' => 0, 'is_active' => 1];
    $tab = 'banks';
}

if (isset($_GET['edit_crypto'])) {
    $stmt = $pdo->prepare("SELECT * FROM crypto_wallets WHERE id = ?");
    $stmt->execute([(int)$_GET['edit_crypto']]);
    $editCrypto = $stmt->fetch();
    $tab = 'crypto';
}

if (isset($_GET['new_crypto'])) {
    $editCrypto = ['id' => 0, 'is_active' => 1];
    $tab = 'crypto';
}

// Load data
$methods = $pdo->query("SELECT * FROM payment_methods ORDER BY sort_order")->fetchAll();
$bankAccounts = $pdo->query("SELECT * FROM bank_accounts ORDER BY sort_order")->fetchAll();
$cryptoWallets = $pdo->query("SELECT * FROM crypto_wallets ORDER BY sort_order")->fetchAll();
?>

<?= ui_page_header('Payment Methods', 'Configure how users can pay you') ?>

<?php if (flash('success')): ?>
  <?= ui_alert(flash('success'), 'success') ?>
<?php endif; ?>
<?php if (flash('error')): ?>
  <?= ui_alert(flash('error'), 'danger') ?>
<?php endif; ?>

<!-- Tabs -->
<div style="display:flex; gap:8px; margin-bottom:20px; flex-wrap:wrap;">
  <a href="?tab=methods" class="btn <?= $tab === 'methods' ? 'btn-primary' : 'btn-secondary' ?>">
    <?= icon('credit-card', 14) ?> Payment Methods
  </a>
  <a href="?tab=banks" class="btn <?= $tab === 'banks' ? 'btn-primary' : 'btn-secondary' ?>">
    <?= icon('briefcase', 14) ?> Bank Accounts
  </a>
  <a href="?tab=crypto" class="btn <?= $tab === 'crypto' ? 'btn-primary' : 'btn-secondary' ?>">
    <?= icon('coins', 14) ?> Crypto Wallets
  </a>
</div>

<?php if ($tab === 'methods'): ?>
  
  <!-- PAYMENT METHODS TAB -->
  <div class="card mb-3">
    <div class="card-header">
      <div class="card-title">Available Payment Methods</div>
      <div style="font-size:var(--text-xs); color:var(--text-tertiary);">Toggle to enable/disable for users</div>
    </div>
    
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(280px, 1fr)); gap:16px;">
      <?php foreach ($methods as $m): ?>
        <div class="card" style="padding:20px; border:1px solid var(--border);">
          <div style="display:flex; align-items:center; gap:14px; margin-bottom:12px;">
            <div class="icon-box icon-box-lg <?= $m['is_active'] ? 'icon-box-brand' : '' ?>" style="<?= !$m['is_active'] ? 'background:var(--bg-hover); color:var(--text-muted);' : '' ?>">
              <?= icon($m['icon'] ?? 'credit-card', 22) ?>
            </div>
            <div style="flex:1;">
              <div style="font-weight:var(--weight-semibold); font-size:var(--text-md);"><?= e($m['name']) ?></div>
              <div style="font-size:var(--text-xs); color:var(--text-tertiary); text-transform:uppercase; letter-spacing:0.5px;">
                <?= e(ucfirst($m['type'])) ?>
                <?php if ($m['provider']): ?> · <?= e($m['provider']) ?><?php endif; ?>
              </div>
            </div>
            <?= $m['is_active'] ? ui_badge('Active', 'success') : ui_badge('Disabled', 'neutral') ?>
          </div>
          
          <?php if ($m['description']): ?>
            <div style="font-size:var(--text-sm); color:var(--text-secondary); margin-bottom:12px;">
              <?= e($m['description']) ?>
            </div>
          <?php endif; ?>
          
          <?php 
            $supportedCurrencies = json_decode($m['supports_currencies'] ?? '[]', true) ?: [];
          ?>
          <?php if (!empty($supportedCurrencies)): ?>
            <div style="display:flex; gap:6px; margin-bottom:14px;">
              <?php foreach ($supportedCurrencies as $curr): ?>
                <span class="badge badge-neutral"><?= e($curr) ?></span>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
          
          <form method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="toggle_method">
            <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
            <button type="submit" class="btn <?= $m['is_active'] ? 'btn-danger' : 'btn-success' ?> btn-sm btn-block">
              <?= $m['is_active'] ? icon('x', 14) . ' Disable' : icon('check', 14) . ' Enable' ?>
            </button>
          </form>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
  
  <div class="alert alert-info">
    <div class="alert-icon"><?= icon('info', 18) ?></div>
    <div class="alert-content">
      <div class="alert-title">Setup Requirements</div>
      <div>• <strong>Paystack:</strong> Configure API keys in <a href="api-keys.php">API Keys</a> settings.<br>
      • <strong>Bank Transfer:</strong> Add bank accounts in the "Bank Accounts" tab above.<br>
      • <strong>Crypto:</strong> Add crypto wallet addresses in the "Crypto Wallets" tab above.</div>
    </div>
  </div>
  
<?php elseif ($tab === 'banks'): ?>
  
  <!-- BANK ACCOUNTS TAB -->
  <?php if ($editBank !== null): ?>
    <div class="card mb-3">
      <div class="card-header">
        <div class="card-title"><?= $editBank['id'] ? 'Edit Bank Account' : 'Add Bank Account' ?></div>
        <a href="payment-methods.php?tab=banks" class="btn btn-ghost btn-sm">Cancel</a>
      </div>
      
      <form method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save_bank">
        <input type="hidden" name="id" value="<?= (int)($editBank['id'] ?? 0) ?>">
        
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;" class="form-grid">
          <div class="field">
            <label class="field-label">Display Label <span class="required">*</span></label>
            <input type="text" name="label" class="input" value="<?= e($editBank['label'] ?? '') ?>" required placeholder="e.g. Primary NGN Account">
          </div>
          
          <div class="field">
            <label class="field-label">Currency</label>
            <select name="currency" class="select">
              <option value="NGN" <?= ($editBank['currency'] ?? 'NGN') === 'NGN' ? 'selected' : '' ?>>NGN (Naira)</option>
              <option value="USD" <?= ($editBank['currency'] ?? '') === 'USD' ? 'selected' : '' ?>>USD (Dollar)</option>
              <option value="EUR" <?= ($editBank['currency'] ?? '') === 'EUR' ? 'selected' : '' ?>>EUR (Euro)</option>
              <option value="GBP" <?= ($editBank['currency'] ?? '') === 'GBP' ? 'selected' : '' ?>>GBP (Pound)</option>
            </select>
          </div>
        </div>
        
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;" class="form-grid">
          <div class="field">
            <label class="field-label">Bank Name <span class="required">*</span></label>
            <input type="text" name="bank_name" class="input" value="<?= e($editBank['bank_name'] ?? '') ?>" required placeholder="e.g. GTBank">
          </div>
          
          <div class="field">
            <label class="field-label">Account Number <span class="required">*</span></label>
            <input type="text" name="account_number" class="input" value="<?= e($editBank['account_number'] ?? '') ?>" required placeholder="e.g. 0123456789">
          </div>
        </div>
        
        <div class="field">
          <label class="field-label">Account Name <span class="required">*</span></label>
          <input type="text" name="account_name" class="input" value="<?= e($editBank['account_name'] ?? '') ?>" required placeholder="Full account holder name">
        </div>
        
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;" class="form-grid">
          <div class="field">
            <label class="field-label">SWIFT Code (optional)</label>
            <input type="text" name="swift_code" class="input" value="<?= e($editBank['swift_code'] ?? '') ?>" placeholder="For international transfers">
          </div>
          
          <div class="field">
            <label class="field-label">Sort Order</label>
            <input type="number" name="sort_order" class="input" value="<?= (int)($editBank['sort_order'] ?? 0) ?>">
          </div>
        </div>
        
        <div class="field">
          <label class="field-label">Notes / Instructions</label>
          <textarea name="notes" class="textarea" placeholder="e.g. Include your reference in the description"><?= e($editBank['notes'] ?? '') ?></textarea>
        </div>
        
        <label class="checkbox" style="margin-bottom:16px;">
          <input type="checkbox" name="is_active" <?= ($editBank['is_active'] ?? 1) ? 'checked' : '' ?>>
          <span>Active (show to users)</span>
        </label>
        
        <div style="display:flex; gap:10px;">
          <button type="submit" class="btn btn-primary"><?= icon('save', 16) ?> Save Bank Account</button>
          <a href="payment-methods.php?tab=banks" class="btn btn-secondary">Cancel</a>
        </div>
      </form>
    </div>
  <?php else: ?>
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
      <div>
        <h2 style="font-size:var(--text-xl);">Bank Accounts</h2>
        <p style="font-size:var(--text-sm); color:var(--text-secondary);">Accounts users can transfer to for manual payments</p>
      </div>
      <a href="?tab=banks&new_bank=1" class="btn btn-primary">
        <?= icon('plus', 16) ?> Add Bank Account
      </a>
    </div>
    
    <?php if (empty($bankAccounts)): ?>
      <div class="card" style="padding:0;">
        <?= ui_empty('briefcase', 'No bank accounts yet', 'Add bank accounts so users can make manual transfers.', '<a href="?tab=banks&new_bank=1" class="btn btn-primary">' . icon('plus', 16) . ' Add Bank Account</a>') ?>
      </div>
    <?php else: ?>
      <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(300px, 1fr)); gap:16px;">
        <?php foreach ($bankAccounts as $bank): ?>
          <div class="card" style="padding:20px;">
            <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:12px;">
              <div>
                <div style="font-weight:var(--weight-semibold);"><?= e($bank['label']) ?></div>
                <div style="font-size:var(--text-xs); color:var(--text-tertiary);"><?= e($bank['currency']) ?></div>
              </div>
              <?= $bank['is_active'] ? ui_badge('Active', 'success') : ui_badge('Hidden', 'neutral') ?>
            </div>
            
            <div style="background:var(--bg-surface); padding:12px; border-radius:var(--radius); margin-bottom:12px;">
              <div style="font-size:var(--text-xs); color:var(--text-tertiary);">Bank</div>
              <div style="font-weight:var(--weight-semibold);"><?= e($bank['bank_name']) ?></div>
              
              <div style="font-size:var(--text-xs); color:var(--text-tertiary); margin-top:8px;">Account Number</div>
              <div style="font-weight:var(--weight-semibold); font-family:var(--font-mono);"><?= e($bank['account_number']) ?></div>
              
              <div style="font-size:var(--text-xs); color:var(--text-tertiary); margin-top:8px;">Account Name</div>
              <div style="font-weight:var(--weight-semibold);"><?= e($bank['account_name']) ?></div>
              
              <?php if ($bank['swift_code']): ?>
                <div style="font-size:var(--text-xs); color:var(--text-tertiary); margin-top:8px;">SWIFT</div>
                <div style="font-weight:var(--weight-semibold); font-family:var(--font-mono);"><?= e($bank['swift_code']) ?></div>
              <?php endif; ?>
            </div>
            
            <?php if ($bank['notes']): ?>
              <div style="font-size:var(--text-xs); color:var(--text-secondary); margin-bottom:12px;"><?= e($bank['notes']) ?></div>
            <?php endif; ?>
            
            <div style="display:flex; gap:6px;">
              <a href="?tab=banks&edit_bank=<?= (int)$bank['id'] ?>" class="btn btn-outline btn-sm" style="flex:1;">
                <?= icon('edit', 12) ?> Edit
              </a>
              <form method="POST" data-confirm="Delete this bank account?">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete_bank">
                <input type="hidden" name="id" value="<?= (int)$bank['id'] ?>">
                <button type="submit" class="btn btn-danger btn-sm"><?= icon('trash', 12) ?></button>
              </form>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  <?php endif; ?>
  
<?php elseif ($tab === 'crypto'): ?>
  
  <!-- CRYPTO WALLETS TAB -->
  <?php if ($editCrypto !== null): ?>
    <div class="card mb-3">
      <div class="card-header">
        <div class="card-title"><?= $editCrypto['id'] ? 'Edit Crypto Wallet' : 'Add Crypto Wallet' ?></div>
        <a href="payment-methods.php?tab=crypto" class="btn btn-ghost btn-sm">Cancel</a>
      </div>
      
      <form method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save_crypto">
        <input type="hidden" name="id" value="<?= (int)($editCrypto['id'] ?? 0) ?>">
        
        <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:16px;" class="form-grid">
          <div class="field">
            <label class="field-label">Label <span class="required">*</span></label>
            <input type="text" name="label" class="input" value="<?= e($editCrypto['label'] ?? '') ?>" required placeholder="e.g. USDT Primary">
          </div>
          
          <div class="field">
            <label class="field-label">Currency <span class="required">*</span></label>
            <select name="currency" class="select" required>
              <?php 
                $currencies = ['USDT', 'BTC', 'ETH', 'BNB', 'USDC', 'SOL', 'TRX', 'MATIC'];
                foreach ($currencies as $c):
              ?>
                <option value="<?= $c ?>" <?= ($editCrypto['currency'] ?? '') === $c ? 'selected' : '' ?>><?= $c ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          
          <div class="field">
            <label class="field-label">Network</label>
            <select name="network" class="select">
              <option value="">— None —</option>
              <?php 
                $networks = ['TRC-20', 'ERC-20', 'BEP-20', 'Bitcoin', 'Solana', 'Polygon'];
                foreach ($networks as $n):
              ?>
                <option value="<?= $n ?>" <?= ($editCrypto['network'] ?? '') === $n ? 'selected' : '' ?>><?= $n ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        
        <div class="field">
          <label class="field-label">Wallet Address <span class="required">*</span></label>
          <input type="text" name="address" class="input" value="<?= e($editCrypto['address'] ?? '') ?>" required placeholder="Full wallet address" style="font-family:var(--font-mono);">
        </div>
        
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;" class="form-grid">
          <div class="field">
            <label class="field-label">Sort Order</label>
            <input type="number" name="sort_order" class="input" value="<?= (int)($editCrypto['sort_order'] ?? 0) ?>">
          </div>
          <div class="field">
            <label class="field-label">Status</label>
            <label class="checkbox" style="padding:10px;">
              <input type="checkbox" name="is_active" <?= ($editCrypto['is_active'] ?? 1) ? 'checked' : '' ?>>
              <span>Active</span>
            </label>
          </div>
        </div>
        
        <div style="display:flex; gap:10px;">
          <button type="submit" class="btn btn-primary"><?= icon('save', 16) ?> Save Crypto Wallet</button>
          <a href="payment-methods.php?tab=crypto" class="btn btn-secondary">Cancel</a>
        </div>
      </form>
    </div>
  <?php else: ?>
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
      <div>
        <h2 style="font-size:var(--text-xl);">Crypto Wallets</h2>
        <p style="font-size:var(--text-sm); color:var(--text-secondary);">Wallet addresses users can send cryptocurrency to</p>
      </div>
      <a href="?tab=crypto&new_crypto=1" class="btn btn-primary">
        <?= icon('plus', 16) ?> Add Crypto Wallet
      </a>
    </div>
    
    <?php if (empty($cryptoWallets)): ?>
      <div class="card" style="padding:0;">
        <?= ui_empty('coins', 'No crypto wallets yet', 'Add wallet addresses for crypto payments.', '<a href="?tab=crypto&new_crypto=1" class="btn btn-primary">' . icon('plus', 16) . ' Add Crypto Wallet</a>') ?>
      </div>
    <?php else: ?>
      <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(300px, 1fr)); gap:16px;">
        <?php foreach ($cryptoWallets as $wallet): ?>
          <div class="card" style="padding:20px;">
            <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:12px;">
              <div>
                <div style="font-weight:var(--weight-semibold);"><?= e($wallet['label']) ?></div>
                <div style="display:flex; gap:6px; margin-top:4px;">
                  <?= ui_badge($wallet['currency'], 'brand') ?>
                  <?php if ($wallet['network']): ?>
                    <?= ui_badge($wallet['network'], 'neutral') ?>
                  <?php endif; ?>
                </div>
              </div>
              <?= $wallet['is_active'] ? ui_badge('Active', 'success') : ui_badge('Hidden', 'neutral') ?>
            </div>
            
            <div style="background:var(--bg-surface); padding:12px; border-radius:var(--radius); margin-bottom:12px;">
              <div style="font-size:var(--text-xs); color:var(--text-tertiary);">Address</div>
              <div style="font-family:var(--font-mono); font-size:var(--text-xs); word-break:break-all;">
                <?= e($wallet['address']) ?>
              </div>
              <button type="button" class="btn btn-outline btn-xs" data-copy="<?= e($wallet['address']) ?>" style="margin-top:8px;">
                <?= icon('copy', 12) ?> Copy Address
              </button>
            </div>
            
            <div style="display:flex; gap:6px;">
              <a href="?tab=crypto&edit_crypto=<?= (int)$wallet['id'] ?>" class="btn btn-outline btn-sm" style="flex:1;">
                <?= icon('edit', 12) ?> Edit
              </a>
              <form method="POST" data-confirm="Delete this crypto wallet?">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete_crypto">
                <input type="hidden" name="id" value="<?= (int)$wallet['id'] ?>">
                <button type="submit" class="btn btn-danger btn-sm"><?= icon('trash', 12) ?></button>
              </form>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  <?php endif; ?>
  
<?php endif; ?>

<style>
@media (max-width: 700px) {
  .form-grid { grid-template-columns: 1fr !important; }
}
</style>

<?php require __DIR__ . '/includes/admin-footer.php'; ?>