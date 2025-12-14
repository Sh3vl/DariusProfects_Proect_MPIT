<?php

require_once __DIR__ . '/../config/config.php';

class PythonAIBridge {
    private $pythonServiceUrl;
    private $timeout;
    private $logger;
    
    public function __construct() {
        $config = require __DIR__ . '/../config/config.php';
        $this->pythonServiceUrl = $config['ai']['python_service']['url'];
        $this->timeout = $config['ai']['python_service']['timeout'];
    }
    
    /**
     * Отправка сообщения через Python AI сервис
     */
    public function sendMessage($message, $provider = 'gigachat', $sessionId = null, $userId = null) {
        try {
            $data = [
                'message' => $message,
                'provider' => $provider,
                'session_id' => $sessionId,
                'user_id' => $userId ?? 1
            ];
            
            $response = $this->makeRequest('/chat', $data, 'POST');
            
            if ($response && $response['success']) {
                return [
                    'success' => true,
                    'response' => $response['response'],
                    'session_id' => $response['session_id'],
                    'provider' => $response['provider'],
                    'tokens_used' => $response['tokens_used'] ?? 0
                ];
            }
            
            return [
                'success' => false,
                'error' => $response['error'] ?? 'Ошибка Python AI сервиса',
                'response' => 'Извините, произошла ошибка при обработке запроса.'
            ];
            
        } catch (Exception $e) {
            error_log("Python AI Bridge Error: " . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'response' => 'Сервис временно недоступен.'
            ];
        }
    }
    
    /**
     * Получение статуса Python AI сервиса
     */
    public function getHealthStatus() {
        try {
            $response = $this->makeRequest('/health', null, 'GET');
            
            return [
                'success' => true,
                'status' => $response['status'] ?? 'unknown',
                'database' => $response['database'] ?? false,
                'ai_providers' => $response['ai_providers'] ?? [],
                'python_service_available' => true
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'python_service_available' => false
            ];
        }
    }
    
    /**
     * Получение доступных AI провайдеров
     */
    public function getAvailableProviders() {
        try {
            $response = $this->makeRequest('/providers', null, 'GET');
            
            if ($response && isset($response['providers'])) {
                return [
                    'success' => true,
                    'providers' => $response['providers'],
                    'default' => $response['default'] ?? 'gigachat'
                ];
            }
            
            return [
                'success' => false,
                'providers' => [],
                'error' => 'Не удалось получить список провайдеров'
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'providers' => [],
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Получение истории чата
     */
    public function getChatHistory($sessionId, $limit = 50) {
        try {
            $response = $this->makeRequest("/chat/history/{$sessionId}?limit={$limit}", null, 'GET');
            
            if ($response && isset($response['history'])) {
                return [
                    'success' => true,
                    'history' => $response['history']
                ];
            }
            
            return [
                'success' => false,
                'history' => [],
                'error' => 'Не удалось получить историю'
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'history' => [],
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Получение сессий пользователя
     */
    public function getUserSessions($userId, $limit = 20) {
        try {
            $response = $this->makeRequest("/sessions/{$userId}?limit={$limit}", null, 'GET');
            
            if ($response && isset($response['sessions'])) {
                return [
                    'success' => true,
                    'sessions' => $response['sessions']
                ];
            }
            
            return [
                'success' => false,
                'sessions' => [],
                'error' => 'Не удалось получить сессии'
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'sessions' => [],
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Проверка доступности Python сервиса
     */
    public function isServiceAvailable() {
        try {
            $ch = curl_init($this->pythonServiceUrl . '/health');
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 5);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
            curl_setopt($ch, CURLOPT_NOBODY, true);
            
            $result = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            return $httpCode === 200;
            
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Выполнение HTTP запроса к Python сервису
     */
    private function makeRequest($endpoint, $data = null, $method = 'GET') {
        $url = rtrim($this->pythonServiceUrl, '/') . '/' . ltrim($endpoint, '/');
        
        $ch = curl_init();
        
        $curlOptions = [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Accept: application/json',
                'User-Agent: PHP-AI-Bridge/1.0'
            ],
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false
        ];
        
        if ($method === 'POST' && $data !== null) {
            $curlOptions[CURLOPT_POST] = true;
            $curlOptions[CURLOPT_POSTFIELDS] = json_encode($data);
        }
        
        curl_setopt_array($ch, $curlOptions);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            throw new Exception("CURL Error: " . $error);
        }
        
        if ($httpCode >= 400) {
            $errorMessage = "HTTP Error {$httpCode}";
            if ($response) {
                $decodedResponse = json_decode($response, true);
                if (isset($decodedResponse['error'])) {
                    $errorMessage = $decodedResponse['error'];
                }
            }
            throw new Exception($errorMessage);
        }
        
        $decodedResponse = json_decode($response, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception("Invalid JSON response: " . json_last_error_msg());
        }
        
        return $decodedResponse;
    }
    
    /**
     * Логирование запросов и ответов
     */
    private function logInteraction($endpoint, $data, $response, $success = true) {
        $logData = [
            'timestamp' => date('Y-m-d H:i:s'),
            'endpoint' => $endpoint,
            'request_data' => $data,
            'response' => $response,
            'success' => $success
        ];
        
        error_log("Python AI Bridge: " . json_encode($logData, JSON_UNESCAPED_UNICODE));
    }
}