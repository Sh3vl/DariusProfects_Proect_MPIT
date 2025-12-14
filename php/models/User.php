<?php
require_once __DIR__ . '/../config/database.php';

class User {
    private $db;
    private $table = 'users';
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    public function create($data) {
        $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        $data['created_at'] = date('Y-m-d H:i:s');
        $data['updated_at'] = date('Y-m-d H:i:s');
        $data['is_verified'] = 0;
        $data['role'] = $data['role'] ?? 'user';
        $data['status'] = 'active';
        
        // Генерируем verification token
        $data['verification_token'] = bin2hex(random_bytes(32));
        
        return $this->db->insert($this->table, $data);
    }
    
    public function findById($id) {
        return $this->db->fetch(
            "SELECT * FROM {$this->table} WHERE id = :id AND status = 'active'",
            ['id' => $id]
        );
    }
    
    public function findByEmail($email) {
        return $this->db->fetch(
            "SELECT * FROM {$this->table} WHERE email = :email AND status = 'active'",
            ['email' => $email]
        );
    }
    
    public function findByVerificationToken($token) {
        return $this->db->fetch(
            "SELECT * FROM {$this->table} WHERE verification_token = :token",
            ['token' => $token]
        );
    }
    
    public function update($id, $data) {
        $data['updated_at'] = date('Y-m-d H:i:s');
        
        if (isset($data['password'])) {
            $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        }
        
        return $this->db->update($this->table, $data, 'id = :id', ['id' => $id]);
    }
    
    public function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }
    
    public function verify($id) {
        return $this->update($id, [
            'is_verified' => 1,
            'verification_token' => null,
            'email_verified_at' => date('Y-m-d H:i:s')
        ]);
    }
    
    public function updateLastLogin($id, $ip = null) {
        return $this->update($id, [
            'last_login_at' => date('Y-m-d H:i:s'),
            'last_login_ip' => $ip
        ]);
    }
    
    public function updateProfile($id, $data) {
        $allowedFields = ['name', 'phone', 'bio', 'avatar', 'timezone', 'language'];
        $filteredData = array_intersect_key($data, array_flip($allowedFields));
        
        return $this->update($id, $filteredData);
    }
    
    public function changePassword($id, $newPassword) {
        return $this->update($id, ['password' => $newPassword]);
    }
    
    public function getStats($id) {
        return $this->db->fetch(
            "SELECT 
                (SELECT COUNT(*) FROM user_ai_requests WHERE user_id = :id) as ai_requests,
                (SELECT COUNT(*) FROM user_social_posts WHERE user_id = :id) as social_posts,
                (SELECT COUNT(*) FROM user_projects WHERE user_id = :id) as projects,
                (SELECT SUM(tokens_used) FROM user_ai_requests WHERE user_id = :id) as total_usage
            ",
            ['id' => $id]
        );
    }
    
    public function createPasswordResetToken($email) {
        $user = $this->findByEmail($email);
        if (!$user) {
            return false;
        }
        
        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        // Удаляем старые токены
        $this->db->delete('password_resets', 'email = :email', ['email' => $email]);
        
        // Создаем новый токен
        $this->db->insert('password_resets', [
            'email' => $email,
            'token' => $token,
            'expires_at' => $expires,
            'created_at' => date('Y-m-d H:i:s')
        ]);
        
        return $token;
    }
    
    public function resetPassword($token, $newPassword) {
        $reset = $this->db->fetch(
            "SELECT * FROM password_resets WHERE token = :token AND expires_at > NOW()",
            ['token' => $token]
        );
        
        if (!$reset) {
            return false;
        }
        
        $user = $this->findByEmail($reset['email']);
        if (!$user) {
            return false;
        }
        
        // Обновляем пароль
        $this->update($user['id'], ['password' => $newPassword]);
        
        // Удаляем использованный токен
        $this->db->delete('password_resets', 'token = :token', ['token' => $token]);
        
        return true;
    }
    
    public function getAllUsers($offset = 0, $limit = 20, $search = '') {
        $sql = "SELECT id, name, email, role, status, created_at, last_login_at FROM {$this->table}";
        $params = [];
        
        if (!empty($search)) {
            $sql .= " WHERE (name LIKE :search OR email LIKE :search)";
            $params['search'] = "%{$search}%";
        }
        
        $sql .= " ORDER BY created_at DESC LIMIT :limit OFFSET :offset";
        $params['limit'] = $limit;
        $params['offset'] = $offset;
        
        return $this->db->fetchAll($sql, $params);
    }
    
    public function getUsersCount($search = '') {
        $sql = "SELECT COUNT(*) as total FROM {$this->table}";
        $params = [];
        
        if (!empty($search)) {
            $sql .= " WHERE (name LIKE :search OR email LIKE :search)";
            $params['search'] = "%{$search}%";
        }
        
        $result = $this->db->fetch($sql, $params);
        return $result['total'];
    }
    
    public function updateRole($id, $role) {
        $allowedRoles = ['user', 'premium', 'moderator', 'admin'];
        if (!in_array($role, $allowedRoles)) {
            throw new Exception('Недопустимая роль');
        }
        
        return $this->update($id, ['role' => $role]);
    }
    
    public function banUser($id, $reason = null) {
        return $this->update($id, [
            'status' => 'banned',
            'ban_reason' => $reason,
            'banned_at' => date('Y-m-d H:i:s')
        ]);
    }
    
    public function unbanUser($id) {
        return $this->update($id, [
            'status' => 'active',
            'ban_reason' => null,
            'banned_at' => null
        ]);
    }
    
    public function delete($id) {
        // Мягкое удаление
        return $this->update($id, [
            'status' => 'deleted',
            'deleted_at' => date('Y-m-d H:i:s')
        ]);
    }
    
    public function hardDelete($id) {
        // Жесткое удаление (осторожно!)
        return $this->db->delete($this->table, 'id = :id', ['id' => $id]);
    }
    
    // Социальная авторизация
    public function findBySocialId($provider, $socialId) {
        return $this->db->fetch(
            "SELECT u.* FROM {$this->table} u 
             JOIN social_accounts sa ON u.id = sa.user_id 
             WHERE sa.provider = :provider AND sa.provider_id = :provider_id AND u.status = 'active'",
            ['provider' => $provider, 'provider_id' => $socialId]
        );
    }
    
    public function createFromSocial($socialData) {
        $this->db->beginTransaction();
        
        try {
            // Создаем пользователя
            $userData = [
                'email' => $socialData['email'],
                'name' => $socialData['name'],
                'avatar' => $socialData['avatar'] ?? null,
                'is_verified' => 1,
                'role' => 'user',
                'status' => 'active',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
                'email_verified_at' => date('Y-m-d H:i:s')
            ];
            
            $userId = $this->db->insert($this->table, $userData);
            
            // Создаем связку с социальной сетью
            $socialAccount = [
                'user_id' => $userId,
                'provider' => $socialData['provider'],
                'provider_id' => $socialData['id'],
                'provider_data' => json_encode($socialData),
                'created_at' => date('Y-m-d H:i:s')
            ];
            
            $this->db->insert('social_accounts', $socialAccount);
            
            $this->db->commit();
            
            return $this->findById($userId);
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    public function linkSocialAccount($userId, $socialData) {
        $socialAccount = [
            'user_id' => $userId,
            'provider' => $socialData['provider'],
            'provider_id' => $socialData['id'],
            'provider_data' => json_encode($socialData),
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        return $this->db->insert('social_accounts', $socialAccount);
    }
    
    // Двухфакторная аутентификация
    public function enableTwoFactor($userId, $secret) {
        return $this->update($userId, [
            'two_factor_enabled' => 1,
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => json_encode($this->generateRecoveryCodes())
        ]);
    }
    
    public function disableTwoFactor($userId) {
        return $this->update($userId, [
            'two_factor_enabled' => 0,
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null
        ]);
    }
    
    private function generateRecoveryCodes() {
        $codes = [];
        for ($i = 0; $i < 10; $i++) {
            $codes[] = substr(bin2hex(random_bytes(4)), 0, 8);
        }
        return $codes;
    }
    
    public function useRecoveryCode($userId, $code) {
        $user = $this->findById($userId);
        if (!$user || !$user['two_factor_recovery_codes']) {
            return false;
        }
        
        $codes = json_decode($user['two_factor_recovery_codes'], true);
        $codeIndex = array_search($code, $codes);
        
        if ($codeIndex === false) {
            return false;
        }
        
        // Удаляем использованный код
        unset($codes[$codeIndex]);
        $codes = array_values($codes);
        
        $this->update($userId, [
            'two_factor_recovery_codes' => json_encode($codes)
        ]);
        
        return true;
    }
}
?>