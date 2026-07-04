<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/tools.php';

header('Content-Type: application/json');

if (!Auth::check()) {
    json_out(['error' => 'not_logged_in'], 401);
}

$user = auth();

$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$sessionId = (int)($input['session_id'] ?? 0);

if ($sessionId > 0) {
    $pdo->prepare("UPDATE tool_usage SET status = 'completed', completed_at = NOW() WHERE id = ? AND user_id = ? AND status = 'started'")
        ->execute([$sessionId, $user['id']]);
    
    // Increment tool total_uses
    $pdo->prepare("UPDATE tools SET total_uses = total_uses + 1 WHERE slug = 'livecam'")->execute();
}

json_out(['success' => true]);