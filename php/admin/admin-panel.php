<?php
require_once __DIR__ . '/../services/AuthMiddleware.php';
require_once __DIR__ . '/../controllers/UserController.php';
require_once __DIR__ . '/../utils/Logger.php';

// Проверяем авторизацию и права администратора
$authMiddleware = new AuthMiddleware();
$user = $authMiddleware->authenticate();

if (!$user || $user['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Доступ запрещен']);
    exit;
}

$userController = new UserController();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

try {
    switch ($method) {
        case 'GET':
            switch ($action) {
                case 'users':
                    $page = (int)($_GET['page'] ?? 1);
                    $limit = (int)($_GET['limit'] ?? 20);
                    $search = $_GET['search'] ?? '';
                    $role = $_GET['role'] ?? '';
                    
                    echo json_encode($userController->getUsers($page, $limit, $search, $role));
                    break;
                    
                case 'stats':
                    echo json_encode($userController->getAdminStats());
                    break;
                    
                case 'activity':
                    $userId = $_GET['user_id'] ?? null;
                    $limit = (int)($_GET['limit'] ?? 50);
                    
                    echo json_encode($userController->getActivityLogs($userId, $limit));
                    break;
                    
                case 'ai-usage':
                    $period = $_GET['period'] ?? '30d';
                    echo json_encode($userController->getAIUsageStats($period));
                    break;
                    
                default:
                    throw new Exception('Действие не найдено');
            }
            break;
            
        case 'POST':
            $input = json_decode(file_get_contents('php://input'), true);
            
            switch ($action) {
                case 'user':
                    echo json_encode($userController->createUser($input));
                    break;
                    
                case 'ban-user':
                    $userId = $input['user_id'];
                    $reason = $input['reason'] ?? '';
                    echo json_encode($userController->banUser($userId, $reason));
                    break;
                    
                case 'unban-user':
                    $userId = $input['user_id'];
                    echo json_encode($userController->unbanUser($userId));
                    break;
                    
                default:
                    throw new Exception('Действие не найдено');
            }
            break;
            
        case 'PUT':
            $input = json_decode(file_get_contents('php://input'), true);
            $userId = $input['user_id'];
            
            switch ($action) {
                case 'user-role':
                    $newRole = $input['role'];
                    echo json_encode($userController->updateUserRole($userId, $newRole));
                    break;
                    
                case 'user-status':
                    $isActive = $input['is_active'];
                    echo json_encode($userController->updateUserStatus($userId, $isActive));
                    break;
                    
                default:
                    throw new Exception('Действие не найдено');
            }
            break;
            
        case 'DELETE':
            switch ($action) {
                case 'user':
                    $userId = $_GET['user_id'];
                    echo json_encode($userController->deleteUser($userId));
                    break;
                    
                case 'cleanup-logs':
                    $days = (int)($_GET['days'] ?? 30);
                    echo json_encode($userController->cleanupLogs($days));
                    break;
                    
                default:
                    throw new Exception('Действие не найдено');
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