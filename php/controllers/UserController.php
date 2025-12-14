<?php

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/User.php';

class UserController extends BaseController {
    private $userModel;
    
    public function __construct() {
        parent::__construct();
        $this->userModel = new User();
    }
    
    public function index() {
        try {
            $this->requireRole(['admin', 'moderator']);
            
            $page = (int)($_GET['page'] ?? 1);
            $perPage = min((int)($_GET['per_page'] ?? 20), 100);
            $search = $_GET['search'] ?? '';
            $status = $_GET['status'] ?? '';
            $role = $_GET['role'] ?? '';
            $sortBy = $_GET['sort_by'] ?? 'id';
            $sortDirection = $_GET['sort_direction'] ?? 'desc';
            
            // Построение запроса
            $whereConditions = ['1=1'];
            $params = [];
            
            if (!empty($search)) {
                $whereConditions[] = '(name LIKE :search OR email LIKE :search)';
                $params['search'] = "%$search%";
            }
            
            if (!empty($status)) {
                $whereConditions[] = 'status = :status';
                $params['status'] = $status;
            }
            
            if (!empty($role)) {
                $whereConditions[] = 'role = :role';
                $params['role'] = $role;
            }
            
            $whereClause = implode(' AND ', $whereConditions);
            
            $query = "SELECT id, name, email, role, status, is_verified, two_factor_enabled, 
                             last_login_at, created_at 
                      FROM users 
                      WHERE $whereClause 
                      ORDER BY $sortBy $sortDirection";
            
            $result = $this->paginate($query, $params, $page, $perPage);
            
            $this->successResponse($result);
            
        } catch (Exception $e) {
            $this->handleException($e, 'Ошибка получения списка пользователей');
        }
    }
    
    public function show($userId) {
        try {
            $this->requireAuth();
            
            $currentUser = $this->getCurrentUser();
            
            // Проверяем права доступа
            if ($currentUser['id'] != $userId && !in_array($currentUser['role'], ['admin', 'moderator'])) {
                $this->forbiddenResponse('Недостаточно прав для просмотра данного профиля');
            }
            
            $user = $this->userModel->findById($userId);
            
            if (!$user) {
                $this->notFoundResponse('Пользователь не найден');
            }
            
            // Получаем дополнительную статистику для админов
            if (in_array($currentUser['role'], ['admin', 'moderator'])) {
                $stats = $this->userModel->getStats($userId);
                $user['stats'] = $stats;
                $user['social_accounts'] = $this->getUserSocialAccounts($userId);
                $user['recent_activities'] = $this->getRecentActivities($userId);
            }
            
            $user = $this->sanitizeUser($user);
            
            $this->successResponse($user);
            
        } catch (Exception $e) {
            $this->handleException($e, 'Ошибка получения данных пользователя');
        }
    }
    
    public function create() {
        try {
            $this->requireRole(['admin']);
            
            $data = $this->validateRequest([
                'name' => 'required|min:2|max:50',
                'email' => 'required|email|unique:users',
                'password' => 'required|password|min:8',
                'role' => 'required|in:user,moderator,admin',
                'status' => 'in:active,inactive,banned',
                'phone' => 'phone'
            ]);
            
            $userId = $this->userModel->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => $data['role'],
                'status' => $data['status'] ?? 'active',
                'phone' => $data['phone'] ?? null,
                'is_verified' => true // Админ создает уже подтвержденных пользователей
            ]);
            
            $user = $this->userModel->findById($userId);
            
            $this->logActivity('user_created', [
                'created_user_id' => $userId,
                'created_user_email' => $user['email']
            ]);
            
            $this->successResponse($this->sanitizeUser($user), 'Пользователь создан успешно');
            
        } catch (Exception $e) {
            $this->handleException($e, 'Ошибка создания пользователя');
        }
    }
    
    public function update($userId) {
        try {
            $this->requireAuth();
            
            $currentUser = $this->getCurrentUser();
            
            // Проверяем права доступа
            if ($currentUser['id'] != $userId && !in_array($currentUser['role'], ['admin', 'moderator'])) {
                $this->forbiddenResponse('Недостаточно прав для редактирования данного профиля');
            }
            
            $user = $this->userModel->findById($userId);
            
            if (!$user) {
                $this->notFoundResponse('Пользователь не найден');
            }
            
            // Определяем разрешенные поля в зависимости от роли
            $allowedFields = ['name', 'phone'];
            
            if (in_array($currentUser['role'], ['admin', 'moderator'])) {
                $allowedFields = array_merge($allowedFields, ['email', 'role', 'status']);
                
                // Модератор не может изменять роль админа
                if ($currentUser['role'] === 'moderator' && $user['role'] === 'admin') {
                    $allowedFields = array_diff($allowedFields, ['role', 'status']);
                }
            }
            
            $rules = [
                'name' => 'min:2|max:50',
                'phone' => 'phone'
            ];
            
            if (in_array('email', $allowedFields)) {
                $rules['email'] = 'email';
            }
            
            if (in_array('role', $allowedFields)) {
                $rules['role'] = 'in:user,moderator,admin';
            }
            
            if (in_array('status', $allowedFields)) {
                $rules['status'] = 'in:active,inactive,banned';
            }
            
            $data = $this->validateRequest($rules);
            $updateData = $this->getFilteredData($data, $allowedFields);
            
            // Проверяем уникальность email если он изменяется
            if (isset($updateData['email']) && $updateData['email'] !== $user['email']) {
                $existingUser = $this->userModel->findByEmail($updateData['email']);
                if ($existingUser) {
                    $this->errorResponse('Пользователь с таким email уже существует', 409);
                }
                
                // Если email изменяется, снимаем подтверждение
                $updateData['is_verified'] = false;
                $updateData['verification_token'] = bin2hex(random_bytes(32));
                
                // Отправляем письмо с подтверждением на новый email
                try {
                    $this->sendEmail(
                        $updateData['email'],
                        'Подтверждение нового email адреса',
                        $this->getEmailVerificationTemplate($updateData['verification_token'])
                    );
                } catch (Exception $e) {
                    $this->logger->error('Email verification sending failed', [
                        'email' => $updateData['email'],
                        'error' => $e->getMessage()
                    ]);
                }
            }
            
            $this->userModel->updateProfile($userId, $updateData);
            
            $updatedUser = $this->userModel->findById($userId);
            
            $this->logActivity('user_updated', [
                'updated_user_id' => $userId,
                'updated_fields' => array_keys($updateData)
            ]);
            
            $this->successResponse($this->sanitizeUser($updatedUser), 'Профиль обновлен успешно');
            
        } catch (Exception $e) {
            $this->handleException($e, 'Ошибка обновления профиля');
        }
    }
    
    public function delete($userId) {
        try {
            $this->requireRole(['admin']);
            
            $user = $this->userModel->findById($userId);
            
            if (!$user) {
                $this->notFoundResponse('Пользователь не найден');
            }
            
            $currentUser = $this->getCurrentUser();
            
            // Нельзя удалить самого себя
            if ($currentUser['id'] == $userId) {
                $this->errorResponse('Нельзя удалить собственный аккаунт');
            }
            
            // Мягкое удаление - меняем статус
            $this->userModel->updateProfile($userId, [
                'status' => 'deleted',
                'email' => 'deleted_' . time() . '_' . $user['email'],
                'deleted_at' => date('Y-m-d H:i:s')
            ]);
            
            $this->logActivity('user_deleted', [
                'deleted_user_id' => $userId,
                'deleted_user_email' => $user['email']
            ]);
            
            $this->successResponse(null, 'Пользователь удален успешно');
            
        } catch (Exception $e) {
            $this->handleException($e, 'Ошибка удаления пользователя');
        }
    }
    
    public function ban($userId) {
        try {
            $this->requireRole(['admin', 'moderator']);
            
            $data = $this->validateRequest([
                'reason' => 'required|min:3|max:255',
                'duration' => 'integer|min:1'
            ]);
            
            $user = $this->userModel->findById($userId);
            
            if (!$user) {
                $this->notFoundResponse('Пользователь не найден');
            }
            
            $currentUser = $this->getCurrentUser();
            
            // Модератор не может забанить админа
            if ($currentUser['role'] === 'moderator' && $user['role'] === 'admin') {
                $this->forbiddenResponse('Недостаточно прав для блокировки данного пользователя');
            }
            
            $banData = [
                'status' => 'banned',
                'ban_reason' => $data['reason'],
                'banned_at' => date('Y-m-d H:i:s'),
                'banned_by' => $currentUser['id']
            ];
            
            if (isset($data['duration'])) {
                $banData['ban_expires_at'] = date('Y-m-d H:i:s', time() + ($data['duration'] * 24 * 60 * 60));
            }
            
            $this->userModel->updateProfile($userId, $banData);
            
            $this->logActivity('user_banned', [
                'banned_user_id' => $userId,
                'banned_user_email' => $user['email'],
                'reason' => $data['reason'],
                'duration' => $data['duration'] ?? null
            ]);
            
            $this->successResponse(null, 'Пользователь заблокирован');
            
        } catch (Exception $e) {
            $this->handleException($e, 'Ошибка блокировки пользователя');
        }
    }
    
    public function unban($userId) {
        try {
            $this->requireRole(['admin', 'moderator']);
            
            $user = $this->userModel->findById($userId);
            
            if (!$user) {
                $this->notFoundResponse('Пользователь не найден');
            }
            
            if ($user['status'] !== 'banned') {
                $this->errorResponse('Пользователь не заблокирован');
            }
            
            $this->userModel->updateProfile($userId, [
                'status' => 'active',
                'ban_reason' => null,
                'banned_at' => null,
                'banned_by' => null,
                'ban_expires_at' => null
            ]);
            
            $this->logActivity('user_unbanned', [
                'unbanned_user_id' => $userId,
                'unbanned_user_email' => $user['email']
            ]);
            
            $this->successResponse(null, 'Блокировка пользователя снята');
            
        } catch (Exception $e) {
            $this->handleException($e, 'Ошибка снятия блокировки');
        }
    }
    
    public function uploadAvatar($userId) {
        try {
            $this->requireAuth();
            
            $currentUser = $this->getCurrentUser();
            
            // Проверяем права доступа
            if ($currentUser['id'] != $userId && !in_array($currentUser['role'], ['admin', 'moderator'])) {
                $this->forbiddenResponse('Недостаточно прав');
            }
            
            if (!isset($_FILES['avatar'])) {
                $this->errorResponse('Файл аватара не загружен');
            }
            
            $uploadOptions = [
                'allowed_types' => ['jpg', 'jpeg', 'png', 'gif'],
                'max_file_size' => 2 * 1024 * 1024, // 2MB
                'resize' => ['width' => 300, 'height' => 300],
                'prefix' => 'avatar_' . $userId
            ];
            
            $result = $this->handleFileUpload('avatar', $uploadOptions);
            
            // Удаляем старый аватар
            $user = $this->userModel->findById($userId);
            if ($user['avatar'] && file_exists($user['avatar'])) {
                unlink($user['avatar']);
            }
            
            // Создаем миниатюру
            $uploader = new FileUploader();
            $thumbnailPath = dirname($result['filepath']) . '/thumb_' . basename($result['filepath']);
            $uploader->createThumbnail($result['filepath'], $thumbnailPath, 150, 150);
            
            // Обновляем путь к аватару в БД
            $this->userModel->updateProfile($userId, [
                'avatar' => $result['filepath'],
                'avatar_thumbnail' => $thumbnailPath
            ]);
            
            $this->logActivity('avatar_uploaded', [
                'user_id' => $userId,
                'file_size' => $result['size']
            ]);
            
            $this->successResponse([
                'avatar_url' => $result['url'],
                'thumbnail_url' => str_replace(basename($result['url']), 'thumb_' . basename($result['url']), $result['url'])
            ], 'Аватар загружен успешно');
            
        } catch (Exception $e) {
            $this->handleException($e, 'Ошибка загрузки аватара');
        }
    }
    
    public function removeAvatar($userId) {
        try {
            $this->requireAuth();
            
            $currentUser = $this->getCurrentUser();
            
            if ($currentUser['id'] != $userId && !in_array($currentUser['role'], ['admin', 'moderator'])) {
                $this->forbiddenResponse('Недостаточно прав');
            }
            
            $user = $this->userModel->findById($userId);
            
            if (!$user) {
                $this->notFoundResponse('Пользователь не найден');
            }
            
            // Удаляем файлы аватара
            if ($user['avatar'] && file_exists($user['avatar'])) {
                unlink($user['avatar']);
            }
            
            if ($user['avatar_thumbnail'] && file_exists($user['avatar_thumbnail'])) {
                unlink($user['avatar_thumbnail']);
            }
            
            // Обновляем БД
            $this->userModel->updateProfile($userId, [
                'avatar' => null,
                'avatar_thumbnail' => null
            ]);
            
            $this->logActivity('avatar_removed', ['user_id' => $userId]);
            
            $this->successResponse(null, 'Аватар удален');
            
        } catch (Exception $e) {
            $this->handleException($e, 'Ошибка удаления аватара');
        }
    }
    
    public function getActivities($userId) {
        try {
            $this->requireAuth();
            
            $currentUser = $this->getCurrentUser();
            
            if ($currentUser['id'] != $userId && !in_array($currentUser['role'], ['admin', 'moderator'])) {
                $this->forbiddenResponse('Недостаточно прав');
            }
            
            $page = (int)($_GET['page'] ?? 1);
            $perPage = min((int)($_GET['per_page'] ?? 20), 50);
            
            $query = "SELECT action, details, ip_address, user_agent, created_at 
                     FROM user_activities 
                     WHERE user_id = :user_id 
                     ORDER BY created_at DESC";
            
            $result = $this->paginate($query, ['user_id' => $userId], $page, $perPage);
            
            $this->successResponse($result);
            
        } catch (Exception $e) {
            $this->handleException($e, 'Ошибка получения активности пользователя');
        }
    }
    
    public function getStats() {
        try {
            $this->requireRole(['admin', 'moderator']);
            
            $db = Database::getInstance();
            
            // Общая статистика
            $totalUsers = $db->fetch("SELECT COUNT(*) as count FROM users WHERE status != 'deleted'")['count'];
            $activeUsers = $db->fetch("SELECT COUNT(*) as count FROM users WHERE status = 'active'")['count'];
            $bannedUsers = $db->fetch("SELECT COUNT(*) as count FROM users WHERE status = 'banned'")['count'];
            $verifiedUsers = $db->fetch("SELECT COUNT(*) as count FROM users WHERE is_verified = 1 AND status != 'deleted'")['count'];
            $twoFactorUsers = $db->fetch("SELECT COUNT(*) as count FROM users WHERE two_factor_enabled = 1 AND status != 'deleted'")['count'];
            
            // Регистрации за последние дни
            $registrationsToday = $db->fetch(
                "SELECT COUNT(*) as count FROM users WHERE DATE(created_at) = CURDATE()"
            )['count'];
            
            $registrationsWeek = $db->fetch(
                "SELECT COUNT(*) as count FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)"
            )['count'];
            
            $registrationsMonth = $db->fetch(
                "SELECT COUNT(*) as count FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)"
            )['count'];
            
            // Активность по дням (последние 30 дней)
            $dailyActivity = $db->fetchAll(
                "SELECT DATE(created_at) as date, COUNT(*) as registrations 
                 FROM users 
                 WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) 
                 GROUP BY DATE(created_at) 
                 ORDER BY date"
            );
            
            // Распределение по ролям
            $roleDistribution = $db->fetchAll(
                "SELECT role, COUNT(*) as count 
                 FROM users 
                 WHERE status != 'deleted' 
                 GROUP BY role"
            );
            
            $stats = [
                'total_users' => (int)$totalUsers,
                'active_users' => (int)$activeUsers,
                'banned_users' => (int)$bannedUsers,
                'verified_users' => (int)$verifiedUsers,
                'two_factor_users' => (int)$twoFactorUsers,
                'registrations' => [
                    'today' => (int)$registrationsToday,
                    'week' => (int)$registrationsWeek,
                    'month' => (int)$registrationsMonth
                ],
                'daily_activity' => $dailyActivity,
                'role_distribution' => $roleDistribution
            ];
            
            $this->successResponse($stats);
            
        } catch (Exception $e) {
            $this->handleException($e, 'Ошибка получения статистики');
        }
    }
    
    public function bulkAction() {
        try {
            $this->requireRole(['admin', 'moderator']);
            
            $data = $this->validateRequest([
                'action' => 'required|in:ban,unban,delete,verify,activate',
                'user_ids' => 'required|array',
                'reason' => 'required_if:action,ban|min:3|max:255'
            ]);
            
            if (empty($data['user_ids']) || count($data['user_ids']) > 100) {
                $this->errorResponse('Некорректный список пользователей (максимум 100)');
            }
            
            $currentUser = $this->getCurrentUser();
            $processedCount = 0;
            $errors = [];
            
            foreach ($data['user_ids'] as $userId) {
                try {
                    $user = $this->userModel->findById($userId);
                    
                    if (!$user) {
                        $errors[] = "Пользователь $userId не найден";
                        continue;
                    }
                    
                    // Проверяем права
                    if ($currentUser['role'] === 'moderator' && $user['role'] === 'admin') {
                        $errors[] = "Недостаточно прав для операции с пользователем $userId";
                        continue;
                    }
                    
                    switch ($data['action']) {
                        case 'ban':
                            if ($user['status'] !== 'banned') {
                                $this->userModel->updateProfile($userId, [
                                    'status' => 'banned',
                                    'ban_reason' => $data['reason'],
                                    'banned_at' => date('Y-m-d H:i:s'),
                                    'banned_by' => $currentUser['id']
                                ]);
                                $processedCount++;
                            }
                            break;
                            
                        case 'unban':
                            if ($user['status'] === 'banned') {
                                $this->userModel->updateProfile($userId, [
                                    'status' => 'active',
                                    'ban_reason' => null,
                                    'banned_at' => null,
                                    'banned_by' => null,
                                    'ban_expires_at' => null
                                ]);
                                $processedCount++;
                            }
                            break;
                            
                        case 'delete':
                            if ($user['status'] !== 'deleted') {
                                $this->userModel->updateProfile($userId, [
                                    'status' => 'deleted',
                                    'email' => 'deleted_' . time() . '_' . $user['email'],
                                    'deleted_at' => date('Y-m-d H:i:s')
                                ]);
                                $processedCount++;
                            }
                            break;
                            
                        case 'verify':
                            if (!$user['is_verified']) {
                                $this->userModel->updateProfile($userId, [
                                    'is_verified' => true,
                                    'verification_token' => null,
                                    'verified_at' => date('Y-m-d H:i:s')
                                ]);
                                $processedCount++;
                            }
                            break;
                            
                        case 'activate':
                            if ($user['status'] !== 'active') {
                                $this->userModel->updateProfile($userId, [
                                    'status' => 'active'
                                ]);
                                $processedCount++;
                            }
                            break;
                    }
                } catch (Exception $e) {
                    $errors[] = "Ошибка при обработке пользователя $userId: " . $e->getMessage();
                }
            }
            
            $this->logActivity('bulk_action', [
                'action' => $data['action'],
                'processed_count' => $processedCount,
                'total_count' => count($data['user_ids']),
                'errors_count' => count($errors)
            ]);
            
            $this->successResponse([
                'processed' => $processedCount,
                'total' => count($data['user_ids']),
                'errors' => $errors
            ], "Обработано пользователей: $processedCount");
            
        } catch (Exception $e) {
            $this->handleException($e, 'Ошибка массовой операции');
        }
    }
    
    public function export() {
        try {
            $this->requireRole(['admin']);
            
            $format = $_GET['format'] ?? 'csv';
            $status = $_GET['status'] ?? '';
            
            if (!in_array($format, ['csv', 'json'])) {
                $this->errorResponse('Неподдерживаемый формат экспорта');
            }
            
            // Построение запроса
            $whereConditions = ['1=1'];
            $params = [];
            
            if (!empty($status)) {
                $whereConditions[] = 'status = :status';
                $params['status'] = $status;
            }
            
            $whereClause = implode(' AND ', $whereConditions);
            
            $db = Database::getInstance();
            $users = $db->fetchAll(
                "SELECT id, name, email, role, status, is_verified, two_factor_enabled, 
                        last_login_at, created_at 
                 FROM users 
                 WHERE $whereClause 
                 ORDER BY created_at DESC",
                $params
            );
            
            $filename = 'users_export_' . date('Y-m-d_H-i-s');
            
            if ($format === 'csv') {
                header('Content-Type: text/csv; charset=utf-8');
                header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
                
                $output = fopen('php://output', 'w');
                
                // UTF-8 BOM для корректного отображения в Excel
                fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
                
                // Заголовки
                fputcsv($output, [
                    'ID', 'Имя', 'Email', 'Роль', 'Статус', 'Подтвержден',
                    'Двухфакторная аутентификация', 'Последний вход', 'Дата регистрации'
                ]);
                
                // Данные
                foreach ($users as $user) {
                    fputcsv($output, [
                        $user['id'],
                        $user['name'],
                        $user['email'],
                        $user['role'],
                        $user['status'],
                        $user['is_verified'] ? 'Да' : 'Нет',
                        $user['two_factor_enabled'] ? 'Да' : 'Нет',
                        $user['last_login_at'] ?? 'Никогда',
                        $user['created_at']
                    ]);
                }
                
                fclose($output);
                
            } else { // JSON
                header('Content-Type: application/json; charset=utf-8');
                header('Content-Disposition: attachment; filename="' . $filename . '.json"');
                
                echo json_encode([
                    'export_date' => date('Y-m-d H:i:s'),
                    'total_users' => count($users),
                    'users' => $users
                ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            }
            
            $this->logActivity('users_exported', [
                'format' => $format,
                'count' => count($users),
                'filters' => ['status' => $status]
            ]);
            
            exit;
            
        } catch (Exception $e) {
            $this->handleException($e, 'Ошибка экспорта пользователей');
        }
    }
    
    public function search() {
        try {
            $this->requireRole(['admin', 'moderator']);
            
            $query = $_GET['q'] ?? '';
            $limit = min((int)($_GET['limit'] ?? 10), 50);
            
            if (strlen($query) < 2) {
                $this->errorResponse('Запрос должен содержать минимум 2 символа');
            }
            
            $db = Database::getInstance();
            $users = $db->fetchAll(
                "SELECT id, name, email, role, status, avatar 
                 FROM users 
                 WHERE (name LIKE :query OR email LIKE :query) 
                   AND status != 'deleted' 
                 ORDER BY 
                   CASE WHEN name LIKE :exact_query THEN 1 
                        WHEN email LIKE :exact_query THEN 2 
                        ELSE 3 END,
                   name 
                 LIMIT :limit",
                [
                    'query' => "%$query%",
                    'exact_query' => "$query%",
                    'limit' => $limit
                ]
            );
            
            // Форматируем результаты
            $results = array_map(function($user) {
                return [
                    'id' => $user['id'],
                    'name' => $user['name'],
                    'email' => $user['email'],
                    'role' => $user['role'],
                    'status' => $user['status'],
                    'avatar_url' => $user['avatar'] ? $this->getFileUrl($user['avatar']) : null
                ];
            }, $users);
            
            $this->successResponse($results);
            
        } catch (Exception $e) {
            $this->handleException($e, 'Ошибка поиска пользователей');
        }
    }
    
        public function impersonate($userId) {
        try {
            $this->requireRole(['admin']);
            
            $targetUser = $this->userModel->findById($userId);
            
            if (!$targetUser) {
                $this->notFoundResponse('Пользователь не найден');
            }
            
            if ($targetUser['status'] === 'deleted') {
                $this->errorResponse('Нельзя войти под удаленным пользователем');
            }
            
            $currentUser = $this->getCurrentUser();
            
            // Нельзя войти под самим собой
            if ($currentUser['id'] == $userId) {
                $this->errorResponse('Нельзя войти под собственным аккаунтом');
            }
            
            // Генерируем временный токен для входа
            $jwtService = new JWTService();
            $impersonationToken = $jwtService->generateToken($targetUser['id'], [
                'impersonated_by' => $currentUser['id'],
                'impersonation_expires' => time() + (4 * 60 * 60) // 4 часа
            ]);
            
            $this->logActivity('user_impersonated', [
                'target_user_id' => $userId,
                'target_user_email' => $targetUser['email']
            ]);
            
            $this->successResponse([
                'token' => $impersonationToken,
                'user' => $this->sanitizeUser($targetUser),
                'impersonated_by' => $currentUser['name'],
                'expires_at' => date('Y-m-d H:i:s', time() + (4 * 60 * 60))
            ], 'Вход под пользователем выполнен');
            
        } catch (Exception $e) {
            $this->handleException($e, 'Ошибка входа под пользователем');
        }
    }
    
    public function stopImpersonation() {
        try {
            $token = $this->getHeader('Authorization');
            
            if (!$token || !preg_match('/Bearer\s(\S+)/', $token, $matches)) {
                $this->unauthorizedResponse('Токен не найден');
            }
            
            $jwtService = new JWTService();
            $payload = $jwtService->validateToken($matches[1]);
            
            if (!$payload || !isset($payload['impersonated_by'])) {
                $this->errorResponse('Не в режиме имперсонации');
            }
            
            // Возвращаем данные администратора
            $adminUser = $this->userModel->findById($payload['impersonated_by']);
            
            if (!$adminUser) {
                $this->errorResponse('Администратор не найден');
            }
            
            $adminToken = $jwtService->generateToken($adminUser['id']);
            
            $this->logActivity('impersonation_stopped', [
                'impersonated_user_id' => $payload['user_id']
            ]);
            
            $this->successResponse([
                'token' => $adminToken,
                'user' => $this->sanitizeUser($adminUser)
            ], 'Режим имперсонации завершен');
            
        } catch (Exception $e) {
            $this->handleException($e, 'Ошибка завершения имперсонации');
        }
    }
    
    public function getPermissions($userId) {
        try {
            $this->requireRole(['admin', 'moderator']);
            
            $user = $this->userModel->findById($userId);
            
            if (!$user) {
                $this->notFoundResponse('Пользователь не найден');
            }
            
            // Получаем права пользователя на основе роли
            $permissions = $this->getUserPermissions($user['role']);
            
            $this->successResponse([
                'user_id' => $userId,
                'role' => $user['role'],
                'permissions' => $permissions
            ]);
            
        } catch (Exception $e) {
            $this->handleException($e, 'Ошибка получения прав пользователя');
        }
    }
    
    public function updatePassword($userId) {
        try {
            $this->requireRole(['admin']);
            
            $data = $this->validateRequest([
                'password' => 'required|password|min:8',
                'force_change' => 'boolean'
            ]);
            
            $user = $this->userModel->findById($userId);
            
            if (!$user) {
                $this->notFoundResponse('Пользователь не найден');
            }
            
            $updateData = [
                'password' => password_hash($data['password'], PASSWORD_DEFAULT),
                'password_updated_at' => date('Y-m-d H:i:s')
            ];
            
            if ($data['force_change'] ?? false) {
                $updateData['force_password_change'] = true;
            }
            
            $this->userModel->updateProfile($userId, $updateData);
            
            $this->logActivity('user_password_reset', [
                'target_user_id' => $userId,
                'target_user_email' => $user['email'],
                'force_change' => $data['force_change'] ?? false
            ]);
            
            // Отправляем уведомление пользователю
            try {
                $this->sendEmail(
                    $user['email'],
                    'Пароль изменен администратором',
                    $this->getPasswordChangedByAdminTemplate($user['name'])
                );
            } catch (Exception $e) {
                $this->logger->error('Password change notification failed', [
                    'user_id' => $userId,
                    'error' => $e->getMessage()
                ]);
            }
            
            $this->successResponse(null, 'Пароль пользователя изменен');
            
        } catch (Exception $e) {
            $this->handleException($e, 'Ошибка изменения пароля');
        }
    }
    
    // Вспомогательные приватные методы
    private function sanitizeUser($user) {
        if (is_array($user)) {
            unset($user['password']);
            unset($user['verification_token']);
            unset($user['two_factor_secret']);
            unset($user['two_factor_recovery_codes']);
            unset($user['password_reset_token']);
            unset($user['password_reset_expires']);
        }
        
        return $user;
    }
    
    private function getUserSocialAccounts($userId) {
        try {
            $db = Database::getInstance();
            return $db->fetchAll(
                "SELECT provider, provider_id, created_at 
                 FROM social_accounts 
                 WHERE user_id = :user_id",
                ['user_id' => $userId]
            );
        } catch (Exception $e) {
            return [];
        }
    }
    
    private function getRecentActivities($userId, $limit = 10) {
        try {
            $db = Database::getInstance();
            return $db->fetchAll(
                "SELECT action, details, ip_address, created_at 
                 FROM user_activities 
                 WHERE user_id = :user_id 
                 ORDER BY created_at DESC 
                 LIMIT :limit",
                ['user_id' => $userId, 'limit' => $limit]
            );
        } catch (Exception $e) {
            return [];
        }
    }
    
    private function getUserPermissions($role) {
        $permissions = [
            'user' => [
                'profile.view_own',
                'profile.edit_own',
                'avatar.upload_own',
                'password.change_own'
            ],
            'moderator' => [
                'profile.view_own',
                'profile.edit_own',
                'profile.view_any',
                'profile.edit_any',
                'avatar.upload_own',
                'avatar.upload_any',
                'password.change_own',
                'users.list',
                'users.ban',
                'users.unban',
                'users.search',
                'activities.view_any'
            ],
            'admin' => [
                'profile.view_own',
                'profile.edit_own', 
                'profile.view_any',
                'profile.edit_any',
                'avatar.upload_own',
                'avatar.upload_any',
                'password.change_own',
                'password.reset_any',
                'users.create',
                'users.list',
                'users.delete',
                'users.ban',
                'users.unban',
                'users.search',
                'users.export',
                'users.impersonate',
                'users.bulk_actions',
                'activities.view_any',
                'stats.view'
            ]
        ];
        
        return $permissions[$role] ?? [];
    }
    
    private function getFileUrl($filepath) {
        $config = require __DIR__ . '/../config/config.php';
        $baseUrl = $config['app']['base_url'] ?? 'http://localhost';
        return $baseUrl . '/' . ltrim($filepath, '/');
    }
    
    private function getEmailVerificationTemplate($token) {
        $config = require __DIR__ . '/../config/config.php';
        $verificationUrl = ($config['app']['base_url'] ?? 'http://localhost') . '/verify?token=' . $token;
        
        return "
        <h2>Подтверждение email адреса</h2>
        <p>Ваш email адрес был изменен. Для подтверждения нового адреса перейдите по ссылке:</p>
        <p><a href='$verificationUrl'>Подтвердить email</a></p>
        <p>Если вы не меняли email адрес, обратитесь в поддержку.</p>
        ";
    }
    
    private function getPasswordChangedByAdminTemplate($userName) {
        return "
        <h2>Пароль изменен</h2>
        <p>Здравствуйте, $userName!</p>
        <p>Ваш пароль был изменен администратором системы.</p>
        <p>Если это было сделано не по вашей просьбе, немедленно обратитесь в поддержку.</p>
        <p>Рекомендуем сменить пароль после входа в систему.</p>
        ";
    }
}
?>