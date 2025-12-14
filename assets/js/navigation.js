// Navigation system for AI Content Platform
class Navigation {
    constructor() {
        this.currentPage = 'main';
        this.init();
    }

    init() {
        console.log('Navigation: Инициализация...');
        this.setupEventListeners();
        this.setInitialPage();
        console.log('Navigation: Готов к работе');
    }

    setupEventListeners() {
        // Обработчики для пунктов меню
        const navItems = document.querySelectorAll('.nav-item');
        navItems.forEach(item => {
            const link = item.querySelector('.nav-link');
            if (link) {
                link.addEventListener('click', (e) => {
                    e.preventDefault();
                    const targetPage = item.getAttribute('data-page');
                    if (targetPage) {
                        this.navigateToPage(targetPage); // Изменено с showPage на navigateToPage
                    }
                });
            }
        });

        // Обработчик для кнопки сворачивания сайдбара
        const sidebarToggle = document.getElementById('sidebar-toggle');
        if (sidebarToggle) {
            sidebarToggle.addEventListener('click', () => {
                this.toggleSidebar();
            });
        }
    }

    // Основной метод навигации - ИСПРАВЛЕН
    navigateToPage(pageId) {
        console.log('Navigation: Переход на страницу:', pageId);
        
        // Проверяем существование страницы
        const targetPage = document.getElementById(`page-${pageId}`);
        if (!targetPage) {
            console.error('Navigation: Страница не найдена:', pageId);
            return false;
        }

        // Скрываем текущую активную страницу
        const currentActivePage = document.querySelector('.content-page.active');
        if (currentActivePage) {
            currentActivePage.classList.remove('active');
        }

        // Показываем целевую страницу
        targetPage.classList.add('active');

        // Обновляем активный пункт меню
        this.updateActiveMenuItem(pageId);

        // Сохраняем текущую страницу
        this.currentPage = pageId;
        
        // Сохраняем в истории браузера
        this.updateBrowserHistory(pageId);

        return true;
    }

    // Обновление активного пункта меню
    updateActiveMenuItem(pageId) {
        // Убираем активный класс со всех пунктов
        const currentActiveItem = document.querySelector('.nav-item.active');
        if (currentActiveItem) {
            currentActiveItem.classList.remove('active');
        }

        // Добавляем активный класс к нужному пункту
        const targetNavItem = document.querySelector(`[data-page="${pageId}"]`);
        if (targetNavItem) {
            targetNavItem.classList.add('active');
        }
    }

    // Установка начальной страницы
    setInitialPage() {
        // Проверяем URL для определения начальной страницы
        const hash = window.location.hash.slice(1);
        const initialPage = hash || 'main';
        
        this.navigateToPage(initialPage);
    }

    // Обновление истории браузера
    updateBrowserHistory(pageId) {
        const url = pageId === 'main' ? '#' : `#${pageId}`;
        window.history.pushState({ page: pageId }, '', url);
    }

    // Переключение сайдбара
    toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        const mainContent = document.getElementById('main-content');
        
        if (sidebar) {
            sidebar.classList.toggle('collapsed');
        }
        
        if (mainContent) {
            mainContent.classList.toggle('expanded');
        }

        // Сохраняем состояние в localStorage
        const isCollapsed = sidebar?.classList.contains('collapsed');
        localStorage.setItem('sidebar_collapsed', isCollapsed);
    }

    // Получение текущей страницы
    getCurrentPage() {
        return this.currentPage;
    }

    // Проверка доступности страницы для пользователя
    isPageAccessible(pageId) {
        const adminPages = ['admin-dashboard', 'admin-users', 'admin-moderation'];
        
        // Проверяем админские страницы
        if (adminPages.includes(pageId)) {
            // Проверяем авторизацию и роль пользователя
            const userData = localStorage.getItem('user_data');
            if (!userData) return false;
            
            try {
                const user = JSON.parse(userData);
                return user.role === 'admin' || user.role === 'moderator';
            } catch (e) {
                return false;
            }
        }
        
        return true;
    }

    // Показать/скрыть админское меню
    toggleAdminMenu(show = false) {
        const adminMenu = document.getElementById('admin-menu');
        if (adminMenu) {
            if (show) {
                adminMenu.classList.remove('hidden');
            } else {
                adminMenu.classList.add('hidden');
            }
        }
    }

    // Обработка изменений авторизации
    handleAuthChange(isLoggedIn, userRole = null) {
        // Показываем/скрываем админское меню
        const isAdmin = userRole === 'admin' || userRole === 'moderator';
        this.toggleAdminMenu(isAdmin);
        
        // Если пользователь на админской странице, но не админ - перенаправляем
        const adminPages = ['admin-dashboard', 'admin-users', 'admin-moderation'];
        if (adminPages.includes(this.currentPage) && !isAdmin) {
            this.navigateToPage('main');
        }
    }
}

// Обработка истории браузера
window.addEventListener('popstate', (e) => {
    if (window.navigation && e.state && e.state.page) {
        window.navigation.navigateToPage(e.state.page);
    }
});

// Инициализация при загрузке страницы
document.addEventListener('DOMContentLoaded', () => {
    window.navigation = new Navigation();
    
    // Восстанавливаем состояние сайдбара
    const sidebarCollapsed = localStorage.getItem('sidebar_collapsed') === 'true';
    if (sidebarCollapsed) {
        const sidebar = document.getElementById('sidebar');
        const mainContent = document.getElementById('main-content');
        
        if (sidebar) sidebar.classList.add('collapsed');
        if (mainContent) mainContent.classList.add('expanded');
    }
});

// CSS для навигации
const navigationStyles = `
<style>
.mobile-menu-toggle {
    display: none;
    position: fixed;
    top: 1rem;
    left: 1rem;
    z-index: 1001;
    background: var(--primary-color);
    color: white;
    border: none;
    padding: 0.75rem;
    border-radius: 8px;
    cursor: pointer;
    font-size: 1.1rem;
    box-shadow: 0 4px 12px rgba(108, 92, 231, 0.3);
    transition: var(--transition);
}

.mobile-menu-toggle:hover {
    background: var(--secondary-color);
    transform: scale(1.05);
}

.breadcrumbs {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-bottom: 1rem;
    font-size: 0.9rem;
    color: var(--text-secondary);
}

.breadcrumb-item {
    display: flex;
    align-items: center;
}

.breadcrumb-item a {
    color: var(--primary-color);
    text-decoration: none;
    transition: var(--transition);
}

.breadcrumb-item a:hover {
    color: var(--secondary-color);
}

.breadcrumb-item.active {
    color: var(--text-primary);
    font-weight: 600;
}

.breadcrumbs i {
    font-size: 0.7rem;
    margin: 0 0.5rem;
    color: var(--text-secondary);
}

.content-page {
    display: none;
    animation: fadeInUp 0.3s ease-out;
}

.content-page.active {
    display: block;
}

@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@media (max-width: 768px) {
    .mobile-menu-toggle {
        display: block;
    }
    
    .breadcrumbs {
        margin-top: 4rem;
        padding: 0 1rem;
    }
}
</style>
`;

// Добавление стилей
document.head.insertAdjacentHTML('beforeend', navigationStyles);

// Инициализация навигации
const navigation = new Navigation();
window.navigation = navigation;

// Обработка кнопки "назад" в браузере
window.addEventListener('popstate', () => {
    const hash = window.location.hash.substring(1);
    const page = hash || 'dashboard';
    navigation.showPage(page);
});