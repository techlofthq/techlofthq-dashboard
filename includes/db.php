<?php
/**
 * PDO Database Connection with singleton pattern
 */
require_once __DIR__ . '/../config.php';

class DB {
    private static $instance = null;
    
    public static function get(): PDO {
        if (self::$instance === null) {
            try {
                self::$instance = new PDO(
                    'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET,
                    DB_USER,
                    DB_PASS,
                    [
                        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES   => false,
                        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
                    ]
                );
            } catch (PDOException $e) {
                error_log('DB Connection failed: ' . $e->getMessage());
                if (DEBUG_MODE) {
                    die('<pre style="font-family:monospace; padding:20px; background:#fee; color:#900;">Database Error: ' . htmlspecialchars($e->getMessage()) . '</pre>');
                } else {
                    http_response_code(503);
                    die('Service temporarily unavailable. Please try again shortly.');
                }
            }
        }
        return self::$instance;
    }
}

// Global $pdo for convenience
$pdo = DB::get();