<?php
/**
 * Authentication & User Management
 */
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

class Auth {
    private static ?array $cachedUser = null;
    
    public static function check(): bool {
        return !empty($_SESSION['user_id']);
    }
    
    public static function user(): ?array {
        if (!self::check()) return null;
        if (self::$cachedUser !== null) return self::$cachedUser;
        
        global $pdo;
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND is_active = 1 AND deleted_at IS NULL");
        $stmt->execute([$_SESSION['user_id']]);
        self::$cachedUser = $stmt->fetch() ?: null;
        
        if (!self::$cachedUser) {
            self::logout();
        }
        
        return self::$cachedUser;
    }
    
    public static function id(): ?int {
        return $_SESSION['user_id'] ?? null;
    }
    
    public static function login(array $user): void {
        global $pdo;
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['login_time'] = time();
        
        // Update last login
        $stmt = $pdo->prepare("UPDATE users SET last_login = NOW(), last_ip = ?, login_count = login_count + 1 WHERE id = ?");
        $stmt->execute([$_SERVER['REMOTE_ADDR'] ?? null, $user['id']]);
        
        log_activity('user.login', $user['id']);
        self::$cachedUser = null;
    }
    
    public static function logout(): void {
        if (isset($_SESSION['user_id'])) {
            log_activity('user.logout', $_SESSION['user_id']);
        }
        
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        self::$cachedUser = null;
    }
    
    public static function isAdmin(): bool {
        $user = self::user();
        return $user && in_array($user['role'], ['admin', 'super_admin']);
    }
    
    public static function isSuperAdmin(): bool {
        $user = self::user();
        return $user && $user['role'] === 'super_admin';
    }
    
    public static function require(): void {
        if (!self::check()) {
            $redirectTo = urlencode($_SERVER['REQUEST_URI'] ?? '/');
            redirect(url('login.php?redirect=' . $redirectTo));
        }
    }
    
    public static function requireAdmin(): void {
        self::require();
        if (!self::isAdmin()) {
            http_response_code(403);
            die('<div style="font-family:sans-serif; padding:40px; text-align:center;"><h1>Access Denied</h1><p>You need admin permissions to access this page.</p><a href="' . url('dashboard.php') . '">← Back to Dashboard</a></div>');
        }
    }
    
    public static function requireGuest(): void {
        if (self::check()) {
            redirect(url('dashboard.php'));
        }
    }
    
    public static function verifyPassword(string $password, string $hash): bool {
        return password_verify($password, $hash);
    }
    
    public static function hashPassword(string $password): string {
        return password_hash($password, HASH_ALGO, ['cost' => HASH_COST]);
    }
}

/**
 * Convenience shortcuts
 */
function auth(): ?array { return Auth::user(); }
function auth_id(): ?int { return Auth::id(); }
function is_admin(): bool { return Auth::isAdmin(); }
function is_logged_in(): bool { return Auth::check(); }