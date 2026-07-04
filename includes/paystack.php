<?php
/**
 * Paystack API Helper — server-side
 */
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/settings.php';

class Paystack {
    
    /**
     * Get Paystack keys from database (or fallback to config)
     */
    public static function secretKey(): string {
        global $pdo;
        $stmt = $pdo->prepare("SELECT credentials FROM api_credentials WHERE provider = 'paystack' AND is_active = 1 LIMIT 1");
        $stmt->execute();
        $row = $stmt->fetch();
        
        if ($row) {
            $creds = json_decode($row['credentials'], true);
            $key = $creds['secret_key'] ?? '';
            if ($key) {
                // Decrypt if it's encrypted (starts with encrypted marker)
                if (strpos($key, 'enc:') === 0) {
                    return decrypt(substr($key, 4));
                }
                return $key;
            }
        }
        
        // Fallback to old config constant if exists
        return defined('sk_test_92f19efd0bee845e6e1af38ac873c33c4900591b') ? PAYSTACK_SECRET_KEY : '';
    }
    
    public static function publicKey(): string {
        global $pdo;
        $stmt = $pdo->prepare("SELECT credentials FROM api_credentials WHERE provider = 'paystack' AND is_active = 1 LIMIT 1");
        $stmt->execute();
        $row = $stmt->fetch();
        
        if ($row) {
            $creds = json_decode($row['credentials'], true);
            return $creds['public_key'] ?? '';
        }
        
        return defined('pk_test_308b0bfe9ca46e611284aecaff3f57ad792cbabb') ? PAYSTACK_PUBLIC_KEY : '';
    }
    
    /**
     * Initialize a payment
     */
    public static function initialize(string $email, int $amountKobo, string $reference, string $callbackUrl, array $metadata = []): array {
        $secretKey = self::secretKey();
        if (!$secretKey) {
            throw new Exception('Paystack secret key not configured. Please set it in Admin → API Keys.');
        }
        
        $payload = [
            'email'        => $email,
            'amount'       => $amountKobo,
            'reference'    => $reference,
            'currency'     => 'NGN',
            'callback_url' => $callbackUrl,
            'metadata'     => $metadata,
        ];
        
        $ch = curl_init('https://api.paystack.co/transaction/initialize');
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $secretKey,
                'Content-Type: application/json',
            ],
        ]);
        
        $response = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);
        
        if ($err) {
            throw new Exception('Paystack connection error: ' . $err);
        }
        
        $data = json_decode($response, true);
        if (empty($data['status']) || $data['status'] !== true) {
            throw new Exception('Paystack init failed: ' . ($data['message'] ?? 'Unknown error'));
        }
        
        return $data['data'];
    }
    
    /**
     * Verify a transaction by reference
     */
    public static function verify(string $reference): array {
        $secretKey = self::secretKey();
        if (!$secretKey) {
            throw new Exception('Paystack secret key not configured');
        }
        
        $ch = curl_init('https://api.paystack.co/transaction/verify/' . urlencode($reference));
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $secretKey,
                'Content-Type: application/json',
            ],
        ]);
        
        $response = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);
        
        if ($err) {
            throw new Exception('Paystack verify error: ' . $err);
        }
        
        $data = json_decode($response, true);
        if (empty($data['status'])) {
            throw new Exception('Verification failed: ' . ($data['message'] ?? 'Unknown'));
        }
        
        return $data['data'];
    }
}