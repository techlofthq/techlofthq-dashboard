<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/settings.php';
require_once __DIR__ . '/../includes/paystack.php';

Auth::require();
csrf_verify();

$user = auth();
$packageId = (int)($_POST['package_id'] ?? 0);
$paymentMethodSlug = $_POST['payment_method'] ?? 'paystack';

// Get package
$stmt = $pdo->prepare("SELECT * FROM credit_packages WHERE id = ? AND is_active = 1");
$stmt->execute([$packageId]);
$package = $stmt->fetch();

if (!$package) {
    flash('error', 'Invalid package selected');
    redirect(url('billing.php'));
}

// Get payment method
$stmt = $pdo->prepare("SELECT * FROM payment_methods WHERE slug = ? AND is_active = 1");
$stmt->execute([$paymentMethodSlug]);
$paymentMethod = $stmt->fetch();

if (!$paymentMethod) {
    flash('error', 'Selected payment method is not available');
    redirect(url('billing.php'));
}

$reference = generate_reference('TLHQ');
$amountKobo = (int)$package['price_ngn_kobo'];
$totalCredits = $package['credits'] + $package['bonus_credits'];

try {
    // Create pending payment record
    $stmt = $pdo->prepare("
        INSERT INTO payments 
        (user_id, package_id, reference, payment_method_id, amount, currency, amount_ngn_kobo, credits, bonus_credits, status) 
        VALUES (?, ?, ?, ?, ?, 'NGN', ?, ?, ?, 'pending')
    ");
    $stmt->execute([
        $user['id'],
        $package['id'],
        $reference,
        $paymentMethod['id'],
        $amountKobo,
        $amountKobo,
        $package['credits'],
        $package['bonus_credits']
    ]);
    $paymentId = (int)$pdo->lastInsertId();
    
    log_activity('payment.initiated', $user['id'], 'payment', $paymentId, [
        'package' => $package['slug'],
        'amount' => $amountKobo
    ]);
    
    // Handle different payment methods
    if ($paymentMethod['slug'] === 'paystack') {
        // Paystack redirect
        $ps = Paystack::initialize(
            $user['email'],
            $amountKobo,
            $reference,
            url('api/paystack-verify.php'),
            [
                'user_id' => $user['id'],
                'package_id' => $package['id'],
                'package_name' => $package['name'],
                'credits' => $totalCredits,
            ]
        );
        
        redirect($ps['authorization_url']);
        
    } elseif ($paymentMethod['slug'] === 'bank_transfer') {
        // Manual bank transfer — show instructions page
        redirect(url('bank-transfer.php?ref=' . $reference));
        
    } elseif ($paymentMethod['slug'] === 'crypto') {
        // Crypto — show wallet addresses
        redirect(url('crypto-payment.php?ref=' . $reference));
    }
    
    // Fallback
    flash('error', 'Payment method not yet implemented');
    redirect(url('billing.php'));
    
} catch (Exception $ex) {
    error_log('Checkout error: ' . $ex->getMessage());
    flash('error', 'Could not start payment: ' . $ex->getMessage());
    redirect(url('billing.php'));
}