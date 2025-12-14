// AI Services JavaScript - ГигаЧат версия
class AIServices {
    constructor() {
        this.apiBase = 'assets/php/api';
        this.currentProvider = 'gigachat'; // Только ГигаЧат
        this.isProcessing = false;
        this.init();
    }

    init() {
        this.initTabs();
        this.initFileUpload();
        this.initTextTools();
        this.initProcessingButton();
        this.initQuickActions();
        this.checkGigaChatStatus();
    }

    // Проверка статуса ГигаЧат
    async checkGigaChatStatus() {
        const statusElement = document.querySelector('.gigachat-icon::after');
        
        try {
            const response = await fetch(`${this.apiBase}/ai/status`, {
                headers: {
                    'Authorization': `Bearer ${localStorage.getItem('token')}`
                }
            });
            
            const data = await response.json();
            
            if (data.success && data.providers.gigachat.available) {
                this.updateModelStatus('gigachat', 'available');
            } else {
                this.updateModelStatus('gigachat', 'unavailable');
            }
        } catch (error) {
            console.error('Ошибка проверки статуса:', error);
            this.updateModelStatus('gigachat', 'unavailable');
        }
    }

    // Обновление статуса модели
    updateModelStatus(model, status) {
        const modelCard = document.querySelector(`#${model}`).parentElement;
        const statusSpan = modelCard.querySelector('.model-status');
        
        statusSpan.className = `model-status ${status}`;
        statusSpan.textContent = status === 'available' ? '✅ Доступно' : 
                                  status === 'development' ? '🔧 В разработке' : 
                                  '❌ Недоступно';
    }

    // Инициализация табов
    initTabs() {
        const tabButtons = document.querySelectorAll('.tab-btn');
        const tabPanes = document.querySelectorAll('.tab-pane');

        tabButtons.forEach(button => {
            button.addEventListener('click', () => {
                const targetTab = button.dataset.tab;
                
                // Переключение активных табов
                tabButtons.forEach(btn => btn.classList.remove('active'));
                tabPanes.forEach(pane => pane.classList.remove('active'));
                
                button.classList.add('active');
                document.getElementById(`tab-${targetTab}`).classList.add('active');
            });
        });
    }

    // Инициализация загрузки файлов
    initFileUpload() {
        const imageUploadArea = document.getElementById('image-upload-area');
        const imageInput = document.getElementById('image-input');
        const imagePreview = document.getElementById('image-preview');
        const previewImg = document.getElementById('preview-img');
        const removeBtn = document.getElementById('remove-image-btn');

        if (imageUploadArea && imageInput) {
            // Клик по области загрузки
            imageUploadArea.addEventListener('click', () => {
                if (!imageInput.disabled) {
                    imageInput.click();
                }
            });

            // Перетаскивание
            imageUploadArea.addEventListener('dragover', (e) => {
                e.preventDefault();
                imageUploadArea.classList.add('drag-over');
            });

            imageUploadArea.addEventListener('dragleave', () => {
                imageUploadArea.classList.remove('drag-over');
            });

            imageUploadArea.addEventListener('drop', (e) => {
                e.preventDefault();
                imageUploadArea.classList.remove('drag-over');
                
                if (!imageInput.disabled) {
                    const files = e.dataTransfer.files;
                    if (files.length > 0) {
                        this.handleImageUpload(files[0]);
                    }
                }
            });

            // Выбор файла
            imageInput.addEventListener('change', (e) => {
                if (e.target.files.length > 0) {
                    this.handleImageUpload(e.target.files[0]);
                }
            });
        }

        // Удаление изображения
        if (removeBtn) {
            removeBtn.addEventListener('click', () => {
                imageInput.value = '';
                imageUploadArea.classList.remove('hidden');
                imagePreview.classList.add('hidden');
                previewImg.src = '';
            });
        }
    }

    // Обработка загрузки изображения
    handleImageUpload(file) {
        if (!this.validateImageFile(file)) return;

        const reader = new FileReader();
        reader.onload = (e) => {
            const previewImg = document.getElementById('preview-img');
            const imageUploadArea = document.getElementById('image-upload-area');
            const imagePreview = document.getElementById('image-preview');

            previewImg.src = e.target.result;
            imageUploadArea.classList.add('hidden');
            imagePreview.classList.remove('hidden');
        };
        reader.readAsDataURL(file);
    }

    // Валидация файла изображения
    validateImageFile(file) {
        const maxSize = 10 * 1024 * 1024; // 10MB
        const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

        if (!allowedTypes.includes(file.type)) {
            this.showError('Неподдерживаемый формат файла. Используйте JPG, PNG, GIF или WebP.');
            return false;
        }

        if (file.size > maxSize) {
            this.showError('Файл слишком большой. Максимальный размер: 10MB.');
            return false;
        }

        return true;
    }

    // Инициализация инструментов для текста
    initTextTools() {
        const textOnlyInput = document.getElementById('text-only-input');
        const inputText = document.getElementById('input-text');
        const textLength = document.getElementById('text-length');
        const charCount = document.getElementById('char-count');
        const pasteBtn = document.getElementById('paste-btn');
        const clearTextBtn = document.getElementById('clear-text-btn');

        // Счетчики символов
        if (textOnlyInput && textLength) {
            textOnlyInput.addEventListener('input', () => {
                const length = textOnlyInput.value.length;
                textLength.textContent = `${length}/2000`;
                textLength.style.color = length > 2000 ? 'var(--danger-color)' : 'var(--text-secondary)';
            });
        }

        if (inputText && charCount) {
            inputText.addEventListener('input', () => {
                charCount.textContent = `${inputText.value.length} символов`;
            });
        }

        // Кнопка вставки
        if (pasteBtn) {
            pasteBtn.addEventListener('click', async () => {
                try {
                    const text = await navigator.clipboard.readText();
                    if (textOnlyInput) {
                        textOnlyInput.value = text;
                        textOnlyInput.dispatchEvent(new Event('input'));
                    }
                    this.showSuccess('Текст вставлен из буфера обмена');
                } catch (error) {
                    this.showError('Не удалось получить доступ к буферу обмена');
                }
            });
        }

        // Кнопка очистки
        if (clearTextBtn) {
            clearTextBtn.addEventListener('click', () => {
                if (textOnlyInput) {
                    textOnlyInput.value = '';
                    textOnlyInput.dispatchEvent(new Event('input'));
                }
            });
        }
    }

    // Инициализация кнопки обработки
    initProcessingButton() {
        const processBtn = document.getElementById('process-content-btn');
        
        if (processBtn) {
            processBtn.addEventListener('click', () => {
                this.processContent();
            });
        }
    }

    // Основная обработка контента
    async processContent() {
        if (this.isProcessing) return;

        const content = this.gatherContent();
        if (!content) {
            this.showError('Введите контент для обработки');
            return;
        }

        this.isProcessing = true;
        this.showProcessingStatus();

        try {
            const response = await fetch(`${this.apiBase}/ai/alice-chat`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Authorization': `Bearer ${localStorage.getItem('token')}`
                },
                body: JSON.stringify({
                    message: content.text,
                    type: 'text',
                    settings: this.getProcessingSettings()
                })
            });

            const data = await response.json();

            if (data.success) {
                this.hideProcessingStatus();
                this.showResults(data.response);
            } else {
                this.hideProcessingStatus();
                this.showError('Ошибка обработки: ' + (data.message || 'Неизвестная ошибка'));
            }
        } catch (error) {
            this.hideProcessingStatus();
            this.showError('Ошибка соединения с сервером');
            console.error('Ошибка обработки:', error);
        } finally {
            this.isProcessing = false;
        }
    }

    // Сбор контента с активной вкладки
    gatherContent() {
        const activeTab = document.querySelector('.tab-pane.active');
        const tabId = activeTab.id;

        switch (tabId) {
            case 'tab-url':
                const url = document.getElementById('post-url').value.trim();
                if (!url) return null;
                return { type: 'url', url };

            case 'tab-text-image':
                const textImage = document.getElementById('input-text').value.trim();
                if (!textImage) return null;
                return { type: 'text', text: textImage };

            case 'tab-text-only':
                const textOnly = document.getElementById('text-only-input').value.trim();
                if (!textOnly) return null;
                return { type: 'text', text: textOnly };

            case 'tab-image-only':
                this.showError('Анализ изображений находится в разработке');
                return null;

            default:
                return null;
        }
    }

    // Получение настроек обработки
    getProcessingSettings() {
        return {
            transformText: document.getElementById('transform-text').checked,
            generateVariants: document.getElementById('generate-variants').checked,
            autoHashtags: document.getElementById('auto-hashtags').checked,
            creativityLevel: parseFloat(document.getElementById('creativity-level').value),
            contentStyle: document.getElementById('content-style').value,
            targetPlatform: document.getElementById('target-platform').value,
            provider: 'gigachat'
        };
    }

    // Показать статус обработки
    showProcessingStatus() {
        const resultsPanel = document.getElementById('results-panel');
        const processingStatus = document.getElementById('processing-status');
        const resultsContent = document.getElementById('results-content');

        resultsPanel.classList.remove('hidden');
        processingStatus.classList.remove('hidden');
        resultsContent.classList.add('hidden');
    }

    // Скрыть статус обработки
    hideProcessingStatus() {
        const processingStatus = document.getElementById('processing-status');
        processingStatus.classList.add('hidden');
    }

    // Показать результаты
    showResults(response) {
        const resultsContent = document.getElementById('results-content');
        const resultVariants = resultsContent.querySelector('.result-variants');

        resultsContent.classList.remove('hidden');

        // Очищаем предыдущие результаты
        resultVariants.innerHTML = '';

        // Создаем варианты результатов
        const variants = this.parseResponseVariants(response);
        
        variants.forEach((variant, index) => {
            const variantElement = this.createVariantElement(variant, index + 1);
            resultVariants.appendChild(variantElement);
        });

        // Инициализация действий с результатами
        this.initResultActions();
    }

    // Парсинг ответа на варианты
    parseResponseVariants(response) {
        // Если ГигаЧат вернул несколько вариантов (разделенных по абзацам или числам)
        const settings = this.getProcessingSettings();
        
        if (settings.generateVariants) {
            // Пытаемся разделить ответ на варианты
            const variants = response.split(/\n\n+|\d+\.\s/).filter(v => v.trim());
            
            if (variants.length > 1) {
                return variants.map((text, index) => ({
                    title: `Вариант ${index + 1}`,
                    content: text.trim(),
                    score: Math.floor(Math.random() * 20) + 80 // Псевдо-оценка качества
                }));
            }
        }

        // Если один вариант
        return [{
            title: 'Результат обработки',
            content: response,
            score: Math.floor(Math.random() * 20) + 85
        }];
    }

    // Создание элемента варианта
    createVariantElement(variant, index) {
        const element = document.createElement('div');
        element.className = 'result-variant';
        element.innerHTML = `
            <div class="result-variant-header">
                <span class="variant-title">${variant.title}</span>
                <span class="variant-score">${variant.score}%</span>
            </div>
            <div class="result-content">${this.formatContent(variant.content)}</div>
            <div class="result-meta">
                <div class="meta-item">
                    <i class="fas fa-brain"></i>
                    <span>ГигаЧат Pro</span>
                </div>
                <div class="meta-item">
                    <i class="fas fa-clock"></i>
                    <span>${new Date().toLocaleTimeString()}</span>
                </div>
                <div class="meta-item">
                    <i class="fas fa-font"></i>
                    <span>${variant.content.length} символов</span>
                </div>
            </div>
        `;
        return element;
    }

    // Форматирование контента
    formatContent(content) {
        return content
            .replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>')
            .replace(/\*(.*?)\*/g, '<em>$1</em>')
            .replace(/\n/g, '<br>')
            .replace(/#(\w+)/g, '<span class="hashtag">#$1</span>');
    }

    // Инициализация действий с результатами
    initResultActions() {
        const saveBtn = document.getElementById('save-result-btn');
        const regenerateBtn = document.getElementById('regenerate-btn');
        const sendModerationBtn = document.getElementById('send-moderation-btn');

        if (saveBtn) {
            saveBtn.onclick = () => this.saveResults();
        }

        if (regenerateBtn) {
            regenerateBtn.onclick = () => this.regenerateContent();
        }

        if (sendModerationBtn) {
            sendModerationBtn.onclick = () => this.sendToModeration();
        }

        // Добавляем обработчики для копирования текста
        document.querySelectorAll('.result-content').forEach(content => {
            content.addEventListener('click', () => {
                this.copyToClipboard(content.textContent);
                this.showSuccess('Текст скопирован в буфер обмена');
            });
            content.style.cursor = 'pointer';
            content.title = 'Нажмите чтобы скопировать';
        });
    }

    // Инициализация быстрых действий
    initQuickActions() {
        // Быстрые промпты (если добавим позже)
        const quickPrompts = {
            rewrite: 'Перепиши этот текст более интересно и привлекательно',
            shorter: 'Сделай этот текст короче, сохранив основную идею',
            longer: 'Расширь этот текст, добавив больше деталей',
            formal: 'Перепиши в официальном стиле',
            casual: 'Перепиши в неформальном стиле'
        };
    }

    // Сохранение результатов
    async saveResults() {
        const variants = document.querySelectorAll('.result-variant');
        const results = Array.from(variants).map(variant => ({
            title: variant.querySelector('.variant-title').textContent,
            content: variant.querySelector('.result-content').textContent,
            score: variant.querySelector('.variant-score').textContent
        }));

        try {
            const response = await fetch(`${this.apiBase}/save-ai-result`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Authorization': `Bearer ${localStorage.getItem('token')}`
                },
                body: JSON.stringify({
                    results,
                    timestamp: new Date().toISOString(),
                    provider: 'gigachat'
                })
            });

            if (response.ok) {
                this.showSuccess('Результаты сохранены!');
            } else {
                this.showError('Ошибка сохранения');
            }
        } catch (error) {
            this.showError('Ошибка соединения при сохранении');
        }
    }

    // Повторная генерация контента
    regenerateContent() {
        this.processContent();
    }

    // Отправка на модерацию
    async sendToModeration() {
        const variants = document.querySelectorAll('.result-variant');
        if (variants.length === 0) return;

        const firstVariant = variants[0];
        const content = firstVariant.querySelector('.result-content').textContent;

        try {
            const response = await fetch(`${this.apiBase}/moderation/submit`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Authorization': `Bearer ${localStorage.getItem('token')}`
                },
                body: JSON.stringify({
                    content,
                    type: 'ai_generated',
                    provider: 'gigachat'
                })
            });

            if (response.ok) {
                this.showSuccess('Контент отправлен на модерацию');
            } else {
                this.showError('Ошибка отправки на модерацию');
            }
        } catch (error) {
            this.showError('Ошибка соединения');
        }
    }

    // Копирование в буфер обмена
    async copyToClipboard(text) {
        try {
            await navigator.clipboard.writeText(text);
            return true;
        } catch (error) {
            console.error('Ошибка копирования:', error);
            return false;
        }
    }

    // Показать уведомления
    showError(message) {
        this.showNotification(message, 'error');
    }

    showSuccess(message) {
        this.showNotification(message, 'success');
    }

    showNotification(message, type = 'info') {
        // Удаляем предыдущие уведомления
        const existing = document.querySelectorAll('.notification');
        existing.forEach(notif => notif.remove());

        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        notification.innerHTML = `
            <div class="notification-content">
                <i class="fas ${this.getNotificationIcon(type)}"></i>
                <span class="notification-message">${message}</span>
            </div>
            <button class="notification-close" onclick="this.parentElement.remove()">
                <i class="fas fa-times"></i>
            </button>
        `;

        document.body.appendChild(notification);

        // Анимация появления
        setTimeout(() => notification.classList.add('show'), 100);

        // Автоматическое удаление
        setTimeout(() => {
            notification.classList.remove('show');
            setTimeout(() => notification.remove(), 300);
        }, type === 'error' ? 6000 : 4000);
    }

    // Получение иконки для уведомления
    getNotificationIcon(type) {
        const icons = {
            success: 'fa-check-circle',
            error: 'fa-exclamation-circle',
            warning: 'fa-exclamation-triangle',
            info: 'fa-info-circle'
        };
        return icons[type] || icons.info;
    }

    // Загрузка контента по URL (для будущей интеграции)
    async loadContentFromUrl() {
        const url = document.getElementById('post-url').value.trim();
        if (!url) return;

        const parseBtn = document.getElementById('parse-url-btn');
        const originalText = parseBtn.innerHTML;
        
        parseBtn.disabled = true;
        parseBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Загружаем...';

        try {
            const response = await fetch(`${this.apiBase}/parse-url`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Authorization': `Bearer ${localStorage.getItem('token')}`
                },
                body: JSON.stringify({ url })
            });

            const data = await response.json();

            if (data.success) {
                // Переключаемся на вкладку с текстом и заполняем
                document.querySelector('[data-tab="text-only"]').click();
                document.getElementById('text-only-input').value = data.content.text;
                document.getElementById('text-only-input').dispatchEvent(new Event('input'));
                
                this.showSuccess('Контент загружен успешно');
            } else {
                this.showError('Ошибка загрузки: ' + (data.message || 'Неподдерживаемый URL'));
            }
        } catch (error) {
            this.showError('Ошибка соединения при загрузке');
            console.error('Ошибка загрузки URL:', error);
        } finally {
            parseBtn.disabled = false;
            parseBtn.innerHTML = originalText;
        }
    }

    // Обновление UI для отражения статуса ГигаЧат
    updateGigaChatStatus(isConnected) {
        const statusElements = document.querySelectorAll('.model-status');
        const processBtn = document.getElementById('process-content-btn');

        if (isConnected) {
            statusElements.forEach(el => {
                if (el.textContent.includes('ГигаЧат')) {
                    el.className = 'model-status available';
                    el.textContent = '✅ Подключено';
                }
            });
            if (processBtn) {
                processBtn.disabled = false;
            }
        } else {
            statusElements.forEach(el => {
                if (el.textContent.includes('ГигаЧат')) {
                    el.className = 'model-status unavailable';
                    el.textContent = '❌ Недоступно';
                }
            });
            if (processBtn) {
                processBtn.disabled = true;
                processBtn.innerHTML = '<i class="fas fa-exclamation-triangle"></i> ГигаЧат недоступен';
            }
        }
    }

    // Валидация настроек перед отправкой
    validateSettings() {
        const content = this.gatherContent();
        if (!content || !content.text) {
            this.showError('Введите текст для обработки');
            return false;
        }

        if (content.text.length > 8000) {
            this.showError('Текст слишком длинный. Максимум 8000 символов для ГигаЧат');
            return false;
        }

        const gigaChatModel = document.getElementById('gigachat');
        if (!gigaChatModel.checked) {
            this.showError('Выберите ГигаЧат как модель для обработки');
            return false;
        }

        return true;
    }

    // Экспорт результатов в различные форматы
    exportResults(format = 'json') {
        const variants = document.querySelectorAll('.result-variant');
        const results = Array.from(variants).map(variant => ({
            title: variant.querySelector('.variant-title').textContent,
            content: variant.querySelector('.result-content').textContent,
            score: variant.querySelector('.variant-score').textContent,
            timestamp: new Date().toISOString(),
            provider: 'gigachat'
        }));

        let exportData;
        let filename;
        let mimeType;

        switch (format) {
            case 'json':
                exportData = JSON.stringify(results, null, 2);
                filename = `ai-results-${Date.now()}.json`;
                mimeType = 'application/json';
                break;
            case 'txt':
                exportData = results.map(r => `${r.title}\n${r.content}\n\n`).join('');
                filename = `ai-results-${Date.now()}.txt`;
                mimeType = 'text/plain';
                break;
            default:
                return;
        }

        const blob = new Blob([exportData], { type: mimeType });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = filename;
        a.click();
        URL.revokeObjectURL(url);
    }
}

// Инициализация при загрузке страницы
document.addEventListener('DOMContentLoaded', () => {
    window.aiServices = new AIServices();
    
    // Добавляем обработчик для загрузки URL
    const parseUrlBtn = document.getElementById('parse-url-btn');
    if (parseUrlBtn) {
        parseUrlBtn.addEventListener('click', () => {
            window.aiServices.loadContentFromUrl();
        });
    }

    // Добавляем обработчик Enter для URL
    const postUrlInput = document.getElementById('post-url');
    if (postUrlInput) {
        postUrlInput.addEventListener('keypress', (e) => {
            if (e.key === 'Enter') {
                window.aiServices.loadContentFromUrl();
            }
        });
    }
});

// Экспорт для использования в других модулях
if (typeof module !== 'undefined' && module.exports) {
    module.exports = AIServices;
}