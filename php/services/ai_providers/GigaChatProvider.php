<?php

class GigaChatProvider {
    private $apiKey;
    private $baseUrl = 'https://gigachat.devices.sberbank.ru/api/v1';
    
    public function __construct($apiKey) {
        $this->apiKey = $apiKey;
    }
    
    public function sendMessage($message, $options = []) {
        $headers = [
            'Authorization: Basic ' . $this->apiKey,
            'Content-Type: application/json'
        ];
        
        $data = [
            'model' => 'GigaChat',
            'messages' => [
                ['role' => 'user', 'content' => $message]
            ],
            'stream' => false
        ];
        
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $this->baseUrl . '/chat/completions',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($data),
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => 30
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode === 200) {
            $result = json_decode($response, true);
            return $result['choices'][0]['message']['content'] ?? 'Ошибка в ответе GigaChat';
        }
        
        throw new Exception("GigaChat API error: " . $response);
    }
    
    public function isConfigured() {
        return !empty($this->apiKey);
    }
}