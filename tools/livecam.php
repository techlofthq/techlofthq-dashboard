<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/settings.php';
require_once __DIR__ . '/../includes/tools.php';
require_once __DIR__ . '/../includes/ui.php';

Auth::require();
$user = auth();

$pageTitle = 'AI LiveCam';
$currentPage = 'tool.livecam';
$pageMode = 'creative';

$tool = Tools::get('livecam');
if (!$tool || $tool['status'] === 'disabled') {
    flash('error', 'AI LiveCam is currently unavailable');
    redirect(url('tools.php'));
}

$creditsPerSec = (int)$tool['credits_per_unit'];
$minCredits = (int)$tool['min_credits_required'];
$maxSessionSec = (int)setting('decart_max_session_seconds', 120);

// OBS token
$obsToken = hash('sha256', $user['id'] . '_' . BASE_URL . '_obs_' . CSRF_SECRET);
$obsUrl = BASE_URL . '/obs-output.php?uid=' . $user['id'] . '&token=' . $obsToken;

// Preset styles
$presets = [
    'Anime character with vibrant colors and expressive eyes' => ['🎨', 'Anime'],
    'Cyberpunk neon city with glowing lights and dystopian atmosphere' => ['🌆', 'Cyberpunk'],
    'Watercolor painting with soft brush strokes and pastel tones' => ['🎨', 'Watercolor'],
    'Oil painting Van Gogh style with thick brushwork and swirling patterns' => ['🖼️', 'Van Gogh'],
    '3D Pixar animation cartoon character with big eyes' => ['🎬', 'Pixar 3D'],
    'Comic book style with bold black outlines and halftone dots' => ['💥', 'Comic'],
    'Cinematic film noir black and white dramatic lighting' => ['🎥', 'Film Noir'],
    'Fantasy medieval knight armor with epic mystical atmosphere' => ['⚔️', 'Fantasy'],
    'Studio Ghibli anime style dreamy nostalgic landscape' => ['🌸', 'Ghibli'],
    'Futuristic cyborg with metallic parts and neon accents' => ['🤖', 'Cyborg'],
    'Impressionist painting Claude Monet style soft light' => ['🌻', 'Impressionist'],
    'Pop art Andy Warhol style vibrant colors bold patterns' => ['🎭', 'Pop Art'],
];

require __DIR__ . '/../includes/layout/header.php';
?>

<div class="creative-hero">
  <div class="creative-hero-content">
    <div style="flex:1; min-width:280px;">
      <div style="display:flex; align-items:center; gap:10px; margin-bottom:14px; flex-wrap:wrap;">
        <div class="live-pill" id="statusPill">
          <span class="live-pill-dot"></span>
          <span id="statusText">Idle</span>
        </div>
        <?php if ($tool['status'] === 'beta'): ?>
          <?= ui_badge('BETA', 'purple') ?>
        <?php endif; ?>
      </div>
      <h1 class="creative-title">AI LiveCam Studio</h1>
      <p class="creative-tagline">
        Real-time video transformation. Upload a reference image, choose a style, 
        and watch your webcam transform instantly.
      </p>
    </div>
    
    <div style="display:flex; align-items:center; gap:14px; flex-wrap:wrap;">
      <div style="text-align:right;">
        <div style="font-size:var(--text-xs); color:var(--text-tertiary); text-transform:uppercase; letter-spacing:var(--tracking-wide); font-weight:600;">Balance</div>
        <div style="font-size:var(--text-2xl); font-weight:var(--weight-bold); color:var(--brand);">
          <span id="creditsDisplay"><?= num($user['credits']) ?></span> credits
        </div>
      </div>
      <a href="<?= url('billing.php') ?>" class="btn btn-primary">
        <?= icon('plus', 16) ?> Add Credits
      </a>
    </div>
  </div>
</div>

<div class="creative-body">
  
  <?php if ($user['credits'] < $minCredits): ?>
    <?= ui_alert(
        'You need at least ' . $minCredits . ' credits to start. <a href="' . url('billing.php') . '" style="color:inherit; text-decoration:underline;">Buy credits →</a>',
        'warning',
        'Insufficient Credits'
    ) ?>
  <?php endif; ?>
  
  <!-- Session stats bar -->
  <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(150px, 1fr)); gap:12px; margin-bottom:24px;">
    <div class="card" style="padding:14px;">
      <div style="font-size:var(--text-xs); color:var(--text-tertiary); text-transform:uppercase; letter-spacing:0.5px;">Cost Rate</div>
      <div style="font-size:var(--text-xl); font-weight:var(--weight-bold); color:var(--brand);">
        <?= $creditsPerSec ?> / sec
      </div>
    </div>
    <div class="card" style="padding:14px;">
      <div style="font-size:var(--text-xs); color:var(--text-tertiary); text-transform:uppercase; letter-spacing:0.5px;">Session</div>
      <div style="font-size:var(--text-xl); font-weight:var(--weight-bold);" id="timerDisplay">0:00</div>
    </div>
    <div class="card" style="padding:14px;">
      <div style="font-size:var(--text-xs); color:var(--text-tertiary); text-transform:uppercase; letter-spacing:0.5px;">Max Time</div>
      <div style="font-size:var(--text-xl); font-weight:var(--weight-bold);"><?= $maxSessionSec ?>s</div>
    </div>
    <div class="card" style="padding:14px;">
      <div style="font-size:var(--text-xs); color:var(--text-tertiary); text-transform:uppercase; letter-spacing:0.5px;">Charged</div>
      <div style="font-size:var(--text-xl); font-weight:var(--weight-bold); color:var(--warning);" id="chargedDisplay">0</div>
    </div>
  </div>
  
  <!-- Video split -->
  <div class="video-split">
    <div class="video-panel">
      <div class="video-panel-header">
        <div class="video-panel-title">
          <?= icon('camera', 18) ?>
          <span>Your Camera</span>
        </div>
        <button class="btn btn-ghost btn-xs" onclick="switchCamera()" title="Switch camera">
          <?= icon('refresh', 12) ?>
        </button>
      </div>
      <div class="video-panel-body">
        <video id="localVideo" autoplay muted playsinline></video>
        <div class="video-panel-placeholder" id="localPlaceholder">
          <?= icon('camera', 36) ?>
          <div style="font-size:var(--text-sm); margin-top:6px;">Waiting for camera</div>
        </div>
      </div>
    </div>
    
    <div class="video-panel is-highlight">
      <div class="video-panel-header">
        <div class="video-panel-title" style="color:var(--brand);">
          <?= icon('zap', 18) ?>
          <span>AI Output</span>
        </div>
        <div style="display:flex; gap:4px;">
          <button class="btn btn-ghost btn-xs" onclick="fullscreenOutput()" title="Fullscreen">
            <?= icon('external-link', 12) ?>
          </button>
        </div>
      </div>
      <div class="video-panel-body">
        <video id="remoteVideo" autoplay playsinline></video>
        <div class="video-panel-placeholder" id="remotePlaceholder">
          <?= icon('zap', 36) ?>
          <div style="font-size:var(--text-sm); margin-top:6px;">AI transformed feed</div>
        </div>
      </div>
    </div>
  </div>
  
  <!-- Controls Card -->
  <div class="card" style="margin-top:24px;">
    
    <!-- Reference Image Upload -->
    <div class="field">
      <label class="field-label" style="display:flex; align-items:center; gap:6px;">
        <?= icon('image', 14) ?>
        Reference Image
        <span style="color:var(--text-tertiary); text-transform:none; font-weight:normal;">(optional)</span>
      </label>
      
      <div id="dropZone" class="drop-zone">
        <input type="file" id="refImageInput" accept="image/jpeg,image/png,image/webp" style="display:none;">
        
        <div id="dropZonePlaceholder">
          <div class="drop-zone-icon"><?= icon('upload', 32) ?></div>
          <div class="drop-zone-text">Click or drag image here</div>
          <div class="drop-zone-hint">JPG, PNG, or WEBP · Max 10MB</div>
        </div>
        
        <div id="dropZonePreview" style="display:none; align-items:center; gap:14px; text-align:left;">
          <img id="refImagePreview" style="width:80px; height:80px; object-fit:cover; border-radius:var(--radius); border:1px solid var(--border);">
          <div style="flex:1;">
            <div style="font-weight:var(--weight-semibold);" id="refImageName">image.jpg</div>
            <div style="font-size:var(--text-xs); color:var(--text-tertiary);" id="refImageSize"></div>
            <div style="margin-top:6px;">
              <button type="button" class="btn btn-ghost btn-xs" onclick="clearReferenceImage(event)">
                <?= icon('x', 12) ?> Remove
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>
    
    <!-- Quick Styles -->
    <div class="field">
      <label class="field-label"><?= icon('star', 14) ?> Quick Styles</label>
      <div class="chip-grid">
        <?php foreach ($presets as $prompt => [$emoji, $label]): ?>
          <button type="button" class="chip preset-btn" data-prompt="<?= e($prompt) ?>">
            <?= $emoji ?> <?= e($label) ?>
          </button>
        <?php endforeach; ?>
      </div>
    </div>
    
    <!-- Prompt Input -->
    <div class="field">
      <label class="field-label" style="display:flex; align-items:center; gap:6px;">
        <?= icon('edit', 14) ?> Prompt
        <span style="color:var(--text-tertiary); text-transform:none; font-weight:normal;">(edit anytime during session)</span>
      </label>
      <textarea id="promptInput" class="textarea" style="min-height:80px;" placeholder="Describe the transformation you want...">Anime character with vibrant colors and expressive eyes</textarea>
      <div class="field-hint" id="promptStatus">Changes apply automatically when session is active</div>
    </div>
    
    <!-- Action buttons -->
    <div style="display:flex; gap:12px; margin-top:20px;">
      <button id="startBtn" class="btn btn-primary btn-lg" style="flex:1;" <?= $user['credits'] < $minCredits ? 'disabled' : '' ?>>
        <?= icon('play-circle', 18) ?> Start Session
      </button>
      <button id="stopBtn" class="btn btn-danger btn-lg" style="flex:1;" disabled>
        <?= icon('x', 18) ?> Stop
      </button>
    </div>
    
    <div id="messageBox" style="margin-top:16px;"></div>
  </div>
  
  <!-- OBS Integration Card -->
  <div class="card mt-3">
    <div class="card-header">
      <div style="display:flex; align-items:center; gap:12px;">
        <div class="icon-box icon-box-purple"><?= icon('external-link') ?></div>
        <div>
          <div class="card-title">Stream to OBS Studio</div>
          <div class="card-subtitle">Use the AI output in your live streams</div>
        </div>
      </div>
    </div>
    
    <ol style="color:var(--text-secondary); font-size:var(--text-sm); padding-left:20px; margin-bottom:16px; line-height:var(--leading-relaxed);">
      <li>Open OBS Studio → Sources → Add <strong>Browser Source</strong></li>
      <li>Paste the URL below into the URL field</li>
      <li>Set width: <strong>1280</strong>, height: <strong>720</strong>, FPS: <strong>30</strong></li>
      <li>Uncheck "Shutdown source when not visible"</li>
      <li>Start your session on this page — OBS will capture the output automatically</li>
    </ol>
    
    <div style="display:flex; gap:8px; flex-wrap:wrap;">
      <input type="text" class="input" value="<?= e($obsUrl) ?>" readonly style="flex:1; min-width:200px; font-family:var(--font-mono); font-size:var(--text-xs);" id="obsUrlInput">
      <button class="btn btn-outline" data-copy="<?= e($obsUrl) ?>">
        <?= icon('copy', 16) ?> Copy URL
      </button>
    </div>
  </div>
  
</div>

<style>
.preset-btn { cursor: pointer; }
</style>

<script type="module">
import { createDecartClient, models } from 'https://esm.sh/@decartai/sdk';

const startBtn = document.getElementById('startBtn');
const stopBtn = document.getElementById('stopBtn');
const localVideo = document.getElementById('localVideo');
const remoteVideo = document.getElementById('remoteVideo');
const localPlaceholder = document.getElementById('localPlaceholder');
const remotePlaceholder = document.getElementById('remotePlaceholder');
const promptInput = document.getElementById('promptInput');
const messageBox = document.getElementById('messageBox');
const creditsDisplay = document.getElementById('creditsDisplay');
const timerDisplay = document.getElementById('timerDisplay');
const chargedDisplay = document.getElementById('chargedDisplay');
const statusPill = document.getElementById('statusPill');
const statusText = document.getElementById('statusText');
const promptStatus = document.getElementById('promptStatus');
const dropZone = document.getElementById('dropZone');
const refImageInput = document.getElementById('refImageInput');
const dropZonePlaceholder = document.getElementById('dropZonePlaceholder');
const dropZonePreview = document.getElementById('dropZonePreview');
const refImagePreview = document.getElementById('refImagePreview');
const refImageName = document.getElementById('refImageName');
const refImageSize = document.getElementById('refImageSize');

let localStream = null;
let decartClient = null;
let realtimeConnection = null;
let sessionId = null;
let heartbeatInterval = null;
let timerInterval = null;
let sessionStart = null;
let secondsCounted = 0;
let currentFacingMode = 'user';
let referenceImageFile = null;
let uploadedImageId = null;
let promptUpdateTimeout = null;

function showMessage(text, type = 'info') {
  messageBox.innerHTML = `<div class="alert alert-${type}"><div class="alert-content">${text}</div></div>`;
}

function clearMessage() { messageBox.innerHTML = ''; }

function setStatus(text, state = 'idle') {
  statusText.textContent = text;
  statusPill.className = 'live-pill';
  if (state === 'live') statusPill.classList.add('is-live');
  else if (state === 'warning') statusPill.classList.add('is-warning');
  else if (state === 'danger') statusPill.classList.add('is-danger');
}

function formatTime(secs) {
  const m = Math.floor(secs / 60);
  const s = secs % 60;
  return `${m}:${s.toString().padStart(2, '0')}`;
}

// ===== REFERENCE IMAGE =====
dropZone.addEventListener('click', () => refImageInput.click());
dropZone.addEventListener('dragover', (e) => { e.preventDefault(); dropZone.classList.add('is-dragging'); });
dropZone.addEventListener('dragleave', () => dropZone.classList.remove('is-dragging'));
dropZone.addEventListener('drop', (e) => {
  e.preventDefault();
  dropZone.classList.remove('is-dragging');
  if (e.dataTransfer.files[0]) handleReferenceImage(e.dataTransfer.files[0]);
});
refImageInput.addEventListener('change', (e) => {
  if (e.target.files[0]) handleReferenceImage(e.target.files[0]);
});

async function handleReferenceImage(file) {
  if (!file.type.startsWith('image/')) {
    TL.error('Please select an image file');
    return;
  }
  if (file.size > 10 * 1024 * 1024) {
    TL.error('Image must be under 10MB');
    return;
  }
  
  referenceImageFile = file;
  uploadedImageId = null;
  
  refImageName.textContent = file.name;
  refImageSize.textContent = (file.size / 1024).toFixed(1) + ' KB';
  refImagePreview.src = URL.createObjectURL(file);
  dropZonePlaceholder.style.display = 'none';
  dropZonePreview.style.display = 'flex';
  
  // Live update if session active
  if (realtimeConnection && typeof realtimeConnection.setImage === 'function') {
    TL.info('Updating reference image...');
    try {
      if (decartClient && decartClient.files && typeof decartClient.files.upload === 'function') {
        const uploaded = await decartClient.files.upload(file, { ttlSeconds: 3600 });
        uploadedImageId = uploaded.id;
        await realtimeConnection.setImage(uploaded.id);
      } else {
        await realtimeConnection.setImage(file);
      }
      TL.success('Reference image updated');
    } catch (err) {
      console.error(err);
      TL.error('Failed to update reference: ' + err.message);
    }
  }
}

window.clearReferenceImage = async function(e) {
  if (e) e.stopPropagation();
  referenceImageFile = null;
  uploadedImageId = null;
  refImageInput.value = '';
  dropZonePlaceholder.style.display = 'block';
  dropZonePreview.style.display = 'none';
  
  if (realtimeConnection && typeof realtimeConnection.setImage === 'function') {
    try {
      await realtimeConnection.setImage(null);
      TL.success('Reference removed');
    } catch(e) { console.warn(e); }
  }
};

// ===== PRESETS =====
document.querySelectorAll('.preset-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    document.querySelectorAll('.preset-btn').forEach(b => b.classList.remove('is-active'));
    btn.classList.add('is-active');
    promptInput.value = btn.dataset.prompt;
    updatePromptLive();
  });
});

// ===== LIVE PROMPT UPDATES =====
promptInput.addEventListener('input', () => {
  clearTimeout(promptUpdateTimeout);
  if (realtimeConnection) {
    promptStatus.innerHTML = '<span style="color:var(--warning);">⏱️ Applying in a moment...</span>';
  }
  promptUpdateTimeout = setTimeout(updatePromptLive, 700);
});

async function updatePromptLive() {
  if (!realtimeConnection) {
    promptStatus.textContent = 'Changes apply automatically when session is active';
    promptStatus.style.color = '';
    return;
  }
  try {
    if (typeof realtimeConnection.setPrompt === 'function') {
      await realtimeConnection.setPrompt(promptInput.value, { enhance: true });
      promptStatus.innerHTML = '<span style="color:var(--success);">✅ Prompt updated</span>';
    }
  } catch (e) {
    console.warn(e);
    promptStatus.innerHTML = '<span style="color:var(--danger);">Failed to update</span>';
  }
}

// ===== CAMERA SWITCH =====
window.switchCamera = async function() {
  currentFacingMode = currentFacingMode === 'user' ? 'environment' : 'user';
  if (localStream) {
    localStream.getTracks().forEach(t => t.stop());
    try {
      localStream = await navigator.mediaDevices.getUserMedia({
        video: { facingMode: currentFacingMode }
      });
      localVideo.srcObject = localStream;
      TL.success('Camera switched');
    } catch(e) {
      TL.error('Camera switch failed: ' + e.message);
    }
  } else {
    TL.info('Start a session first');
  }
};

// ===== FULLSCREEN =====
window.fullscreenOutput = function() {
  if (remoteVideo.requestFullscreen) remoteVideo.requestFullscreen();
  else if (remoteVideo.webkitRequestFullscreen) remoteVideo.webkitRequestFullscreen();
};

// ===== START SESSION =====
startBtn.addEventListener('click', startSession);

async function startSession() {
  startBtn.disabled = true;
  clearMessage();
  setStatus('Connecting...', 'warning');
  
  try {
    const res = await fetch('<?= url('api/livecam/token.php') ?>', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ prompt: promptInput.value }),
    });
    const data = await res.json();
    
    if (!res.ok) {
      if (data.error === 'insufficient_credits') {
        showMessage(`❌ ${data.message} <a href="<?= url('billing.php') ?>">Buy credits →</a>`, 'danger');
      } else {
        showMessage(`❌ ${data.message || 'Failed to start session'}`, 'danger');
      }
      startBtn.disabled = false;
      setStatus('Idle');
      return;
    }
    
    sessionId = data.session_id;
    setStatus('Camera...', 'warning');
    
    // Get webcam
    const model = models.realtime(data.model);
   localStream = await navigator.mediaDevices.getUserMedia({
  video: {
    facingMode: currentFacingMode,
    frameRate: { ideal: model.fps || 20, max: 24 },
    width:  { ideal: model.width || 512,  max: 640 },
    height: { ideal: model.height || 384, max: 480 },
  },
  audio: false,
});
    localVideo.srcObject = localStream;
    localPlaceholder.style.display = 'none';
    
    setStatus('AI connecting...', 'warning');
    
    // Init Decart
    decartClient = createDecartClient({ apiKey: data.apiKey });
    
    // Pre-upload reference image
    let imageToUse = null;
    if (referenceImageFile) {
      try {
        if (decartClient.files && typeof decartClient.files.upload === 'function') {
          const uploaded = await decartClient.files.upload(referenceImageFile, { ttlSeconds: 3600 });
          uploadedImageId = uploaded.id;
          imageToUse = uploaded.id;
        } else {
          imageToUse = referenceImageFile;
        }
      } catch(e) {
        console.warn(e);
        imageToUse = referenceImageFile;
      }
    }
    
    const connectOptions = {
      model,
      onRemoteStream: (remoteStream) => {
        remoteVideo.srcObject = remoteStream;
        remotePlaceholder.style.display = 'none';
        setStatus('LIVE', 'live');
        TL.success('AI transformation is live!');
        try { localStorage.setItem('tlhq_livecam_active', '1'); } catch(e){}
      },
      onStateChange: (state) => {
        if (state === 'reconnecting') {
          setStatus('Reconnecting...', 'warning');
        } else if (state === 'connected') {
          setStatus('LIVE', 'live');
        }
      },
      initialState: {
        prompt: { text: promptInput.value || 'Anime style', enhance: true },
      },
    };
    
    if (imageToUse) {
      connectOptions.initialState.image = imageToUse;
    }
    
    realtimeConnection = await decartClient.realtime.connect(localStream, connectOptions);
    
    sessionStart = Date.now();
    secondsCounted = 0;
    
    timerInterval = setInterval(() => {
      const secs = Math.floor((Date.now() - sessionStart) / 1000);
      timerDisplay.textContent = formatTime(secs);
    }, 1000);
    
    heartbeatInterval = setInterval(() => sendHeartbeat(10), 10000);
    
    stopBtn.disabled = false;
    
  } catch (err) {
    console.error(err);
    showMessage(`❌ ${err.message}`, 'danger');
    setStatus('Error', 'danger');
    await cleanup();
    startBtn.disabled = false;
  }
}

// ===== STOP =====
stopBtn.addEventListener('click', async () => {
  stopBtn.disabled = true;
  setStatus('Stopping...', 'warning');
  
  if (sessionStart) {
    const totalSecs = Math.floor((Date.now() - sessionStart) / 1000);
    const uncharged = totalSecs - secondsCounted;
    if (uncharged > 0) await sendHeartbeat(uncharged);
  }
  
  await cleanup();
  TL.success('Session ended');
  setStatus('Idle');
  startBtn.disabled = false;
});

async function sendHeartbeat(seconds = 10) {
  try {
    const res = await fetch('<?= url('api/livecam/heartbeat.php') ?>', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ session_id: sessionId, seconds }),
    });
    const data = await res.json();
    
    if (data.credits_remaining !== undefined) {
      creditsDisplay.textContent = data.credits_remaining.toLocaleString();
      secondsCounted += (data.seconds_charged || seconds);
      chargedDisplay.textContent = (secondsCounted * <?= $creditsPerSec ?>).toLocaleString();
    }
    
    if (data.stop_now) {
      TL.warning('Out of credits');
      await cleanup();
      startBtn.disabled = false;
    } else if (data.low_credit_warning) {
      TL.warning(`Low credits: ${data.credits_remaining} left`);
    }
  } catch (e) {
    console.error(e);
  }
}

async function cleanup() {
  if (heartbeatInterval) { clearInterval(heartbeatInterval); heartbeatInterval = null; }
  if (timerInterval) { clearInterval(timerInterval); timerInterval = null; }
  
  if (localStream) {
    localStream.getTracks().forEach(t => t.stop());
    localStream = null;
  }
  
  if (realtimeConnection) {
    try {
      if (typeof realtimeConnection.disconnect === 'function') realtimeConnection.disconnect();
      else if (typeof realtimeConnection.close === 'function') realtimeConnection.close();
    } catch(e) {}
  }
  realtimeConnection = null;
  decartClient = null;
  uploadedImageId = null;
  
  localVideo.srcObject = null;
  remoteVideo.srcObject = null;
  localPlaceholder.style.display = 'flex';
  remotePlaceholder.style.display = 'flex';
  
  try { localStorage.setItem('tlhq_livecam_active', '0'); } catch(e){}
  
  if (sessionId) {
    try {
      await fetch('<?= url('api/livecam/end.php') ?>', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ session_id: sessionId }),
      });
    } catch(e) {}
    sessionId = null;
  }
  
  sessionStart = null;
  secondsCounted = 0;
  stopBtn.disabled = true;
  timerDisplay.textContent = '0:00';
  chargedDisplay.textContent = '0';
  promptStatus.textContent = 'Changes apply automatically when session is active';
  promptStatus.style.color = '';
}

window.addEventListener('beforeunload', () => {
  if (sessionId) {
    navigator.sendBeacon('<?= url('api/livecam/end.php') ?>', JSON.stringify({ session_id: sessionId }));
  }
  try { localStorage.setItem('tlhq_livecam_active', '0'); } catch(e){}
});
</script>

<?php require __DIR__ . '/../includes/layout/footer.php'; ?>