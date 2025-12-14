-- ✅ Таблица для логирования AI запросов
CREATE TABLE IF NOT EXISTS ai_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    action VARCHAR(50) NOT NULL,
    provider VARCHAR(20) NULL,
    type ENUM('text', 'image', 'analysis', 'chat') DEFAULT 'text',
    details JSON NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    INDEX idx_user_date (user_id, created_at),
    INDEX idx_provider (provider),
    INDEX idx_action (action)
    
    -- FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL -- раскомментируйте если есть таблица users
);

-- ✅ Также можно добавить таблицу для usage логов
CREATE TABLE IF NOT EXISTS ai_usage_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    provider VARCHAR(20) NOT NULL,
    type ENUM('text', 'image') DEFAULT 'text',
    input_text TEXT NULL,
    output_text TEXT NULL,
    tokens_used INT DEFAULT 0,
    cost DECIMAL(10,6) DEFAULT 0.000000,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    INDEX idx_user_provider (user_id, provider),
    INDEX idx_created_at (created_at)
);