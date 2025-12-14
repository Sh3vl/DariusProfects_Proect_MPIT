# 🤖 AI Content Assistant - ГигаЧат Integration

Мощный помощник для создания и преобразования контента с использованием российского ИИ **ГигаЧат Pro** от Сбера.

![ГигаЧат Integration](https://img.shields.io/badge/ГигаЧат-Pro-orange?style=for-the-badge)
![PHP](https://img.shields.io/badge/PHP-8.0+-blue?style=for-the-badge&logo=php)
![JavaScript](https://img.shields.io/badge/JavaScript-ES6+-yellow?style=for-the-badge&logo=javascript)
![Status](https://img.shields.io/badge/Status-Production%20Ready-green?style=for-the-badge)

## 🌟 Особенности

### 🧠 ГигаЧат Pro Integration
- **Полная интеграция** с ГигаЧат Pro API
- **Российский ИИ** - соответствие требованиям импортозамещения
- **Высокое качество** генерации текста на русском языке
- **Безопасность данных** - все данные остаются в России

### ✨ Функциональность
- 📝 **Преобразование текста** - улучшение, переписывание, стилизация
- 🎨 **Множественные варианты** - создание нескольких версий контента
- #️⃣ **Автоматические хештеги** - умное добавление релевантных тегов
- 🎭 **Стили контента** - от официального до юмористического
- 📱 **Адаптация под платформы** - ВК, Telegram, Instagram, TikTok

### 🚀 Возможности обработки
- **URL-анализ** - извлечение контента из веб-страниц
- **Текст + Изображение** - комплексная обработка медиа
- **Настройка креативности** - от консервативного до креативного
- **Экспорт результатов** - сохранение в различных форматах

## 🛠 Технические требования

### Серверные требованияPHN2ZyB3aWR0aD0iMjQiIGhlaWdodD0iMjQiIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPHBhdGggZD0iTTEyIDJMMTMuM
PHP >= 8.0
cURL расширение
JSON расширение
OpenSSL поддержка


### API ключи
GIGACHAT_API_KEY - ключ доступа к ГигаЧат API


### Браузерная поддержка
Chrome/Edge >= 88
Firefox >= 85
Safari >= 14


## 📦 Установка


### 1. Клонирование репозитория
```bash
git clone https://github.com/your-username/ai-content-assistant.git
cd ai-content-assistant

2. Настройка окружения
# Копируем файл конфигурации
cp .env.example .env
# Редактируем .env файл
nano .env

3. Конфигурация .env
# ГигаЧат API Configuration
GIGACHAT_API_KEY=your_gigachat_api_key_here
GIGACHAT_BASE_URL=https://gigachat.devices.sberbank.ru/api/v1
# Database (если используется)
DB_HOST=localhost
DB_NAME=ai_assistant
DB_USER=your_db_user
DB_PASS=your_db_password
# Security
JWT_SECRET=your_jwt_secret_here
API_RATE_LIMIT=100

4. Установка зависимостей
# Если используете Composer
composer install
# Или просто убедитесь что PHP расширения установлены
php -m | grep -E "(curl|json|openssl)"

5. Настройка веб-сервера
Apache (.htaccess)
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^api/(.*)$ assets/php/api/$1.php [QSA,L]
# CORS Headers
Header always set Access-Control-Allow-Origin "*"
Header always set Access-Control-Allow-Methods "GET, POST, OPTIONS"
Header always set Access-Control-Allow-Headers "Content-Type, Authorization"
Nginx
location /api/ {
    try_files $uri $uri/ /assets/php/api/$1.php?$query_string;
}
# CORS
add_header Access-Control-Allow-Origin *;
add_header Access-Control-Allow-Methods "GET, POST, OPTIONS";
add_header Access-Control-Allow-Headers "Content-Type, Authorization";


🔧 Структура проекта
assets/
  ├── css/
  │   ├── ai-services.css
  │   ├── auth.css
  │   ├── main.css
  │   └── navigation.css
  ├── images/
  │   └── logo.png
  ├── js/
  │   ├── ai-services.js
  │   ├── auth.js
  │   ├── dashboard.js
  │   ├── main.js
  │   └── navigation.js
  │   └── php/
  │       └── api/
  │           └── ai/
  │              └── gigachat.php
  ├── uploads/
  ├── background/
  │   ├── background_script.js
  │   └── background_style.css
  ├── database/
  │    ├── create_ai_logs_table.sql
  │    └── schema.sql
  ├── php/
  │   ├── admin/
  │   │   └── admin-panel.php
  │   ├── api/
  │   │   ├── ai-handler.php
  │   │   ├── chat.php
  │   │   ├── health.php
  │   │   ├── history.php
  │   │   ├── providers.php
  │   │   └── user-actions.php
  │   ├── config/
  │   │   ├── ai_config.php
  │   │   ├── config.php
  │   │   └── database.php
  │   ├── controllers/
  │   │   ├── AIController.php
  │   │   ├── AuthController.php
  │   │   ├── BaseController.php
  │   │   └── UserController.php
  │   ├── logs/
  │   │   └── app.log
  │   ├── models/
  │   │   └── User.php
  │   ├── services/
  │   │   ├──ai_providers/
  │   │   │   ├── DalleProvider.php
  │   │   │   └── GigaChatProvider.php
  │   │   ├── AIService.php
  │   │   ├── AuthMiddleware.php
  │   │   ├── CorsMiddleware.php
  │   │   ├── EmailService.php
  │   │   ├── GoogleAuthService.php
  │   │   ├── HybridAIHandler.php
  │   │   ├── JWTService.php
  │   │   ├── PythonAIBridge.php
  │   │   ├── SecurityMiddleware.php
  │   │   ├── TwoFactorService.php
  │   │   └── VkAuthService.php
  │   └── utils/
  │       ├── FileUploader.php
  │       ├── Logger.php
  │       └── Validator.php
  ├── python/
  │   ├── __pycache__
  │   │   └── main.cpython-311.pyc
  │   ├── .venv
  │   │   ├── Lib
  │   │   │   └── site-packages
  │   │   ├── Scripts
  │   │   ├── .gitignore
  │   │   └── pyvenv.cfg
  │   ├── ai_services
  │   │   ├── __pycache__
  │   │   ├── logs
  │   │   │   └── ai_service_2025-12-13.log
  │   │   ├── __init__.py
  │   │   ├── ai_router.py
  │   │   ├── alice_ai_client.py
  │   │   └── gigachat_client.py
  │   ├── config
  │   │   ├── __pycache__
  │   │   │   ├── __init__.cpython-311.pyc
  │   │   │   └── settings.cpython-311.pyc
  │   │   ├── __init__.py
  │   │   └── settings.py
  │   ├── logs
  │   │   └── ai_service_2025-12-13.log
  │   ├── tests
  │   │   ├── logs
  │   │   │   └── ai_service_2025-12-13.log
  │   │   ├── __init__.py
  │   │   ├── test_ai_services.py
  │   │   └── test_basic.py
  │   ├── utils
  │   │   ├── __pycache__
  │   │   │   ├── __init__.cpython-311.pyc
  │   │   │   ├── database.cpython-311.pyc
  │   │   │   └── logger.cpython-311.pyc
  │   │   ├── __init__.py
  │   │   ├── database.py
  │   │   └── logger.py
  │   ├── workers
  │   │   ├── logs
  │   │   │   └── ai_service_2025-12-13.log
  │   │   ├── __init__.py
  │   │   └── queue_worker.py
  │   ├── .env
  │   ├── .gitignore
  │   ├── main.py
  │   ├── requirements.txt
  │   └── run_server.py
  │
  ├── index.html
  ├── quick_test.php
  ├── test_api_simple.php
  └── test_integration.php


🚀 Использование
1. Базовое преобразование текста
// Отправка текста на обработку
const response = await fetch('/api/ai/gigachat', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/json',
        'Authorization': `Bearer ${token}`
    },
    body: JSON.stringify({
        message: 'Ваш текст для обработки',
        settings: {
            contentStyle: 'casual',
            targetPlatform: 'vk',
            generateVariants: true,
            autoHashtags: true
        }
    })
});
2. Настройка стилей
const styles = {
    'neutral': 'Нейтральный стиль',
    'formal': 'Официальный/деловой',
    'casual': 'Разговорный',
    'advertising': 'Рекламный',
    'humorous': 'Юмористический',
    'professional': 'Профессиональный'
};
3. Платформо-ориентированная оптимизация
const platforms = {
    'vk': 'ВКонтакте - до 15,000 символов',
    'telegram': 'Telegram - оптимальная разметка',
    'instagram': 'Instagram - хештеги и эмодзи',
    'tiktok': 'TikTok - короткие цепляющие тексты'
};



📊 API Reference

POST /api/ai/gigachat

Основной endpoint для обработки контента

Request:
{
    "message": "Текст для обработки",
    "settings": {
        "contentStyle": "casual",
        "targetPlatform": "vk",
        "creativityLevel": 0.7,
        "generateVariants": true,
        "autoHashtags": true,
        "transformText": true
    }
}
Response:    
{
    "success": true,
    "response": "Обработанный текст от ГигаЧат",
    "provider": "gigachat",
    "timestamp": 1699123456,
    "usage": {
        "input_tokens": 150,
        "output_tokens": 200,
        "total_tokens": 350
    }
}


⚙️ Конфигурация
Настройки ГигаЧат
return [
    'api_key' => $_ENV['GIGACHAT_API_KEY'],
    'base_url' => 'https://gigachat.devices.sberbank.ru/api/v1',
    'model' => 'GigaChat-Pro',
    'max_tokens' => 2000,
    'temperature_range' => [0.1, 1.0],
    'timeout' => 30,
    'retry_attempts' => 3
];

Лимиты и ограничения
// Лимиты API
const LIMITS = [
    'max_input_length' => 8000,    // символов
    'max_output_length' => 2000,   // символов
    'rate_limit' => 100,           // запросов в час
    'concurrent_requests' => 5      // одновременных запросов
];

🎨 Кастомизация UI
Изменение цветовой схемы ГигаЧат
:root {
    --gigachat-primary: #FF6B35;
    --gigachat-secondary: #F7931E;
    --gigachat-gradient: linear-gradient(135deg, #FF6B35, #F7931E);
}

.gigachat-theme {
    --primary-color: var(--gigachat-primary);
    --secondary-color: var(--gigachat-secondary);
    --accent-gradient: var(--gigachat-gradient);
}

🔐 Безопасность

Аутентификация
// Получение токена
const token = localStorage.getItem('auth_token');

// Проверка валидности
if (!token || isTokenExpired(token)) {
    redirectToLogin();
}

Валидация входных данных
function validateInput($data) {
    // Проверка длины текста
    if (strlen($data['message']) > 8000) {
        throw new Exception('Текст слишком длинный');
    }
    
    // Фильтрация опасного контента
    $data['message'] = strip_tags($data['message']);
    
    // Проверка настроек
    $allowedStyles = ['neutral', 'formal', 'casual', 'advertising'];
    if (!in_array($data['settings']['contentStyle'], $allowedStyles)) {
        $data['settings']['contentStyle'] = 'neutral';
    }
    
    return $data;
}

📈 Мониторинг и логирование
Логирование API запросов
function logApiRequest($endpoint, $data, $response) {
    $log = [
        'timestamp' => date('Y-m-d H:i:s'),
        'endpoint' => $endpoint,
        'user_id' => $_SESSION['user_id'] ?? null,
        'input_length' => strlen($data['message']),
        'output_length' => strlen($response),
        'success' => true
    ];
    
    file_put_contents('logs/api.log', json_encode($log) . "\n", FILE_APPEND);
}

Метрики использования
// Отслеживание использования
class UsageTracker {
    static trackGeneration(inputLength, outputLength, processingTime) {
        fetch('/api/analytics/track', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                event: 'content_generation',
                input_length: inputLength,
                output_length: outputLength,
                processing_time: processingTime,
                provider: 'gigachat'
            })
        });
    }
}

🔄 Обновления и миграции
Обновление до новой версии
# Резервная копия
cp -r . ../ai-assistant-backup-$(date +%Y%m%d)

# Получение обновлений
git pull origin main

# Миграция конфигурации (если требуется)
php scripts/migrate-config.php

🤖 AI Content Assistant - ГигаЧат Integration

Мощный помощник для создания и преобразования контента с использованием российского ИИ ГигаЧат Pro от Сбера.


ГигаЧат Integration
PHP
JavaScript
Status


🌟 Особенности

🧠 ГигаЧат Pro Integration

Полная интеграция с ГигаЧат Pro API через GigaChatProvider
Российский ИИ - соответствие требованиям импортозамещения
Высокое качество генерации текста на русском языке
Безопасность данных - все данные остаются в России
Гибридная архитектура - поддержка множественных AI провайдеров

✨ Функциональность

📝 Преобразование текста - улучшение, переписывание, стилизация
🎨 Множественные варианты - создание нескольких версий контента
#️⃣ Автоматические хештеги - умное добавление релевантных тегов
🎭 Стили контента - от официального до юмористического
📱 Адаптация под платформы - ВК, Telegram
🔐 Система аутентификации - JWT + OAuth
📊 Административная панель - мониторинг и управление

🚀 Установка и настройка

1. Системные требования

PHP >= 8.0
MySQL >= 5.7
cURL, JSON, OpenSSL расширения
Python >= 3.8 (опционально)

2. Клонирование и настройка

# Клонируем проект
git clone https://github.com/your-username/ai-content-assistant.git
cd ai-content-assistant

# Создаем конфигурацию
cp assets/php/config/config.php.example assets/php/config/config.php

3. Настройка базы данных

-- Импорт схемы
mysql -u username -p database_name < assets/database/schema.sql
mysql -u username -p database_name < assets/database/create_ai_logs_table.sql

4. Конфигурация окружения

assets/php/config/config.php

<?php
return [
    'database' => [
        'host' => 'localhost',
        'name' => 'your_database',
        'user' => 'your_user',
        'password' => 'your_password'
    ],
    'jwt' => [
        'secret' => 'your_jwt_secret_key',
        'expiry' => 3600
    ],
    'oauth' => [
        'google' => [
            'client_id' => 'your_google_client_id',
            'client_secret' => 'your_google_client_secret'
        ],
        'vk' => [
            'app_id' => 'your_vk_app_id',
            'secret' => 'your_vk_secret'
        ]
    ]
];

assets/php/config/ai_config.php

<?php
return [
    'gigachat' => [
        'api_key' => 'your_gigachat_api_key',
        'base_url' => 'https://gigachat.devices.sberbank.ru/api/v1',
        'model' => 'GigaChat-Pro',
        'timeout' => 30,
        'max_tokens' => 2000
    ],
    'dalle' => [
        'api_key' => 'your_openai_api_key',
        'model' => 'dall-e-3'
    ],
    'limits' => [
        'max_input_length' => 8000,
        'rate_limit_per_hour' => 100,
        'concurrent_requests' => 5
    ]
];

📊 API Endpoints
AI Сервисы
POST /assets/php/api/ai-handler.php
Основной обработчик AI запросов

{
    "action": "process_text",
    "provider": "gigachat",
    "message": "Текст для обработки",
    "settings": {
        "style": "casual",
        "platform": "vk",
        "creativity": 0.7
    }
}
GET /assets/php/api/providers.php
Получение статуса AI провайдеров
{
    "gigachat": {
        "available": true,
        "model": "GigaChat-Pro",
        "usage": "50/100"
    },
    "dalle": {
        "available": true,
        "model": "DALL-E 3"
    }
}

// Регистрация
{
    "action": "register",
    "email": "user@example.com",
    "password": "password123",
    "name": "User Name"
}

// Вход
{
    "action": "login",
    "email": "user@example.com",
    "password": "password123"
}

// OAuth вход
{
    "action": "oauth_login",
    "provider": "google|vk",
    "token": "oauth_access_token"
}

GET/POST /assets/php/api/user-actions.php

Действия пользователя


// Получение профиля
GET ?action=profile

// Обновление настроек
POST {
    "action": "update_settings",
    "ai_preferences": {
        "default_provider": "gigachat",
        "default_style": "casual"
    }
}

История и логи

GET /assets/php/api/history.php

// Получение истории AI запросов
GET ?user_id=123&limit=20&offset=0

// Ответ
{
    "success": true,
    "data": [
        {
            "id": 1,
            "provider": "gigachat",
            "input": "Исходный текст",
            "output": "Обработанный текст",
            "created_at": "2024-01-15T10:30:00Z"
        }
    ]
}

💻 Использование AI провайдеров

ГигаЧат Provider

assets/php/services/ai_providers/GigaChatProvider.php

class GigaChatProvider implements AIProviderInterface {
    public function processText($message, $settings = []) {
        $payload = [
            'model' => 'GigaChat-Pro',
            'messages' => [
                [
                    'role' => 'user',
                    'content' => $this->buildPrompt($message, $settings)
                ]
            ],
            'temperature' => $settings['creativity'] ?? 0.7,
            'max_tokens' => 2000
        ];
        
        return $this->makeRequest('/chat/completions', $payload);
    }
    
    private function buildPrompt($message, $settings) {
        $prompt = "Ты — эксперт по созданию контента.\n\n";
        
        if (isset($settings['style'])) {
            $prompt .= "Стиль: {$this->getStyleDescription($settings['style'])}\n";
        }
        
        if (isset($settings['platform'])) {
            $prompt .= "Платформа: {$settings['platform']}\n";
        }
        
        $prompt .= "\nТекст для обработки:\n{$message}\n\nОтвет:";
        
        return $prompt;
    }
}

Гибридный AI Handler

assets/php/services/HybridAIHandler.php

class HybridAIHandler {
    private $providers = [];
    
    public function __construct() {
        $this->providers['gigachat'] = new GigaChatProvider();
        $this->providers['dalle'] = new DalleProvider();
    }
    
    public function processContent($request) {
        $provider = $request['provider'] ?? 'gigachat';
        
        if (!isset($this->providers[$provider])) {
            throw new Exception("Provider {$provider} not available");
        }
        
        // Проверяем лимиты
        $this->checkRateLimits($request['user_id'], $provider);
        
        // Обрабатываем контент
        $result = $this->providers[$provider]->processText(
            $request['message'],
            $request['settings'] ?? []
        );
        
        // Логируем результат
        $this->logRequest($request, $result, $provider);
        
        return $result;
    }
}

🎨 Фронтенд интеграция

Основной AI клиент

assets/js/ai-services.js

class AIServices {
    constructor() {
        this.apiBase = '/assets/php/api';
        this.currentProvider = 'gigachat';
        this.init();
    }
    
    async processContent() {
        const content = this.gatherContent();
        const settings = this.getProcessingSettings();
        
        try {
            const response = await fetch(`${this.apiBase}/ai-handler.php`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Authorization': `Bearer ${this.getToken()}`
                },
                body: JSON.stringify({
                    action: 'process_text',
                    provider: this.currentProvider,
                    message: content.text,
                    settings: settings
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.displayResults(data.result);
            } else {
                this.showError(data.message);
            }
        } catch (error) {
            this.showError('Ошибка соединения с AI сервисом');
        }
    }
    
    async checkProvidersStatus() {
        try {
            const response = await fetch(`${this.apiBase}/providers.php`);
            const data = await response.json();
            this.updateProviderStatus(data);
        } catch (error) {
            console.error('Ошибка проверки провайдеров:', error);
        }
    }
}

Аутентификация

assets/js/auth.js

class AuthManager {
    constructor() {
        this.token = localStorage.getItem('auth_token');
        this.checkAuthStatus();
    }
    
    async login(email, password) {
        try {
            const response = await fetch('/assets/php/api/auth.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'login',
                    email: email,
                    password: password
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.setToken(data.token);
                this.redirectToDashboard();
            } else {
                throw new Error(data.message);
            }
        } catch (error) {
            this.showError(error.message);
        }
    }
    
    async oauthLogin(provider, token) {
        try {
            const response = await fetch('/assets/php/api/auth.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'oauth_login',
                    provider: provider,
                    token: token
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.setToken(data.token);
                this.redirectToDashboard();
            }
        } catch (error) {
            this.showError('Ошибка OAuth аутентификации');
        }
    }
}

🔧 Конфигурация и развертывание

Apache/Nginx конфигурация

.htaccess (Apache)
RewriteEngine On

# API маршруты
RewriteRule ^api/(.*)$ assets/php/api/$1 [QSA,L]

# Админ панель
RewriteRule ^admin/?$ assets/php/admin/admin-panel.php [QSA,L]

# CORS заголовки
Header always set Access-Control-Allow-Origin "*"
Header always set Access-Control-Allow-Methods "GET, POST, OPTIONS, PUT, DELETE"
Header always set Access-Control-Allow-Headers "Content-Type, Authorization, X-Requested-With"

# Безопасность
Header always set X-Content-Type-Options nosniff
Header always set X-Frame-Options DENY
Header always set X-XSS-Protection "1; mode=block"

# Кэширование статических файлов
<IfModule mod_expires.c>
    ExpiresActive On
    ExpiresByType text/css "access plus 1 month"
    ExpiresByType application/javascript "access plus 1 month"
    ExpiresByType image/png "access plus 1 year"
    ExpiresByType image/jpg "access plus 1 year"
    ExpiresByType image/jpeg "access plus 1 year"
</IfModule>

# Защита конфиденциальных файлов
<Files "*.sql">
    Order allow,deny
    Deny from all
</Files>

<Files "config.php">
    Order allow,deny
    Deny from all
</Files>

Nginx конфигурация
server {
    listen 80;
    server_name your-domain.com;
    root /path/to/ai-content-assistant;
    index index.html index.php;

    # API маршруты
    location /api/ {
        try_files $uri $uri/ /assets/php/api/$1$is_args$args;
    }

    # Админ панель
    location /admin {
        try_files $uri /assets/php/admin/admin-panel.php;
    }

    # PHP обработка
    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.0-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }

    # Статические файлы
    location ~* \.(css|js|png|jpg|jpeg|gif|ico|svg)$ {
        expires 1y;
        add_header Cache-Control "public, immutable";
    }

    # Защита конфиденциальных файлов
    location ~* \.(sql|log)$ {
        deny all;
    }

    # CORS заголовки
    add_header Access-Control-Allow-Origin *;
    add_header Access-Control-Allow-Methods "GET, POST, OPTIONS, PUT, DELETE";
    add_header Access-Control-Allow-Headers "Content-Type, Authorization";
}

🗄️ База данных

Основные таблицы

users (assets/database/schema.sql)

CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    email VARCHAR(255) UNIQUE NOT NULL,
    password_hash VARCHAR(255),
    name VARCHAR(255) NOT NULL,
    oauth_provider ENUM('local', 'google', 'vk') DEFAULT 'local',
    oauth_id VARCHAR(255),
    ai_preferences JSON,
    usage_limits JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    is_active BOOLEAN DEFAULT TRUE
);

ai_logs (assets/database/create_ai_logs_table.sql)

CREATE TABLE ai_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    provider ENUM('gigachat', 'dalle', 'hybrid') NOT NULL,
    action VARCHAR(100) NOT NULL,
    input_text TEXT,
    output_text TEXT,
    settings JSON,
    tokens_used INT DEFAULT 0,
    processing_time DECIMAL(8,3),
    status ENUM('success', 'error', 'timeout') DEFAULT 'success',
    error_message TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_provider (user_id, provider),
    INDEX idx_created_at (created_at)
);

user_sessions

CREATE TABLE user_sessions (
    id VARCHAR(255) PRIMARY KEY,
    user_id INT NOT NULL,
    token_hash VARCHAR(255) NOT NULL,
    expires_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ip_address VARCHAR(45),
    user_agent TEXT,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_expires (user_id, expires_at)
);

🧪 Тестирование

Быстрый тест API

assets/quick_test.php

<?php
require_once 'php/config/config.php';
require_once 'php/services/ai_providers/GigaChatProvider.php';

echo "=== AI Content Assistant Quick Test ===\n";

// Тест подключения к базе данных
try {
    $pdo = new PDO(
        "mysql:host={$config['database']['host']};dbname={$config['database']['name']}",
        $config['database']['user'],
        $config['database']['password']
    );
    echo "✅ Database connection: OK\n";
} catch (PDOException $e) {
    echo "❌ Database connection: FAILED - " . $e->getMessage() . "\n";
}

// Тест ГигаЧат провайдера
try {
    $gigachat = new GigaChatProvider();
    $status = $gigachat->checkStatus();
    echo $status['available'] ? "✅ GigaChat: OK\n" : "❌ GigaChat: UNAVAILABLE\n";
} catch (Exception $e) {
    echo "❌ GigaChat: ERROR - " . $e->getMessage() . "\n";
}

// Тест обработки текста
try {
    $testText = "Привет! Это тестовое сообщение для AI.";
    $result = $gigachat->processText($testText, ['style' => 'casual']);
    echo "✅ Text processing: OK\n";
    echo "📝 Result: " . substr($result, 0, 100) . "...\n";
} catch (Exception $e) {
    echo "❌ Text processing: FAILED - " . $e->getMessage() . "\n";
}

echo "\n=== Test completed ===\n";
?>

Интеграционные тесты

assets/test_integration.php
Интеграционные тесты

assets/test_integration.php

<?php
require_once 'php/controllers/AuthController.php';
require_once 'php/services/HybridAIHandler.php';

class IntegrationTest {
    private $authController;
    private $aiHandler;
    
    public function __construct() {
        $this->authController = new AuthController();
        $this->aiHandler = new HybridAIHandler();
    }
    
    public function runTests() {
        echo "🧪 Running Integration Tests...\n\n";
        
        $this->testUserRegistration();
        $this->testUserLogin();
        $this->testAIProcessing();
        $this->testHistory();
        
        echo "\n✅ All tests completed!\n";
    }
    
    private function testUserRegistration() {
        echo "Testing user registration...\n";
        try {
            $result = $this->authController->register([
                'email' => 'test@example.com',
                'password' => 'test123',
                'name' => 'Test User'
            ]);
            echo $result['success'] ? "✅ Registration: OK\n" : "❌ Registration: FAILED\n";
        } catch (Exception $e) {
            echo "❌ Registration: ERROR - " . $e->getMessage() . "\n";
        }
    }
    
    private function testAIProcessing() {
        echo "Testing AI processing...\n";
        try {
            $request = [
                'user_id' => 1,
                'provider' => 'gigachat',
                'message' => 'Преобразуй этот текст для поста в ВК',
                'settings' => [
                    'style' => 'casual',
                    'platform' => 'vk',
                    'creativity' => 0.7
                ]
            ];
            
            $result = $this->aiHandler->processContent($request);
            echo "✅ AI Processing: OK\n";
            echo "📝 Sample output: " . substr($result['content'], 0, 50) . "...\n";
        } catch (Exception $e) {
            echo "❌ AI Processing: ERROR - " . $e->getMessage() . "\n";
        }
    }
    
    private function testHistory() {
        echo "Testing history retrieval...\n";
        try {
            $history = $this->aiHandler->getUserHistory(1, 5);
            echo "✅ History: OK (" . count($history) . " records)\n";
        } catch (Exception $e) {
            echo "❌ History: ERROR - " . $e->getMessage() . "\n";
        }
    }
}

$test = new IntegrationTest();
$test->runTests();
?>