// Основные функции приложения
class App {
    constructor() {
        this.currentUser = null;
        this.isAuthenticated = false;
        this.init();
    }

    init() {
        this.setupEventListeners();
        this.checkAuthStatus();
        this.setupMobileNavigation();
    }

    setupEventListeners() {
        // Обработка кликов по документу
        document.addEventListener('click', (e) => {
            // Закрытие модальных окон при клике на overlay
            if (e.target.classList.contains('modal-overlay')) {
                this.closeModal(e.target.closest('.modal'));
            }
        });

        // Обработка нажатий клавиш
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                const openModal = document.querySelector('.modal:not(.hidden)');
                if (openModal) {
                    this.closeModal(openModal);
                }
            }
        });
    }

    // Проверка статуса авторизации
    checkAuthStatus() {
        const userData = localStorage.getItem('userData');
        if (userData) {
            try {
                this.currentUser = JSON.parse(userData);
                this.isAuthenticated = true;
                this.updateAuthUI();
            } catch (error) {
                console.error('Ошибка парсинга данных пользователя:', error);
                localStorage.removeItem('userData');
            }
        }
    }

    // Обновление интерфейса авторизации
    updateAuthUI() {
        const authSection = document.querySelector('.auth-section');
        const userProfile = document.querySelector('.user-info');
        
        if (this.isAuthenticated && this.currentUser) {
            authSection.style.display = 'block';
            userProfile.style.display = 'flex';
            
            // Обновляем данные пользователя
            document.querySelector('.username').textContent = this.currentUser.name || 'Пользователь';
            document.querySelector('.user-role').textContent = this.getUserRoleText(this.currentUser.role);
            
            // Показываем админские пункты меню если пользователь админ
            if (this.currentUser.role === 'admin') {
                this.showAdminMenu();
            }
        } else {
            authSection.style.display = 'block';
            userProfile.style.display = 'none';
            this.hideAdminMenu();
        }
    }

    getUserRoleText(role) {
        const roles = {
            'user': 'Пользователь',
            'premium': 'Premium',
            'admin': 'Администратор',
            'moderator': 'Модератор'
        };
        return roles[role] || 'Пользователь';
    }

    showAdminMenu() {
        const adminItems = document.querySelectorAll('.nav-item[data-admin]');
        adminItems.forEach(item => {
            item.style.display = 'block';
        });
    }

    hideAdminMenu() {
        const adminItems = document.querySelectorAll('.nav-item[data-admin]');
        adminItems.forEach(item => {
            item.style.display = 'none';
        });
    }

    // Работа с модальными окнами
    openModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
            
            // Фокус на первое поле ввода
            const firstInput = modal.querySelector('input');
            if (firstInput) {
                setTimeout(() => firstInput.focus(), 100);
            }
        }
    }

    closeModal(modal) {
        if (modal) {
            modal.classList.add('hidden');
            document.body.style.overflow = '';
            
            // Очистка форм
            const forms = modal.querySelectorAll('form');
            forms.forEach(form => form.reset());
        }
    }

    // Мобильная навигация
    setupMobileNavigation() {
        // Создание overlay для мобильного меню
        const overlay = document.createElement('div');
        overlay.className = 'sidebar-overlay';
        document.body.appendChild(overlay);

        // Кнопка меню в мобильной версии (если есть)
        const menuToggle = document.querySelector('.mobile-menu-toggle');
        if (menuToggle) {
            menuToggle.addEventListener('click', () => {
                this.toggleMobileMenu();
            });
        }

        // Закрытие меню при клике на overlay
        overlay.addEventListener('click', () => {
            this.closeMobileMenu();
        });
    }

    toggleMobileMenu() {
        const sidebar = document.querySelector('.sidebar');
        const overlay = document.querySelector('.sidebar-overlay');
        
        sidebar.classList.toggle('active');
        overlay.classList.toggle('active');
    }

    closeMobileMenu() {
        const sidebar = document.querySelector('.sidebar');
        const overlay = document.querySelector('.sidebar-overlay');
        
        sidebar.classList.remove('active');
        overlay.classList.remove('active');
    }

    // Утилиты
    showNotification(message, type = 'info') {
        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        notification.textContent = message;
        
        document.body.appendChild(notification);
        
        // Показать уведомление
        setTimeout(() => notification.classList.add('show'), 100);
        
        // Скрыть уведомление через 3 секунды
        setTimeout(() => {
            notification.classList.remove('show');
            setTimeout(() => notification.remove(), 300);
        }, 3000);
    }

    // Валидация форм
    validateForm(form) {
        const inputs = form.querySelectorAll('input[required], textarea[required]');
        let isValid = true;
        
        inputs.forEach(input => {
            const value = input.value.trim();
            const errorElement = input.parentNode.querySelector('.error-message');
            
            // Удаляем предыдущие ошибки
            if (errorElement) {
                errorElement.remove();
            }
            
            input.classList.remove('error');
            
            // Проверка обязательных полей
            if (!value) {
                this.showFieldError(input, 'Это поле обязательно для заполнения');
                isValid = false;
                return;
            }
            
            // Специальные проверки
            if (input.type === 'email' && !this.isValidEmail(value)) {
                this.showFieldError(input, 'Введите корректный email адрес');
                isValid = false;
            }
            
            if (input.type === 'password' && value.length < 6) {
                this.showFieldError(input, 'Пароль должен содержать минимум 6 символов');
                isValid = false;
            }
            
            if (input.type === 'tel' && !this.isValidPhone(value)) {
                this.showFieldError(input, 'Введите корректный номер телефона');
                isValid = false;
            }
            
            // Проверка подтверждения пароля
            if (input.id === 'register-confirm-password') {
                const passwordField = form.querySelector('#register-password');
                if (passwordField && value !== passwordField.value) {
                    this.showFieldError(input, 'Пароли не совпадают');
                    isValid = false;
                }
            }
        });
        
        return isValid;
    }

    showFieldError(input, message) {
        input.classList.add('error');
        
        const errorElement = document.createElement('div');
        errorElement.className = 'error-message';
        errorElement.textContent = message;
        
        input.parentNode.appendChild(errorElement);
    }

    isValidEmail(email) {
        const regex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return regex.test(email);
    }

    isValidPhone(phone) {
        const regex = /^[\+]?[0-9\-$$\s]{10,}$/;
        return regex.test(phone);
    }

    // Работа с localStorage
    saveToStorage(key, data) {
        try {
            localStorage.setItem(key, JSON.stringify(data));
        } catch (error) {
            console.error('Ошибка сохранения в localStorage:', error);
        }
    }

    loadFromStorage(key) {
        try {
            const data = localStorage.getItem(key);
            return data ? JSON.parse(data) : null;
        } catch (error) {
            console.error('Ошибка загрузки из localStorage:', error);
            return null;
        }
    }

    // Выход из системы
    logout() {
        localStorage.removeItem('userData');
        this.currentUser = null;
        this.isAuthenticated = false;
        this.updateAuthUI();
        
        // Переход на главную страницу
        if (window.navigation) {
            window.navigation.showPage('dashboard');
        }
        
        this.showNotification('Вы вышли из системы', 'info');
    }

    // Обработка ошибок API
    handleApiError(error) {
        console.error('API Error:', error);
        
        let message = 'Произошла ошибка. Попробуйте позже.';
        
        if (error.response) {
            // Ошибка HTTP
            switch (error.response.status) {
                case 401:
                    message = 'Необходима авторизация';
                    this.logout();
                    break;
                case 403:
                    message = 'Доступ запрещен';
                    break;
                case 404:
                    message = 'Запрошенный ресурс не найден';
                    break;
                case 429:
                    message = 'Слишком много запросов. Подождите немного.';
                    break;
                case 500:
                    message = 'Ошибка сервера';
                    break;
                default:
                    message = `Ошибка: ${error.response.status}`;
            }
        } else if (error.request) {
            message = 'Проблемы с подключением к серверу';
        }
        
        this.showNotification(message, 'error');
        return message;
    }

    // Форматирование даты
    formatDate(date) {
        const options = {
            year: 'numeric',
            month: 'long',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        };
        
        return new Date(date).toLocaleDateString('ru-RU', options);
    }

    // Обрезка текста
    truncateText(text, maxLength = 100) {
        if (text.length <= maxLength) return text;
        return text.substring(0, maxLength) + '...';
    }

    // Дебаунс функция
    debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }

    // Проверка мобильного устройства
    isMobile() {
        return window.innerWidth <= 768;
    }

    // Инициализация тултипов
    initTooltips() {
        const tooltipElements = document.querySelectorAll('[data-tooltip]');
        tooltipElements.forEach(element => {
            element.addEventListener('mouseenter', this.showTooltip.bind(this));
            element.addEventListener('mouseleave', this.hideTooltip.bind(this));
        });
    }

    showTooltip(event) {
        const element = event.target;
        const text = element.getAttribute('data-tooltip');
        
        const tooltip = document.createElement('div');
        tooltip.className = 'tooltip';
        tooltip.textContent = text;
        
        document.body.appendChild(tooltip);
        
        const rect = element.getBoundingClientRect();
        tooltip.style.left = rect.left + (rect.width / 2) - (tooltip.offsetWidth / 2) + 'px';
        tooltip.style.top = rect.top - tooltip.offsetHeight - 10 + 'px';
        
        setTimeout(() => tooltip.classList.add('show'), 10);
    }

    hideTooltip() {
        const tooltip = document.querySelector('.tooltip');
        if (tooltip) {
            tooltip.classList.remove('show');
            setTimeout(() => tooltip.remove(), 200);
        }
    }
}

// Инициализация приложения
const app = new App();
window.app = app;

// CSS для уведомлений и тултипов
const additionalStyles = `
<style>
.notification {
    position: fixed;
    top: 20px;
    right: 20px;
    padding: 1rem 1.5rem;
    border-radius: var(--border-radius);
    color: white;
    font-weight: 600;
    z-index: 10001;
    transform: translateX(400px);
    transition: var(--transition);
        opacity: 0;
}

.notification.show {
    transform: translateX(0);
    opacity: 1;
}

.notification-info {
    background: var(--primary-color);
}

.notification-success {
    background: var(--success-color);
}

.notification-warning {
    background: var(--warning-color);
    color: var(--dark-bg);
}

.notification-error {
    background: var(--danger-color);
}

.tooltip {
    position: absolute;
    background: var(--dark-bg);
    color: white;
    padding: 8px 12px;
    border-radius: 6px;
    font-size: 0.9rem;
    z-index: 10002;
    opacity: 0;
    transform: translateY(5px);
    transition: all 0.2s ease-out;
    pointer-events: none;
    white-space: nowrap;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
}

.tooltip.show {
    opacity: 1;
    transform: translateY(0);
}

.tooltip::after {
    content: '';
    position: absolute;
    top: 100%;
    left: 50%;
    margin-left: -5px;
    border: 5px solid transparent;
    border-top-color: var(--dark-bg);
}

.form-group input.error,
.form-group textarea.error {
    border-color: var(--danger-color);
    box-shadow: 0 0 20px rgba(225, 112, 85, 0.3);
}

.error-message {
    color: var(--danger-color);
    font-size: 0.85rem;
    margin-top: 0.5rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.error-message::before {
    content: '⚠';
}
</style>
`;

// Добавление стилей в head
document.head.insertAdjacentHTML('beforeend', additionalStyles);