<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/helpers.php';

$uid = (int)($_GET['uid'] ?? 0);
$token = $_GET['token'] ?? '';

if ($uid < 1) {
    http_response_code(403);
    die('Invalid');
}

// Verify token
$expectedToken = hash('sha256', $uid . '_' . BASE_URL . '_obs_' . CSRF_SECRET);
if ($token !== $expectedToken) {
    http_response_code(403);
    die('Invalid token');
}

// Verify user exists
$stmt = $pdo->prepare("SELECT id, name FROM users WHERE id = ? AND is_active = 1");
$stmt->execute([$uid]);
$user = $stmt->fetch();

if (!$user) {
    http_response_code(404);
    die('Not found');
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>OBS Output</title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; }
  html, body { width:100%; height:100%; background:#000; overflow:hidden; font-family: sans-serif; }
  #outputVideo { width:100%; height:100%; object-fit:cover; background:#000; display:block; }
  #waiting {
    position: absolute; inset: 0;
    display: flex; align-items: center; justify-content: center;
    flex-direction: column;
    color: #22D3EE;
    background: #0A0E1A;
    gap: 12px;
  }
  #waiting h1 { font-size: 20px; }
  #waiting p { color: #94A3B8; font-size: 13px; }
  #waiting .dot {
    width: 10px; height: 10px;
    background: #22D3EE;
    border-radius: 50%;
    animation: pulse 1.2s ease-in-out infinite;
  }
  @keyframes pulse { 0%,100% { opacity: 0.3; } 50% { opacity: 1; } }
</style>
</head>
<body>
<video id="outputVideo" autoplay playsinline muted></video>

<div id="waiting">
  <h1>Waiting for AI stream…</h1>
  <p>Start your session in the dashboard</p>
  <div class="dot"></div>
</div>

<script>
// This page shows a "waiting" state.
// The actual live stream can't be captured cross-tab without more complex WebRTC bridging.
// Users should point OBS Browser Source to their LiveCam page directly for full capture.
const waiting = document.getElementById('waiting');
setInterval(() => {
  try {
    const active = localStorage.getItem('tlhq_livecam_active') === '1';
    // Note: localStorage doesn't share cross-origin, so this is more of a placeholder
  } catch(e) {}
}, 1000);
</script>
</body>
</html>