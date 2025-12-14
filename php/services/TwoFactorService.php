<?php

class TwoFactorService {
    
    public function generateSecret($length = 32) {
        $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'; // Base32 alphabet
        $secret = '';
        
        for ($i = 0; $i < $length; $i++) {
            $secret .= $chars[random_int(0, strlen($chars) - 1)];
        }
        
        return $secret;
    }
    
    public function generateQRCode($email, $secret, $issuer = null) {
        $config = require __DIR__ . '/../config/config.php';
        $issuer = $issuer ?: $config['app']['name'];
        
        $qrCodeUrl = "otpauth://totp/" . urlencode($issuer) . ":" . urlencode($email) 
                   . "?secret=" . $secret 
                   . "&issuer=" . urlencode($issuer);
        
        // В реальном проекте используйте библиотеку для генерации QR кодов
        // Например, endroid/qr-code-bundle или phpqrcode
        
        // Временно возвращаем URL для Google Charts API
        return "https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=" . urlencode($qrCodeUrl);
    }
    
    public function verifyCode($secret, $code, $window = 1) {
        $currentTime = floor(time() / 30);
        
        // Проверяем код для текущего времени и соседних окон
        for ($i = -$window; $i <= $window; $i++) {
            $calculatedCode = $this->generateCode($secret, $currentTime + $i);
            
            if ($this->constantTimeCompare($code, $calculatedCode)) {
                return true;
            }
        }
        
        return false;
    }
    
    public function generateCode($secret, $time = null) {
        if ($time === null) {
            $time = floor(time() / 30);
        }
        
        $secretKey = $this->base32Decode($secret);
        $time = pack('N*', 0, $time);
        
        $hash = hash_hmac('sha1', $time, $secretKey, true);
        $offset = ord($hash[19]) & 0xf;
        
        $code = (
            ((ord($hash[$offset + 0]) & 0x7f) << 24) |
            ((ord($hash[$offset + 1]) & 0xff) << 16) |
            ((ord($hash[$offset + 2]) & 0xff) << 8) |
            (ord($hash[$offset + 3]) & 0xff)
        ) % 1000000;
        
        return sprintf('%06d', $code);
    }
    
    public function getBackupCodes($count = 10) {
        $codes = [];
        
        for ($i = 0; $i < $count; $i++) {
            $codes[] = strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
        }
        
        return $codes;
    }
    
    public function validateBackupCode($storedCodes, $inputCode) {
        $codes = is_string($storedCodes) ? json_decode($storedCodes, true) : $storedCodes;
        
        if (!is_array($codes)) {
            return false;
        }
        
        return in_array(strtoupper($inputCode), array_map('strtoupper', $codes));
    }
    
    private function base32Decode($secret) {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $secret = strtoupper($secret);
        $secretLength = strlen($secret);
        $n = 0;
        $j = 0;
        $binary = '';
        
        for ($i = 0; $i < $secretLength; $i++) {
            $n = $n << 5;
            $n = $n + strpos($alphabet, $secret[$i]);
            $j = $j + 5;
            
            if ($j >= 8) {
                $j = $j - 8;
                $binary .= chr(($n & (0xFF << $j)) >> $j);
            }
        }
        
        return $binary;
    }
    
    private function constantTimeCompare($a, $b) {
        if (strlen($a) !== strlen($b)) {
            return false;
        }
        
        $result = 0;
        for ($i = 0; $i < strlen($a); $i++) {
            $result |= ord($a[$i]) ^ ord($b[$i]);
        }
        
        return $result === 0;
    }
}
?>