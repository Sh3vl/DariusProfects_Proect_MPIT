<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/HybridAIHandler.php';

try {
    $aiHandler = new HybridAIHandler($pdo);
    $health = $aiHandler->getSystemHealth();
    
    // Добавляем информацию о PHP окружении
    $health['environment'] = [
        'php_version' => PHP_VERSION,
        'memory_limit' => ini_get('memory_limit'),
        'max_execution_time' => ini_get('max_execution_time'),
        'upload_max_filesize' => ini_get('upload_max_filesize'),
        'server_time' => date('Y-m-d H:i:s'),
        'timezone' => date_default_timezone_get()
    ];
    
    // Проверяем подключение к базе данных
    try {
        $pdo->query("SELECT 1")->fetchColumn();
        $health['database'] = [
            'status' => 'connected',
            'driver' => $pdo->getAttribute(PDO::ATTR_DRIVER_NAME),
            'server_version' => $pdo->getAttribute(PDO::ATTR_SERVER_VERSION)
        ];
    } catch (Exception $e) {
        $health['database'] = [
            'status' => 'error',
            'error' => $e->getMessage()
        ];
    }
    
    // HTTP статус в зависимости от общего состояния
    $httpStatus = match($health['overall_status']) {
        'excellent', 'good' => 200,
        'limited' => 206,
        'down' => 503,
        default => 500
    };
    
    http_response_code($httpStatus);
    echo json_encode($health, JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'overall_status' => 'error'
    ], JSON_UNESCAPED_UNICODE);
}
?>