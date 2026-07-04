<?php
/**
 * Dynamic Settings — cached, editable from admin panel
 */
require_once __DIR__ . '/db.php';

class Settings {
    private static $cache = null;
    
    private static function load(): void {
        if (self::$cache !== null) return;
        
        global $pdo;
        try {
            $rows = $pdo->query("SELECT key_name, value, type FROM settings")->fetchAll();
            self::$cache = [];
            foreach ($rows as $row) {
                self::$cache[$row['key_name']] = self::cast($row['value'], $row['type']);
            }
        } catch (Exception $e) {
            self::$cache = [];
            error_log('Settings load failed: ' . $e->getMessage());
        }
    }
    
    private static function cast($value, $type) {
        if ($value === null) return null;
        switch ($type) {
            case 'boolean': return $value === '1' || $value === 'true';
            case 'integer': return (int)$value;
            case 'json':    return json_decode($value, true);
            default:        return (string)$value;
        }
    }
    
    public static function get(string $key, $default = null) {
        self::load();
        return self::$cache[$key] ?? $default;
    }
    
    public static function set(string $key, $value): bool {
        global $pdo;
        
        // Auto-detect type if row exists
        $stmt = $pdo->prepare("SELECT type FROM settings WHERE key_name = ?");
        $stmt->execute([$key]);
        $type = $stmt->fetchColumn() ?: 'string';
        
        // Serialize based on type
        $storeValue = match($type) {
            'boolean' => $value ? '1' : '0',
            'integer' => (string)(int)$value,
            'json'    => json_encode($value),
            default   => (string)$value,
        };
        
        $stmt = $pdo->prepare("INSERT INTO settings (key_name, value, type) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)");
        $ok = $stmt->execute([$key, $storeValue, $type]);
        
        // Invalidate cache
        self::$cache = null;
        
        return $ok;
    }
    
    public static function all(?string $category = null): array {
        global $pdo;
        if ($category) {
            $stmt = $pdo->prepare("SELECT * FROM settings WHERE category = ? ORDER BY sort_order, key_name");
            $stmt->execute([$category]);
            return $stmt->fetchAll();
        }
        return $pdo->query("SELECT * FROM settings ORDER BY category, sort_order, key_name")->fetchAll();
    }
    
    public static function refresh(): void {
        self::$cache = null;
    }
}

/**
 * Shorthand: setting('brand_name', 'Default')
 */
function setting(string $key, $default = null) {
    return Settings::get($key, $default);
}