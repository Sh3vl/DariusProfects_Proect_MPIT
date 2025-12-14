<?php
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../services/JWTService.php';
require_once __DIR__ . '/../services/EmailService.php';
require_once __DIR__ . '/../services/TwoFactorService.php';

class AuthController {
    private $userModel;
    private $jwtService;
    private $emailService;
    private $twoFactorService;
    
    public function __construct() {
        $this->userModel = new User();
        $this->jwtService = new JWTService();
        $this->emailService = new EmailService();
        $this->twoFactorService = new TwoFactorService();
    }
    
    public function register() {
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            
            // Валидация
            $errors = $this->validateRegistration($input);
            if (!empty($errors)) {
                return $this->response(['success' => false, 'message' => 'Ошибки валидации', 'errors' => $errors], 422);
            }
            
            // Проверка существования пользователя
            $existingUser = $this->userModel->findByEmail($input['email']);
            if ($existingUser) {
                return $this->response(['success' => false, 'message' => 'Пользователь с таким email уже существует'], 409);
            }
            
            // Создание пользователя
            $userId = $this->userModel->create([
                'name' => $input['name'],
                'email' => $input['email'],
                'password' => $input['password'],
                'phone' => $input['phone'] ?? null
            ]);
            
            $user = $this->userModel->findById($userId);
            
            // Отправка письма с подтверждением
            if ($user['verification_token']) {
                $this->emailService->sendVerificationEmail($user['email'], $user['verification_token']);
            }
            
            // Генерация токена
            $token = $this->jwtService->generateToken($user['id']);
            
            return $this->response([
                'success' => true,
                'message' => 'Регистрация успешна',
                'token' => $token,
                'user' => $this->sanitizeUser($user),
                'requires_verification' => !$user['is_verified']
            ]);
            
        } catch (Exception $e) {
            error_log("Registration error: " . $e->getMessage());
            return $this->response(['success' => false, 'message' => 'Ошибка регистрации'], 500);
        }
    }
    
    public function login() {
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            
            // Валидация
            if (empty($input['email']) || empty($input['password'])) {
                return $this->response(['success' => false, 'message' => 'Email и пароль обязательны'], 422);
            }
            
            // Поиск пользователя
            $user = $this->userModel->findByEmail($input['email']);
            if (!$user) {
                return $this->response(['success' => false, 'message' => 'Неверные учетные данные'], 401);
            }
            
            // Проверка статуса
            if ($user['status'] === 'banned') {
                return $this->response([
                    'success' => false, 
                    'message' => 'Аккаунт заблокирован',
                    'reason' => $user['ban_reason']
                ], 403);
            }
            
            // Проверка пароля
            if (!$this->userModel->verifyPassword($input['password'], $user['password'])) {
                return $this->response(['success' => false, 'message' => 'Неверные учетные данные'], 401);
            }
            
            // Проверка двухфакторной аутентификации
            if ($user['two_factor_enabled']) {
                if (empty($input['two_factor_code'])) {
                    return $this->response([
                        'success' => false, 
                        'message' => 'Требуется код двухфакторной аутентификации',
                        'requires_2fa' => true
                    ], 200);
                }
                
                $isValidCode = $this->twoFactorService->verifyCode($user['two_factor_secret'], $input['two_factor_code']);
                
                if (!$isValidCode) {
                    // Проверяем backup коды
                    $isValidBackupCode = $this->userModel->useRecoveryCode($user['id'], $input['two_factor_code']);
                    
                    if (!$isValidBackupCode) {
                        return $this->response(['success' => false, 'message' => 'Неверный код двухфакторной аутентификации'], 401);
                    }
                }
            }
            
            // Обновление времени входа
            $this->userModel->updateLastLogin($user['id'], $_SERVER['REMOTE_ADDR'] ?? null);
            
            // Генерация токена
            $token = $this->jwtService->generateToken($user['id']);
            
            return $this->response([
                'success' => true,
                'message' => 'Вход выполнен успешно',
                'token' => $token,
                'user' => $this->sanitizeUser($user)
            ]);
            
        } catch (Exception $e) {
            error_log("Login error: " . $e->getMessage());
            return $this->response(['success' => false, 'message' => 'Ошибка входа'], 500);
        }
    }
    
    public function logout() {
        try {
            // Получаем токен из заголовка
            $token = $this->getBearerToken();
            if ($token) {
                // Добавляем токен в черный список (если используется)
                $this->jwtService->blacklistToken($token);
            }
            
            return $this->response(['success' => true, 'message' => 'Выход выполнен успешно']);
            
        } catch (Exception $e) {
            error_log("Logout error: " . $e->getMessage());
            return $this->response(['success' => false, 'message' => 'Ошибка при выходе'], 500);
        }
    }
    
    public function me() {
        try {
            $user = $this->getCurrentUser();
            
            if (!$user) {
                return $this->response(['success' => false, 'message' => 'Пользователь не авторизован'], 401);
            }
            
            // Получаем статистику пользователя
            $stats = $this->userModel->getStats($user['id']);
            
            return $this->response([
                'success' => true,
                'user' => $this->sanitizeUser($user),
                'stats' => $stats
            ]);
            
        } catch (Exception $e) {
            error_log("Me error: " . $e->getMessage());
            return $this->response(['success' => false, 'message' => 'Ошибка получения данных пользователя'], 500);
        }
    }
    
    public function updateProfile() {
        try {
            $user = $this->getCurrentUser();
            if (!$user) {
                return $this->response(['success' => false, 'message' => 'Не авторизован'], 401);
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            
            // Валидация
            $errors = $this->validateProfileUpdate($input);
            if (!empty($errors)) {
                return $this->response(['success' => false, 'message' => 'Ошибки валидации', 'errors' => $errors], 422);
            }
            
            // Обновление профиля
            $this->userModel->updateProfile($user['id'], $input);
            
            // Получаем обновленные данные
            $updatedUser = $this->userModel->findById($user['id']);
            
            return $this->response([
                'success' => true,
                'message' => 'Профиль обновлен',
                'user' => $this->sanitizeUser($updatedUser)
            ]);
            
        } catch (Exception $e) {
            error_log("Update profile error: " . $e->getMessage());
            return $this->response(['success' => false, 'message' => 'Ошибка обновления профиля'], 500);
        }
    }
    
    public function changePassword() {
        try {
            $user = $this->getCurrentUser();
            if (!$user) {
                return $this->response(['success' => false, 'message' => 'Не авторизован'], 401);
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (empty($input['current_password']) || empty($input['new_password'])) {
                return $this->response(['success' => false, 'message' => 'Все поля обязательны'], 422);
            }
            
            // Проверка текущего пароля
            if (!$this->userModel->verifyPassword($input['current_password'], $user['password'])) {
                return $this->response(['success' => false, 'message' => 'Неверный текущий пароль'], 401);
            }
            
            // Валидация нового пароля
            if (strlen($input['new_password']) < 8) {
                return $this->response(['success' => false, 'message' => 'Новый пароль должен содержать минимум 8 символов'], 422);
            }
            
            // Обновление пароля
            $this->userModel->changePassword($user['id'], $input['new_password']);
            
            return $this->response([
                'success' => true,
                'message' => 'Пароль изменен успешно'
            ]);
            
        } catch (Exception $e) {
            error_log("Change password error: " . $e->getMessage());
            return $this->response(['success' => false, 'message' => 'Ошибка смены пароля'], 500);
        }
    }
    
    public function forgotPassword() {
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (empty($input['email'])) {
                return $this->response(['success' => false, 'message' => 'Email обязателен'], 422);
            }
            
            $token = $this->userModel->createPasswordResetToken($input['email']);
            
            if ($token) {
                $this->emailService->sendPasswordResetEmail($input['email'], $token);
            }
            
            // Всегда возвращаем успех для безопасности
            return $this->response([
                'success' => true,
                'message' => 'Если email существует, письмо с инструкциями отправлено'
            ]);
            
        } catch (Exception $e) {
            error_log("Forgot password error: " . $e->getMessage());
            return $this->response(['success' => false, 'message' => 'Ошибка отправки письма'], 500);
        }
    }
    
    public function resetPassword() {
        try {
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (empty($input['token']) || empty($input['password'])) {
                return $this->response(['success' => false, 'message' => 'Токен и пароль обязательны'], 422);
            }
            
            if (strlen($input['password']) < 8) {
                return $this->response(['success' => false, 'message' => 'Пароль должен содержать минимум 8 символов'], 422);
            }
            
            $result = $this->userModel->resetPassword($input['token'], $input['password']);
            
            if (!$result) {
                return $this->response(['success' => false, 'message' => 'Недействительный или истекший токен'], 400);
            }
            
            return $this->response([
                'success' => true,
                'message' => 'Пароль успешно сброшен'
            ]);
            
        } catch (Exception $e) {
            error_log("Reset password error: " . $e->getMessage());
            return $this->response(['success' => false, 'message' => 'Ошибка сброса пароля'], 500);
        }
    }
    
    public function verify() {
        try {
            $token = $_GET['token'] ?? null;
            
            if (!$token) {
                return $this->response(['success' => false, 'message' => 'Токен не предоставлен'], 400);
            }
            
            $user = $this->userModel->findByVerificationToken($token);
            
            if (!$user) {
                return $this->response(['success' => false, 'message' => 'Недействительный токен'], 400);
            }
            
            if ($user['is_verified']) {
                return $this->response(['success' => false, 'message' => 'Email уже подтвержден'], 400);
            }
            
            $this->userModel->verify($user['id']);
            
            return $this->response([
                'success' => true,
                'message' => 'Email успешно подтвержден'
            ]);
            
        } catch (Exception $e) {
            error_log("Verify error: " . $e->getMessage());
            return $this->response(['success' => false, 'message' => 'Ошибка подтверждения'], 500);
        }
    }
    
    // Двухфакторная аутентификация
    public function enableTwoFactor() {
        try {
            $user = $this->getCurrentUser();
            if (!$user) {
                return $this->response(['success' => false, 'message' => 'Не авторизован'], 401);
            }
            
            if ($user['two_factor_enabled']) {
                return $this->response(['success' => false, 'message' => 'Двухфакторная аутентификация уже включена'], 400);
            }
            
            $secret = $this->twoFactorService->generateSecret();
            $qrCode = $this->twoFactorService->generateQRCode($user['email'], $secret);
            
            // Временно сохраняем секрет (пока не подтвердим)
            $_SESSION['temp_2fa_secret'] = $secret;
            
            return $this->response([
                'success' => true,
                'secret' => $secret,
                'qr_code' => $qrCode,
                'backup_codes' => [] // Отдадим после подтверждения
            ]);
            
        } catch (Exception $e) {
            error_log("Enable 2FA error: " . $e->getMessage());
            return $this->response(['success' => false, 'message' => 'Ошибка включения 2FA'], 500);
        }
    }
    
    public function verifyTwoFactor() {
        try {
            $user = $this->getCurrentUser();
            if (!$user) {
                return $this->response(['success' => false, 'message' => 'Не авторизован'], 401);
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (empty($input['code'])) {
                return $this->response(['success' => false, 'message' => 'Код обязателен'], 422);
            }
            
            $secret = $_SESSION['temp_2fa_secret'] ?? null;
            if (!$secret) {
                return $this->response(['success' => false, 'message' => 'Секрет не найден'], 400);
            }
            
            $isValid = $this->twoFactorService->verifyCode($secret, $input['code']);
            
            if (!$isValid) {
                return $this->response(['success' => false, 'message' => 'Неверный код'], 400);
            }
            
            // Включаем 2FA
            $this->userModel->enableTwoFactor($user['id'], $secret);
            unset($_SESSION['temp_2fa_secret']);
            
            // Получаем backup коды
            $updatedUser = $this->userModel->findById($user['id']);
            $backupCodes = json_decode($updatedUser['two_factor_recovery_codes'], true);
            
            return $this->response([
                'success' => true,
                'message' => 'Двухфакторная аутентификация включена',
                'backup_codes' => $backupCodes
            ]);
            
        } catch (Exception $e) {
            error_log("Verify 2FA error: " . $e->getMessage());
            return $this->response(['success' => false, 'message' => 'Ошибка подтверждения 2FA'], 500);
        }
    }
    
    public function disableTwoFactor() {
        try {
            $user = $this->getCurrentUser();
            if (!$user) {
                return $this->response(['success' => false, 'message' => 'Не авторизован'], 401);
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (empty($input['code'])) {
                return $this->response(['success' => false, 'message' => 'Код обязателен'], 422);
            }
            
            // Проверяем код
            $isValid = $this->twoFactorService->verifyCode($user['two_factor_secret'], $input['code']);
            
            if (!$isValid) {
                // Проверяем backup код
                $isValidBackupCode = $this->userModel->useRecoveryCode($user['id'], $input['code']);
                
                if (!$isValidBackupCode) {
                    return $this->response(['success' => false, 'message' => 'Неверный код'], 400);
                }
            }
            
            // Отключаем 2FA
            $this->userModel->disableTwoFactor($user['id']);
            
            return $this->response([
                'success' => true,
                'message' => 'Двухфакторная аутентификация отключена'
            ]);
            
        } catch (Exception $e) {
            error_log("Disable 2FA error: " . $e->getMessage());
            return $this->response(['success' => false, 'message' => 'Ошибка отключения 2FA'], 500);
        }
    }
    
    // Социальная авторизация
    public function socialLogin($provider) {
        try {
            $socialService = $this->getSocialService($provider);
            $authUrl = $socialService->getAuthUrl();
            
            // Сохраняем state для проверки
            $_SESSION['oauth_state'] = $socialService->getState();
            
            header("Location: $authUrl");
            exit;
            
        } catch (Exception $e) {
            error_log("Social login error: " . $e->getMessage());
            return $this->response(['success' => false, 'message' => 'Ошибка социальной авторизации'], 500);
        }
    }
    
    public function socialCallback($provider) {
        try {
            $code = $_GET['code'] ?? null;
            $state = $_GET['state'] ?? null;
            
            // Проверяем state
            if (!$state || $state !== ($_SESSION['oauth_state'] ?? null)) {
                return $this->response(['success' => false, 'message' => 'Недействительный state'], 400);
            }
            
            if (!$code) {
                return $this->response(['success' => false, 'message' => 'Код авторизации не получен'], 400);
            }
            
            $socialService = $this->getSocialService($provider);
            $socialData = $socialService->getUserData($code);
            
            if (!$socialData) {
                return $this->response(['success' => false, 'message' => 'Не удалось получить данные пользователя'], 400);
            }
            
            $socialData['provider'] = $provider;
            
            // Ищем существующего пользователя
            $user = $this->userModel->findBySocialId($provider, $socialData['id']);
            
            if (!$user && !empty($socialData['email'])) {
                // Ищем по email
                $user = $this->userModel->findByEmail($socialData['email']);
                
                if ($user) {
                    // Привязываем социальный аккаунт
                    $this->userModel->linkSocialAccount($user['id'], $socialData);
                }
            }
            
            if (!$user) {
                // Создаем нового пользователя
                $user = $this->userModel->createFromSocial($socialData);
            }
            
            // Генерируем токен
            $token = $this->jwtService->generateToken($user['id']);
            
            // Сохраняем данные для frontend
            $_SESSION['social_auth_result'] = [
                'success' => true,
                'token' => $token,
                'user' => $this->sanitizeUser($user)
            ];
            
            // Перенаправляем на страницу с результатом
            header('Location: /social-auth-result.html');
            exit;
            
        } catch (Exception $e) {
            error_log("Social callback error: " . $e->getMessage());
            $_SESSION['social_auth_result'] = [
                'success' => false,
                'message' => 'Ошибка социальной авторизации'
            ];
            header('Location: /social-auth-result.html');
            exit;
        }
    }
    
    public function socialResult() {
        $result = $_SESSION['social_auth_result'] ?? ['success' => false, 'message' => 'Результат не найден'];
        unset($_SESSION['social_auth_result']);
        
        return $this->response($result);
    }
    
    // Управление сессиями
    public function getSessions() {
        try {
            $user = $this->getCurrentUser();
            if (!$user) {
                return $this->response(['success' => false, 'message' => 'Не авторизован'], 401);
            }
            
            // Получаем активные сессии (если реализована таблица sessions)
            $sessions = $this->getActiveSessions($user['id']);
            
            return $this->response([
                'success' => true,
                'sessions' => $sessions
            ]);
            
        } catch (Exception $e) {
            error_log("Get sessions error: " . $e->getMessage());
            return $this->response(['success' => false, 'message' => 'Ошибка получения сессий'], 500);
        }
    }
    
    public function terminateSession($sessionId) {
        try {
            $user = $this->getCurrentUser();
            if (!$user) {
                return $this->response(['success' => false, 'message' => 'Не авторизован'], 401);
            }
            
            // Завершаем сессию
            $this->terminateUserSession($user['id'], $sessionId);
            
            return $this->response([
                'success' => true,
                'message' => 'Сессия завершена'
            ]);
            
        } catch (Exception $e) {
            error_log("Terminate session error: " . $e->getMessage());
            return $this->response(['success' => false, 'message' => 'Ошибка завершения сессии'], 500);
        }
    }
    
    public function terminateAllSessions() {
        try {
            $user = $this->getCurrentUser();
            if (!$user) {
                return $this->response(['success' => false, 'message' => 'Не авторизован'], 401);
            }
            
            // Завершаем все сессии пользователя
            $this->terminateAllUserSessions($user['id']);
            
            return $this->response([
                'success' => true,
                'message' => 'Все сессии завершены'
            ]);
            
        } catch (Exception $e) {
            error_log("Terminate all sessions error: " . $e->getMessage());
            return $this->response(['success' => false, 'message' => 'Ошибка завершения сессий'], 500);
        }
    }
    
    // Проверка безопасности
    public function getSecurityInfo() {
        try {
            $user = $this->getCurrentUser();
            if (!$user) {
                return $this->response(['success' => false, 'message' => 'Не авторизован'], 401);
            }
            
            $securityInfo = [
                'two_factor_enabled' => (bool)$user['two_factor_enabled'],
                'last_login' => $user['last_login_at'],
                'last_login_ip' => $user['last_login_ip'],
                'email_verified' => (bool)$user['is_verified'],
                'social_accounts' => $this->getUserSocialAccounts($user['id']),
                'recent_activities' => $this->getRecentSecurityActivities($user['id'])
            ];
            
            return $this->response([
                'success' => true,
                'security' => $securityInfo
            ]);
            
        } catch (Exception $e) {
            error_log("Get security info error: " . $e->getMessage());
            return $this->response(['success' => false, 'message' => 'Ошибка получения информации безопасности'], 500);
        }
    }
    
    public function checkSecurity() {
        try {
            $user = $this->getCurrentUser();
            if (!$user) {
                return $this->response(['success' => false, 'message' => 'Не авторизован'], 401);
            }
            
            $alerts = $this->getSecurityAlerts($user['id']);
            
            return $this->response([
                'success' => true,
                'has_alerts' => !empty($alerts),
                'alerts' => $alerts
            ]);
            
        } catch (Exception $e) {
            error_log("Check security error: " . $e->getMessage());
            return $this->response(['success' => false, 'message' => 'Ошибка проверки безопасности'], 500);
        }
    }
    
    // Refresh токена
    public function refreshToken() {
        try {
            $token = $this->getBearerToken();
            if (!$token) {
                return $this->response(['success' => false, 'message' => 'Токен не предоставлен'], 401);
            }
            
            $newToken = $this->jwtService->refreshToken($token);
            
            if (!$newToken) {
                return $this->response(['success' => false, 'message' => 'Недействительный токен'], 401);
            }
            
            return $this->response([
                'success' => true,
                'token' => $newToken
            ]);
            
        } catch (Exception $e) {
            error_log("Refresh token error: " . $e->getMessage());
            return $this->response(['success' => false, 'message' => 'Ошибка обновления токена'], 500);
        }
    }
    
    // Вспомогательные методы
    private function getCurrentUser() {
        $token = $this->getBearerToken();
        if (!$token) {
            return null;
        }
        
        $payload = $this->jwtService->validateToken($token);
        if (!$payload) {
            return null;
        }
        
        return $this->userModel->findById($payload['user_id']);
    }
    
    private function getBearerToken() {
        $headers = getallheaders();
        
        if (isset($headers['Authorization'])) {
            if (preg_match('/Bearer\s(\S+)/', $headers['Authorization'], $matches)) {
                return $matches[1];
            }
        }
        
        return null;
    }
    
    private function sanitizeUser($user) {
        unset($user['password']);
        unset($user['verification_token']);
        unset($user['two_factor_secret']);
        unset($user['two_factor_recovery_codes']);
        
        return $user;
    }
    
    private function validateRegistration($input) {
        $errors = [];
        
        if (empty($input['name'])) {
            $errors['name'] = 'Имя обязательно';
        }
        
        if (empty($input['email']) || !filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Корректный email обязателен';
        }
        
        if (empty($input['password']) || strlen($input['password']) < 8) {
            $errors['password'] = 'Пароль должен содержать минимум 8 символов';
        }
        
        if (!empty($input['phone']) && !preg_match('/^\+?[1-9]\d{1,14}$/', $input['phone'])) {
            $errors['phone'] = 'Некорректный номер телефона';
        }
        
        if (empty($input['agree_terms'])) {
            $errors['agree_terms'] = 'Необходимо согласиться с условиями';
        }
        
        return $errors;
    }
    
    private function validateProfileUpdate($input) {
        $errors = [];
        
        if (isset($input['name']) && empty($input['name'])) {
            $errors['name'] = 'Имя не может быть пустым';
        }
        
        if (isset($input['phone']) && !empty($input['phone']) && !preg_match('/^\+?[1-9]\d{1,14}$/', $input['phone'])) {
            $errors['phone'] = 'Некорректный номер телефона';
        }
        
        return $errors;
    }
    
    private function getSocialService($provider) {
        switch ($provider) {
            case 'google':
                require_once __DIR__ . '/../services/GoogleAuthService.php';
                return new GoogleAuthService();
                
            case 'vk':
                require_once __DIR__ . '/../services/VkAuthService.php';
                return new VkAuthService();
                
            case 'telegram':
                // Пока не реализован
                throw new Exception('Telegram авторизация пока не поддерживается');
                
            default:
                throw new Exception('Неподдерживаемый провайдер: ' . $provider);
        }
    }
    
    private function getActiveSessions($userId) {
        // Заглушка - реализовать при необходимости
        return [
            [
                'id' => 'current',
                'device' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
                'ip' => $_SERVER['REMOTE_ADDR'] ?? 'Unknown',
                'last_activity' => date('Y-m-d H:i:s'),
                'current' => true
            ]
        ];
    }
    
    private function terminateUserSession($userId, $sessionId) {
        // Заглушка - реализовать при необходимости
        // Здесь должна быть логика завершения конкретной сессии
    }
    
    private function terminateAllUserSessions($userId) {
        // Заглушка - реализовать при необходимости
        // Здесь должна быть логика завершения всех сессий пользователя
    }
    
    private function getUserSocialAccounts($userId) {
        try {
            $db = Database::getInstance();
            return $db->fetchAll(
                "SELECT provider, created_at FROM social_accounts WHERE user_id = :user_id",
                ['user_id' => $userId]
            );
        } catch (Exception $e) {
            return [];
        }
    }
    
    private function getRecentSecurityActivities($userId) {
        // Заглушка - реализовать при необходимости
        return [
            [
                'type' => 'login',
                'description' => 'Вход в систему',
                'ip' => $_SERVER['REMOTE_ADDR'] ?? 'Unknown',
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
                'created_at' => date('Y-m-d H:i:s')
            ]
        ];
    }
    
    private function getSecurityAlerts($userId) {
        $alerts = [];
        
        $user = $this->userModel->findById($userId);
        
        // Проверка на неподтвержденный email
        if (!$user['is_verified']) {
            $alerts[] = [
                'type' => 'warning',
                'message' => 'Email не подтвержден. Подтвердите email для повышения безопасности аккаунта.'
            ];
        }
        
        // Проверка на отсутствие двухфакторной аутентификации
        if (!$user['two_factor_enabled']) {
            $alerts[] = [
                'type' => 'info',
                'message' => 'Рекомендуется включить двухфакторную аутентификацию для повышения безопасности.'
            ];
        }
        
        // Проверка на старый пароль (если есть поле password_updated_at)
        if (isset($user['password_updated_at'])) {
            $passwordAge = time() - strtotime($user['password_updated_at']);
            if ($passwordAge > (90 * 24 * 60 * 60)) { // 90 дней
                $alerts[] = [
                    'type' => 'warning',
                    'message' => 'Пароль не изменялся более 90 дней. Рекомендуется сменить пароль.'
                ];
            }
        }
        
        return $alerts;
    }
    
    private function response($data, $status = 200) {
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
?>