<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/paystack.php';

$reference = $_GET['reference'] ?? $_GET['trxref'] ?? '';

if (!$reference) {
    flash('error', 'Missing payment reference');
    redirect(url('billing.php'));
}

// Find our payment record
$stmt = $pdo->prepare("SELECT * FROM payments WHERE reference = ? LIMIT 1");
$stmt->execute([$reference]);
$payment = $stmt->fetch();

if (!$payment) {
    flash('error', 'Payment not found');
    redirect(url('billing.php'));
}

// Already processed?
if ($payment['status'] === 'success') {
    flash('success', 'Payment already confirmed. Your credits are ready!');
    redirect(url('transactions.php'));
}

try {
    // Verify with Paystack
    $ps = Paystack::verify($reference);
    
    $status = $ps['status'] ?? 'failed';
    $paidAmount = (int)($ps['amount'] ?? 0);
    
    // Store gateway response
    $pdo->prepare("UPDATE payments SET gateway_response = ? WHERE id = ?")
        ->execute([json_encode($ps), $payment['id']]);
    
    if ($status === 'success' && $paidAmount === (int)$payment['amount_ngn_kobo']) {
        // Payment succeeded — credit the user
        $totalCredits = $payment['credits'] + $payment['bonus_credits'];
        
        $pdo->beginTransaction();
        try {
            // Update payment
            $pdo->prepare("UPDATE payments SET status = 'success', paid_at = NOW() WHERE id = ?")
                ->execute([$payment['id']]);
            
            // Add credits to user
            $pdo->prepare("UPDATE users SET credits = credits + ?, lifetime_credits_bought = lifetime_credits_bought + ?, lifetime_spent_kobo = lifetime_spent_kobo + ? WHERE id = ?")
                ->execute([$totalCredits, $totalCredits, $payment['amount_ngn_kobo'], $payment['user_id']]);
            
            // Get new balance
            $stmt = $pdo->prepare("SELECT credits FROM users WHERE id = ?");
            $stmt->execute([$payment['user_id']]);
            $newBalance = (int)$stmt->fetchColumn();
            
            // Credit transaction log
            $pdo->prepare("
                INSERT INTO credit_transactions 
                (user_id, type, amount, balance_after, related_type, related_id, description) 
                VALUES (?, 'purchase', ?, ?, 'payment', ?, ?)
            ")->execute([
                $payment['user_id'],
                $totalCredits,
                $newBalance,
                $payment['id'],
                'Credit purchase: ' . $reference
            ]);
            
            // Increment package sold counter
            if ($payment['package_id']) {
                $pdo->prepare("UPDATE credit_packages SET total_sold = total_sold + 1 WHERE id = ?")
                    ->execute([$payment['package_id']]);
            }
            
            // Send notification
            $pdo->prepare("
                INSERT INTO notifications (user_id, title, message, type, icon) 
                VALUES (?, ?, ?, 'success', 'coins')
            ")->execute([
                $payment['user_id'],
                '💎 Credits Added!',
                number_format($totalCredits) . ' credits have been added to your account. Time to create something amazing!'
            ]);
            
            // Check first-time purchase for referral bonus
            $firstPurchase = $pdo->prepare("SELECT COUNT(*) FROM payments WHERE user_id = ? AND status = 'success' AND id != ?");
            $firstPurchase->execute([$payment['user_id'], $payment['id']]);
            
            if ($firstPurchase->fetchColumn() == 0) {
                // First purchase — reward referrer
                $refBonus = (int)setting('referral_bonus_credits', 100);
                $minPurchase = (int)setting('referral_min_purchase_kobo', 300000);
                
                if ($payment['amount_ngn_kobo'] >= $minPurchase) {
                    $refStmt = $pdo->prepare("SELECT * FROM referrals WHERE referred_id = ? AND status = 'pending' LIMIT 1");
                    $refStmt->execute([$payment['user_id']]);
                    $ref = $refStmt->fetch();
                    
                    if ($ref && $refBonus > 0) {
                        // Add bonus to referrer
                        $pdo->prepare("UPDATE users SET credits = credits + ?, referral_earnings = referral_earnings + ? WHERE id = ?")
                            ->execute([$refBonus, $refBonus, $ref['referrer_id']]);
                        
                        // Update referral status
                        $pdo->prepare("UPDATE referrals SET status = 'rewarded', bonus_credits = ?, qualifying_payment_id = ?, confirmed_at = NOW(), rewarded_at = NOW() WHERE id = ?")
                            ->execute([$refBonus, $payment['id'], $ref['id']]);
                        
                        // Get referrer's new balance
                        $stmt = $pdo->prepare("SELECT credits FROM users WHERE id = ?");
                        $stmt->execute([$ref['referrer_id']]);
                        $refNewBalance = (int)$stmt->fetchColumn();
                        
                        // Credit log for referrer
                        $pdo->prepare("
                            INSERT INTO credit_transactions 
                            (user_id, type, amount, balance_after, related_type, related_id, description) 
                            VALUES (?, 'referral', ?, ?, 'referral', ?, ?)
                        ")->execute([
                            $ref['referrer_id'],
                            $refBonus,
                            $refNewBalance,
                            $ref['id'],
                            'Referral bonus for user #' . $payment['user_id']
                        ]);
                        
                        // Notify referrer
                        $pdo->prepare("
                            INSERT INTO notifications (user_id, title, message, type, icon) 
                            VALUES (?, ?, ?, 'success', 'gift')
                        ")->execute([
                            $ref['referrer_id'],
                            '🎁 Referral Bonus Earned!',
                            'You earned ' . number_format($refBonus) . ' credits because your referral just made their first purchase!'
                        ]);
                    }
                }
            }
            
            $pdo->commit();
            
            log_activity('payment.success', $payment['user_id'], 'payment', $payment['id'], [
                'amount' => $payment['amount_ngn_kobo'],
                'credits' => $totalCredits
            ]);
            
            flash('success', '🎉 Payment successful! ' . number_format($totalCredits) . ' credits added to your account.');
            redirect(url('dashboard.php'));
            
        } catch (Exception $e) {
            $pdo->rollBack();
            throw $e;
        }
        
    } else {
        // Payment failed
        $pdo->prepare("UPDATE payments SET status = ? WHERE id = ?")
            ->execute([$status, $payment['id']]);
        
        log_activity('payment.failed', $payment['user_id'], 'payment', $payment['id'], ['status' => $status]);
        
        flash('error', 'Payment was not successful. Status: ' . $status . '. If you were charged, please contact support with reference: ' . $reference);
        redirect(url('billing.php'));
    }
    
} catch (Exception $ex) {
    error_log('Payment verify error: ' . $ex->getMessage());
    flash('error', 'Could not verify payment. If money was debited, contact support with reference: ' . $reference);
    redirect(url('transactions.php'));
}