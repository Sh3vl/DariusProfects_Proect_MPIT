<?php
require_once __DIR__ . '/ai_providers/GigaChatProvider.php';
require_once __DIR__ . '/ai_providers/DalleProvider.php';

class AIService {
    private $config;
    private $providers = [];
    private $pdo;
    
    public function __construct($pdo = null) {
        $this->pdo = $pdo;
        $this->config = require __DIR__ . '/../config/ai_config.php';
        $this->initializeProviders();
    }
    
    private function initializeProviders() {
        // ✅ ГигаЧат
        if (!empty($this->config['gigachat']['api_key'])) {
            $this->providers['gigachat'] = new GigaChatProvider($this->config['gigachat']['api_key']);
        }
        
        // ✅ DALL-E (замена Алисы)
        if (!empty($this->config['dalle']['api_key'])) {
            $this->providers['dalle'] = new DalleProvider($this->config['dalle']['api_key']);
        }
        
        // Остальные провайдеры...
        if (!empty($this->config['openai']['api_key'])) {
            // Добавьте OpenAI провайдер если нужен
        }
    }
    
    public function sendMessage($message, $provider = null) {
        if ($provider === null) {
            $provider = $this->config['default_provider'];
        }
        
        if (!isset($this->providers[$provider])) {
            throw new Exception("Провайдер $provider не настроен или недоступен");
        }
        
        try {
            $response = $this->providers[$provider]->sendMessage($message);
            
            // Логируем использование
            if ($this->pdo && $this->config['enable_usage_logging']) {
                $this->logUsage($provider, 'text', $message, $response);
            }
            
            return $response;
        } catch (Exception $e) {
            // Fallback на другой провайдер
            return $this->handleFallback($message, $provider, $e);
        }
    }
    
    public function generateImage($prompt, $provider = null) {
        $provider = $provider ?? $this->config['image_provider'] ?? 'dalle';
        
        if (!isset($this->providers[$provider])) {
            throw new Exception("Провайдер изображений $provider не настроен");
        }
        
        if (!method_exists($this->providers[$provider], 'generateImage')) {
            throw new Exception("Провайдер $provider не поддерживает генерацию изображений");
        }
        
        try {
            $imageUrl = $this->providers[$provider]->generateImage($prompt);
            
            // Логируем использование
            if ($this->pdo && $this->config['enable_usage_logging']) {
                $this->logUsage($provider, 'image', $prompt, $imageUrl);
            }
            
            return $imageUrl;
        } catch (Exception $e) {
            throw new Exception("Ошибка генерации изображения: " . $e->getMessage());
        }
    }
    
    public function getProviderStatus() {
        $status = [];
        
        foreach (['gigachat', 'dalle', 'openai', 'claude', 'gemini'] as $providerName) {
            $status[$providerName] = [
                'configured' => isset($this->providers[$providerName]) && 
                              $this->providers[$providerName]->isConfigured(),
                'available' => isset($this->providers[$providerName])
            ];
        }
        
        return $status;
    }
    
    private function handleFallback($message, $failedProvider, $error) {
        // Пытаемся использовать ГигаЧат как fallback
        if ($failedProvider !== 'gigachat' && isset($this->providers['gigachat'])) {
            try {
                return $this->providers['gigachat']->sendMessage($message);
            } catch (Exception $e) {
                // Продолжаем к mock ответу
            }
        }
        
        // Mock ответ если все провайдеры недоступны
        return $this->getMockResponse($message, $failedProvider);
    }
    
    public function getMockResponse($message, $provider) {
        $responses = [
            'gigachat' => "🚀 [ТЕСТ] ГигаЧат: Получил ваше сообщение '$message'. Система работает!",
            'dalle' => "🎨 [ТЕСТ] DALL-E: Изображение для '$message' будет сгенерировано.",
            'openai' => "🤖 [ТЕСТ] OpenAI: Это тестовый ответ для '$message'",
            'claude' => "🎭 [ТЕСТ] Claude: Демо-ответ на '$message'",
            'gemini' => "💎 [ТЕСТ] Gemini: Симуляция ответа для '$message'"
        ];
        
        return $responses[$provider] ?? "🔧 [ТЕСТ] Неизвестный провайдер: $provider";
    }
    
    private function logUsage($provider, $type, $input, $output) {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO ai_usage_logs (provider, type, input_text, output_text, created_at) 
                VALUES (?, ?, ?, ?, NOW())
            ");
            $stmt->execute([$provider, $type, $input, substr($output, 0, 1000)]);
        } catch (Exception $e) {
            error_log("Ошибка логирования AI: " . $e->getMessage());
        }
    }
}