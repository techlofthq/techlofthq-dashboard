<?php
/**
 * Utility helper functions
 */
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/settings.php';

// ==================== ESCAPING & OUTPUT ====================

function e($value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function json_out($data, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

function redirect(string $url, int $status = 302): void {
    header('Location: ' . $url, true, $status);
    exit;
}

// ==================== FORMATTING ====================

function money(int $kobo, string $currency = 'NGN'): string {
    if ($currency === 'USD') {
        return '$' . number_format($kobo / 100, 2);
    }
    return '₦' . number_format($kobo / 100);
}

function num($n): string {
    return number_format((int)($n ?? 0));
}

function time_ago($datetime): string {
    if (!$datetime) return 'never';
    $time = is_numeric($datetime) ? $datetime : strtotime($datetime);
    $diff = time() - $time;
    if ($diff < 0) return 'just now';
    if ($diff < 60) return $diff . 's ago';
    if ($diff < 3600) return floor($diff / 60) . 'm ago';
    if ($diff < 86400) return floor($diff / 3600) . 'h ago';
    if ($diff < 2592000) return floor($diff / 86400) . 'd ago';
    if ($diff < 31536000) return floor($diff / 2592000) . 'mo ago';
    return date('M j, Y', $time);
}

function human_bytes(int $bytes): string {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $i = 0;
    while ($bytes >= 1024 && $i < count($units) - 1) {
        $bytes /= 1024;
        $i++;
    }
    return round($bytes, 2) . ' ' . $units[$i];
}

function seconds_to_human(int $secs): string {
    if ($secs < 60) return $secs . 's';
    return gmdate($secs < 3600 ? 'i:s' : 'H:i:s', $secs);
}

// ==================== IDS & TOKENS ====================

function generate_uuid(): string {
    $data = random_bytes(16);
    $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
    $data[8] = chr(ord($data[8]) & 0x3f | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

function generate_reference(string $prefix = 'REF'): string {
    return strtoupper($prefix) . '_' . strtoupper(bin2hex(random_bytes(6))) . '_' . time();
}

function generate_token(int $length = 32): string {
    return bin2hex(random_bytes($length / 2));
}

function generate_referral_code(): string {
    return 'TL' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
}

// ==================== ENCRYPTION ====================

function encrypt(string $plaintext): string {
    $key = hash('sha256', ENCRYPTION_KEY, true);
    $iv = random_bytes(16);
    $ciphertext = openssl_encrypt($plaintext, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv);
    return base64_encode($iv . $ciphertext);
}

function decrypt(string $encoded): string {
    $key = hash('sha256', ENCRYPTION_KEY, true);
    $data = base64_decode($encoded);
    $iv = substr($data, 0, 16);
    $ciphertext = substr($data, 16);
    return openssl_decrypt($ciphertext, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv);
}

// ==================== CSRF ====================

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="_csrf" value="' . csrf_token() . '">';
}

function csrf_verify(): void {
    $token = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(419);
        die('CSRF token mismatch. Please refresh and try again.');
    }
}

// ==================== FLASH MESSAGES ====================

function flash(string $key, $value = null) {
    static $consumed = [];
    
    if ($value === null) {
        // Read mode — return the value but only consume it once per request
        if (isset($consumed[$key])) {
            return $consumed[$key];
        }
        $v = $_SESSION['_flash'][$key] ?? null;
        unset($_SESSION['_flash'][$key]);
        $consumed[$key] = $v;
        return $v;
    }
    // Write mode
    $_SESSION['_flash'][$key] = $value;
    // Reset consumed cache when writing
    unset($consumed[$key]);
}

// ==================== ACTIVITY LOG ====================

function log_activity(string $action, ?int $userId = null, ?string $entityType = null, ?int $entityId = null, ?array $metadata = null): void {
    global $pdo;
    try {
        $stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, entity_type, entity_id, ip_address, user_agent, metadata) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $userId,
            $action,
            $entityType,
            $entityId,
            $_SERVER['REMOTE_ADDR'] ?? null,
            substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500),
            $metadata ? json_encode($metadata) : null,
        ]);
    } catch (Exception $e) {
        error_log('Activity log failed: ' . $e->getMessage());
    }
}

// ==================== VALIDATION ====================

function is_valid_email(string $email): bool {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function is_valid_url(string $url): bool {
    return filter_var($url, FILTER_VALIDATE_URL) !== false;
}

// ==================== ASSETS ====================

function asset(string $path): string {
    $fullPath = BASE_PATH . '/' . ltrim($path, '/');
    $version = file_exists($fullPath) ? @filemtime($fullPath) : APP_BUILD;
    return BASE_URL . '/' . ltrim($path, '/') . '?v=' . $version;
}

function url(string $path = ''): string {
    return BASE_URL . '/' . ltrim($path, '/');
}