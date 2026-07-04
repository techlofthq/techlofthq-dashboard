<?php
/**
 * Tool Registry — modular AI tools system
 */
require_once __DIR__ . '/db.php';

class Tools {
    private static $cache = null;
    
    private static function load(): void {
        if (self::$cache !== null) return;
        
        global $pdo;
        $rows = $pdo->query("
            SELECT t.*, c.name as category_name, c.slug as category_slug, c.color as category_color
            FROM tools t
            LEFT JOIN tool_categories c ON c.id = t.category_id
            ORDER BY t.sort_order ASC, t.name ASC
        ")->fetchAll();
        
        self::$cache = [];
        foreach ($rows as $tool) {
            if ($tool['settings']) {
                $tool['settings'] = json_decode($tool['settings'], true);
            }
            self::$cache[$tool['slug']] = $tool;
        }
    }
    
    public static function all(): array {
        self::load();
        return array_values(self::$cache);
    }
    
    public static function active(): array {
        return array_filter(self::all(), fn($t) => $t['status'] === 'active' || $t['status'] === 'beta');
    }
    
    public static function comingSoon(): array {
        return array_filter(self::all(), fn($t) => $t['status'] === 'coming_soon');
    }
    
    public static function get(string $slug): ?array {
        self::load();
        return self::$cache[$slug] ?? null;
    }
    
    public static function byCategory(string $categorySlug): array {
        return array_filter(self::all(), fn($t) => $t['category_slug'] === $categorySlug);
    }
    
    public static function categories(): array {
        global $pdo;
        return $pdo->query("SELECT * FROM tool_categories WHERE is_active = 1 ORDER BY sort_order")->fetchAll();
    }
    
    /**
     * Start tracking a tool usage session
     */
    public static function startUsage(int $userId, string $toolSlug, ?string $sessionRef = null, array $inputData = []): ?int {
        global $pdo;
        $tool = self::get($toolSlug);
        if (!$tool) return null;
        
        $stmt = $pdo->prepare("INSERT INTO tool_usage (user_id, tool_id, session_ref, credits_charged, status, input_data) VALUES (?, ?, ?, 0, 'started', ?)");
        $stmt->execute([$userId, $tool['id'], $sessionRef, json_encode($inputData)]);
        
        return (int)$pdo->lastInsertId();
    }
    
    public static function completeUsage(int $usageId, int $creditsCharged, ?array $outputData = null): void {
        global $pdo;
        $stmt = $pdo->prepare("UPDATE tool_usage SET status = 'completed', credits_charged = ?, output_data = ?, completed_at = NOW() WHERE id = ?");
        $stmt->execute([$creditsCharged, $outputData ? json_encode($outputData) : null, $usageId]);
    }
    
    public static function failUsage(int $usageId, string $error): void {
        global $pdo;
        $stmt = $pdo->prepare("UPDATE tool_usage SET status = 'failed', error_message = ?, completed_at = NOW() WHERE id = ?");
        $stmt->execute([$error, $usageId]);
    }
}