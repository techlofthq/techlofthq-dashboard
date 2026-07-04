<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/tools.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['error' => 'method_not_allowed'], 405);
}

if (!Auth::check()) {
    json_out(['error' => 'not_logged_in'], 401);
}

$user = auth();

$input = json_decode(file_get_contents('php://input'), true) ?: [];
$sessionId = (int)($input['session_id'] ?? 0);
$seconds = max(1, min(15, (int)($input['seconds'] ?? 10)));

$tool = Tools::get('livecam');
$creditsPerSec = (int)$tool['credits_per_unit'];
$cost = $seconds * $creditsPerSec;

// Verify session
$stmt = $pdo->prepare("SELECT * FROM tool_usage WHERE id = ? AND user_id = ? AND status = 'started'");
$stmt->execute([$sessionId, $user['id']]);
$session = $stmt->fetch();

if (!$session) {
    json_out(['success' => false, 'error' => 'invalid_session', 'stop_now' => true]);
}

// Check if user has enough credits
if ($user['credits'] < $cost) {
    // Force-end session
    $pdo->prepare("UPDATE tool_usage SET status = 'failed', error_message = 'Out of credits', completed_at = NOW() WHERE id = ?")
        ->execute([$sessionId]);
    
    json_out([
        'success'  => false,
        'error'    => 'out_of_credits',
        'stop_now' => true,
        'credits_remaining' => (int)$user['credits'],
    ]);
}

// Deduct credits atomically
$pdo->beginTransaction();
try {
    // Deduct
    $pdo->prepare("UPDATE users SET credits = credits - ?, lifetime_credits_used = lifetime_credits_used + ? WHERE id = ? AND credits >= ?")
        ->execute([$cost, $cost, $user['id'], $cost]);
    
    $newBalance = (int)$pdo->query("SELECT credits FROM users WHERE id = {$user['id']}")->fetchColumn();
    
    // Update usage record
    $pdo->prepare("UPDATE tool_usage SET units_used = units_used + ?, credits_charged = credits_charged + ?, duration_ms = duration_ms + ? WHERE id = ?")
        ->execute([$seconds, $cost, $seconds * 1000, $sessionId]);
    
    // Credit transaction log
    $pdo->prepare("INSERT INTO credit_transactions (user_id, type, amount, balance_after, related_type, related_id, description) VALUES (?, 'usage', ?, ?, 'tool_usage', ?, ?)")
        ->execute([$user['id'], -$cost, $newBalance, $sessionId, "LiveCam ({$seconds}s)"]);
    
    $pdo->commit();
    
    json_out([
        'success'           => true,
        'credits_remaining' => $newBalance,
        'seconds_charged'   => $seconds,
        'low_credit_warning'=> $newBalance < 60,
    ]);
    
} catch (Exception $ex) {
    $pdo->rollBack();
    error_log('Heartbeat error: ' . $ex->getMessage());
    json_out(['success' => false, 'error' => 'transaction_failed'], 500);
}