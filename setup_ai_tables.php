<?php
require_once 'assets/php/config/database.php';

try {
    $database = new Database();
    $pdo = $database->getConnection();
    
    echo "🚀 Создание таблиц для AI...\n\n";
    
    // Читаем SQL файл
    $sql = file_get_contents(__DIR__ . '/assets/database/create_ai_logs_table.sql');
    
    // Выполняем каждую команду отдельно
    $queries = array_filter(array_map('trim', explode(';', $sql)));
    
    foreach ($queries as $query) {
        if (!empty($query)) {
            $pdo->exec($query);
            echo "✅ Выполнено: " . substr($query, 0, 50) . "...\n";
        }
    }
    
    echo "\n🎉 Таблицы созданы успешно!\n";
    echo "📋 Теперь настройте .env файл с API ключами\n";
    
} catch (Exception $e) {
    echo "❌ Ошибка: " . $e->getMessage() . "\n";
}
?>