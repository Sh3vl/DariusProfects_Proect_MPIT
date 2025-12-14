<?php

require_once __DIR__ . '/PythonAIBridge.php';
require_once __DIR__ . '/AIService.php';

class HybridAIHandler {
    private $pythonBridge;
    private $phpAiService;
    private $config;
    private $fallbackEnabled;
    private $logger;
    
    public function __construct($database = null) {
        $this->config = require __DIR__ . '/../config/config.php';
        $this->pythonBridge = new PythonAIBridge();
        $this->phpAiService = new AIService($database);
        
        $this->fallbackEnabled = $this->config['ai']['python_service']['fallback_to_php'] ?? true;
        
        require_once __DIR__ . '/../utils/Logger.php';
        $this->logger = new Logger();
    }
    
    public function sendMessage($message, $provider = null, $sessionId = null, $userId = null) {
        $provider = $provider ?? ($this->config['ai']['default_provider'] ?? 'gigachat');
        
        $this->logger->info('HybridAI: Sending message', [
            'provider' => $provider,
            'session_id' => $sessionId,
            'user_id' => $userId
        ]);
        
        $pythonEnabled = $this->config['ai']['python_service']['enabled'] ?? true;
        
        if ($pythonEnabled) {
            if ($this->pythonBridge->isServiceAvailable()) {
                try {
                    $response = $this->pythonBridge->sendMessage($message, $provider, $sessionId, $userId);
                    
                    if ($response['success']) {
                        $response['service_used'] = 'python';
                        $response['provider_used'] = $provider;
                        $this->logger->info('HybridAI: Python service success', [
                            'provider' => $provider,
                            'session_id' => $sessionId
                        ]);
                        return $response;
                    }
                    
                    if ($this->fallbackEnabled) {
                        $this->logger->warning('HybridAI: Python failed, using fallback', [
                            'error' => $response['error'],
                            'provider' => $provider
                        ]);
                        return $this->usePHPFallback($message, $provider, $sessionId, $userId);
                    }
                    
                    return $response;
                    
                } catch (Exception $e) {
                    $this->logger->error('HybridAI: Python Bridge Exception', [
                        'error' => $e->getMessage(),
                        'provider' => $provider
                    ]);
                    
                    if ($this->fallbackEnabled) {
                        return $this->usePHPFallback($message, $provider, $sessionId, $userId);
                    }
                    
                    return [
                        'success' => false,
                        'error' => $e->getMessage(),
                        'response' => 'AI сервис временно недоступен.',
                        'service_used' => 'none'
                    ];
                }
            } else if ($this->fallbackEnabled) {
                $this->logger->warning('HybridAI: Python service unavailable, using fallback');
                return $this->usePHPFallback($message, $provider, $sessionId, $userId);
            }
        }
        
        return $this->usePHPFallback($message, $provider, $sessionId, $userId);
    }
    
    private function usePHPFallback($message, $provider, $sessionId, $userId) {
        try {
            $this->logger->info('HybridAI: Using PHP fallback service', [
                'provider' => $provider,
                'session_id' => $sessionId
            ]);
            
            $response = $this->phpAiService->sendMessageSafe($message, $provider);
            
            if ($response) {
                return [
                    'success' => true,
                    'response' => $response,
                    'session_id' => $sessionId,
                    'provider_used' => $provider,
                    'service_used' => 'php_fallback',
                    'tokens_used' => 0,
                    'fallback_used' => true
                ];
            }
            
            return [
                'success' => false,
                'error' => 'PHP AI service failed',
                'response' => 'Извините, не удалось обработать ваш запрос.',
                'service_used' => 'php_failed'
            ];
            
        } catch (Exception $e) {
            $this->logger->error('HybridAI: PHP fallback failed', [
                'error' => $e->getMessage(),
                'provider' => $provider
            ]);
            
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'response' => 'Все AI сервисы временно недоступны.',
                'service_used' => 'all_failed'
            ];
        }
    }
    
    public function getSystemHealth() {
        $pythonStatus = null;
        $phpStatus = null;
        
        $pythonEnabled = $this->config['ai']['python_service']['enabled'] ?? true;
        
        if ($pythonEnabled) {
            try {
                $pythonStatus = $this->pythonBridge->getHealthStatus();
            } catch (Exception $e) {
                $pythonStatus = [
                    'success' => false,
                    'error' => $e->getMessage()
                ];
            }
        }
        
        try {
            $phpProviders = $this->getPhpProviders();
            $phpStatus = [
                'success' => true,
                'providers' => $phpProviders,
                'php_service_available' => true
            ];
        } catch (Exception $e) {
            $phpStatus = [
                'success' => false,
                'error' => $e->getMessage(),
                'php_service_available' => false
            ];
        }
        
        return [
            'python_ai' => $pythonStatus,
            'php_ai' => $phpStatus,
            'fallback_enabled' => $this->fallbackEnabled,
            'overall_status' => $this->determineOverallStatus($pythonStatus, $phpStatus)
        ];
    }
    
    public function getAllAvailableProviders() {
        $providers = [];
        
        $pythonEnabled = $this->config['ai']['python_service']['enabled'] ?? true;
        
        if ($pythonEnabled) {
            try {
                $pythonProviders = $this->pythonBridge->getAvailableProviders();
                if ($pythonProviders['success']) {
                    $providers['python'] = $pythonProviders['providers'];
                }
            } catch (Exception $e) {
                $this->logger->error('HybridAI: Failed to get Python providers', [
                    'error' => $e->getMessage()
                ]);
                $providers['python'] = [];
            }
        }
        
        try {
            $phpProviders = $this->getPhpProviders();
            $providers['php'] = $phpProviders;
        } catch (Exception $e) {
            $this->logger->error('HybridAI: Failed to get PHP providers', [
                'error' => $e->getMessage()
            ]);
            $providers['php'] = [];
        }
        
        return [
            'success' => true,
            'providers' => $providers,
            'recommended' => $this->getRecommendedProvider($providers)
        ];
    }
    
    private function getPhpProviders() {
        try {
            return $this->phpAiService->getConfiguredProviders();
        } catch (Exception $e) {
            $this->logger->error('HybridAI: Failed to get PHP providers', [
                'error' => $e->getMessage()
            ]);
            
            try {
                $aiConfig = require __DIR__ . '/../config/ai_config.php';
                $providers = [];
                
                foreach (['openai', 'claude', 'gemini'] as $providerName) {
                    $apiKey = $aiConfig[$providerName]['api_key'] ?? '';
                    $providers[$providerName] = [
                        'name' => $providerName,
                        'configured' => !empty($apiKey),
                        'models' => array_keys($aiConfig[$providerName]['models'] ?? [])
                    ];
                }
                
                return $providers;
            } catch (Exception $e2) {
                $this->logger->error('HybridAI: Fallback provider loading failed', [
                    'error' => $e2->getMessage()
                ]);
                return [];
            }
        }
    }
    
    private function determineOverallStatus($pythonStatus, $phpStatus) {
        $pythonOk = $pythonStatus && ($pythonStatus['success'] ?? false);
        $phpOk = $phpStatus && ($phpStatus['success'] ?? false);
        
        if ($pythonOk && $phpOk) {
            return 'excellent';
        } elseif ($pythonOk || $phpOk) {
            return 'good';
        } elseif ($this->fallbackEnabled) {
            return 'limited';
        } else {
            return 'down';
        }
    }
    
    private function getRecommendedProvider($providers) {
        if (isset($providers['python']) && !empty($providers['python'])) {
            $pythonProviders = array_keys($providers['python']);
            if (in_array('gigachat', $pythonProviders)) {
                return 'gigachat';
            }
            return $pythonProviders[0];
        }
        
        if (isset($providers['php']) && !empty($providers['php'])) {
            foreach (['openai', 'claude', 'gemini'] as $preferred) {
                if (isset($providers['php'][$preferred]) && $providers['php'][$preferred]['configured']) {
                    return $preferred;
                }
            }
        }
        
        return 'openai';
    }
    
    public function getSessionHistory($sessionId, $limit = 20) {
        try {
            return $this->pythonBridge->getSessionHistory($sessionId, $limit);
        } catch (Exception $e) {
            $this->logger->error('HybridAI: Failed to get session history', [
                'session_id' => $sessionId,
                'error' => $e->getMessage()
            ]);
            
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'messages' => []
            ];
        }
    }
    
    public function clearSession($sessionId) {
        try {
            return $this->pythonBridge->clearSession($sessionId);
        } catch (Exception $e) {
            $this->logger->error('HybridAI: Failed to clear session', [
                'session_id' => $sessionId,
                'error' => $e->getMessage()
            ]);
            
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    public function getUserSessions($userId, $limit = 10) {
        try {
            return $this->pythonBridge->getUserSessions($userId, $limit);
        } catch (Exception $e) {
            $this->logger->error('HybridAI: Failed to get user sessions', [
                'user_id' => $userId,
                'error' => $e->getMessage()
            ]);
            
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'sessions' => []
            ];
        }
    }
    
    public function getUsageStats($userId = null, $period = '30d') {
        $stats = [];
        
        // Пробуем получить статистику из Python сервиса
        try {
            $pythonStats = $this->pythonBridge->getUsageStats($userId, $period);
            if ($pythonStats['success']) {
                $stats['python'] = $pythonStats['stats'];
            }
        } catch (Exception $e) {
            $this->logger->error('HybridAI: Failed to get Python usage stats', [
                'user_id' => $userId,
                'error' => $e->getMessage()
            ]);
        }
        
        // Получаем статистику из PHP сервиса
        try {
            if ($userId) {
                $phpStats = $this->phpAiService->getUserUsageStats($userId, $period);
                $stats['php'] = $phpStats;
            }
        } catch (Exception $e) {
            $this->logger->error('HybridAI: Failed to get PHP usage stats', [
                'user_id' => $userId,
                'error' => $e->getMessage()
            ]);
        }
        
        return [
            'success' => true,
            'stats' => $stats,
            'user_id' => $userId,
            'period' => $period
        ];
    }
    
    public function testConnection($provider = null) {
        $results = [];
        
        // Тестируем Python сервис
        $pythonEnabled = $this->config['ai']['python_service']['enabled'] ?? true;
        
        if ($pythonEnabled) {
            try {
                $pythonHealth = $this->pythonBridge->getHealthStatus();
                $results['python'] = [
                    'available' => $pythonHealth['success'] ?? false,
                    'status' => $pythonHealth['success'] ? 'online' : 'offline',
                    'error' => $pythonHealth['error'] ?? null,
                    'models' => $pythonHealth['available_models'] ?? []
                ];
            } catch (Exception $e) {
                $results['python'] = [
                    'available' => false,
                    'status' => 'error',
                    'error' => $e->getMessage(),
                    'models' => []
                ];
            }
        } else {
            $results['python'] = [
                'available' => false,
                'status' => 'disabled',
                'error' => 'Python service disabled in config',
                'models' => []
            ];
        }
        
        // Тестируем PHP провайдеры
        try {
            $phpProviders = $this->phpAiService->getProviderStatus();
            $results['php'] = [];
            
            foreach ($phpProviders as $providerName => $status) {
                $results['php'][$providerName] = [
                    'configured' => $status['configured'],
                    'status' => $status['configured'] ? 'configured' : 'not_configured',
                    'models' => $status['models_available']
                ];
            }
        } catch (Exception $e) {
            $results['php'] = [
                'error' => $e->getMessage(),
                'status' => 'error'
            ];
        }
        
        return [
            'success' => true,
            'results' => $results,
            'overall_status' => $this->determineTestStatus($results),
            'timestamp' => date('Y-m-d H:i:s')
        ];
    }
    
    private function determineTestStatus($results) {
        $pythonOk = isset($results['python']) && $results['python']['available'];
        $phpConfigured = false;
        
        if (isset($results['php']) && is_array($results['php'])) {
            foreach ($results['php'] as $provider => $status) {
                if (isset($status['configured']) && $status['configured']) {
                    $phpConfigured = true;
                    break;
                }
            }
        }
        
        if ($pythonOk && $phpConfigured) {
            return 'excellent';
        } elseif ($pythonOk || $phpConfigured) {
            return 'good';
        } elseif ($this->fallbackEnabled) {
            return 'limited';
        } else {
            return 'poor';
        }
    }
    
    public function streamMessage($message, $provider = null, $sessionId = null, $userId = null) {
        $provider = $provider ?? ($this->config['ai']['default_provider'] ?? 'gigachat');
        
        $this->logger->info('HybridAI: Starting stream message', [
            'provider' => $provider,
            'session_id' => $sessionId,
            'user_id' => $userId
        ]);
        
        $pythonEnabled = $this->config['ai']['python_service']['enabled'] ?? true;
        
        if ($pythonEnabled && $this->pythonBridge->isServiceAvailable()) {
            try {
                return $this->pythonBridge->streamMessage($message, $provider, $sessionId, $userId);
            } catch (Exception $e) {
                $this->logger->error('HybridAI: Stream failed, falling back', [
                    'error' => $e->getMessage(),
                    'provider' => $provider
                ]);
                
                if ($this->fallbackEnabled) {
                    // Для fallback возвращаем обычный ответ как "поток" из одного сообщения
                    $fallbackResponse = $this->usePHPFallback($message, $provider, $sessionId, $userId);
                    
                    if ($fallbackResponse['success']) {
                        return [
                            'success' => true,
                            'stream' => false,
                            'response' => $fallbackResponse['response'],
                            'service_used' => 'php_fallback'
                        ];
                    }
                }
                
                throw $e;
            }
        }
        
        // Fallback для стриминга - обычный ответ
        $fallbackResponse = $this->usePHPFallback($message, $provider, $sessionId, $userId);
        
        return [
            'success' => $fallbackResponse['success'],
            'stream' => false,
            'response' => $fallbackResponse['response'],
            'service_used' => 'php_fallback',
            'error' => $fallbackResponse['error'] ?? null
        ];
    }
}
?>