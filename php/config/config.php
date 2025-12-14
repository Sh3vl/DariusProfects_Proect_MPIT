<?php
return [
    'app' => [
        'name' => 'AI Content Platform',
        'version' => '1.0.0',
        'debug' => $_ENV['APP_DEBUG'] ?? false,
        'timezone' => 'Europe/Moscow',
        'url' => $_ENV['APP_URL'] ?? 'http://localhost'
    ],
    
    'database' => [
        'host' => $_ENV['DB_HOST'] ?? 'localhost',
        'dbname' => $_ENV['DB_NAME'] ?? 'ai_content_platform',
        'username' => $_ENV['DB_USER'] ?? 'root',
        'password' => $_ENV['DB_PASS'] ?? '',
        'charset' => 'utf8mb4'
    ],
    
    'jwt' => [
        'secret' => $_ENV['JWT_SECRET'] ?? 'your-secret-key-change-this',
        'algorithm' => 'HS256',
        'expiration' => 86400 * 7, // 7 дней
        'refresh_expiration' => 86400 * 30 // 30 дней
    ],
    
    // ДОБАВЛЯЕМ СЕКЦИЮ LOGGING
    'logging' => [
        'enabled' => $_ENV['LOGGING_ENABLED'] ?? true,
        'level' => $_ENV['LOG_LEVEL'] ?? 'info',
        'path' => $_ENV['LOG_PATH'] ?? __DIR__ . '/../logs',
        'max_file_size' => $_ENV['LOG_MAX_SIZE'] ?? 10485760, // 10MB
        'max_files' => $_ENV['LOG_MAX_FILES'] ?? 5,
        'channels' => [
            'app' => 'app.log',
            'auth' => 'auth.log',
            'api' => 'api.log',
            'security' => 'security.log',
            'ai' => 'ai.log'
        ]
    ],
    
    'ai' => [
        'default_provider' => $_ENV['DEFAULT_AI_PROVIDER'] ?? 'gigachat',
        'fallback_enabled' => $_ENV['AI_FALLBACK_ENABLED'] ?? true,
        
        'gigachat' => [
            'api_url' => $_ENV['GIGACHAT_API_URL'] ?? 'https://gigachat.devices.sberbank.ru/api/v1',
            'token' => $_ENV['GIGACHAT_TOKEN'] ?? '',
            'model' => $_ENV['GIGACHAT_MODEL'] ?? 'GigaChat:latest',
            'max_tokens' => 1000,
            'temperature' => 0.7
        ],
        
        'alice' => [
            'api_url' => $_ENV['ALICE_API_URL'] ?? 'https://dialogs.yandex.net/api/v1',
            'token' => $_ENV['ALICE_TOKEN'] ?? '',
            'skill_id' => $_ENV['ALICE_SKILL_ID'] ?? '',
            'max_tokens' => 1000,
            'temperature' => 0.7
        ],
        
        'python_service' => [
            'enabled' => $_ENV['PYTHON_AI_ENABLED'] ?? true,
            'url' => $_ENV['PYTHON_SERVICE_URL'] ?? 'http://localhost:8000',
            'timeout' => $_ENV['PYTHON_AI_TIMEOUT'] ?? 30,
            'fallback_to_php' => $_ENV['PYTHON_AI_FALLBACK'] ?? true
        ]
    ],
    
    'social' => [
        'vk' => [
            'app_id' => $_ENV['VK_APP_ID'] ?? '',
            'secret' => $_ENV['VK_SECRET'] ?? '',
            'redirect_uri' => $_ENV['VK_REDIRECT_URI'] ?? ''
        ],
        
        'telegram' => [
            'bot_token' => $_ENV['TELEGRAM_BOT_TOKEN'] ?? '',
            'webhook_url' => $_ENV['TELEGRAM_WEBHOOK_URL'] ?? ''
        ],
        
        'google' => [
            'client_id' => $_ENV['GOOGLE_CLIENT_ID'] ?? '',
            'secret' => $_ENV['GOOGLE_SECRET'] ?? '',
            'redirect_uri' => $_ENV['GOOGLE_REDIRECT_URI'] ?? ''
        ]
    ],
    
    'email' => [
        'driver' => $_ENV['MAIL_DRIVER'] ?? 'smtp',
        'host' => $_ENV['MAIL_HOST'] ?? 'smtp.gmail.com',
        'port' => $_ENV['MAIL_PORT'] ?? 587,
        'username' => $_ENV['MAIL_USERNAME'] ?? '',
        'password' => $_ENV['MAIL_PASSWORD'] ?? '',
        'encryption' => $_ENV['MAIL_ENCRYPTION'] ?? 'tls',
        'from_address' => $_ENV['MAIL_FROM_ADDRESS'] ?? 'noreply@localhost',
        'from_name' => $_ENV['MAIL_FROM_NAME'] ?? 'AI Content Platform'
    ],
    
    'storage' => [
        'uploads_path' => $_ENV['UPLOADS_PATH'] ?? 'uploads/',
        'max_file_size' => 10485760, // 10MB
        'allowed_types' => ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx'],
        'avatars_path' => 'uploads/avatars/',
        'content_path' => 'uploads/content/'
    ],
    
    'cache' => [
        'driver' => $_ENV['CACHE_DRIVER'] ?? 'file',
        'ttl' => 3600,
        'path' => 'cache/'
    ],
    
    'security' => [
        'password_min_length' => 8,
        'max_login_attempts' => 5,
        'lockout_duration' => 900, // 15 минут
        'two_factor_enabled' => false,
        'session_timeout' => 3600
    ],
    
    'api' => [
        'rate_limit' => [
            'enabled' => true,
            'requests_per_minute' => 60,
            'burst_limit' => 100
        ],
        'cors' => [
            'allowed_origins' => ['*'],
            'allowed_methods' => ['GET', 'POST', 'PUT', 'DELETE', 'OPTIONS'],
            'allowed_headers' => ['Content-Type', 'Authorization', 'X-Requested-With']
        ]
    ]
];
?>