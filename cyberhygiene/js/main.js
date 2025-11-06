// js/main.js - единый JavaScript для всего приложения
console.log('🚀 main.js загружен! Инициализация...');

let currentPage = 'home';

// Основная функция инициализации
function initializeApp() {
    console.log('🔧 Инициализация приложения...');
    
    detectCurrentPage();
    loadPageContent();
    setupEventListeners();
    
    console.log('✅ Приложение инициализировано для страницы:', currentPage);
}

// Определение текущей страницы
function detectCurrentPage() {
    const path = window.location.pathname;
    const page = path.split('/').pop() || 'index.php';
    
    if (page.includes('courses')) currentPage = 'courses';
    else if (page.includes('literature')) currentPage = 'literature';
    else if (page.includes('sources')) currentPage = 'sources';
    else if (page.includes('auth')) currentPage = 'auth';
    else currentPage = 'home';
    
    console.log('📄 Текущая страница:', currentPage);
}

// Загрузка контента для страницы
async function loadPageContent() {
    const container = document.getElementById('content');
    if (!container) {
        console.error('❌ Контейнер #content не найден!');
        return;
    }
    
    console.log('🔄 Загружаем контент для:', currentPage);
    
    try {
        showLoadingIndicator(container);
        
        switch(currentPage) {
            case 'home':
                await loadHomeContent(container);
                break;
            case 'courses':
                await loadCoursesContent(container);
                break;
            case 'literature':
                await loadLiteratureContent(container);
                break;
            case 'sources':
                await loadSourcesContent(container);
                break;
            case 'auth':
                loadAuthContent(container);
                break;
            default:
                await loadHomeContent(container);
        }
        
    } catch (error) {
        console.error('💥 Ошибка загрузки:', error);
        showError(container, 'Не удалось загрузить контент страницы');
    }
}

// Загрузка главной страницы
async function loadHomeContent(container) {
    try {
        const response = await fetch('api/getContent.php');
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const data = await response.json();
        console.log('📦 Данные получены:', data);
        
        if (data.success) {
            container.innerHTML = createHomePage(data.data);
        } else {
            throw new Error('Сервер вернул ошибку');
        }
        
    } catch (error) {
        console.error('Ошибка загрузки главной:', error);
        container.innerHTML = createHomePage({
            content: {
                'title': 'Кибергигиена',
                'content': 'Ваша безопасность в цифровом мире'
            },
            'news': []
        });
    }
}

// Создание главной страницы
function createHomePage(data) {
    return `
        <div class="main-content">
            <section class="hero-section">
                <div class="hero-content">
                    <h1>${data.content?.title || 'Кибергигиена'}</h1>
                    <p class="hero-subtitle">${data.content?.content || 'Ваша безопасность в цифровом мире'}</p>
                    <div class="hero-actions">
                        <a href="courses.php" class="btn">Начать обучение</a>
                        <a href="literature.php" class="btn btn-outline">Изучить материалы</a>
                    </div>
                </div>
            </section>
            
            <section class="news-section">
                ${createNewsGrid(data.news || [])}
            </section>
            
            <section class="info-section">
                <div class="features-grid">
                    <div class="feature-card">
                        <div class="feature-icon">🎓</div>
                        <h3>Курсы</h3>
                        <p>Интерактивные курсы по основам кибербезопасности</p>
                        <a href="courses.php" class="feature-link">Изучить →</a>
                    </div>
                    
                    <div class="feature-card">
                        <div class="feature-icon">📚</div>
                        <h3>Литература</h3>
                        <p>Полезные материалы и руководства по защите данных</p>
                        <a href="literature.php" class="feature-link">Читать →</a>
                    </div>
                    
                    <div class="feature-card">
                        <div class="feature-icon">🔗</div>
                        <h3>Ресурсы</h3>
                        <p>Проверенные источники по кибербезопасности</p>
                        <a href="sources.php" class="feature-link">Исследовать →</a>
                    </div>
                </div>
            </section>
        </div>
    `;
}

// Создание сетки новостей
function createNewsGrid(news) {
    if (!news || news.length === 0) {
        return `
            <div class="empty-state">
                <div class="empty-icon">📰</div>
                <h3>Новостей пока нет</h3>
                <p>Скоро здесь появятся актуальные новости о кибербезопасности</p>
            </div>
        `;
    }
    
    return `
        <div class="news-header">
            <h2>📰 Последние новости</h2>
            <div class="news-counter">
                <span class="badge">${news.length} новостей</span>
            </div>
        </div>
        
        <div class="news-grid">
            ${news.map(item => `
                <article class="news-card">
                    <div class="news-header">
                        <h3 class="news-title">${escapeHtml(item.title)}</h3>
                        <div class="news-meta">
                            ${item.author ? `<span class="news-author">👤 ${escapeHtml(item.author)}</span>` : ''}
                            ${item.created_at ? `<span class="news-date">📅 ${escapeHtml(item.created_at)}</span>` : ''}
                            ${item.views ? `<span class="news-views">👁️ ${escapeHtml(item.views)}</span>` : ''}
                        </div>
                    </div>
                    
                    <p class="news-excerpt">${escapeHtml(item.excerpt || 'Описание временно недоступно...')}</p>
                    
                    <div class="news-footer">
                        ${item.url && item.url !== '#' ? 
                            `<a href="${escapeHtml(item.url)}" target="_blank" class="news-link">Читать далее →</a>` :
                            '<span class="news-link-disabled">Ссылка недоступна</span>'
                        }
                    </div>
                </article>
            `).join('')}
        </div>
    `;
}

// Загрузка страницы курсов
async function loadCoursesContent(container) {
    try {
        const response = await fetch('api/getCourses.php');
        const data = await response.json();
        
        if (data.success) {
            container.innerHTML = createCoursesPage(data.data);
        } else {
            throw new Error('Ошибка загрузки курсов');
        }
    } catch (error) {
        container.innerHTML = `
            <div class="page-content">
                <h1>Мои курсы</h1>
                <div class="empty-state">
                    <p>Курсы временно недоступны</p>
                    <button onclick="location.reload()" class="btn">Попробовать снова</button>
                </div>
            </div>
        `;
    }
}

// Создание страницы курсов
function createCoursesPage(data) {
    const courses = data.courses || [];
    
    if (courses.length === 0) {
        return `
            <div class="page-content">
                <h1>Мои курсы</h1>
                <div class="empty-state">
                    <div class="empty-icon">🎓</div>
                    <h3>Курсы в разработке</h3>
                    <p>Скоро здесь появятся интерактивные курсы по кибербезопасности</p>
                </div>
            </div>
        `;
    }
    
    return `
        <div class="page-content">
            <h1>Мои курсы</h1>
            <p>Выберите курс для изучения основ кибербезопасности</p>
            
            <div class="courses-grid">
                ${courses.map(course => `
                    <div class="course-card">
                        <h3 class="course-title">${escapeHtml(course.title)}</h3>
                        <div class="course-category">${escapeHtml(course.category)} • ${escapeHtml(course.level)}</div>
                        <p class="course-description">${escapeHtml(course.description)}</p>
                        <div class="course-meta">
                            <span>⏱️ ${escapeHtml(course.duration)}</span>
                        </div>
                        <button class="btn" style="margin-top: 1rem;">Начать обучение</button>
                    </div>
                `).join('')}
            </div>
        </div>
    `;
}

// Загрузка страницы литературы
async function loadLiteratureContent(container) {
    try {
        const response = await fetch('api/getLiterature.php');
        const data = await response.json();
        
        if (data.success) {
            container.innerHTML = createLiteraturePage(data.data);
        } else {
            throw new Error('Ошибка загрузки литературы');
        }
    } catch (error) {
        container.innerHTML = `
            <div class="page-content">
                <h1>Литература</h1>
                <div class="empty-state">
                    <p>Материалы временно недоступны</p>
                </div>
            </div>
        `;
    }
}

// Создание страницы литературы
function createLiteraturePage(data) {
    const literature = data.literature || [];
    
    if (literature.length === 0) {
        return `
            <div class="page-content">
                <h1>Литература</h1>
                <div class="empty-state">
                    <div class="empty-icon">📚</div>
                    <h3>Материалы готовятся</h3>
                    <p>Мы собираем полезные материалы и руководства для вас</p>
                </div>
            </div>
        `;
    }
    
    return `
        <div class="page-content">
            <h1>Литература</h1>
            <p>Учебные материалы и книги для углубленного изучения кибербезопасности</p>
            
            <div class="books-grid">
                ${literature.map(book => `
                    <div class="book-card">
                        <h3 class="book-title">${escapeHtml(book.title)}</h3>
                        <div class="book-author">👤 ${escapeHtml(book.author)} • ${escapeHtml(book.year)}</div>
                        <p class="book-description">${escapeHtml(book.description)}</p>
                        <div class="book-meta">
                            <span>📄 ${escapeHtml(book.type)}</span>
                        </div>
                        ${book.file_url ? `
                            <a href="${escapeHtml(book.file_url)}" class="btn" target="_blank" style="margin-top: 1rem;">
                                📥 Скачать PDF
                            </a>
                        ` : ''}
                    </div>
                `).join('')}
            </div>
        </div>
    `;
}

// Загрузка страницы источников
async function loadSourcesContent(container) {
    try {
        const response = await fetch('api/getSources.php');
        const data = await response.json();
        
        if (data.success) {
            container.innerHTML = createSourcesPage(data.data);
        } else {
            throw new Error('Ошибка загрузки источников');
        }
    } catch (error) {
        container.innerHTML = `
            <div class="page-content">
                <h1>Источники</h1>
                <div class="empty-state">
                    <p>Источники временно недоступны</p>
                </div>
            </div>
        `;
    }
}

// Создание страницы источников
function createSourcesPage(data) {
    const sources = data.sources || [];
    
    return `
        <div class="page-content">
            <h1>Полезные источники</h1>
            <p>Проверенные ресурсы для изучения кибербезопасности и защиты информации</p>
            
            <div class="sources-grid">
                ${sources.map(source => `
                    <div class="source-card">
                        <h3 class="source-title">${escapeHtml(source.title)}</h3>
                        <div class="source-type">🔗 ${escapeHtml(source.type)}</div>
                        <p class="source-description">${escapeHtml(source.description)}</p>
                        <a href="${escapeHtml(source.url)}" class="btn" target="_blank" style="margin-top: 1rem;">
                            Перейти к ресурсу
                        </a>
                    </div>
                `).join('')}
            </div>
        </div>
    `;
}

// Загрузка страницы авторизации
function loadAuthContent(container) {
    container.innerHTML = `
        <div class="auth-container">
            <div class="auth-form">
                <h1>Вход в систему</h1>
                <form id="loginForm">
                    <div class="form-group">
                        <label for="username">Логин:</label>
                        <input type="text" id="username" name="username" required>
                    </div>
                    <div class="form-group">
                        <label for="password">Пароль:</label>
                        <input type="password" id="password" name="password" required>
                    </div>
                    <button type="submit" class="btn btn-block">Войти</button>
                </form>
                <p class="auth-note">Для демонстрации используйте любые данные</p>
            </div>
        </div>
    `;
    
    document.getElementById('loginForm')?.addEventListener('submit', function(e) {
        e.preventDefault();
        alert('✅ Вход выполнен! (демо-режим)');
    });
}

// Вспомогательные функции
function showLoadingIndicator(container) {
    container.innerHTML = `
        <div class="loading">
            <div style="font-size: 2rem; margin-bottom: 1rem;">⏳</div>
            <p>Загрузка контента...</p>
        </div>
    `;
}

function showError(container, message) {
    container.innerHTML = `
        <div class="error">
            <div style="font-size: 2rem; margin-bottom: 1rem;">❌</div>
            <h3>Ошибка загрузки</h3>
            <p>${escapeHtml(message)}</p>
            <button onclick="location.reload()" class="btn" style="margin-top: 1rem;">
                Попробовать снова
            </button>
        </div>
    `;
}

function escapeHtml(unsafe) {
    if (typeof unsafe !== 'string') return unsafe;
    return unsafe
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}

function setupEventListeners() {
    console.log('🎯 Настраиваем обработчики событий...');
}

// Запуск приложения
document.addEventListener('DOMContentLoaded', function() {
    console.log('📄 DOM загружен, запускаем приложение...');
    initializeApp();
});

console.log('✅ main.js загружен и готов к работе!');