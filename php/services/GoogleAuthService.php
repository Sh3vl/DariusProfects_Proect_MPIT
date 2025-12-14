<?php

class GoogleAuthService {
    private $config;
    private $clientId;
    private $clientSecret;
    private $redirectUri;
    private $state;
    
    public function __construct() {
        $this->config = require __DIR__ . '/../config/config.php';
        $googleConfig = $this->config['social']['google'];
        
        $this->clientId = $googleConfig['client_id'];
        $this->clientSecret = $googleConfig['client_secret'];
        $this->redirectUri = $googleConfig['redirect_uri'];
        $this->state = bin2hex(random_bytes(16));
    }
    
    public function getAuthUrl() {
        $params = [
            'client_id' => $this->clientId,
            'redirect_uri' => $this->redirectUri,
            'scope' => 'openid profile email',
            'response_type' => 'code',
            'state' => $this->state,
            'access_type' => 'offline',
            'prompt' => 'consent'
        ];
        
        return 'https://accounts.google.com/o/oauth2/auth?' . http_build_query($params);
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
            $userData = $this->fetchUserInfo($tokenData['access_token']);
            
            if (!$userData) {
                return null;
            }
            
            return [
                'id' => $userData['sub'],
                'email' => $userData['email'] ?? null,
                'name' => $userData['name'] ?? '',
                'avatar' => $userData['picture'] ?? null,
                'email_verified' => $userData['email_verified'] ?? false
            ];
            
        } catch (Exception $e) {
            error_log("Google auth error: " . $e->getMessage());
            return null;
        }
    }
    
    private function getAccessToken($code) {
        $url = 'https://oauth2.googleapis.com/token';
        
        $data = [
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
            'code' => $code,
            'grant_type' => 'authorization_code',
            'redirect_uri' => $this->redirectUri
        ];
        
        $response = $this->makeHttpRequest($url, $data);
        
        return $response ? json_decode($response, true) : null;
    }
    
    private function fetchUserInfo($accessToken) {
        $url = 'https://openidconnect.googleapis.com/v1/userinfo';
        
        $headers = [
            'Authorization: Bearer ' . $accessToken
        ];
        
        $response = $this->makeHttpRequest($url, null, $headers);
        
        return $response ? json_decode($response, true) : null;
    }
    
    private function makeHttpRequest($url, $data = null, $headers = []) {
        $ch = curl_init();
        
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_HTTPHEADER => $headers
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