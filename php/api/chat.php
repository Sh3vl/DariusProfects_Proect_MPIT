<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/HybridAIHandler.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Только POST запросы разрешены');
    }

    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input || !isset($input['message'])) {
        throw new Exception('Сообщение не может быть пустым');
    }

    $message = trim($input['message']);
    $provider = $input['provider'] ?? null;
    $sessionId = $input['session_id'] ?? null;
    $userId = $input['user_id'] ?? 1;
    
    if (empty($message)) {
        throw new Exception('Сообщение не может быть пустым');
    }

    // Инициализация гибридного AI handler
    $aiHandler = new HybridAIHandler($pdo);
    
    // Отправка сообщения
    $result = $aiHandler->sendMessage($message, $provider, $sessionId, $userId);
    
    // Добавляем информацию о запросе
    $result['request_info'] = [
        'timestamp' => date('Y-m-d H:i:s'),
        'user_id' => $userId,
        'message_length' => strlen($message),
        'provider_requested' => $provider
    ];

    echo json_encode($result, JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'response' => 'Произошла ошибка при обработке запроса.'
    ], JSON_UNESCAPED_UNICODE);
}
?>