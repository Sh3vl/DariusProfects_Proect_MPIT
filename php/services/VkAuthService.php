<?php

class VkAuthService {
    private $config;
    private $clientId;
    private $clientSecret;
    private $redirectUri;
    private $state;
    
    public function __construct() {
        $this->config = require __DIR__ . '/../config/config.php';
        $vkConfig = $this->config['social']['vk'];
        
        $this->clientId = $vkConfig['client_id'];
        $this->clientSecret = $vkConfig['client_secret'];
        $this->redirectUri = $vkConfig['redirect_uri'];
        $this->state = bin2hex(random_bytes(16));
    }
    
    public function getAuthUrl() {
        $params = [
            'client_id' => $this->clientId,
            'redirect_uri' => $this->redirectUri,
            'scope' => 'email',
            'response_type' => 'code',
            'state' => $this->state,
            'v' => '5.131'
        ];
        
        return 'https://oauth.vk.com/authorize?' . http_build_query($params);
    }
    
    public function getState() {
        return $this->state;
    }
    
    public function getUserData($code) {
        try {
            // Получаем access token
            $tokenData = $this->getAccessToken($code);
            
            if (!$tokenData || !isset($tokenData['access_token'])) {
                return null;
            }
            
            // Получаем данные пользователя
            $userData = $this->fetchUserInfo($tokenData['access_token'], $tokenData['user_id']);
            
            if (!$userData) {
                return null;
            }
            
            return [
                'id' => $userData['id'],
                'email' => $tokenData['email'] ?? null,
                'name' => trim(($userData['first_name'] ?? '') . ' ' . ($userData['last_name'] ?? '')),
                'avatar' => $userData['photo_200'] ?? null,
                'email_verified' => !empty($tokenData['email'])
            ];
            
        } catch (Exception $e) {
            error_log("VK auth error: " . $e->getMessage());
            return null;
        }
    }
    
    private function getAccessToken($code) {
        $url = 'https://oauth.vk.com/access_token';
        
        $data = [
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
            'code' => $code,
            'redirect_uri' => $this->redirectUri
        ];
        
        $response = $this->makeHttpRequest($url, $data);
        
        return $response ? json_decode($response, true) : null;
    }
    
    private function fetchUserInfo($accessToken, $userId) {
        $url = 'https://api.vk.com/method/users.get';
        
        $params = [
            'user_ids' => $userId,
            'fields' => 'photo_200',
            'access_token' => $accessToken,
            'v' => '5.131'
        ];
        
        $response = $this->makeHttpRequest($url . '?' . http_build_query($params));
        $data = $response ? json_decode($response, true) : null;
        
        return ($data && isset($data['response'][0])) ? $data['response'][0] : null;
    }
    
    private function makeHttpRequest($url, $data = null) {
        $ch = curl_init();
        
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_SSL_VERIFYPEER => true
        ]);
        
        if ($data) {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        }
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        
        curl_close($ch);
        
        return ($httpCode === 200) ? $response : null;
    }
}
?>