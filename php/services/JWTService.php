<?php
require_once __DIR__ . '/../config/config.php';

class JWTService {
    private $config;
    
    public function __construct() {
        $this->config = require __DIR__ . '/../config/config.php';
    }
    
    public function generateToken($userId, $type = 'access') {
        $config = $this->config['jwt'];
        
        $issuedAt = time();
        $expire = $issuedAt + ($type === 'refresh' ? $config['refresh_expiration'] : $config['expiration']);
        
        $payload = [
            'iss' => $this->config['app']['url'],
            'aud' => $this->config['app']['url'],
            'iat' => $issuedAt,
            'exp' => $expire,
            'user_id' => $userId,
            'type' => $type,
            'jti' => uniqid() // JWT ID для отзыва токенов
        ];
        
        return $this->encode($payload);
    }
    
    public function validateToken($token) {
        try {
            $payload = $this->decode($token);
            
            // Проверяем время жизни
            if ($payload['exp'] < time()) {
                return false;
            }
            
            // Проверяем, не в черном списке ли токен
            if ($this->isBlacklisted($payload['jti'] ?? '')) {
                return false;
            }
            
            return $payload;
        } catch (Exception $e) {
            error_log("JWT validation error: " . $e->getMessage());
            return false;
        }
    }
    
    public function refreshToken($token) {
        $payload = $this->validateToken($token);
        
        if (!$payload || $payload['type'] !== 'access') {
            return false;
        }
        
        // Добавляем старый токен в черный список
        $this->blacklistToken($token);
        
        // Генерируем новый токен
        return $this->generateToken($payload['user_id']);
    }
    
    public function blacklistToken($token) {
        try {
            $payload = $this->decode($token);
            $jti = $payload['jti'] ?? '';
            
            if ($jti) {
                $db = Database::getInstance();
                $db->insert('token_blacklist', [
                    'jti' => $jti,
                    'expires_at' => date('Y-m-d H:i:s', $payload['exp']),
                    'created_at' => date('Y-m-d H:i:s')
                ]);
            }
        } catch (Exception $e) {
            error_log("Blacklist token error: " . $e->getMessage());
        }
    }
    
    private function isBlacklisted($jti) {
        if (empty($jti)) {
            return false;
        }
        
        try {
            $db = Database::getInstance();
            $result = $db->fetch(
                "SELECT id FROM token_blacklist WHERE jti = :jti AND expires_at > NOW()",
                ['jti' => $jti]
            );
            
            return $result !== false;
        } catch (Exception $e) {
            error_log("Check blacklist error: " . $e->getMessage());
            return false;
        }
    }
    
    private function encode($payload) {
        $header = json_encode(['typ' => 'JWT', 'alg' => 'HS256']);
        $payload = json_encode($payload);
        
        $headerEncoded = $this->base64UrlEncode($header);
        $payloadEncoded = $this->base64UrlEncode($payload);
        
        $signature = hash_hmac('sha256', $headerEncoded . "." . $payloadEncoded, $this->config['jwt']['secret'], true);
        $signatureEncoded = $this->base64UrlEncode($signature);
        
        return $headerEncoded . "." . $payloadEncoded . "." . $signatureEncoded;
    }
    
    private function decode($token) {
        $parts = explode('.', $token);
        
        if (count($parts) !== 3) {
            throw new Exception('Invalid token format');
        }
        
        list($headerEncoded, $payloadEncoded, $signatureEncoded) = $parts;
        
        $signature = $this->base64UrlDecode($signatureEncoded);
        $expectedSignature = hash_hmac('sha256', $headerEncoded . "." . $payloadEncoded, $this->config['jwt']['secret'], true);
        
        if (!hash_equals($signature, $expectedSignature)) {
            throw new Exception('Invalid signature');
        }
        
        $payload = json_decode($this->base64UrlDecode($payloadEncoded), true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception('Invalid payload');
        }
        
        return $payload;
    }
    
    private function base64UrlEncode($data) {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
    
    private function base64UrlDecode($data) {
        return base64_decode(str_pad(strtr($data, '-_', '+/'), strlen($data) % 4, '=', STR_PAD_RIGHT));
    }
    
    // Очистка истекших токенов из черного списка
    public function cleanupBlacklist() {
        try {
            $db = Database::getInstance();
            $db->delete('token_blacklist', 'expires_at < NOW()');
            return true;
        } catch (Exception $e) {
            error_log("Cleanup blacklist error: " . $e->getMessage());
            return false;
        }
    }
    
    public function getTokenInfo($token) {
        try {
            $payload = $this->decode($token);
            
            return [
                'user_id' => $payload['user_id'] ?? null,
                'type' => $payload['type'] ?? 'access',
                'issued_at' => date('Y-m-d H:i:s', $payload['iat'] ?? 0),
                'expires_at' => date('Y-m-d H:i:s', $payload['exp'] ?? 0),
                'is_expired' => ($payload['exp'] ?? 0) < time(),
                'jti' => $payload['jti'] ?? null
            ];
        } catch (Exception $e) {
            return null;
        }
    }
}
?>