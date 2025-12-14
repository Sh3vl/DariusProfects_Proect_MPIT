<?php
require_once __DIR__ . '/../config/config.php';

class EmailService {
    private $config;
    
    public function __construct() {
        $this->config = require __DIR__ . '/../config/config.php';
    }
    
    public function sendVerificationEmail($email, $token) {
        $config = $this->config['app'];
        $verificationUrl = $config['url'] . "/api/auth/verify?token=" . $token;
        
        $subject = "Подтверждение регистрации в " . $config['name'];
        $message = $this->getVerificationEmailTemplate($verificationUrl);
        
        return $this->sendEmail($email, $subject, $message);
    }
    
    public function sendPasswordResetEmail($email, $token) {
        $config = $this->config['app'];
        $resetUrl = $config['url'] . "/reset-password?token=" . $token;
        
        $subject = "Сброс пароля в " . $config['name'];
        $message = $this->getPasswordResetEmailTemplate($resetUrl);
        
        return $this->sendEmail($email, $subject, $message);
    }
    
    public function sendWelcomeEmail($email, $name) {
        $config = $this->config['app'];
        
        $subject = "Добро пожаловать в " . $config['name'];
        $message = $this->getWelcomeEmailTemplate($name);
        
        return $this->sendEmail($email, $subject, $message);
    }
    
    public function sendSecurityAlert($email, $alertType, $details = []) {
        $config = $this->config['app'];
        
        $subject = "Уведомление безопасности - " . $config['name'];
        $message = $this->getSecurityAlertTemplate($alertType, $details);
        
        return $this->sendEmail($email, $subject, $message);
    }
    
    public function sendTwoFactorCode($email, $code) {
        $config = $this->config['app'];
        
        $subject = "Код двухфакторной аутентификации";
        $message = $this->getTwoFactorCodeTemplate($code);
        
        return $this->sendEmail($email, $subject, $message);
    }
    
    private function sendEmail($to, $subject, $message) {
        try {
            $emailConfig = $this->config['email'];
            
            // Заголовки
            $headers = [
                'MIME-Version: 1.0',
                'Content-type: text/html; charset=UTF-8',
                'From: ' . $emailConfig['from_name'] . ' <' . $emailConfig['from_address'] . '>',
                'Reply-To: ' . $emailConfig['from_address'],
                'X-Mailer: PHP/' . phpversion()
            ];
            
            // В реальном проекте лучше использовать PHPMailer или SwiftMailer
            if ($emailConfig['driver'] === 'smtp') {
                return $this->sendViaSMTP($to, $subject, $message);
            } else {
                return mail($to, $subject, $message, implode("\r\n", $headers));
            }
            
        } catch (Exception $e) {
            error_log("Send email error: " . $e->getMessage());
            return false;
        }
    }
    
    private function sendViaSMTP($to, $subject, $message) {
        // Заглушка для SMTP отправки
        // В реальном проекте использовать PHPMailer:
        /*
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = $this->config['email']['host'];
        $mail->SMTPAuth = true;
        $mail->Username = $this->config['email']['username'];
        $mail->Password = $this->config['email']['password'];
        $mail->SMTPSecure = $this->config['email']['encryption'];
        $mail->Port = $this->config['email']['port'];
        
        $mail->setFrom($this->config['email']['from_address'], $this->config['email']['from_name']);
        $mail->addAddress($to);
        
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $message;
        
        return $mail->send();
        */
        
        // Временно логируем email для отладки
        error_log("EMAIL TO: $to\nSUBJECT: $subject\nMESSAGE: $message");
        return true;
    }
    
    private function getVerificationEmailTemplate($verificationUrl) {
        return "
        <html>
        <body style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
            <div style='background-color: #f8f9fa; padding: 20px; text-align: center;'>
                <h1 style='color: #333;'>Подтверждение регистрации</h1>
            </div>
            
            <div style='padding: 20px;'>
                <p>Здравствуйте!</p>
                
                <p>Спасибо за регистрацию в нашей системе. Для завершения регистрации, пожалуйста, подтвердите ваш email адрес, нажав на кнопку ниже:</p>
                
                <div style='text-align: center; margin: 30px 0;'>
                    <a href='$verificationUrl' style='background-color: #007bff; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; display: inline-block;'>
                        Подтвердить email
                    </a>
                </div>
                
                <p>Если кнопка не работает, скопируйте и вставьте эту ссылку в адресную строку браузера:</p>
                <p style='word-break: break-all; color: #666;'>$verificationUrl</p>
                
                <p style='color: #666; font-size: 14px; margin-top: 30px;'>
                    Если вы не регистрировались в нашей системе, просто игнорируйте это письмо.
                </p>
            </div>
        </body>
        </html>
        ";
    }
    
    private function getPasswordResetEmailTemplate($resetUrl) {
        return "
        <html>
        <body style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
            <div style='background-color: #f8f9fa; padding: 20px; text-align: center;'>
                                <h1 style='color: #333;'>Сброс пароля</h1>
            </div>
            
            <div style='padding: 20px;'>
                <p>Здравствуйте!</p>
                
                <p>Вы запросили сброс пароля для вашего аккаунта. Для создания нового пароля нажмите на кнопку ниже:</p>
                
                <div style='text-align: center; margin: 30px 0;'>
                    <a href='$resetUrl' style='background-color: #28a745; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; display: inline-block;'>
                        Сбросить пароль
                    </a>
                </div>
                
                <p>Если кнопка не работает, скопируйте и вставьте эту ссылку в адресную строку браузера:</p>
                <p style='word-break: break-all; color: #666;'>$resetUrl</p>
                
                <p style='color: #dc3545; font-size: 14px;'>
                    <strong>Важно:</strong> Эта ссылка действительна в течение 1 часа.
                </p>
                
                <p style='color: #666; font-size: 14px; margin-top: 30px;'>
                    Если вы не запрашивали сброс пароля, просто игнорируйте это письмо. Ваш пароль останется без изменений.
                </p>
            </div>
        </body>
        </html>
        ";
    }
    
    private function getWelcomeEmailTemplate($name) {
        $appName = $this->config['app']['name'];
        $appUrl = $this->config['app']['url'];
        
        return "
        <html>
        <body style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
            <div style='background-color: #f8f9fa; padding: 20px; text-align: center;'>
                <h1 style='color: #333;'>Добро пожаловать в $appName!</h1>
            </div>
            
            <div style='padding: 20px;'>
                <p>Привет, $name!</p>
                
                <p>Поздравляем с успешной регистрацией в $appName! Теперь вы можете пользоваться всеми возможностями нашей платформы:</p>
                
                <ul style='line-height: 1.6;'>
                    <li>Генерация контента с помощью ИИ</li>
                    <li>Создание постов для социальных сетей</li>
                    <li>Управление проектами</li>
                    <li>Аналитика и отчеты</li>
                </ul>
                
                <div style='text-align: center; margin: 30px 0;'>
                    <a href='$appUrl' style='background-color: #007bff; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; display: inline-block;'>
                        Начать работу
                    </a>
                </div>
                
                <p>Если у вас есть вопросы, не стесняйтесь обращаться в нашу службу поддержки.</p>
                
                <p>С уважением,<br>Команда $appName</p>
            </div>
        </body>
        </html>
        ";
    }
    
    private function getSecurityAlertTemplate($alertType, $details) {
        $appName = $this->config['app']['name'];
        $alertMessages = [
            'login' => 'В ваш аккаунт был выполнен вход',
            'password_change' => 'Пароль вашего аккаунта был изменен',
            'email_change' => 'Email адрес вашего аккаунта был изменен',
            'two_factor_enabled' => 'Двухфакторная аутентификация была включена',
            'two_factor_disabled' => 'Двухфакторная аутентификация была отключена',
            'suspicious_activity' => 'Обнаружена подозрительная активность'
        ];
        
        $message = $alertMessages[$alertType] ?? 'Изменения в настройках безопасности';
        $ip = $details['ip'] ?? 'Неизвестно';
        $time = $details['time'] ?? date('Y-m-d H:i:s');
        $device = $details['device'] ?? 'Неизвестно';
        
        return "
        <html>
        <body style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
            <div style='background-color: #fff3cd; padding: 20px; text-align: center; border-left: 4px solid #ffc107;'>
                <h1 style='color: #856404;'>Уведомление безопасности</h1>
            </div>
            
            <div style='padding: 20px;'>
                <p><strong>$message</strong></p>
                
                <div style='background-color: #f8f9fa; padding: 15px; border-radius: 5px; margin: 20px 0;'>
                    <h3 style='margin-top: 0;'>Детали события:</h3>
                    <p><strong>Время:</strong> $time</p>
                    <p><strong>IP адрес:</strong> $ip</p>
                    <p><strong>Устройство:</strong> $device</p>
                </div>
                
                <p>Если это были вы, можете проигнорировать это сообщение.</p>
                
                <p style='color: #dc3545;'>
                    <strong>Если это были не вы:</strong>
                </p>
                <ul style='color: #dc3545;'>
                    <li>Немедленно смените пароль</li>
                    <li>Включите двухфакторную аутентификацию</li>
                    <li>Проверьте активные сессии в настройках аккаунта</li>
                </ul>
                
                <div style='text-align: center; margin: 30px 0;'>
                    <a href='{$this->config['app']['url']}/profile/security' style='background-color: #dc3545; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; display: inline-block;'>
                        Проверить безопасность
                    </a>
                </div>
                
                <p style='color: #666; font-size: 14px;'>
                    С уважением,<br>Команда безопасности $appName
                </p>
            </div>
        </body>
        </html>
        ";
    }
    
    private function getTwoFactorCodeTemplate($code) {
        return "
        <html>
        <body style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
            <div style='background-color: #f8f9fa; padding: 20px; text-align: center;'>
                <h1 style='color: #333;'>Код двухфакторной аутентификации</h1>
            </div>
            
            <div style='padding: 20px; text-align: center;'>
                <p>Ваш код для двухфакторной аутентификации:</p>
                
                <div style='background-color: #f8f9fa; border: 2px dashed #007bff; padding: 30px; margin: 30px 0; border-radius: 10px;'>
                    <h2 style='font-size: 36px; letter-spacing: 8px; margin: 0; color: #007bff; font-family: monospace;'>$code</h2>
                </div>
                
                <p style='color: #dc3545; font-weight: bold;'>Код действителен в течение 5 минут</p>
                
                <p style='color: #666; font-size: 14px; margin-top: 30px;'>
                    Если вы не запрашивали этот код, пожалуйста, игнорируйте это письмо или обратитесь в службу поддержки.
                </p>
            </div>
        </body>
        </html>
        ";
    }
    
    // Проверка доступности email сервиса
    public function testConnection() {
        try {
            $testEmail = $this->config['email']['from_address'];
            return $this->sendEmail($testEmail, 'Test Email', 'Test connection');
        } catch (Exception $e) {
            error_log("Email service test failed: " . $e->getMessage());
            return false;
        }
    }
    
    // Отправка массовых уведомлений
    public function sendBulkEmails($recipients, $subject, $message) {
        $results = [];
        
        foreach ($recipients as $email) {
            $results[$email] = $this->sendEmail($email, $subject, $message);
            
            // Небольшая задержка для предотвращения спама
            usleep(100000); // 0.1 секунды
        }
        
        return $results;
    }
}
?>