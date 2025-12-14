<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/HybridAIHandler.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        throw new Exception('Только GET запросы разрешены');
    }

    $sessionId = $_GET['session_id'] ?? null;
    $userId = $_GET['user_id'] ?? null;
    $limit = intval($_GET['limit'] ?? 50);
    
    if (!$sessionId && !$userId) {
        throw new Exception('Требуется session_id или user_id');
    }
    
    $aiHandler = new HybridAIHandler($pdo);
    
    if ($sessionId) {
        // Получение истории конкретной сессии
        $result = $aiHandler->getChatHistory($sessionId, $limit);
    } else {
        // Получение всех сессий пользователя
        $result = $aiHandler->getUserSessions($userId, $limit);
    }
    
    echo json_encode($result, JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'history' => [],
        'sessions' => []
    ], JSON_UNESCAPED_UNICODE);
}
?>