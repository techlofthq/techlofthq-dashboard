<?php
/**
 * Decart AI helper — reads credentials from database
 */
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/settings.php';

class Decart {
    
    private static ?array $credsCache = null;
    
    /**
     * Get active Decart credentials from database
     */
    public static function getCredentials(): array {
        if (self::$credsCache !== null) return self::$credsCache;
        
        global $pdo;
        $stmt = $pdo->prepare("SELECT * FROM api_credentials WHERE provider = 'decart' AND is_active = 1 LIMIT 1");
        $stmt->execute();
        $row = $stmt->fetch();
        
        if (!$row) {
            self::$credsCache = ['api_key' => '', 'model' => 'lucy-2.1', 'active' => false];
            return self::$credsCache;
        }
        
        $data = json_decode($row['credentials'], true) ?: [];
        self::$credsCache = [
            'api_key' => $data['api_key'] ?? '',
            'model'   => $data['model'] ?? 'lucy-2.1',
            'active'  => true,
        ];
        
        return self::$credsCache;
    }
    
    public static function apiKey(): string {
        return self::getCredentials()['api_key'];
    }
    
    public static function model(): string {
        return self::getCredentials()['model'];
    }
    
    public static function isConfigured(): bool {
        $creds = self::getCredentials();
        return $creds['active'] && !empty($creds['api_key']);
    }
    
    /**
     * Create a short-lived client token for browser session
     */
    public static function createClientToken(int $maxSessionSeconds = 120, array $metadata = []): array {
        $apiKey = self::apiKey();
        $model = self::model();
        
        if (!$apiKey) {
            throw new Exception('Decart is not configured. Ask admin to add API key.');
        }
        
        $maxSessionSeconds = max(10, min(3600, $maxSessionSeconds));
        
        $payload = [
            'expiresIn'      => 300,
            'allowedModels'  => [$model],
            'allowedOrigins' => [self::extractOrigin(BASE_URL)],
            'constraints'    => [
                'realtime' => ['maxSessionDuration' => $maxSessionSeconds]
            ],
            'metadata' => $metadata,
        ];
        
        $ch = curl_init('https://api.decart.ai/v1/client/tokens');
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_HTTPHEADER     => [
                'x-api-key: ' . $apiKey,
                'Content-Type: application/json',
            ],
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        
        if ($err) {
            throw new Exception('Connection error: ' . $err);
        }
        
        $data = json_decode($response, true);
        
        if ($httpCode !== 200 && $httpCode !== 201) {
            $errMsg = $data['error'] ?? $data['message'] ?? "HTTP $httpCode";
            error_log("Decart API error ($httpCode): $response");
            throw new Exception('AI service error: ' . $errMsg);
        }
        
        if (empty($data['apiKey'])) {
            throw new Exception('AI service returned no token');
        }
        
        return [
            'apiKey'    => $data['apiKey'],
            'expiresAt' => $data['expiresAt'] ?? null,
        ];
    }
}