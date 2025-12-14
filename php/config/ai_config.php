<?php
// Загружаем переменные окружения
if (file_exists(__DIR__ . '/../../.env')) {
    $lines = file(__DIR__ . '/../../.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos($line, '=') !== false && $line[0] !== '#') {
            putenv($line);
            list($key, $value) = explode('=', $line, 2);
            $_ENV[$key] = $value;
        }
    }
}

return [
    // 🇷🇺 Российские провайдеры
    'gigachat' => [
        'api_key' => $_ENV['GIGACHAT_API_KEY'] ?? '',
        'models' => [
            'GigaChat' => [
                'cost_per_1k_tokens' => 0.0, // Бесплатно до 1М токенов
                'max_tokens' => 4096
            ]
        ]
    ],
    
    // 🎨 Для изображений/видео (замена Алисы) 
    'dalle' => [
        'api_key' => $_ENV['OPENAI_API_KEY'] ?? '',
        'models' => [
            'dall-e-3' => [
                'cost_per_image' => 0.04,
                'sizes' => ['1024x1024', '1024x1792', '1792x1024']
            ],
            'gpt-3.5-turbo' => [
                'cost_per_1k_tokens' => 0.002,
                'max_tokens' => 4096
            ]
        ]
    ],
    
    // 🌍 Зарубежные провайдеры (опционально)
    'openai' => [
        'api_key' => $_ENV['OPENAI_API_KEY'] ?? '',
        'models' => [
            'gpt-3.5-turbo' => [
                'cost_per_1k_tokens' => 0.002,
                'max_tokens' => 4096
            ],
            'gpt-4' => [
                'cost_per_1k_tokens' => 0.03,
                'max_tokens' => 8192
            ]
        ]
    ],
    
    'claude' => [
        'api_key' => $_ENV['CLAUDE_API_KEY'] ?? '',
        'models' => [
            'claude-3-sonnet-20240229' => [
                'cost_per_1k_tokens' => 0.003,
                'max_tokens' => 4096
            ]
        ]
    ],
    
    'gemini' => [
        'api_key' => $_ENV['GEMINI_API_KEY'] ?? '',
        'models' => [
            'gemini-pro' => [
                'cost_per_1k_tokens' => 0.00025,
                'max_tokens' => 30720
            ]
        ]
    ],
    
    // Общие настройки
    'default_provider' => 'gigachat', // ✅ Изменено на ГигаЧат
    'image_provider' => 'dalle',      // ✅ DALL-E для изображений
    'max_requests_per_minute' => 60,
    'max_requests_per_day' => 1000,
    'enable_content_moderation' => true,
    'enable_usage_logging' => true,
    
    // Лимиты по ролям пользователей
    'role_limits' => [
        'user' => [
            'requests_per_day' => 50,
            'max_tokens_per_request' => 1000,
            'images_per_day' => 10
        ],
        'moderator' => [
            'requests_per_day' => 200,
            'max_tokens_per_request' => 2000,
            'images_per_day' => 50
        ],
        'admin' => [
            'requests_per_day' => -1, // Без ограничений
            'max_tokens_per_request' => 4000,
            'images_per_day' => -1
        ]
    ]
];
?>