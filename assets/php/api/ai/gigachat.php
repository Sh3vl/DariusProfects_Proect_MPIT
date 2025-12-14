<?php
class GigaChatAPI {
    private $apiKey;
    private $baseUrl = 'https://gigachat.devices.sberbank.ru/api/v1';
    private $token;
    
    public function __construct() {
        $this->apiKey = $_ENV['GIGACHAT_API_KEY'];
        $this->authenticate();
    }
    
    private function authenticate() {
        // Получение токена для ГигаЧат API
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, 'https://ngw.devices.sberbank.ru:9443/api/v2/oauth');
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, 'scope=GIGACHAT_API_PERS');
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/x-www-form-urlencoded',
            'Accept: application/json',
            'RqUID: ' . uniqid(),
            'Authorization: Basic ' . base64_encode($this->apiKey)
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        
        $response = curl_exec($ch);
        $data = json_decode($response, true);
        
        if (isset($data['access_token'])) {
            $this->token = $data['access_token'];
        } else {
            throw new Exception('Ошибка аутентификации ГигаЧат: ' . $response);
        }
        
        curl_close($ch);
    }
    
    public function sendMessage($message, $settings = []) {
        if (!$this->token) {
            throw new Exception('Токен ГигаЧат не получен');
        }
        
        $payload = [
            'model' => 'GigaChat-Pro',
            'messages' => [
                [
                    'role' => 'user',
                    'content' => $this->preparePrompt($message, $settings)
                ]
            ],
            'temperature' => $settings['creativityLevel'] ?? 0.7,
            'max_tokens' => 2000,
            'repetition_penalty' => 1.1
        ];
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $this->baseUrl . '/chat/completions');
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Accept: application/json',
            'Authorization: Bearer ' . $this->token
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode !== 200) {
            throw new Exception('Ошибка API ГигаЧат: ' . $response);
        }
        
        $data = json_decode($response, true);
        
        if (isset($data['choices'][0]['message']['content'])) {
            return $data['choices'][0]['message']['content'];
        } else {
            throw new Exception('Некорректный ответ от ГигаЧат');
        }
    }
    
    private function preparePrompt($message, $settings) {
        $style = $settings['contentStyle'] ?? 'neutral';
        $platform = $settings['targetPlatform'] ?? 'universal';
        $variants = $settings['generateVariants'] ?? false;
        $hashtags = $settings['autoHashtags'] ?? false;
        
        $prompt = "Ты — эксперт по созданию контента для социальных сетей.\n\n";
        
        $prompt .= "Задача: Преобразовать следующий текст:\n";
        $prompt .= "\"$message\"\n\n";
        
        $prompt .= "Требования:\n";
        $prompt .= "- Стиль: " . $this->getStyleDescription($style) . "\n";
        $prompt .= "- Платформа: " . $this->getPlatformDescription($platform) . "\n";
        
        if ($variants) {
            $prompt .= "- Создай 3 разных варианта\n";
        }
        
        if ($hashtags) {
            $prompt .= "- Добавь подходящие хештеги\n";
        }
        
        $prompt .= "- Сохрани основную идею и смысл\n";
        $prompt .= "- Сделай текст более привлекательным и читаемым\n";
        $prompt .= "- Используй русский язык\n\n";
        
        $prompt .= "Ответ:";
        
        return $prompt;
    }
    
    private function getStyleDescription($style) {
        $styles = [
            'neutral' => 'нейтральный, без ярко выраженной эмоциональной окраски',
            'formal' => 'официальный, деловой стиль',
            'casual' => 'неформальный, разговорный стиль',
            'advertising' => 'рекламный, продающий стиль',
            'humorous' => 'юмористический, с элементами юмора',
            'professional' => 'профессиональный, экспертный стиль'
        ];
        
        return $styles[$style] ?? $styles['neutral'];
    }
    
    private function getPlatformDescription($platform) {
        $platforms = [
            'universal' => 'универсальный для всех платформ',
            'vk' => 'оптимизированный для ВКонтакте',
            'telegram' => 'подходящий для Telegram каналов',
            'instagram' => 'стиль Instagram постов',
            'tiktok' => 'динамичный стиль TikTok'
        ];
        
        return $platforms[$platform] ?? $platforms['universal'];
    }
    
    public function getStatus() {
        return [
            'available' => !empty($this->token),
            'provider' => 'gigachat',
            'model' => 'GigaChat-Pro',
            'lastCheck' => time()
        ];
    }
}

// Обработчик запросов
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($input['message'])) {
            throw new Exception('Сообщение не указано');
        }
        
        $gigachat = new GigaChatAPI();
        $response = $gigachat->sendMessage($input['message'], $input['settings'] ?? []);
        
        echo json_encode([
            'success' => true,
            'response' => $response,
            'provider' => 'gigachat',
            'timestamp' => time()
        ]);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
} else if ($_SERVER['REQUEST_METHOD'] === 'GET' && $_GET['action'] === 'status') {
    try {
        $gigachat = new GigaChatAPI();
        echo json_encode([
            'success' => true,
            'providers' => [
                'gigachat' => $gigachat->getStatus()
            ]
        ]);
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'providers' => [
                'gigachat' => [
                    'available' => false,
                    'error' => $e->getMessage()
                ]
            ]
        ]);
    }
}
?>