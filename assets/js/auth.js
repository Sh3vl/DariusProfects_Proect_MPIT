// Система авторизации
class AuthSystem {
    constructor() {
        this.apiUrl = '/api'; // Базовый URL API
        this.tokenKey = 'authToken';
        this.userKey = 'userData';
        this.init();
    }

    init() {
        this.setupEventListeners();
        this.checkAuthOnLoad();
    }

    setupEventListeners() {
        // Форма входа
        const loginForm = document.getElementById('login-form');
        if (loginForm) {
            loginForm.addEventListener('submit', (e) => {
                e.preventDefault();
                this.handleLogin(loginForm);
            });
        }

        // Форма регистрации
        const registerForm = document.getElementById('register-form');
        if (registerForm) {
            registerForm.addEventListener('submit', (e) => {
                e.preventDefault();
                this.handleRegister(registerForm);
            });
        }

        // Кнопка выхода
        const logoutBtn = document.querySelector('.btn-logout');
        if (logoutBtn) {
            logoutBtn.addEventListener('click', (e) => {
                e.preventDefault();
                this.handleLogout();
            });
        }

        // Переключение между формами
        this.setupFormSwitching();

        // Социальная авторизация
        this.setupSocialAuth();
    }

    setupFormSwitching() {
        const loginTab = document.getElementById('login-tab');
        const registerTab = document.getElementById('register-tab');
        const loginContent = document.getElementById('login-content');
        const registerContent = document.getElementById('register-content');

        if (loginTab && registerTab) {
            loginTab.addEventListener('click', () => {
                this.switchAuthForm('login', loginTab, registerTab, loginContent, registerContent);
            });

            registerTab.addEventListener('click', () => {
                this.switchAuthForm('register', registerTab, loginTab, registerContent, loginContent);
            });
        }
    }

    switchAuthForm(type, activeTab, inactiveTab, activeContent, inactiveContent) {
        // Переключение табов
        activeTab.classList.add('active');
        inactiveTab.classList.remove('active');

        // Переключение контента
        activeContent.classList.add('active');
        inactiveContent.classList.remove('active');

        // Очистка форм
        const forms = document.querySelectorAll('#auth-modal form');
        forms.forEach(form => {
            form.reset();
            // Удалить ошибки
            const errors = form.querySelectorAll('.error-message');
            errors.forEach(error => error.remove());
            const errorInputs = form.querySelectorAll('.error');
            errorInputs.forEach(input => input.classList.remove('error'));
        });
    }

    setupSocialAuth() {
        // Google авторизация
        const googleBtn = document.querySelector('.social-login-btn[data-provider="google"]');
        if (googleBtn) {
            googleBtn.addEventListener('click', () => {
                this.handleSocialLogin('google');
            });
        }

        // VK авторизация
        const vkBtn = document.querySelector('.social-login-btn[data-provider="vk"]');
        if (vkBtn) {
            vkBtn.addEventListener('click', () => {
                this.handleSocialLogin('vk');
            });
        }

        // Telegram авторизация
        const telegramBtn = document.querySelector('.social-login-btn[data-provider="telegram"]');
        if (telegramBtn) {
            telegramBtn.addEventListener('click', () => {
                this.handleSocialLogin('telegram');
            });
        }
    }

    // Обработка входа
    async handleLogin(form) {
        if (!window.app.validateForm(form)) {
            return;
        }

        const formData = new FormData(form);
        const loginData = {
            email: formData.get('email'),
            password: formData.get('password'),
            remember: formData.get('remember') === 'on'
        };

        const submitBtn = form.querySelector('button[type="submit"]');
        this.setButtonLoading(submitBtn, true);

        try {
            const response = await this.apiCall('/auth/login', 'POST', loginData);
            
            if (response.success) {
                // Сохранение данных пользователя
                this.saveAuthData(response.token, response.user);
                
                // Обновление UI
                window.app.currentUser = response.user;
                window.app.isAuthenticated = true;
                window.app.updateAuthUI();
                
                // Закрытие модального окна
                window.app.closeModal(document.getElementById('auth-modal'));
                
                // Уведомление об успехе
                window.app.showNotification(`Добро пожаловать, ${response.user.name}!`, 'success');
                
                // Обновление навигации
                if (window.navigation) {
                    window.navigation.updateNavigationByRole();
                }
            } else {
                throw new Error(response.message || 'Ошибка авторизации');
            }
        } catch (error) {
            window.app.showNotification(error.message || 'Ошибка входа в систему', 'error');
        } finally {
            this.setButtonLoading(submitBtn, false);
        }
    }

    // Обработка регистрации
    async handleRegister(form) {
        if (!window.app.validateForm(form)) {
            return;
        }

        const formData = new FormData(form);
        const registerData = {
            name: formData.get('name'),
            email: formData.get('email'),
            password: formData.get('password'),
            phone: formData.get('phone'),
            agree_terms: formData.get('agree_terms') === 'on'
        };

        // Вместо автоматической проверки несуществующего элемента
        const termsCheckbox = document.getElementById('terms-checkbox');
        if (!termsCheckbox || !termsCheckbox.checked) {
            this.showNotification('Необходимо согласиться с условиями использования', 'error');
            return false;
        }

        const submitBtn = form.querySelector('button[type="submit"]');
        this.setButtonLoading(submitBtn, true);

        try {
            const response = await this.apiCall('/auth/register', 'POST', registerData);
            
            if (response.success) {
                // Показать сообщение о необходимости подтверждения email (если требуется)
                if (response.requires_verification) {
                    window.app.showNotification('Проверьте email для подтверждения аккаунта', 'info');
                } else {
                    // Автоматический вход после регистрации
                    this.saveAuthData(response.token, response.user);
                    window.app.currentUser = response.user;
                    window.app.isAuthenticated = true;
                    window.app.updateAuthUI();
                    
                    window.app.closeModal(document.getElementById('auth-modal'));
                    window.app.showNotification('Регистрация прошла успешно!', 'success');
                    
                    if (window.navigation) {
                        window.navigation.updateNavigationByRole();
                    }
                }
            } else {
                throw new Error(response.message || 'Ошибка регистрации');
            }
        } catch (error) {
            window.app.showNotification(error.message || 'Ошибка регистрации', 'error');
        } finally {
            this.setButtonLoading(submitBtn, false);
        }
    }

    // Обработка выхода
    async handleLogout() {
        try {
            // Запрос на сервер для деактивации токена
            await this.apiCall('/auth/logout', 'POST');
        } catch (error) {
            console.warn('Ошибка при выходе:', error);
        }

        // Очистка локальных данных
        this.clearAuthData();
        
        // Обновление состояния приложения
        window.app.currentUser = null;
        window.app.isAuthenticated = false;
        window.app.updateAuthUI();
        
        // Переход на главную страницу
        if (window.navigation) {
            window.navigation.showPage('dashboard');
            window.navigation.updateNavigationByRole();
        }
        
        window.app.showNotification('Вы вышли из системы', 'info');
    }

    // Социальная авторизация
    handleSocialLogin(provider) {
        const popup = window.open(
            `${this.apiUrl}/auth/social/${provider}`,
            'social-login',
            'width=600,height=600,scrollbars=yes,resizable=yes'
        );

        // Проверка закрытия попапа
        const checkClosed = setInterval(() => {
            if (popup.closed) {
                clearInterval(checkClosed);
                // Проверить, была ли успешная авторизация
                this.checkSocialAuthResult();
            }
        }, 1000);

        // Слушать сообщения от попапа
        window.addEventListener('message', (event) => {
            if (event.origin !== window.location.origin) return;

            if (event.data.type === 'SOCIAL_AUTH_SUCCESS') {
                popup.close();
                this.handleSocialAuthSuccess(event.data);
            } else if (event.data.type === 'SOCIAL_AUTH_ERROR') {
                popup.close();
                window.app.showNotification(event.data.message || 'Ошибка авторизации', 'error');
            }
        });
    }

    async checkSocialAuthResult() {
        try {
            const response = await this.apiCall('/auth/social/result', 'GET');
            if (response.success && response.user) {
                this.handleSocialAuthSuccess(response);
            }
        } catch (error) {
            // Игнорируем ошибки, возможно авторизация была отменена
            console.log('Социальная авторизация отменена или неуспешна');
        }
    }

    handleSocialAuthSuccess(data) {
        // Сохранение данных пользователя
        this.saveAuthData(data.token, data.user);
        
        // Обновление UI
        window.app.currentUser = data.user;
        window.app.isAuthenticated = true;
        window.app.updateAuthUI();
        
        // Закрытие модального окна
        window.app.closeModal(document.getElementById('auth-modal'));
        
        // Уведомление
        window.app.showNotification(`Добро пожаловать, ${data.user.name}!`, 'success');
        
        // Обновление навигации
        if (window.navigation) {
            window.navigation.updateNavigationByRole();
        }
    }

    // Восстановление пароля
    async handlePasswordReset(email) {
        try {
            const response = await this.apiCall('/auth/password/reset', 'POST', { email });
            
            if (response.success) {
                window.app.showNotification('Ссылка для восстановления пароля отправлена на email', 'success');
                return true;
            } else {
                throw new Error(response.message || 'Ошибка отправки');
            }
        } catch (error) {
            window.app.showNotification(error.message || 'Ошибка восстановления пароля', 'error');
            return false;
        }
    }

    // Проверка авторизации при загрузке
    async checkAuthOnLoad() {
        const token = this.getToken();
        if (!token) return;

        try {
            const response = await this.apiCall('/auth/me', 'GET');
            
            if (response.success && response.user) {
                window.app.currentUser = response.user;
                window.app.isAuthenticated = true;
                window.app.updateAuthUI();
                
                if (window.navigation) {
                    window.navigation.updateNavigationByRole();
                }
            } else {
                // Токен недействителен, очищаем данные
                this.clearAuthData();
            }
        } catch (error) {
            // Ошибка проверки токена, очищаем данные
            this.clearAuthData();
            console.warn('Ошибка проверки авторизации:', error);
        }
    }

    // Обновление профиля пользователя
    async updateProfile(profileData) {
        try {
            const response = await this.apiCall('/auth/profile', 'PUT', profileData);
            
            if (response.success) {
                // Обновляем данные пользователя
                window.app.currentUser = { ...window.app.currentUser, ...response.user };
                this.saveUserData(window.app.currentUser);
                window.app.updateAuthUI();
                
                window.app.showNotification('Профиль обновлен', 'success');
                return true;
            } else {
                throw new Error(response.message || 'Ошибка обновления');
            }
        } catch (error) {
            window.app.showNotification(error.message || 'Ошибка обновления профиля', 'error');
            return false;
        }
    }

    // Смена пароля
    async changePassword(currentPassword, newPassword) {
        try {
            const response = await this.apiCall('/auth/password/change', 'PUT', {
                current_password: currentPassword,
                new_password: newPassword
            });
            
            if (response.success) {
                window.app.showNotification('Пароль изменен', 'success');
                return true;
            } else {
                throw new Error(response.message || 'Ошибка смены пароля');
            }
        } catch (error) {
            window.app.showNotification(error.message || 'Ошибка смены пароля', 'error');
            return false;
        }
    }

    // API вызовы
    async apiCall(endpoint, method = 'GET', data = null) {
        const url = this.apiUrl + endpoint;
        const options = {
            method,
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            }
        };

        // Добавление токена авторизации
        const token = this.getToken();
        if (token) {
            options.headers['Authorization'] = `Bearer ${token}`;
        }

        // Добавление данных для POST/PUT запросов
        if (data && ['POST', 'PUT', 'PATCH'].includes(method)) {
            options.body = JSON.stringify(data);
        }

        try {
            const response = await fetch(url, options);
            
            // Проверка статуса ответа
            if (response.status === 401) {
                // Неавторизованный доступ, очистить данные
                this.clearAuthData();
                window.app.currentUser = null;
                window.app.isAuthenticated = false;
                window.app.updateAuthUI();
                throw new Error('Сессия истекла, необходимо войти заново');
            }

            const result = await response.json();
            
            if (!response.ok) {
                throw new Error(result.message || `HTTP ${response.status}`);
            }

            return result;
        } catch (error) {
            if (error.name === 'TypeError' && error.message.includes('fetch')) {
                throw new Error('Проблемы с подключением к серверу');
            }
            throw error;
        }
    }

    // Утилиты для работы с данными авторизации
    saveAuthData(token, user) {
        localStorage.setItem(this.tokenKey, token);
        localStorage.setItem(this.userKey, JSON.stringify(user));
    }

    saveUserData(user) {
        localStorage.setItem(this.userKey, JSON.stringify(user));
    }

    getToken() {
        return localStorage.getItem(this.tokenKey);
    }

    getUserData() {
        const userData = localStorage.getItem(this.userKey);
        return userData ? JSON.parse(userData) : null;
    }

    clearAuthData() {
        localStorage.removeItem(this.tokenKey);
        localStorage.removeItem(this.userKey);
    }

    // Состояние кнопки загрузки
    setButtonLoading(button, isLoading) {
        if (!button) return;

        if (isLoading) {
            button.disabled = true;
            button.dataset.originalText = button.textContent;
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Загрузка...';
        } else {
            button.disabled = false;
            button.textContent = button.dataset.originalText || 'Отправить';
        }
    }

    // Валидация токена
    isTokenValid() {
        const token = this.getToken();
        if (!token) return false;

        try {
            // Простая проверка JWT токена (можно расширить)
            const payload = JSON.parse(atob(token.split('.')[1]));
            return payload.exp > Date.now() / 1000;
        } catch (error) {
            return false;
        }
    }

    // Автоматическое обновление токена
    async refreshToken() {
        try {
            const response = await this.apiCall('/auth/refresh', 'POST');
            
            if (response.success && response.token) {
                localStorage.setItem(this.tokenKey, response.token);
                return true;
            } else {
                this.clearAuthData();
                return false;
            }
        } catch (error) {
            this.clearAuthData();
            return false;
        }
    }

    // Проверка и обновление токена перед запросами
    async ensureValidToken() {
        if (!this.isTokenValid()) {
            const refreshed = await this.refreshToken();
            if (!refreshed) {
                window.app.openModal('auth-modal');
                return false;
            }
        }
        return true;
    }

    // Настройка автообновления токена
    setupTokenRefresh() {
        // Проверяем токен каждые 5 минут
        setInterval(async () => {
            if (window.app.isAuthenticated) {
                await this.ensureValidToken();
            }
        }, 5 * 60 * 1000);
    }

    // Двухфакторная аутентификация
    async enableTwoFactor() {
        try {
            const response = await this.apiCall('/auth/2fa/enable', 'POST');
            
            if (response.success) {
                return {
                    qr_code: response.qr_code,
                    secret: response.secret,
                    backup_codes: response.backup_codes
                };
            } else {
                throw new Error(response.message || 'Ошибка включения 2FA');
            }
        } catch (error) {
            window.app.showNotification(error.message, 'error');
            throw error;
        }
    }

    async verifyTwoFactor(code) {
        try {
            const response = await this.apiCall('/auth/2fa/verify', 'POST', { code });
            
            if (response.success) {
                window.app.showNotification('Двухфакторная аутентификация включена', 'success');
                return true;
            } else {
                throw new Error(response.message || 'Неверный код');
            }
        } catch (error) {
            window.app.showNotification(error.message, 'error');
            return false;
        }
    }

    async disableTwoFactor(code) {
        try {
            const response = await this.apiCall('/auth/2fa/disable', 'POST', { code });
            
            if (response.success) {
                window.app.showNotification('Двухфакторная аутентификация отключена', 'success');
                return true;
            } else {
                throw new Error(response.message || 'Неверный код');
            }
        } catch (error) {
            window.app.showNotification(error.message, 'error');
            return false;
        }
    }

    // Управление сессиями
    async getActiveSessions() {
        try {
            const response = await this.apiCall('/auth/sessions', 'GET');
            return response.sessions || [];
        } catch (error) {
            window.app.handleApiError(error);
            return [];
        }
    }

    async terminateSession(sessionId) {
        try {
            const response = await this.apiCall(`/auth/sessions/${sessionId}`, 'DELETE');
            
            if (response.success) {
                window.app.showNotification('Сессия завершена', 'success');
                return true;
            }
        } catch (error) {
            window.app.handleApiError(error);
            return false;
        }
    }

    async terminateAllSessions() {
        try {
            const response = await this.apiCall('/auth/sessions/all', 'DELETE');
            
            if (response.success) {
                // Выходим из текущей сессии
                this.handleLogout();
                window.app.showNotification('Все сессии завершены', 'success');
                return true;
            }
        } catch (error) {
            window.app.handleApiError(error);
            return false;
        }
    }

    // Проверка безопасности аккаунта
    async getSecurityInfo() {
        try {
            const response = await this.apiCall('/auth/security', 'GET');
            return response.security || {};
        } catch (error) {
            window.app.handleApiError(error);
            return {};
        }
    }

    // Уведомления безопасности
    setupSecurityNotifications() {
        // Проверяем подозрительную активность
        if (window.app.isAuthenticated) {
            this.checkSuspiciousActivity();
        }
    }

    async checkSuspiciousActivity() {
        try {
            const response = await this.apiCall('/auth/security/check', 'GET');
            
            if (response.has_alerts) {
                response.alerts.forEach(alert => {
                    window.app.showNotification(alert.message, 'warning');
                });
            }
        } catch (error) {
            // Игнорируем ошибки проверки безопасности
            console.warn('Ошибка проверки безопасности:', error);
        }
    }
}

// Добавление стилей для авторизации
const authStyles = `
<style>
.btn-loading {
    position: relative;
    pointer-events: none;
}

.btn-loading i {
    margin-right: 0.5rem;
}

.social-login-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    width: 100%;
    padding: 0.75rem;
    border: 1px solid rgba(255, 255, 255, 0.2);
    background: transparent;
    color: var(--text-primary);
    border-radius: var(--border-radius);
    cursor: pointer;
    transition: var(--transition);
    text-decoration: none;
    font-size: 0.95rem;
}

.social-login-btn:hover {
    background: rgba(255, 255, 255, 0.1);
    transform: translateY(-2px);
}

.social-login-btn i {
    font-size: 1.2rem;
}

.social-login-btn[data-provider="google"] {
    border-color: #db4437;
}

.social-login-btn[data-provider="google"]:hover {
    background: rgba(219, 68, 55, 0.1);
    border-color: #db4437;
}

.social-login-btn[data-provider="vk"] {
    border-color: #4c75a3;
}

.social-login-btn[data-provider="vk"]:hover {
    background: rgba(76, 117, 163, 0.1);
    border-color: #4c75a3;
}

.social-login-btn[data-provider="telegram"] {
    border-color: #0088cc;
}

.social-login-btn[data-provider="telegram"]:hover {
    background: rgba(0, 136, 204, 0.1);
    border-color: #0088cc;
}

.auth-divider {
    display: flex;
    align-items: center;
    margin: 1.5rem 0;
    color: var(--text-secondary);
    font-size: 0.9rem;
}

.auth-divider::before,
.auth-divider::after {
    content: '';
    flex: 1;
    height: 1px;
    background: rgba(255, 255, 255, 0.2);
}

.auth-divider::before {
    margin-right: 1rem;
}

.auth-divider::after {
    margin-left: 1rem;
}

.password-strength {
    margin-top: 0.5rem;
}

.password-strength-bar {
    height: 4px;
    background: rgba(255, 255, 255, 0.1);
    border-radius: 2px;
    overflow: hidden;
    margin-bottom: 0.5rem;
}

.password-strength-fill {
    height: 100%;
    transition: var(--transition);
    border-radius: 2px;
}

.password-strength-fill.weak {
    width: 33%;
    background: var(--danger-color);
}

.password-strength-fill.medium {
    width: 66%;
    background: var(--warning-color);
}

.password-strength-fill.strong {
    width: 100%;
    background: var(--success-color);
}

.password-strength-text {
    font-size: 0.8rem;
    color: var(--text-secondary);
}

.security-alert {
    background: rgba(225, 112, 85, 0.1);
    border: 1px solid var(--danger-color);
    color: var(--danger-color);
    padding: 1rem;
    border-radius: var(--border-radius);
    margin-bottom: 1rem;
    font-size: 0.9rem;
}

.two-factor-setup {
    text-align: center;
    padding: 2rem;
}

.qr-code-container {
    margin: 1.5rem 0;
    padding: 1rem;
    background: white;
    border-radius: var(--border-radius);
    display: inline-block;
}

.backup-codes {
    background: rgba(255, 255, 255, 0.05);
    border: 1px solid rgba(255, 255, 255, 0.2);
    border-radius: var(--border-radius);
    padding: 1rem;
    margin: 1rem 0;
    font-family: monospace;
    font-size: 0.9rem;
}

.backup-codes h4 {
    margin: 0 0 1rem 0;
    color: var(--warning-color);
}

.backup-codes-list {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0.5rem;
    list-style: none;
    padding: 0;
    margin: 0;
}

.session-item {
    background: rgba(255, 255, 255, 0.05);
    border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: var(--border-radius);
    padding: 1rem;
    margin-bottom: 1rem;
}

.session-header {
    display: flex;
    justify-content: between;
    align-items: flex-start;
    margin-bottom: 0.5rem;
}

.session-info h4 {
    margin: 0;
    font-size: 1rem;
    color: var(--text-primary);
}

.session-details {
    color: var(--text-secondary);
    font-size: 0.9rem;
    margin: 0.5rem 0;
}

.session-current {
    background: rgba(108, 92, 231, 0.1);
    border-color: var(--primary-color);
}

.session-current .session-info h4::after {
    content: ' (Текущая)';
    color: var(--primary-color);
    font-weight: normal;
    font-size: 0.8rem;
}
</style>
`;

// Добавление стилей
document.head.insertAdjacentHTML('beforeend', authStyles);

// Инициализация системы авторизации
const authSystem = new AuthSystem();
window.authSystem = authSystem;

// Утилита для работы с паролями
class PasswordUtils {
    static checkStrength(password) {
        let strength = 0;
        let feedback = [];

        if (password.length >= 8) {
            strength += 1;
        } else {
            feedback.push('Минимум 8 символов');
        }

        if (/[a-z]/.test(password)) {
            strength += 1;
        } else {
            feedback.push('Строчные буквы');
        }

        if (/[A-Z]/.test(password)) {
            strength += 1;
        } else {
            feedback.push('Заглавные буквы');
        }

        if (/[0-9]/.test(password)) {
            strength += 1;
        } else {
            feedback.push('Цифры');
        }

        if (/[^A-Za-z0-9]/.test(password)) {
            strength += 1;
        } else {
            feedback.push('Специальные символы');
        }

        if (password.length >= 12) {
            strength += 1;
        }

        let level = 'weak';
        if (strength >= 4) level = 'medium';
        if (strength >= 5) level = 'strong';

        return {
            strength: strength,
            level: level,
            feedback: feedback,
            score: Math.min(100, (strength / 6) * 100)
        };
    }

    static setupPasswordStrengthIndicator(passwordInput) {
        const container = passwordInput.parentNode;
        
        // Создаем индикатор если его нет
        let strengthContainer = container.querySelector('.password-strength');
        if (!strengthContainer) {
            strengthContainer = document.createElement('div');
            strengthContainer.className = 'password-strength';
            strengthContainer.innerHTML = `
                <div class="password-strength-bar">
                    <div class="password-strength-fill"></div>
                </div>
                <div class="password-strength-text"></div>
            `;
            container.appendChild(strengthContainer);
        }

        const strengthFill = strengthContainer.querySelector('.password-strength-fill');
        const strengthText = strengthContainer.querySelector('.password-strength-text');

        passwordInput.addEventListener('input', (e) => {
            const password = e.target.value;
            
            if (!password) {
                strengthContainer.style.display = 'none';
                return;
            }

            strengthContainer.style.display = 'block';
            const result = this.checkStrength(password);

            // Обновляем индикатор
            strengthFill.className = `password-strength-fill ${result.level}`;
            
            const levelTexts = {
                weak: 'Слабый',
                medium: 'Средний',
                strong: 'Сильный'
            };

            strengthText.textContent = `${levelTexts[result.level]} пароль`;
            
            if (result.feedback.length > 0 && result.level === 'weak') {
                strengthText.textContent += ` (требуется: ${result.feedback.join(', ')})`;
            }
        });
    }
}

// Инициализация индикаторов силы пароля
document.addEventListener('DOMContentLoaded', () => {
    const passwordInputs = document.querySelectorAll('input[type="password"][data-strength]');
    passwordInputs.forEach(input => {
        PasswordUtils.setupPasswordStrengthIndicator(input);
    });
});

// Добавляем обработчик восстановления пароля
document.addEventListener('DOMContentLoaded', () => {
    const forgotPasswordLink = document.querySelector('.forgot-password-link');
    
    if (forgotPasswordLink) {
        forgotPasswordLink.addEventListener('click', (e) => {
            e.preventDefault();
            showPasswordResetModal();
        });
    }
});

// Модальное окно восстановления пароля
function showPasswordResetModal() {
    // Создаем модальное окно если его нет
    let modal = document.getElementById('password-reset-modal');
    if (!modal) {
        modal = document.createElement('div');
        modal.id = 'password-reset-modal';
        modal.className = 'modal';
        modal.innerHTML = `
            <div class="modal-content">
                <div class="modal-header">
                    <h3>Восстановление пароля</h3>
                    <button class="modal-close">&times;</button>
                </div>
                <div class="modal-body">
                    <form id="password-reset-form">
                        <div class="form-group">
                            <label for="reset-email">Email адрес</label>
                            <input type="email" id="reset-email" name="email" required
                                   placeholder="Введите ваш email">
                        </div>
                        <button type="submit" class="btn btn-primary btn-block">
                            Отправить ссылку
                        </button>
                    </form>
                    <div class="reset-success" style="display: none;">
                        <i class="fas fa-check-circle"></i>
                        <h4>Письмо отправлено!</h4>
                        <p>Проверьте вашу электронную почту и следуйте инструкциям для восстановления пароля.</p>
                    </div>
                </div>
            </div>
        `;
        document.body.appendChild(modal);

        // Обработчик формы
        const form = modal.querySelector('#password-reset-form');
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(form);
            const email = formData.get('email');
            
            const submitBtn = form.querySelector('button[type="submit"]');
            authSystem.setButtonLoading(submitBtn, true);

            const success = await authSystem.handlePasswordReset(email);
            
            authSystem.setButtonLoading(submitBtn, false);

            if (success) {
                form.style.display = 'none';
                modal.querySelector('.reset-success').style.display = 'block';
                
                // Автоматическое закрытие через 5 секунд
                setTimeout(() => {
                    window.app.closeModal(modal);
                    // Сброс модала для повторного использования
                    setTimeout(() => {
                        form.style.display = 'block';
                        modal.querySelector('.reset-success').style.display = 'none';
                        form.reset();
                    }, 500);
                }, 5000);
            }
        });
    }

    window.app.openModal(modal);
}

// Инициализация обработчиков авторизации
document.addEventListener('DOMContentLoaded', function() {
    // Кнопка входа
    const loginBtn = document.getElementById('login-btn');
    const loginModal = document.getElementById('login-modal');
    const loginModalClose = document.getElementById('login-modal-close');

    // Кнопка регистрации  
    const registerBtn = document.getElementById('register-btn');
    const registerModal = document.getElementById('register-modal');
    const registerModalClose = document.getElementById('register-modal-close');

    // Открытие модального окна входа
    if (loginBtn && loginModal) {
        loginBtn.addEventListener('click', function() {
            loginModal.classList.remove('hidden');
        });
    }

    // Открытие модального окна регистрации
    if (registerBtn && registerModal) {
        registerBtn.addEventListener('click', function() {
            registerModal.classList.remove('hidden');
        });
    }

    // Закрытие модального окна входа
    if (loginModalClose && loginModal) {
        loginModalClose.addEventListener('click', function() {
            loginModal.classList.add('hidden');
        });
    }

    // Закрытие модального окна регистрации
    if (registerModalClose && registerModal) {
        registerModalClose.addEventListener('click', function() {
            registerModal.classList.add('hidden');
        });
    }

    // Закрытие по клику на overlay
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('modal-overlay')) {
            const modal = e.target.closest('.modal');
            if (modal) {
                modal.classList.add('hidden');
            }
        }
    });

    // Закрытие по ESC
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            const openModal = document.querySelector('.modal:not(.hidden)');
            if (openModal) {
                openModal.classList.add('hidden');
            }
        }
    });
});