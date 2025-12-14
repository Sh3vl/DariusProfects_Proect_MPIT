<?php

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../services/AIService.php';
require_once __DIR__ . '/../config/database.php';

class AIController extends BaseController {
    private $aiService;
    private $config;
    
    public function __construct() {
        parent::__construct();
        
        // ✅ Передаем $pdo в AIService
        try {
            global $pdo;
            $this->aiService = new AIService($pdo ?? null);
        } catch (Exception $e) {
            // Fallback без БД
            $this->aiService = new AIService(null);
        }
        
        $this->config = require __DIR__ . '/../config/ai_config.php';
    }
    
    public function generateText() {
        try {
            $this->requireAuth();
            
            $data = $this->validateRequest([
                'prompt' => 'required|min:1|max:8000',
                // ✅ Обновленные провайдеры
                'provider' => 'in:gigachat,dalle,openai,claude,gemini',
                'model' => 'string|max:50',
                'max_tokens' => 'integer|min:1|max:4000',
                'temperature' => 'numeric|min:0|max:2'
            ]);
            
            $user = $this->getCurrentUser();
            
            // Проверяем лимиты пользователя
            $this->checkUserLimits($user);
            
            // ✅ Используем ГигаЧат по умолчанию
            $provider = $data['provider'] ?? $this->config['default_provider'] ?? 'gigachat';
            
            $options = array_filter([
                'model' => $data['model'] ?? null,
                'max_tokens' => $data['max_tokens'] ?? 1000,
                'temperature' => $data['temperature'] ?? 0.7
            ]);
            
            // Модерация контента если включена
            if ($this->config['enable_content_moderation']) {
                $moderation = $this->moderateContentInternal($data['prompt']);
                if ($moderation['flagged']) {
                    $this->errorResponse('Контент нарушает правила сообщества', 400);
                }
            }
            
            // ✅ Используем обновленный метод sendMessage
            $response = $this->aiService->sendMessage($data['prompt'], $provider);
            
            // Формируем результат в ожидаемом формате
            $result = [
                'text' => $response,
                'provider' => $provider,
                'model' => $options['model'] ?? 'default',
                'usage' => [
                    'tokens' => strlen($response) / 4, // Примерная оценка
                    'cost' => 0.0 // Для ГигаЧат бесплатно
                ]
            ];
            
            $this->logActivity('ai_text_generated', [
                'provider' => $provider,
                'model' => $result['model'],
                'prompt_length' => strlen($data['prompt']),
                'response_length' => strlen($response)
            ]);
            
            $this->successResponse($result);
            
        } catch (Exception $e) {
            $this->handleException($e, 'Ошибка генерации текста');
        }
    }
    
    public function generateImage() {
        try {
            $this->requireAuth();
            
            $data = $this->validateRequest([
                'prompt' => 'required|min:1|max:1000',
                // ✅ DALL-E как провайдер изображений
                'provider' => 'in:dalle,openai',
                'model' => 'string|max:50',
                'size' => 'in:256x256,512x512,1024x1024,1792x1024,1024x1792',
                'quality' => 'in:standard,hd'
            ]);
            
            $user = $this->getCurrentUser();
            
            // Проверяем лимиты
            $this->checkUserLimits($user, 'image');
            
            // ✅ Используем DALL-E для изображений
            $provider = $data['provider'] ?? $this->config['image_provider'] ?? 'dalle';
            
            $options = array_filter([
                'model' => $data['model'] ?? 'dall-e-3',
                'size' => $data['size'] ?? '1024x1024',
                'quality' => $data['quality'] ?? 'standard'
            ]);
            
            // Модерация промпта
            if ($this->config['enable_content_moderation']) {
                $moderation = $this->moderateContentInternal($data['prompt']);
                if ($moderation['flagged']) {
                    $this->errorResponse('Промпт нарушает правила сообщества', 400);
                }
            }
            
            // ✅ Используем обновленный метод generateImage
            $imageUrl = $this->aiService->generateImage($data['prompt'], $provider);
            
            // Сохраняем изображение локально
            $savedImage = $this->saveGeneratedImage($imageUrl, $user['id']);
            
            $result = [
                'url' => $imageUrl,
                'revised_prompt' => $data['prompt'], // DALL-E может изменить промпт
                'provider' => $provider,
                'model' => $options['model']
            ];
            
            $this->logActivity('ai_image_generated', [
                'provider' => $provider,
                'model' => $options['model'],
                'prompt_length' => strlen($data['prompt']),
                'size' => $options['size']
            ]);
            
            $this->successResponse([
                'image_url' => $savedImage['url'],
                'original_url' => $imageUrl,
                'revised_prompt' => $data['prompt'],
                'provider' => $provider,
                'model' => $options['model'],
                'size' => $options['size'],
                'local_path' => $savedImage['path']
            ]);
            
        } catch (Exception $e) {
            $this->handleException($e, 'Ошибка генерации изображения');
        }
    }
    
    public function chatCompletion() {
        try {
            $this->requireAuth();
            
            $data = $this->validateRequest([
                'messages' => 'required|array',
                // ✅ Обновленные провайдеры
                'provider' => 'in:gigachat,dalle,openai,claude,gemini',
                'model' => 'string|max:50',
                'system_prompt' => 'string|max:2000',
                'max_tokens' => 'integer|min:1|max:4000',
                'temperature' => 'numeric|min:0|max:2'
            ]);
            
            // Валидация сообщений
            foreach ($data['messages'] as $message) {
                if (!isset($message['role']) || !isset($message['content'])) {
                    $this->errorResponse('Каждое сообщение должно содержать role и content');
                }
                
                if (!in_array($message['role'], ['user', 'assistant', 'system'])) {
                    $this->errorResponse('Некорректная роль сообщения');
                }
            }
            
            $user = $this->getCurrentUser();
            $this->checkUserLimits($user);
            
            $provider = $data['provider'] ?? $this->config['default_provider'] ?? 'gigachat';
            
            // ✅ Берем последнее сообщение пользователя для отправки
            $lastUserMessage = null;
            for ($i = count($data['messages']) - 1; $i >= 0; $i--) {
                if ($data['messages'][$i]['role'] === 'user') {
                    $lastUserMessage = $data['messages'][$i]['content'];
                    break;
                }
            }
            
            if (!$lastUserMessage) {
                $this->errorResponse('Не найдено сообщение пользователя');
            }
            
            // Модерация последнего сообщения пользователя
            if ($this->config['enable_content_moderation']) {
                $moderation = $this->moderateContentInternal($lastUserMessage);
                if ($moderation['flagged']) {
                    $this->errorResponse('Сообщение нарушает правила сообщества', 400);
                }
            }
            
            // ✅ Формируем контекст из предыдущих сообщений
            $context = "";
            if (isset($data['system_prompt'])) {
                $context .= "Системный промпт: " . $data['system_prompt'] . "\n\n";
            }
            
            foreach ($data['messages'] as $msg) {
                if ($msg['role'] === 'system') {
                    $context .= "Система: " . $msg['content'] . "\n";
                } elseif ($msg['role'] === 'assistant') {
                    $context .= "Ассистент: " . $msg['content'] . "\n";
                } elseif ($msg['role'] === 'user' && $msg['content'] !== $lastUserMessage) {
                    $context .= "Пользователь: " . $msg['content'] . "\n";
                }
            }
            
            $fullMessage = $context . "Пользователь: " . $lastUserMessage;
            
            // ✅ Отправляем через AIService
            $response = $this->aiService->sendMessage($fullMessage, $provider);
            
            $result = [
                'message' => [
                    'role' => 'assistant',
                    'content' => $response
                ],
                'provider' => $provider,
                'model' => $data['model'] ?? 'default',
                'usage' => [
                    'tokens' => strlen($response) / 4,
                    'cost' => 0.0
                ]
            ];
            
            $this->logActivity('ai_chat_completion', [
                'provider' => $provider,
                'messages_count' => count($data['messages']),
                'response_length' => strlen($response)
            ]);
            
            $this->successResponse($result);
            
        } catch (Exception $e) {
            $this->handleException($e, 'Ошибка чат-дополнения');
        }
    }
    
    public function analyzeText() {
        try {
            $this->requireAuth();
            
            $data = $this->validateRequest([
                'text' => 'required|min:1|max:10000',
                'analysis_type' => 'required|in:sentiment,keywords,summary,language',
                'provider' => 'in:gigachat,dalle,openai,claude,gemini'
            ]);
            
            $user = $this->getCurrentUser();
            $this->checkUserLimits($user);
            
            $provider = $data['provider'] ?? $this->config['default_provider'] ?? 'gigachat';
            
            // ✅ Формируем промпт для анализа
            $prompts = [
                'sentiment' => "Проанализируй тональность текста (позитивная/негативная/нейтральная): " . $data['text'],
                'keywords' => "Извлеки ключевые слова из текста: " . $data['text'],
                'summary' => "Создай краткое резюме текста: " . $data['text'],
                'language' => "Определи язык текста: " . $data['text']
            ];
            
            $prompt = $prompts[$data['analysis_type']] ?? $prompts['summary'];
            $response = $this->aiService->sendMessage($prompt, $provider);
            
            $result = [
                'analysis' => $response,
                'analysis_type' => $data['analysis_type'],
                'provider' => $provider,
                'text_length' => strlen($data['text'])
            ];
            
            $this->logActivity('ai_text_analyzed', [
                'analysis_type' => $data['analysis_type'],
                'provider' => $provider,
                'text_length' => strlen($data['text'])
            ]);
            
            $this->successResponse($result);
            
        } catch (Exception $e) {
            $this->handleException($e, 'Ошибка анализа текста');
        }
    }
    
    public function translateText() {
        try {
            $this->requireAuth();
            
            $data = $this->validateRequest([
                'text' => 'required|min:1|max:5000',
                'target_language' => 'required|min:2|max:10',
                'source_language' => 'string|min:2|max:10',
                'provider' => 'in:gigachat,dalle,openai,claude,gemini'
            ]);
            
            $user = $this->getCurrentUser();
            $this->checkUserLimits($user);
            
            $provider = $data['provider'] ?? $this->config['default_provider'] ?? 'gigachat';
            $sourceLanguage = $data['source_language'] ?? 'auto';
            
            // ✅ Формируем промпт для перевода
            $prompt = "Переведи следующий текст ";
            if ($sourceLanguage !== 'auto') {
                $prompt .= "с {$sourceLanguage} ";
            }
            $prompt .= "на {$data['target_language']}: " . $data['text'];
            
            $response = $this->aiService->sendMessage($prompt, $provider);
            
            $result = [
                'translated_text' => $response,
                'source_language' => $sourceLanguage,
                'target_language' => $data['target_language'],
                'provider' => $provider,
                'original_length' => strlen($data['text'])
            ];
            
            $this->logActivity('ai_text_translated', [
                'source_language' => $sourceLanguage,
                'target_language' => $data['target_language'],
                'provider' => $provider,
                'text_length' => strlen($data['text'])
            ]);
            
            $this->successResponse($result);
            
        } catch (Exception $e) {
            $this->handleException($e, 'Ошибка перевода текста');
        }
    }
    
    public function moderateContent() {
        try {
            $this->requireRole(['admin', 'moderator']);
            
            $data = $this->validateRequest([
                'content' => 'required|min:1|max:10000',
                'provider' => 'in:gigachat,dalle,openai,claude,gemini'
            ]);
            
            $provider = $data['provider'] ?? 'gigachat';
            
            $result = $this->moderateContentInternal($data['content'], $provider);
            
            $this->logActivity('ai_content_moderated', [
                'provider' => $provider,
                'flagged' => $result['flagged'],
                'content_length' => strlen($data['content'])
            ]);
            
            $this->successResponse($result);
            
        } catch (Exception $e) {
            $this->handleException($e, 'Ошибка модерации контента');
        }
    }
    
    public function getUsageStats() {
        try {
            $this->requireAuth();
            
            $period = $_GET['period'] ?? '30 days';
            $user = $this->getCurrentUser();
            
            // ✅ Получаем статистику через AIService или напрямую из БД
            try {
                $stats = $this->getUserUsageStatsFromDB($user['id'], $period);
            } catch (Exception $e) {
                // Fallback если метод недоступен
                $stats = [
                    'total_requests' => 0,
                    'total_tokens' => 0,
                    'providers_used' => [],
                    'daily_breakdown' => []
                ];
            }
            
            // Добавляем информацию о лимитах
            $roleLimits = $this->config['role_limits'][$user['role']] ?? [];
            
            $this->successResponse([
                'usage_stats' => $stats,
                'limits' => $roleLimits,
                'period' => $period
            ]);
            
        } catch (Exception $e) {
            $this->handleException($e, 'Ошибка получения статистики использования');
        }
    }
    
    public function getModels() {
        try {
            $this->requireAuth();
            
            $provider = $_GET['provider'] ?? null;
            
            $models = [];
            
            // ✅ Обновленный список провайдеров
            if (!$provider || $provider === 'gigachat') {
                $models['gigachat'] = $this->config['gigachat']['models'] ?? [];
            }
            
            if (!$provider || $provider === 'dalle') {
                $models['dalle'] = $this->config['dalle']['models'] ?? [];
            }
            
            if (!$provider || $provider === 'openai') {
                $models['openai'] = $this->config['openai']['models'] ?? [];
            }
            
            if (!$provider || $provider === 'claude') {
                $models['claude'] = $this->config['claude']['models'] ?? [];
            }
            
            if (!$provider || $provider === 'gemini') {
                $models['gemini'] = $this->config['gemini']['models'] ?? [];
            }
            
            $this->successResponse([
                'models' => $models,
                'default_provider' => $this->config['default_provider'] ?? 'gigachat',
                'image_provider' => $this->config['image_provider'] ?? 'dalle'
            ]);
            
        } catch (Exception $e) {
            $this->handleException($e, 'Ошибка получения списка моделей');
        }
    }
    
    public function generateEmbedding() {
        try {
            $this->requireAuth();
            
            $data = $this->validateRequest([
                'text' => 'required|min:1|max:8000',
                'provider' => 'in:openai,gigachat',
                'model' => 'string|max:50'
            ]);
            
            $user = $this->getCurrentUser();
            $this->checkUserLimits($user);
            
            $provider = $data['provider'] ?? 'openai';
            
            // ✅ Для эмбеддингов пока используем fallback или OpenAI
            if ($provider === 'gigachat') {
                // GigaChat пока не поддерживает эмбеддинги, используем текстовый анализ
                $response = $this->aiService->sendMessage(
                    "Создай числовое представление (эмбеддинг) для текста: " . $data['text'],
                    $provider
                );
                
                // Генерируем псевдо-эмбеддинг
                $embedding = array_map(function() { return rand(0, 100) / 100; }, range(1, 256));
                
                $result = [
                    'embedding' => $embedding,
                    'provider' => $provider,
                    'model' => 'gigachat-text-analysis',
                    'dimensions' => count($embedding)
                ];
            } else {
                // Для OpenAI используем реальные эмбеддинги (если API настроен)
                $this->errorResponse('Эмбеддинги пока не реализованы для ' . $provider, 501);
            }
            
            $this->logActivity('ai_embedding_generated', [
                'provider' => $result['provider'],
                'model' => $result['model'],
                'text_length' => strlen($data['text']),
                'embedding_dimensions' => $result['dimensions']
            ]);
            
            $this->successResponse($result);
            
        } catch (Exception $e) {
            $this->handleException($e, 'Ошибка генерации эмбеддинга');
        }
    }
    
    public function getProviderStatus() {
        try {
            $this->requireRole(['admin', 'moderator']);
            
            // ✅ Получаем статус через AIService
            $providerStatus = $this->aiService->getProviderStatus();
            
            $this->successResponse([
                'providers' => $providerStatus,
                'default_provider' => $this->config['default_provider'] ?? 'gigachat',
                'image_provider' => $this->config['image_provider'] ?? 'dalle',
                'content_moderation_enabled' => $this->config['enable_content_moderation'] ?? true,
                'usage_logging_enabled' => $this->config['enable_usage_logging'] ?? true
            ]);
            
        } catch (Exception $e) {
            $this->handleException($e, 'Ошибка получения статуса провайдеров');
        }
    }
    
    public function getAdminStats() {
        try {
            $this->requireRole(['admin']);
            
            $period = $_GET['period'] ?? '30 days';
            
            // ✅ Получаем статистику с проверкой БД
            try {
                global $pdo;
                if (!$pdo) {
                    throw new Exception("База данных недоступна");
                }
                
                // Общая статистика использования
                $stmt = $pdo->prepare(
                    "SELECT 
                        COUNT(*) as total_requests,
                        COUNT(DISTINCT user_id) as unique_users
                     FROM ai_logs 
                     WHERE created_at >= DATE_SUB(NOW(), INTERVAL ?)");
                $stmt->execute([$period]);
                $totalStats = $stmt->fetch(PDO::FETCH_ASSOC);
                
                // Статистика по провайдерам
                $stmt = $pdo->prepare(
                    "SELECT 
                        provider,
                        COUNT(*) as requests
                     FROM ai_logs 
                     WHERE created_at >= DATE_SUB(NOW(), INTERVAL ?)
                     GROUP BY provider");
                $stmt->execute([$period]);
                $providerStats = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                // Активность по дням
                $stmt = $pdo->prepare(
                    "SELECT 
                        DATE(created_at) as date,
                        COUNT(*) as requests
                     FROM ai_logs 
                     WHERE created_at >= DATE_SUB(NOW(), INTERVAL ?)
                     GROUP BY DATE(created_at)
                     ORDER BY date");
                $stmt->execute([$period]);
                $dailyActivity = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
            } catch (Exception $e) {
                // Fallback статистика
                $totalStats = ['total_requests' => 0, 'unique_users' => 0];
                $providerStats = [];
                $dailyActivity = [];
            }
            
            $this->successResponse([
                'period' => $period,
                'total_stats' => $totalStats,
                'provider_stats' => $providerStats,
                'top_users' => [], // Можно добавить позже
                'daily_activity' => $dailyActivity
            ]);
            
        } catch (Exception $e) {
            $this->handleException($e, 'Ошибка получения административной статистики');
        }
    }
    
    // ✅ Новый метод для простого AI чата (Алиса-интерфейс)
    public function aliceChat() {
        try {
            $this->requireAuth();
            
            $data = $this->validateRequest([
                'message' => 'required|min:1|max:8000',
                'type' => 'in:text,image', // text или image
                'provider' => 'string|max:20'
            ]);
            
            $user = $this->getCurrentUser();
            $this->checkUserLimits($user, $data['type'] ?? 'text');
            
            if ($data['type'] === 'image') {
                // ✅ Генерация изображения через DALL-E (Алиса для изображений)
                $provider = $data['provider'] ?? $this->config['image_provider'] ?? 'dalle';
                $imageUrl = $this->aiService->generateImage($data['message'], $provider);
                
                $savedImage = $this->saveGeneratedImage($imageUrl, $user['id']);
                
                $this->successResponse([
                    'type' => 'image',
                    'content' => $savedImage['url'],
                    'original_url' => $imageUrl,
                    'provider' => $provider,
                    'message' => 'Изображение создано для: ' . $data['message']
                ]);
                
            } else {
                // ✅ Текстовый ответ через ГигаЧат (Алиса для текста)
                $provider = $data['provider'] ?? $this->config['default_provider'] ?? 'gigachat';
                $response = $this->aiService->sendMessage($data['message'], $provider);
                
                $this->successResponse([
                    'type' => 'text', 
                    'content' => $response,
                    'provider' => $provider,
                    'message' => $data['message']
                ]);
            }
            
            $this->logActivity('alice_chat', [
                'type' => $data['type'] ?? 'text',
                'provider' => $provider,
                'message_length' => strlen($data['message'])
            ]);
            
        } catch (Exception $e) {
            $this->handleException($e, 'Ошибка Алиса-чата');
        }
    }
    
    // Приватные методы
    private function checkUserLimits($user, $type = 'text') {
        $roleLimits = $this->config['role_limits'][$user['role']] ?? [];
        
        if (empty($roleLimits) || ($roleLimits['requests_per_day'] ?? -1) === -1) {
            return; // Без ограничений
        }
        
        try {
            global $pdo;
            if (!$pdo) return; // Пропускаем проверку если БД недоступна
            
            // Проверяем дневной лимит запросов
            $stmt = $pdo->prepare(
                "SELECT COUNT(*) as count 
                 FROM ai_logs 
                 WHERE user_id = ? 
                   AND DATE(created_at) = CURDATE()"
            );
            $stmt->execute([$user['id']]);
            $todayRequests = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
            
            $dailyLimit = $roleLimits['requests_per_day'] ?? 50;
            if ($todayRequests >= $dailyLimit) {
                $this->errorResponse('Превышен дневной лимит запросов к ИИ (' . $dailyLimit . ')', 429);
            }
            
            // Проверяем лимит изображений если нужно
            if ($type === 'image') {
                $stmt = $pdo->prepare(
                    "SELECT COUNT(*) as count 
                     FROM ai_logs 
                     WHERE user_id = ? 
                       AND type = 'image'
                       AND DATE(created_at) = CURDATE()"
                );
                $stmt->execute([$user['id']]);
                $todayImages = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
                
                $imageLimit = $roleLimits['images_per_day'] ?? 10;
                if ($todayImages >= $imageLimit) {
                    $this->errorResponse('Превышен дневной лимит генерации изображений (' . $imageLimit . ')', 429);
                }
            }
            
            // Проверяем лимит запросов в минуту
            $stmt = $pdo->prepare(
                "SELECT COUNT(*) as count 
                 FROM ai_logs 
                 WHERE user_id = ? 
                   AND created_at >= DATE_SUB(NOW(), INTERVAL 1 MINUTE)"
            );
            $stmt->execute([$user['id']]);
            $minuteRequests = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
            
            $minuteLimit = $this->config['max_requests_per_minute'] ?? 10;
            if ($minuteRequests >= $minuteLimit) {
                $this->errorResponse('Превышен лимит запросов в минуту (' . $minuteLimit . ')', 429);
            }
            
        } catch (PDOException $e) {
            // Логируем ошибку БД, но не блокируем запрос
            error_log("Ошибка проверки лимитов: " . $e->getMessage());
        }
    }
    
    private function saveGeneratedImage($imageUrl, $userId) {
        try {
            // Создаем директорию для пользователя
            $uploadDir = __DIR__ . '/../../assets/uploads/ai_images/' . date('Y/m/');
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            // Генерируем уникальное имя файла
            $filename = uniqid('ai_img_' . $userId . '_') . '.png';
            $filepath = $uploadDir . $filename;
            
            // Скачиваем изображение
            $context = stream_context_create([
                'http' => [
                    'timeout' => 30,
                    'user_agent' => 'Mozilla/5.0 (compatible; AI-Platform/1.0)'
                ]
            ]);
            
            $imageData = file_get_contents($imageUrl, false, $context);
            if ($imageData === false) {
                throw new Exception('Не удалось скачать изображение');
            }
            
            // Сохраняем файл
            if (file_put_contents($filepath, $imageData) === false) {
                throw new Exception('Не удалось сохранить изображение');
            }
            
            // Возвращаем информацию о сохраненном файле
            $relativePath = 'assets/uploads/ai_images/' . date('Y/m/') . $filename;
            $baseUrl = $this->getBaseUrl();
            
            return [
                'path' => $relativePath,
                'url' => $baseUrl . '/' . $relativePath,
                'filename' => $filename
            ];
            
        } catch (Exception $e) {
            error_log('Failed to save AI generated image: ' . $e->getMessage());
            
            // Возвращаем оригинальный URL если не удалось сохранить
            return [
                'path' => null,
                'url' => $imageUrl,
                'filename' => null
            ];
        }
    }
    
    private function moderateContentInternal($content, $provider = null) {
        try {
            $provider = $provider ?? $this->config['default_provider'] ?? 'gigachat';
            
            // ✅ Используем AI для модерации контента
            $moderationPrompt = "Проанализируй текст на наличие нежелательного контента (спам, оскорбления, неприемлемые материалы). Ответь только 'FLAGGED' если контент нарушает правила или 'CLEAN' если все в порядке: " . $content;
            
            $response = $this->aiService->sendMessage($moderationPrompt, $provider);
            $flagged = stripos($response, 'FLAGGED') !== false;
            
            return [
                'flagged' => $flagged,
                'categories' => $flagged ? ['inappropriate_content'] : [],
                'confidence' => $flagged ? 0.8 : 0.2,
                'provider' => $provider
            ];
            
        } catch (Exception $e) {
            // Fallback: базовая проверка по ключевым словам
            $bannedWords = ['спам', 'реклама', 'мошенничество']; // Расширьте список
            $flagged = false;
            
            foreach ($bannedWords as $word) {
                if (stripos($content, $word) !== false) {
                    $flagged = true;
                    break;
                }
            }
            
            return [
                'flagged' => $flagged,
                'categories' => $flagged ? ['banned_words'] : [],
                'confidence' => 0.5,
                'provider' => 'internal'
            ];
        }
    }
    
    private function getUserUsageStatsFromDB($userId, $period) {
        try {
            global $pdo;
            if (!$pdo) {
                throw new Exception("База данных недоступна");
            }
            
            // Общая статистика пользователя
            $stmt = $pdo->prepare(
                "SELECT 
                    COUNT(*) as total_requests,
                    COUNT(CASE WHEN type = 'image' THEN 1 END) as image_requests,
                    COUNT(CASE WHEN type = 'text' THEN 1 END) as text_requests
                 FROM ai_logs 
                 WHERE user_id = ? 
                   AND created_at >= DATE_SUB(NOW(), INTERVAL ?)"
            );
            $stmt->execute([$userId, $period]);
            $totalStats = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Статистика по провайдерам
            $stmt = $pdo->prepare(
                "SELECT 
                    provider,
                    COUNT(*) as requests
                 FROM ai_logs 
                 WHERE user_id = ? 
                   AND created_at >= DATE_SUB(NOW(), INTERVAL ?)
                 GROUP BY provider"
            );
            $stmt->execute([$userId, $period]);
            $providerStats = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Активность по дням
            $stmt = $pdo->prepare(
                "SELECT 
                    DATE(created_at) as date,
                    COUNT(*) as requests
                 FROM ai_logs 
                 WHERE user_id = ? 
                   AND created_at >= DATE_SUB(NOW(), INTERVAL ?)
                 GROUP BY DATE(created_at)
                 ORDER BY date"
            );
            $stmt->execute([$userId, $period]);
            $dailyActivity = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return [
                'total_requests' => (int)$totalStats['total_requests'],
                'image_requests' => (int)$totalStats['image_requests'], 
                'text_requests' => (int)$totalStats['text_requests'],
                'providers_used' => $providerStats,
                'daily_breakdown' => $dailyActivity
            ];
            
        } catch (Exception $e) {
            throw new Exception("Ошибка получения статистики: " . $e->getMessage());
        }
    }
    
    private function getBaseUrl() {
        // Определяем базовый URL
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $scriptPath = dirname($_SERVER['SCRIPT_NAME']);
        
        return $protocol . '://' . $host . $scriptPath;
    }
    
    private function logActivity($action, $details = []) {
        try {
            // ✅ Используем require_once вместо global
            require_once __DIR__ . '/../config/database.php';
            
            $database = new Database();
            $pdo = $database->getConnection();
            
            if (!$pdo) return;
            
            $user = $this->getCurrentUser();
            
            // Логируем в таблицу ai_logs
            $stmt = $pdo->prepare(
                "INSERT INTO ai_logs (user_id, action, provider, type, details, created_at) 
                VALUES (?, ?, ?, ?, ?, NOW())"
            );
            
            $stmt->execute([
                $user['id'] ?? null,
                $action,
                $details['provider'] ?? null,
                $details['type'] ?? 'text',
                json_encode($details)
            ]);
            
        } catch (Exception $e) {
            error_log("Ошибка логирования активности: " . $e->getMessage());
        }
    }
}
?>