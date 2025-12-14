<?php

class SecurityMiddleware {
    
    public function handle() {
        // Безопасные заголовки
        $this->setSecurityHeaders();
        
        // Защита от CSRF
        $this->validateCSRF();
        
        // Валидация входных данных
        $this->sanitizeInputs();
        
        // Проверка на подозрительную активность
        $this->detectSuspiciousActivity();
    }
    
    private function setSecurityHeaders() {
        // Предотвращение clickjacking
        header("X-Frame-Options: DENY");
        
        // Защита от XSS
        header("X-XSS-Protection: 1; mode=block");
        
        // Предотвращение MIME sniffing
        header("X-Content-Type-Options: nosniff");
        
        // Принудительное использование HTTPS
        header("Strict-Transport-Security: max-age=31536000; includeSubDomains");
        
        // Content Security Policy
        $csp = "default-src 'self'; script-src 'self' 'unsafe-inline' https://apis.google.com; style-src 'self' 'unsafe-inline';";
        header("Content-Security-Policy: $csp");
        
        // Referrer Policy
        header("Referrer-Policy: strict-origin-when-cross-origin");
        
        // Permissions Policy
        header("Permissions-Policy: geolocation=(), microphone=(), camera=()");
    }
    
    private function validateCSRF() {
        $unsafeMethods = ['POST', 'PUT', 'DELETE', 'PATCH'];
        
        if (in_array($_SERVER['REQUEST_METHOD'], $unsafeMethods)) {
            $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['_token'] ?? null;
            
            if (!$token || !$this->isValidCSRFToken($token)) {
                $this->respondForbidden('CSRF токен недействителен');
            }
        }
    }
    
    private function isValidCSRFToken($token) {
        session_start();
        $sessionToken = $_SESSION['csrf_token'] ?? '';
        
        return hash_equals($sessionToken, $token);
    }
    
    private function sanitizeInputs() {
        // Рекурсивная очистка входных данных
        $_GET = $this->sanitizeArray($_GET);
        $_POST = $this->sanitizeArray($_POST);
        $_REQUEST = $this->sanitizeArray($_REQUEST);
    }
    
    private function sanitizeArray($array) {
        foreach ($array as $key => $value) {
            if (is_array($value)) {
                $array[$key] = $this->sanitizeArray($value);
            } else {
                // Удаляем потенциально опасные символы
                $array[$key] = $this->sanitizeString($value);
            }
        }
        
        return $array;
    }
    
    private function sanitizeString($string) {
        // Удаляем null bytes
        $string = str_replace("\0", '', $string);
        
        // Проверяем на SQL injection паттерны
        if ($this->containsSQLInjection($string)) {
            error_log("Potential SQL injection attempt: " . $string);
            $this->respondForbidden('Подозрительная активность обнаружена');
        }
        
        // Проверяем на XSS паттерны
        if ($this->containsXSS($string)) {
            error_log("Potential XSS attempt: " . $string);
            $string = htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
        }
        
        return trim($string);
    }
    
    private function containsSQLInjection($string) {
        $patterns = [
            '/(\bunion\b.*\bselect\b)/i',
            '/(\bdrop\b.*\btable\b)/i',
            '/(\bdelete\b.*\bfrom\b)/i',
            '/(\binsert\b.*\binto\b)/i',
            '/(\bupdate\b.*\bset\b)/i',
            '/(\bexec\b|\bexecute\b)/i',
            '/(\bor\b.*1.*=.*1)/i',
            '/(\band\b.*1.*=.*1)/i',
            '/(\'|\").*(\bor\b|\band\b).*(\'|\")/i',
            '/(\-\-|\#|\/\*)/i'
        ];
        
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $string)) {
                return true;
            }
        }
        
        return false;
    }
    
    private function containsXSS($string) {
        $patterns = [
            '/<script[^>]*>.*<\/script>/i',
            '/<iframe[^>]*>.*<\/iframe>/i',
            '/javascript:/i',
            '/on\w+\s*=/i',
            '/<img[^>]+src[^>]*>/i',
            '/<svg[^>]*>.*<\/svg>/i',
            '/<object[^>]*>.*<\/object>/i',
            '/<embed[^>]*>/i'
        ];
        
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $string)) {
                return true;
            }
        }
        
        return false;
    }
    
    private function detectSuspiciousActivity() {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        
        // Проверяем частоту запросов
        if ($this->isRateLimitExceeded($ip)) {
            $this->logSecurityEvent('rate_limit_exceeded', ['ip' => $ip]);
            $this->respondTooManyRequests('Слишком много запросов');
        }
        
        // Проверяем подозрительный User Agent
        if ($this->isSuspiciousUserAgent($userAgent)) {
            $this->logSecurityEvent('suspicious_user_agent', ['user_agent' => $userAgent, 'ip' => $ip]);
        }
        
        // Проверяем черный список IP
        if ($this->isIPBlacklisted($ip)) {
            $this->logSecurityEvent('blacklisted_ip_access', ['ip' => $ip]);
            $this->respondForbidden('Доступ запрещен');
        }
    }
    
    private function isRateLimitExceeded($ip) {
        $cacheKey = "rate_limit_security:$ip";
        $requests = $this->getCacheValue($cacheKey, 0);
        
        if ($requests > 100) { // 100 запросов в час
            return true;
        }
        
        $this->setCacheValue($cacheKey, $requests + 1, 3600);
        return false;
    }
    
    private function isSuspiciousUserAgent($userAgent) {
        $suspiciousPatterns = [
            '/curl/i',
            '/wget/i',
            '/python/i',
            '/bot/i',
            '/crawler/i',
            '/spider/i',
            '/scraper/i',
            '/^$/i' // Пустой User Agent
        ];
        
        foreach ($suspiciousPatterns as $pattern) {
            if (preg_match($pattern, $userAgent)) {
                return true;
            }
        }
        
        return false;
    }
    
    private function isIPBlacklisted($ip) {
        try {
            $db = Database::getInstance();
            $result = $db->fetch(
                "SELECT id FROM ip_blacklist WHERE ip = :ip AND (expires_at IS NULL OR expires_at > NOW())",
                ['ip' => $ip]
            );
            
            return $result !== false;
        } catch (Exception $e) {
            return false;
        }
    }
    
    private function logSecurityEvent($event, $data = []) {
        try {
            $db = Database::getInstance();
            $db->insert('security_logs', [
                'event' => $event,
                'data' => json_encode($data),
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
                'created_at' => date('Y-m-d H:i:s')
            ]);
        } catch (Exception $e) {
            error_log("Security log error: " . $e->getMessage());
        }
    }
    
    public function generateCSRFToken() {
        session_start();
        
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        
        return $_SESSION['csrf_token'];
    }
    
    private function getCacheValue($key, $default = null) {
        $cacheFile = sys_get_temp_dir() . '/security_cache_' . md5($key);
        
        if (file_exists($cacheFile)) {
            $data = json_decode(file_get_contents($cacheFile), true);
            
            if ($data && $data['expires'] > time()) {
                return $data['value'];
            }
            
            unlink($cacheFile);
        }
        
        return $default;
    }
    
    private function setCacheValue($key, $value, $ttl = 3600) {
        $cacheFile = sys_get_temp_dir() . '/security_cache_' . md5($key);
        
        $data = [
            'value' => $value,
            'expires' => time() + $ttl
        ];
        
        file_put_contents($cacheFile, json_encode($data));
    }
    
    private function respondForbidden($message = 'Доступ запрещен') {
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => $message], JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    private function respondTooManyRequests($message = 'Слишком много запросов') {
        http_response_code(429);
        header('Content-Type: application/json');
        header('Retry-After: 3600');
        echo json_encode(['success' => false, 'message' => $message], JSON_UNESCAPED_UNICODE);
        exit;
    }
}
?>