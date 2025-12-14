<?php
require_once __DIR__ . '/../services/AuthMiddleware.php';
require_once __DIR__ . '/../controllers/AIController.php';


$authMiddleware = new AuthMiddleware();
$user = $authMiddleware->authenticate();

if (!$user) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Требуется авторизация']);
    exit;
}


$method = $_SERVER['REQUEST_METHOD'];
$path = trim($_SERVER['PATH_INFO'] ?? $_GET['action'] ?? '', '/');

$aiController = new AIController();

try {
    switch ($method) {
        case 'GET':
            switch ($path) {
                case 'models':
                    $provider = $_GET['provider'] ?? 'gigachat';
                    echo json_encode($aiController->getAvailableModels($provider));
                    break;
                    
                case 'chat/sessions':
                    echo json_encode($aiController->getChatSessions($user['id']));
                    break;
                    
                case 'templates':
                    $category = $_GET['category'] ?? null;
                    echo json_encode($aiController->getPromptTemplates($user['id'], $category));
                    break;
                    
                case 'images':
                    $limit = (int)($_GET['limit'] ?? 20);
                    $offset = (int)($_GET['offset'] ?? 0);
                    echo json_encode($aiController->getUserImages($user['id'], $limit, $offset));
                    break;
                    
                case 'usage/stats':
                    $period = $_GET['period'] ?? '30d';
                    echo json_encode($aiController->getUsageStats($user['id'], $period));
                    break;
                    
                default:
                    throw new Exception('Метод не найден');
            }
            break;
            
        case 'POST':
            $input = json_decode(file_get_contents('php://input'), true);
            
            switch ($path) {
                case 'chat':
                    echo json_encode($aiController->processChat(
                        $user['id'],
                        $input['messages'] ?? [],
                        $input['provider'] ?? 'gigachat',
                        $input['model'] ?? null,
                        $input['session_id'] ?? null
                    ));
                    break;
                    
                case 'generate-image':
                    echo json_encode($aiController->generateImage(
                        $user['id'],
                        $input['prompt'],
                        $input['provider'] ?? 'dalle',
                        $input['style'] ?? 'realistic',
                        $input['size'] ?? '1024x1024'
                    ));
                    break;
                    
                case 'analyze-text':
                    echo json_encode($aiController->analyzeText(
                        $user['id'],
                        $input['text'],
                        $input['analysis_type'] ?? 'general',
                        $input['provider'] ?? 'gigachat'
                    ));
                    break;
                    
                case 'chat/session':
                    echo json_encode($aiController->createChatSession(
                        $user['id'],
                        $input['title'] ?? 'Новый чат',
                        $input['provider'] ?? 'gigachat',
                        $input['system_prompt'] ?? null
                    ));
                    break;
                    
                case 'templates':
                    echo json_encode($aiController->createPromptTemplate(
                        $user['id'],
                        $input['name'],
                        $input['description'] ?? '',
                        $input['prompt_template'],
                        $input['category'] ?? 'general',
                        $input['tags'] ?? [],
                        $input['is_public'] ?? false
                    ));
                    break;
                    
                default:
                    throw new Exception('Метод не найден');
            }
            break;
            
        case 'PUT':
            $input = json_decode(file_get_contents('php://input'), true);
            $pathParts = explode('/', $path);
            
            switch ($pathParts[0]) {
                case 'chat':
                    if (isset($pathParts[2]) && $pathParts[2] === 'session') {
                        $sessionId = $pathParts[1];
                        echo json_encode($aiController->updateChatSession(
                            $user['id'],
                            $sessionId,
                            $input
                        ));
                    }
                    break;
                    
                case 'templates':
                    $templateId = $pathParts[1];
                    echo json_encode($aiController->updatePromptTemplate(
                        $user['id'],
                        $templateId,
                        $input
                    ));
                    break;
                    
                default:
                    throw new Exception('Метод не найден');
            }
            break;
            
        case 'DELETE':
            $pathParts = explode('/', $path);
            
            switch ($pathParts[0]) {
                case 'chat':
                    if (isset($pathParts[2]) && $pathParts[2] === 'session') {
                        $sessionId = $pathParts[1];
                        echo json_encode($aiController->deleteChatSession($user['id'], $sessionId));
                    }
                    break;
                    
                case 'templates':
                    $templateId = $pathParts[1];
                    echo json_encode($aiController->deletePromptTemplate($user['id'], $templateId));
                    break;
                    
                case 'images':
                    $imageId = $pathParts[1];
                    echo json_encode($aiController->deleteGeneratedImage($user['id'], $imageId));
                    break;
                    
                default:
                    throw new Exception('Метод не найден');
            }
            break;
            
        default:
            throw new Exception('Метод не поддерживается');
    }
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>