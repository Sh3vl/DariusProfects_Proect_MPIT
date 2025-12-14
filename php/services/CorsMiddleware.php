<?php

class CorsMiddleware {
    private $allowedOrigins;
    private $allowedMethods;
    private $allowedHeaders;
    private $credentials;
    
    public function __construct() {
        $config = require __DIR__ . '/../config/config.php';
        $corsConfig = $config['cors'] ?? [];
        
        $this->allowedOrigins = $corsConfig['allowed_origins'] ?? ['*'];
        $this->allowedMethods = $corsConfig['allowed_methods'] ?? ['GET', 'POST', 'PUT', 'DELETE', 'OPTIONS'];
        $this->allowedHeaders = $corsConfig['allowed_headers'] ?? ['Content-Type', 'Authorization', 'X-API-Key'];
        $this->credentials = $corsConfig['credentials'] ?? false;
    }
    
    public function handle() {
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
        
        // Устанавливаем заголовки CORS
        if ($this->isOriginAllowed($origin)) {
            header("Access-Control-Allow-Origin: $origin");
        } elseif (in_array('*', $this->allowedOrigins)) {
            header("Access-Control-Allow-Origin: *");
        }
        
        header("Access-Control-Allow-Methods: " . implode(', ', $this->allowedMethods));
        header("Access-Control-Allow-Headers: " . implode(', ', $this->allowedHeaders));
        
        if ($this->credentials) {
            header("Access-Control-Allow-Credentials: true");
        }
        
        header("Access-Control-Max-Age: 3600");
        
        // Обрабатываем preflight запросы
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit;
        }
    }
    
    private function isOriginAllowed($origin) {
        if (empty($origin)) {
            return false;
        }
        
        foreach ($this->allowedOrigins as $allowedOrigin) {
            if ($allowedOrigin === '*' || $allowedOrigin === $origin) {
                return true;
            }
            
            // Поддержка wildcards
            if (strpos($allowedOrigin, '*') !== false) {
                $pattern = str_replace('*', '.*', preg_quote($allowedOrigin, '/'));
                if (preg_match('/^' . $pattern . '$/', $origin)) {
                    return true;
                }
            }
        }
        
        return false;
    }
}
?>