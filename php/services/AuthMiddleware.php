<?php
require_once __DIR__ . '/../services/JWTService.php';
require_once __DIR__ . '/../models/User.php';

class AuthMiddleware {
    private $jwtService;
    
    public function __construct() {
        $this->jwtService = new JWTService();
    }
    
    public function handle($requireAuth = true, $requireVerification = false) {
        $token = $this->getBearerToken();
        
        if (!$token && $requireAuth) {
            $this->respondUnauthorized('Токен не предоставлен');
            return false;
        }
        
        if ($token) {
            $payload = $this->jwtService->validateToken($token);
            
            if (!$payload) {
                $this->respondUnauthorized('Недействительный токен');
                return false;
            }
            
            // Получаем пользователя
            $userModel = new User();
            $user = $userModel->findById($payload['user_id']);
            
            if (!$user) {
                $this->respondUnauthorized('Пользователь не найден');
                return false;
            }
            
            // Проверяем, не заблокирован ли пользователь
            if ($user['is_blocked']) {
                $this->respondForbidden('Аккаунт заблокирован');
                return false;
            }
            
            // Проверяем верификацию email, если требуется
            if ($requireVerification && !$user['is_verified']) {
                $this->respondForbidden('Email не подтвержден');
                return false;
            }
            
            // Сохраняем данные пользователя в глобальной переменной
            $GLOBALS['current_user'] = $user;
            $GLOBALS['jwt_payload'] = $payload;
            
            return true;
        }
        
        return !$requireAuth;
    }
    
    public function requireRole($roles) {
        if (!isset($GLOBALS['current_user'])) {
            $this->respondUnauthorized('Не авторизован');
            return false;
        }
        
        $user = $GLOBALS['current_user'];
        $userRole = $user['role'] ?? 'user';
        
        if (is_string($roles)) {
            $roles = [$roles];
        }
        
        if (!in_array($userRole, $roles)) {
            $this->respondForbidden('Недостаточно прав доступа');
            return false;
        }
        
        return true;
    }
    
    public function requirePermission($permission) {
        if (!isset($GLOBALS['current_user'])) {
            $this->respondUnauthorized('Не авторизован');
            return false;
        }
        
        $user = $GLOBALS['current_user'];
        
        // Получаем права пользователя (если реализована система прав)
        $userPermissions = $this->getUserPermissions($user['id']);
        
        if (!in_array($permission, $userPermissions)) {
            $this->respondForbidden('Недостаточно прав для выполнения операции');
            return false;
        }
        
        return true;
    }
    
    public function checkRateLimit($identifier = null, $maxRequests = 60, $window = 3600) {
        $identifier = $identifier ?: $this->getClientIdentifier();
        
        $cacheKey = "rate_limit:$identifier";
        $current = $this->getCacheValue($cacheKey, 0);
        
        if ($current >= $maxRequests) {
            $this->respondTooManyRequests('Превышен лимит запросов');
            return false;
        }
        
        $this->setCacheValue($cacheKey, $current + 1, $window);
        
        return true;
    }
    
    public function validateApiKey($required = false) {
        $apiKey = $_SERVER['HTTP_X_API_KEY'] ?? $_GET['api_key'] ?? null;
        
        if (!$apiKey && $required) {
            $this->respondUnauthorized('API ключ не предоставлен');
            return false;
        }
        
        if ($apiKey && !$this->isValidApiKey($apiKey)) {
            $this->respondUnauthorized('Недействительный API ключ');
            return false;
        }
        
        return true;
    }
    
    private function getBearerToken() {
        $headers = getallheaders();
        
        if (isset($headers['Authorization'])) {
            if (preg_match('/Bearer\s(\S+)/', $headers['Authorization'], $matches)) {
                return $matches[1];
            }
        }
        
        // Проверяем в GET параметрах как fallback
        return $_GET['token'] ?? null;
    }
    
    private function getUserPermissions($userId) {
        // Заглушка для системы прав
        // В реальном проекте здесь должна быть логика получения прав из БД
        try {
            $db = Database::getInstance();
            $permissions = $db->fetchAll(
                "SELECT p.name 
                 FROM user_permissions up 
                 JOIN permissions p ON p.id = up.permission_id 
                 WHERE up.user_id = :user_id",
                ['user_id' => $userId]
            );
            
            return array_column($permissions, 'name');
        } catch (Exception $e) {
            return [];
        }
    }
    
    private function getClientIdentifier() {
        // Создаем идентификатор клиента на основе IP и User Agent
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
        
        return md5($ip . $userAgent);
    }
    
    private function getCacheValue($key, $default = null) {
        // Простая файловая система кеширования
        // В продакшене лучше использовать Redis или Memcached
        $cacheFile = sys_get_temp_dir() . '/auth_cache_' . md5($key);
        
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
        $cacheFile = sys_get_temp_dir() . '/auth_cache_' . md5($key);
        
        $data = [
            'value' => $value,
            'expires' => time() + $ttl
        ];
        
        file_put_contents($cacheFile, json_encode($data));
    }
    
    private function isValidApiKey($apiKey) {
        try {
            $db = Database::getInstance();
            $key = $db->fetch(
                "SELECT * FROM api_keys WHERE key_hash = :key_hash AND is_active = 1 AND (expires_at IS NULL OR expires_at > NOW())",
                ['key_hash' => hash('sha256', $apiKey)]
            );
            
            if ($key) {
                // Обновляем статистику использования
                $db->update('api_keys', 
                    ['last_used_at' => date('Y-m-d H:i:s'), 'usage_count' => $key['usage_count'] + 1],
                    ['id' => $key['id']]
                );
                
                return true;
            }
            
            return false;
        } catch (Exception $e) {
            error_log("API key validation error: " . $e->getMessage());
            return false;
        }
    }
    
    private function respondUnauthorized($message = 'Не авторизован') {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => $message], JSON_UNESCAPED_UNICODE);
        exit;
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
    
    public function getCurrentUser() {
        return $GLOBALS['current_user'] ?? null;
    }
    
    public function getCurrentUserId() {
        $user = $this->getCurrentUser();
        return $user ? $user['id'] : null;
    }
    
    public function getJwtPayload() {
        return $GLOBALS['jwt_payload'] ?? null;
    }
    
    // Логирование активности пользователей
    public function logActivity($action, $details = null) {
        try {
            $user = $this->getCurrentUser();
            
            if (!$user) {
                return;
            }
            
            $db = Database::getInstance();
            $db->insert('user_activities', [
                'user_id' => $user['id'],
                'action' => $action,
                'details' => $details ? json_encode($details) : null,
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
                'created_at' => date('Y-m-d H:i:s')
            ]);
        } catch (Exception $e) {
            error_log("Activity log error: " . $e->getMessage());
        }
    }
}
?>