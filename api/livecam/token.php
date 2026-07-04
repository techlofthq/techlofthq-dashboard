<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/settings.php';
require_once __DIR__ . '/../../includes/tools.php';
require_once __DIR__ . '/../../includes/decart.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['error' => 'method_not_allowed'], 405);
}

if (!Auth::check()) {
    json_out(['error' => 'not_logged_in', 'message' => 'Please log in'], 401);
}

$user = auth();

// Get tool config
$tool = Tools::get('livecam');
if (!$tool) {
    json_out(['error' => 'tool_not_found'], 500);
}

if ($tool['status'] !== 'active' && $tool['status'] !== 'beta') {
    json_out(['error' => 'tool_disabled', 'message' => 'This tool is currently unavailable'], 503);
}

$creditsPerSec = (int)$tool['credits_per_unit'];
$minCredits = (int)$tool['min_credits_required'];

// Check credits
if ($user['credits'] < $minCredits) {
    json_out([
        'error'    => 'insufficient_credits',
        'message'  => "You need at least $minCredits credits. You have {$user['credits']}.",
        'credits'  => (int)$user['credits'],
        'required' => $minCredits,
        'buy_url'  => url('billing.php'),
    ], 402);
}

// Check Decart configured
if (!Decart::isConfigured()) {
    json_out(['error' => 'service_unavailable', 'message' => 'AI service temporarily unavailable'], 503);
}

// Read request
$input = json_decode(file_get_contents('php://input'), true) ?: [];
$prompt = trim($input['prompt'] ?? 'Anime style');

// Calculate max session duration based on affordable credits
$maxSeconds = (int)setting('decart_max_session_seconds', 120);
if ($creditsPerSec > 0) {
    $maxAffordable = floor($user['credits'] / $creditsPerSec);
    $maxSeconds = min($maxSeconds, $maxAffordable);
}

try {
    // Create Decart client token
    $decart = Decart::createClientToken($maxSeconds, [
        'user_id' => (string)$user['id'],
        'email'   => $user['email'],
    ]);
    
    // Create usage record
    $sessionRef = 'livecam_' . uniqid() . '_' . $user['id'];
    $usageId = Tools::startUsage($user['id'], 'livecam', $sessionRef, ['prompt' => $prompt]);
    
    json_out([
        'success'           => true,
        'apiKey'            => $decart['apiKey'],
        'expiresAt'         => $decart['expiresAt'],
        'session_id'        => $usageId,
        'session_ref'       => $sessionRef,
        'max_duration'      => $maxSeconds,
        'credits_available' => (int)$user['credits'],
        'credits_per_sec'   => $creditsPerSec,
        'model'             => Decart::model(),
        'prompt'            => $prompt,
    ]);
    
} catch (Exception $ex) {
    error_log('LiveCam token error: ' . $ex->getMessage());
    json_out([
        'error'   => 'server_error',
        'message' => 'Could not start session. Please try again.',
        'detail'  => DEBUG_MODE ? $ex->getMessage() : null,
    ], 500);
}