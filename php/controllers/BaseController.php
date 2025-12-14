<?php

class BaseController {
    protected $logger;
    protected $validator;
    
    public function __construct() {
        $this->logger = new Logger();
        $this->loadMiddleware();
    }
    
    protected function loadMiddleware() {
        // CORS
        $corsMiddleware = new CorsMiddleware();
        $corsMiddleware->handle();
        
        // Security
        $securityMiddleware = new SecurityMiddleware();
        $securityMiddleware->handle();
    }
    
    protected function jsonResponse($data, $statusCode = 200, $message = null) {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        
        $response = [
            'success' => $statusCode < 400,
            'data' => $data
        ];
        
        if ($message) {
            $response['message'] = $message;
        }
        
        // Логирование API запросов
        $this->logger->api('API Response', [
            'status_code' => $statusCode,
            'endpoint' => $_SERVER['REQUEST_URI'],
            'method' => $_SERVER['REQUEST_METHOD'],
            'response_size' => strlen(json_encode($response))
        ]);
        
        echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }
    
    protected function successResponse($data = null, $message = 'Операция выполнена успешно') {
        $this->jsonResponse($data, 200, $message);
    }
    
    protected function errorResponse($message = 'Произошла ошибка', $statusCode = 400, $data = null) {
        $this->logger->error('API Error', [
            'message' => $message,
            'status_code' => $statusCode,
            'endpoint' => $_SERVER['REQUEST_URI'],
            'method' => $_SERVER['REQUEST_METHOD']
        ]);
        
        $this->jsonResponse($data, $statusCode, $message);
    }
    
    protected function validationErrorResponse($errors) {
        $this->jsonResponse($errors, 422, 'Ошибки валидации');
    }
    
    protected function notFoundResponse($message = 'Ресурс не найден') {
        $this->errorResponse($message, 404);
    }
    
    protected function unauthorizedResponse($message = 'Не авторизован') {
        $this->errorResponse($message, 401);
    }
    
    protected function forbiddenResponse($message = 'Доступ запрещен') {
        $this->errorResponse($message, 403);
    }
    
    protected function getRequestData() {
        $input = file_get_contents('php://input');
        
        if (empty($input)) {
            return $_POST;
        }
        
        $data = json_decode($input, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            return $_POST;
        }
        
        return $data;
    }
    
    protected function getRequestMethod() {
        return $_SERVER['REQUEST_METHOD'];
    }
    
    protected function getRequestUri() {
        return parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    }
    
    protected function getQueryParams() {
        return $_GET;
    }
    
    protected function getHeader($name) {
        $headers = getallheaders();
        
        foreach ($headers as $key => $value) {
            if (strtolower($key) === strtolower($name)) {
                return $value;
            }
        }
        
        return null;
    }
    
    protected function getUserAgent() {
        return $_SERVER['HTTP_USER_AGENT'] ?? '';
    }
    
    protected function getClientIP() {
        // Проверяем различные заголовки для получения реального IP
        $ipKeys = ['HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'HTTP_CLIENT_IP', 'REMOTE_ADDR'];
        
        foreach ($ipKeys as $key) {
            if (!empty($_SERVER[$key])) {
                $ips = explode(',', $_SERVER[$key]);
                return trim($ips[0]);
            }
        }
        
        return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    }
    
    protected function validateRequest($rules) {
        $data = $this->getRequestData();
        $this->validator = new Validator($data);
        
        foreach ($rules as $field => $rule) {
            $this->validator->validate($field, $rule);
        }
        
        if ($this->validator->fails()) {
            $this->validationErrorResponse($this->validator->getErrors());
        }
        
        return $data;
    }
    
    protected function requireAuth($requireVerification = false) {
        $authMiddleware = new AuthMiddleware();
        
        if (!$authMiddleware->handle(true, $requireVerification)) {
            exit;
        }
        
        return $authMiddleware;
    }
    
    protected function requireRole($roles) {
        $authMiddleware = $this->requireAuth();
        
        if (!$authMiddleware->requireRole($roles)) {
            exit;
        }
        
        return $authMiddleware;
    }
    
    protected function requirePermission($permission) {
        $authMiddleware = $this->requireAuth();
        
        if (!$authMiddleware->requirePermission($permission)) {
            exit;
        }
        
        return $authMiddleware;
    }
    
    protected function getCurrentUser() {
        return $GLOBALS['current_user'] ?? null;
    }
    
    protected function getCurrentUserId() {
        $user = $this->getCurrentUser();
        return $user ? $user['id'] : null;
    }
    
    protected function paginate($query, $params = [], $page = 1, $perPage = 20) {
        try {
            $db = Database::getInstance();
            
            // Подсчет общего количества записей
            $countQuery = "SELECT COUNT(*) as total FROM ($query) as count_table";
            $totalResult = $db->fetch($countQuery, $params);
            $total = $totalResult['total'];
            
            // Вычисление offset
            $offset = ($page - 1) * $perPage;
            
            // Получение данных с пагинацией
            $dataQuery = $query . " LIMIT $perPage OFFSET $offset";
            $data = $db->fetchAll($dataQuery, $params);
            
            return [
                'data' => $data,
                'pagination' => [
                    'current_page' => (int)$page,
                    'per_page' => (int)$perPage,
                    'total' => (int)$total,
                    'total_pages' => (int)ceil($total / $perPage),
                    'has_next' => $page < ceil($total / $perPage),
                    'has_prev' => $page > 1
                ]
            ];
        } catch (Exception $e) {
            $this->logger->error('Pagination error', ['error' => $e->getMessage()]);
            $this->errorResponse('Ошибка при получении данных');
        }
    }
    
    protected function handleFileUpload($fileInput, $options = []) {
        $uploader = new FileUploader($options);
        $result = $uploader->upload($fileInput, $options);
        
        if (!$result) {
            $errors = $uploader->getErrors();
            $this->errorResponse('Ошибка загрузки файла: ' . implode(', ', $errors));
        }
        
        return $result;
    }
    
    protected function logActivity($action, $details = null) {
        try {
            $user = $this->getCurrentUser();
            
            if ($user) {
                $db = Database::getInstance();
                $db->insert('user_activities', [
                    'user_id' => $user['id'],
                    'action' => $action,
                    'details' => $details ? json_encode($details, JSON_UNESCAPED_UNICODE) : null,
                    'ip_address' => $this->getClientIP(),
                    'user_agent' => $this->getUserAgent(),
                    'created_at' => date('Y-m-d H:i:s')
                ]);
            }
        } catch (Exception $e) {
            $this->logger->error('Activity log error', ['error' => $e->getMessage()]);
        }
    }
    
    protected function sendEmail($to, $subject, $body, $isHtml = true) {
        try {
            $emailService = new EmailService();
            return $emailService->send($to, $subject, $body, $isHtml);
        } catch (Exception $e) {
            $this->logger->error('Email sending error', [
                'to' => $to,
                'subject' => $subject,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }
    
    protected function cache($key, $data = null, $ttl = 3600) {
        static $cache = null;
        
        if ($cache === null) {
            $cache = [];
        }
        
        if ($data === null) {
            // Получение из кеша
            $cacheFile = sys_get_temp_dir() . '/api_cache_' . md5($key);
            
            if (file_exists($cacheFile)) {
                $cached = json_decode(file_get_contents($cacheFile), true);
                
                if ($cached && $cached['expires'] > time()) {
                    return $cached['data'];
                }
                
                unlink($cacheFile);
            }
            
            return null;
        } else {
            // Сохранение в кеш
            $cacheFile = sys_get_temp_dir() . '/api_cache_' . md5($key);
            $cacheData = [
                'data' => $data,
                'expires' => time() + $ttl
            ];
            
            file_put_contents($cacheFile, json_encode($cacheData));
            return $data;
        }
    }
    
    protected function clearCache($pattern = null) {
        $cacheDir = sys_get_temp_dir();
        $files = glob($cacheDir . '/api_cache_*');
        
        foreach ($files as $file) {
            if ($pattern === null || strpos($file, $pattern) !== false) {
                unlink($file);
            }
        }
    }
    
    protected function rateLimit($identifier = null, $maxRequests = 100, $window = 3600) {
        $identifier = $identifier ?: $this->getClientIP();
        $cacheKey = "rate_limit_api:$identifier";
        
        $requests = $this->cache($cacheKey, null, 0);
        
        if ($requests === null) {
            $requests = 0;
        }
        
        if ($requests >= $maxRequests) {
            $this->errorResponse('Превышен лимит запросов', 429);
        }
        
        $this->cache($cacheKey, $requests + 1, $window);
    }
    
    protected function formatResponse($data, $format = 'default') {
        switch ($format) {
            case 'minimal':
                // Возвращаем только основные поля
                return $this->extractMinimalFields($data);
                
            case 'full':
                // Возвращаем все поля включая связанные данные
                return $this->expandRelations($data);
                
            case 'default':
            default:
                return $data;
        }
    }
    
    private function extractMinimalFields($data) {
        if (is_array($data)) {
            $minimalFields = ['id', 'name', 'title', 'created_at'];
            
            if (isset($data[0])) {
                // Массив объектов
                return array_map(function($item) use ($minimalFields) {
                    return array_intersect_key($item, array_flip($minimalFields));
                }, $data);
            } else {
                // Одиночный объект
                return array_intersect_key($data, array_flip($minimalFields));
            }
        }
        
        return $data;
    }
    
    private function expandRelations($data) {
        // Логика для расширения связанных данных
        // Здесь можно добавить загрузку связанных моделей
        return $data;
    }
    
    protected function handleException($e, $message = 'Внутренняя ошибка сервера') {
        $this->logger->error('Controller Exception', [
            'message' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString()
        ]);
        
        // В production не показываем детали ошибки
        $config = require __DIR__ . '/../config/config.php';
        
        if ($config['debug'] ?? false) {
            $this->errorResponse($e->getMessage(), 500, [
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
        } else {
            $this->errorResponse($message, 500);
        }
    }
    
    protected function getFilteredData($data, $allowedFields) {
        return array_intersect_key($data, array_flip($allowedFields));
    }
    
    protected function sortData($data, $sortBy = 'id', $sortDirection = 'asc') {
        if (!is_array($data) || empty($data)) {
            return $data;
        }
        
        usort($data, function($a, $b) use ($sortBy, $sortDirection) {
            $valueA = $a[$sortBy] ?? '';
            $valueB = $b[$sortBy] ?? '';
            
            if ($sortDirection === 'desc') {
                return $valueB <=> $valueA;
            }
            
            return $valueA <=> $valueB;
        });
        
        return $data;
    }
    
    protected function filterData($data, $filters) {
        if (empty($filters) || !is_array($data)) {
            return $data;
        }
        
        return array_filter($data, function($item) use ($filters) {
            foreach ($filters as $field => $value) {
                if (!isset($item[$field])) {
                    continue;
                }
                
                if (is_string($value) && stripos($item[$field], $value) === false) {
                    return false;
                }
                
                if (!is_string($value) && $item[$field] != $value) {
                    return false;
                }
            }
            
            return true;
        });
    }
    
    protected function searchData($data, $query, $searchFields = []) {
        if (empty($query) || !is_array($data) || empty($searchFields)) {
            return $data;
        }
        
        return array_filter($data, function($item) use ($query, $searchFields) {
            foreach ($searchFields as $field) {
                if (isset($item[$field]) && stripos($item[$field], $query) !== false) {
                    return true;
                }
            }
            
            return false;
        });
    }
    
    protected function transformData($data, $transformer) {
        if (!is_callable($transformer)) {
            return $data;
        }
        
        if (isset($data[0])) {
            // Массив объектов
            return array_map($transformer, $data);
        } else {
            // Одиночный объект
            return $transformer($data);
        }
    }
    
    protected function getRequestId() {
        static $requestId = null;
        
        if ($requestId === null) {
            $requestId = uniqid('req_', true);
        }
        
        return $requestId;
    }
    
    protected function benchmark($callback, $label = '') {
        $start = microtime(true);
        $result = $callback();
        $end = microtime(true);
        
        $execution_time = ($end - $start) * 1000; // в миллисекундах
        
        $this->logger->debug('Benchmark', [
            'label' => $label,
            'execution_time_ms' => round($execution_time, 2),
            'memory_usage' => memory_get_usage(true),
            'memory_peak' => memory_get_peak_usage(true)
        ]);
        
        return $result;
    }
}
?>
            