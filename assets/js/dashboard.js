class Dashboard {
    constructor() {
        this.user = null;
        this.stats = this.getDefaultStats();
        this.isInitialized = false;
    }

    getDefaultStats() {
        return {
            projects: 0,
            aiRequests: 0,
            socialPosts: 0,
            totalUsage: 0
        };
    }

    async init() {
        console.log('Dashboard: Инициализация...');
        
        this.loadUserData();
        this.setupEventListeners();
        this.initializeUI();
        this.isInitialized = true;
        
        console.log('Dashboard: Готов к работе');
    }

    initializeUI() {
        if (this.isUserLoggedIn()) {
            this.showUserDashboard();
        } else {
            this.showGuestDashboard();
        }
    }

    setupEventListeners() {
        const loginBtn = document.getElementById('login-btn');
        const registerBtn = document.getElementById('register-btn');
        const logoutBtn = document.getElementById('logout-btn');

        if (loginBtn) {
            loginBtn.addEventListener('click', (e) => {
                e.preventDefault();
                this.showLoginModal();
            });
        }

        if (registerBtn) {
            registerBtn.addEventListener('click', (e) => {
                e.preventDefault();
                this.showRegisterModal();
            });
        }

        if (logoutBtn) {
            logoutBtn.addEventListener('click', (e) => {
                e.preventDefault();
                this.logout();
            });
        }
    }

    showGuestDashboard() {
        console.log('Dashboard: Показ гостевого интерфейса');
        
        const authSection = document.getElementById('auth-section');
        if (authSection) {
            authSection.classList.remove('hidden');
        }
        
        const userInfo = document.getElementById('user-info');
        if (userInfo) {
            userInfo.classList.add('hidden');
        }
        
        const adminMenu = document.getElementById('admin-menu');
        if (adminMenu) {
            adminMenu.classList.add('hidden');
        }
        
        this.updateStatsDisplay();
        
        if (window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1') {
            setTimeout(() => this.debugAuthState(), 100);
        }
    }

    showUserDashboard() {
        console.log('Dashboard: Показ пользовательского интерфейса');
        
        const authSection = document.getElementById('auth-section');
        if (authSection) {
            authSection.classList.add('hidden');
        }
        
        const userInfo = document.getElementById('user-info');
        if (userInfo) {
            userInfo.classList.remove('hidden');
        }
        
        if (this.user && (this.user.role === 'admin' || this.user.role === 'moderator')) {
            const adminMenu = document.getElementById('admin-menu');
            if (adminMenu) {
                adminMenu.classList.remove('hidden');
            }
            
            if (window.navigation) {
                window.navigation.handleAuthChange(true, this.user.role);
            }
        }
        
        this.updateUserInfo();
        this.updateStatsDisplay();
        
        if (window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1') {
            setTimeout(() => this.debugAuthState(), 100);
        }
    }

    debugAuthState() {
        const authSection = document.getElementById('auth-section');
        const userInfo = document.getElementById('user-info');
        
        console.log('=== DEBUG AUTH STATE ===');
        console.log('User logged in:', this.isUserLoggedIn());
        console.log('User data:', this.user);
        console.log('Auth section visible:', authSection && !authSection.classList.contains('hidden'));
        console.log('User info visible:', userInfo && !userInfo.classList.contains('hidden'));
        console.log('Auth section classes:', authSection?.classList.toString());
        console.log('User info classes:', userInfo?.classList.toString());
        console.log('========================');
    }

    updateUserInfo() {
        if (!this.user) return;

        const usernameElement = document.getElementById('username');
        const userRoleElement = document.getElementById('user-role');
        const userAvatarElement = document.getElementById('user-avatar');

        if (usernameElement) {
            usernameElement.textContent = this.user.name || this.user.email || 'Пользователь';
        }

        if (userRoleElement) {
            const roleNames = {
                'user': 'Пользователь',
                'premium': 'Premium',
                'admin': 'Администратор',
                'moderator': 'Модератор'
            };
            userRoleElement.textContent = roleNames[this.user.role] || 'Пользователь';
        }

        if (userAvatarElement) {
            if (this.user.avatar) {
                userAvatarElement.innerHTML = `<img src="${this.user.avatar}" alt="Avatar">`;
            } else {
                const initials = this.getUserInitials(this.user.name || this.user.email);
                userAvatarElement.innerHTML = initials;
            }
        }
    }

    getUserInitials(name) {
        if (!name) return 'U';
        return name.split(' ').map(word => word[0]).join('').toUpperCase().slice(0, 2);
    }

    updateStatsDisplay() {
        const statsElements = {
            projects: document.getElementById('stats-projects'),
            aiRequests: document.getElementById('stats-ai'),
            socialPosts: document.getElementById('stats-social'),
            totalUsage: document.getElementById('stats-usage')
        };

        Object.keys(statsElements).forEach(key => {
            const element = statsElements[key];
            if (element) {
                element.textContent = this.stats[key] || 0;
            }
        });
    }

    showLoginModal() {
        if (window.authManager) {
            window.authManager.showLogin();
        } else {
            this.showNotification('Система авторизации недоступна', 'error');
        }
    }

    showRegisterModal() {
        if (window.authManager) {
            window.authManager.showRegister();
        } else {
            this.showNotification('Система регистрации недоступна', 'error');
        }
    }

    async login(credentials) {
        try {
            console.log('Dashboard: Попытка входа для:', credentials.email);

            const mockUser = {
                id: 1,
                email: credentials.email,
                name: credentials.email.split('@')[0],
                role: credentials.email.includes('admin') ? 'admin' : 'user',
                avatar: null,
                createdAt: new Date().toISOString()
            };

            this.user = mockUser;
            this.saveUserData();
            this.showUserDashboard();
            
            this.showNotification('Добро пожаловать!', 'success');
            
            if (window.authManager && window.authManager.closeModal) {
                window.authManager.closeModal();
            }

            return { success: true, user: mockUser };
            
        } catch (error) {
            console.error('Dashboard: Ошибка входа:', error);
            this.showNotification('Ошибка при входе в систему', 'error');
            return { success: false, error: error.message };
        }
    }

    async register(userData) {
        try {
            console.log('Dashboard: Попытка регистрации для:', userData.email);

            const mockUser = {
                id: Date.now(),
                email: userData.email,
                name: userData.name || userData.email.split('@')[0],
                role: 'user',
                                avatar: null,
                createdAt: new Date().toISOString(),
                isVerified: false
            };

            this.user = mockUser;
            this.saveUserData();
            this.showUserDashboard();
            
            this.showNotification('Регистрация успешна! Добро пожаловать!', 'success');
            
            if (window.authManager && window.authManager.closeModal) {
                window.authManager.closeModal();
            }

            return { success: true, user: mockUser };
            
        } catch (error) {
            console.error('Dashboard: Ошибка регистрации:', error);
            this.showNotification('Ошибка при регистрации', 'error');
            return { success: false, error: error.message };
        }
    }

    logout() {
        console.log('Dashboard: Выход из системы');
        
        this.user = null;
        this.stats = this.getDefaultStats();
        
        localStorage.removeItem('user_data');
        localStorage.removeItem('user_stats');
        
        this.showGuestDashboard();
        this.showNotification('Вы вышли из системы', 'info');
        
        if (window.navigation) {
            window.navigation.handleAuthChange(false);
        }
    }

    isUserLoggedIn() {
        return this.user !== null && this.user.id;
    }

    getCurrentUser() {
        return this.user;
    }

    updateUserStats(newStats) {
        this.stats = { ...this.stats, ...newStats };
        this.saveUserStats();
        this.updateStatsDisplay();
    }

    incrementStat(statName, value = 1) {
        if (this.stats.hasOwnProperty(statName)) {
            this.stats[statName] += value;
            this.saveUserStats();
            this.updateStatsDisplay();
        }
    }

    saveUserData() {
        if (this.user) {
            localStorage.setItem('user_data', JSON.stringify(this.user));
        }
    }

    saveUserStats() {
        localStorage.setItem('user_stats', JSON.stringify(this.stats));
    }

    loadUserData() {
        const userData = localStorage.getItem('user_data');
        if (userData) {
            try {
                this.user = JSON.parse(userData);
                console.log('Dashboard: Данные пользователя загружены:', this.user.name || this.user.email);
            } catch (e) {
                console.error('Dashboard: Ошибка парсинга данных пользователя:', e);
                localStorage.removeItem('user_data');
                this.user = null;
            }
        }
        
        const statsData = localStorage.getItem('user_stats');
        if (statsData) {
            try {
                this.stats = JSON.parse(statsData);
            } catch (e) {
                console.error('Dashboard: Ошибка парсинга статистики:', e);
                localStorage.removeItem('user_stats');
                this.stats = this.getDefaultStats();
            }
        }
    }

    showNotification(message, type = 'info') {
        if (window.notifications) {
            window.notifications.show(message, type);
        } else {
            console.log(`${type.toUpperCase()}: ${message}`);
        }
    }

    handleAuthSuccess(userData) {
        console.log('Dashboard: Успешная авторизация:', userData);
        this.user = userData;
        this.saveUserData();
        this.showUserDashboard();
        
        if (window.navigation) {
            window.navigation.handleAuthChange(true, userData.role);
        }
    }

    handleAuthError(error) {
        console.error('Dashboard: Ошибка авторизации:', error);
        this.showNotification(error.message || 'Ошибка авторизации', 'error');
    }

    getStats() {
        return { ...this.stats };
    }

    resetStats() {
        this.stats = this.getDefaultStats();
        this.saveUserStats();
        this.updateStatsDisplay();
        this.showNotification('Статистика сброшена', 'info');
    }

    updateProfile(profileData) {
        if (!this.user) return false;
        
        this.user = { ...this.user, ...profileData };
        this.saveUserData();
        this.updateUserInfo();
        this.showNotification('Профиль обновлен', 'success');
        
        return true;
    }

    deleteAccount() {
        if (!this.user) return false;
        
        if (confirm('Вы уверены, что хотите удалить аккаунт? Это действие нельзя отменить.')) {
            this.logout();
            this.showNotification('Аккаунт удален', 'info');
            return true;
        }
        
        return false;
    }

    exportData() {
        if (!this.user) return null;
        
        const exportData = {
            user: this.user,
            stats: this.stats,
            exportDate: new Date().toISOString()
        };
        
        const dataStr = JSON.stringify(exportData, null, 2);
        const dataBlob = new Blob([dataStr], { type: 'application/json' });
        
        const link = document.createElement('a');
        link.href = URL.createObjectURL(dataBlob);
        link.download = `user_data_${this.user.id}_${new Date().toISOString().split('T')[0]}.json`;
        link.click();
        
        this.showNotification('Данные экспортированы', 'success');
        return exportData;
    }

    importData(file) {
        return new Promise((resolve, reject) => {
            const reader = new FileReader();
            
            reader.onload = (e) => {
                try {
                    const data = JSON.parse(e.target.result);
                    
                    if (data.user && data.stats) {
                        this.user = data.user;
                        this.stats = data.stats;
                        this.saveUserData();
                        this.saveUserStats();
                        this.showUserDashboard();
                        this.showNotification('Данные импортированы', 'success');
                        resolve(data);
                    } else {
                        throw new Error('Неверный формат файла');
                    }
                } catch (error) {
                    this.showNotification('Ошибка импорта данных', 'error');
                    reject(error);
                }
            };
            
            reader.onerror = () => {
                this.showNotification('Ошибка чтения файла', 'error');
                reject(new Error('File read error'));
            };
            
            reader.readAsText(file);
        });
    }

    getUserRole() {
        return this.user ? this.user.role : 'guest';
    }

    hasPermission(permission) {
        const rolePermissions = {
            'guest': [],
            'user': ['view_profile', 'edit_profile'],
            'premium': ['view_profile', 'edit_profile', 'premium_features'],
            'moderator': ['view_profile', 'edit_profile', 'moderate_content', 'view_users'],
            'admin': ['view_profile', 'edit_profile', 'moderate_content', 'view_users', 'manage_users', 'system_settings']
        };
        
        const userRole = this.getUserRole();
        const permissions = rolePermissions[userRole] || [];
        
        return permissions.includes(permission);
    }

    destroy() {
        console.log('Dashboard: Уничтожение...');
        this.user = null;
        this.stats = this.getDefaultStats();
        this.isInitialized = false;
    }
}

document.addEventListener('DOMContentLoaded', () => {
    if (!window.dashboard) {
        window.dashboard = new Dashboard();
        window.dashboard.init();
    }
});

if (typeof module !== 'undefined' && module.exports) {
    module.exports = Dashboard;
}