<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/HybridAIHandler.php';

try {
    $aiHandler = new HybridAIHandler($pdo);
    $providers = $aiHandler->getAllAvailableProviders();
    
    echo json_encode($providers, JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'providers' => []
    ], JSON_UNESCAPED_UNICODE);
}
?>