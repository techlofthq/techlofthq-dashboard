<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/settings.php';
require_once __DIR__ . '/../../includes/tools.php';
require_once __DIR__ . '/../../includes/decart.php';

Auth::requireAdmin(); // Only admin can see this

echo "<style>body{font-family:monospace;padding:20px;background:#0A0E1A;color:#fff;} .ok{color:#10B981;} .fail{color:#EF4444;} .warn{color:#F59E0B;} pre{background:#1A2547;padding:12px;border-radius:8px;overflow-x:auto;}</style>";
echo "<h1>LiveCam Diagnostic</h1>";

// Check user
$user = auth();
echo "<h2>1. Auth</h2>";
echo "<p class='ok'>✅ Logged in as: " . htmlspecialchars($user['name']) . " (credits: " . $user['credits'] . ")</p>";

// Check tool
echo "<h2>2. Tool Config</h2>";
$tool = Tools::get('livecam');
if ($tool) {
    echo "<p class='ok'>✅ Tool found</p>";
    echo "<pre>Status: {$tool['status']}\nCredits/unit: {$tool['credits_per_unit']}\nMin credits: {$tool['min_credits_required']}</pre>";
    if ($tool['status'] !== 'active' && $tool['status'] !== 'beta') {
        echo "<p class='fail'>❌ Tool is not active! Fix in admin/tools.php</p>";
    }
} else {
    echo "<p class='fail'>❌ Tool 'livecam' NOT found in database</p>";
}

// Check credits
echo "<h2>3. Credits Check</h2>";
if ($user['credits'] >= (int)$tool['min_credits_required']) {
    echo "<p class='ok'>✅ User has enough credits</p>";
} else {
    echo "<p class='fail'>❌ Not enough credits (need {$tool['min_credits_required']}, has {$user['credits']})</p>";
}

// Check Decart credentials
echo "<h2>4. Decart Credentials</h2>";
try {
    $creds = Decart::getCredentials();
    echo "<pre>Active: " . ($creds['active'] ? 'YES' : 'NO') . "\nModel: {$creds['model']}\nAPI Key: " . (empty($creds['api_key']) ? 'EMPTY!' : substr($creds['api_key'], 0, 12) . '...') . "</pre>";
    
    if (!Decart::isConfigured()) {
        echo "<p class='fail'>❌ Decart is NOT configured. Go to admin/api-keys.php and add your Decart API key with 'Enable Decart AI' checked.</p>";
    } else {
        echo "<p class='ok'>✅ Decart configured</p>";
    }
} catch (Exception $e) {
    echo "<p class='fail'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}

// Try creating a token
echo "<h2>5. Try Creating Decart Token</h2>";
if (Decart::isConfigured()) {
    try {
        $token = Decart::createClientToken(60, ['test' => true]);
        echo "<p class='ok'>✅ Token created successfully!</p>";
        echo "<pre>Token: " . substr($token['apiKey'], 0, 20) . "...\nExpires: {$token['expiresAt']}</pre>";
    } catch (Exception $e) {
        echo "<p class='fail'>❌ Failed to create token</p>";
        echo "<pre>Error: " . htmlspecialchars($e->getMessage()) . "</pre>";
        echo "<p class='warn'>This means your Decart API key is either invalid, expired, or you've hit a rate limit.</p>";
    }
} else {
    echo "<p class='warn'>⚠️ Skipped (Decart not configured)</p>";
}

// Check session
echo "<h2>6. Session Info</h2>";
echo "<pre>Session ID: " . session_id() . "\nUser ID in session: " . ($_SESSION['user_id'] ?? 'NONE') . "</pre>";

echo "<p style='color:#F59E0B; margin-top:30px;'>⚠️ Delete this debug.php file after diagnosis!</p>";