<?php
session_start();
$pdo = new PDO("mysql:host=localhost;dbname=cyberhygiene;charset=utf8", "root", "");

// Получаем активные источники
$sources = $pdo->query("SELECT * FROM sources WHERE is_active = 1 ORDER BY type, created_at DESC")->fetchAll(PDO::FETCH_ASSOC);

// Функция для получения иконки по типу источника
function getSourceIcon($type) {
    $icons = [
        'новости' => '📰',
        'сообщество' => '👥', 
        'официальный' => '🏛️',
        'блог' => '✍️',
        'форум' => '💬',
        'исследование' => '🔬'
    ];
    return $icons[$type] ?? '🔗';
}

// Функция для получения класса типа
function getTypeClass($type) {
    $classes = [
        'новости' => 'type-news',
        'сообщество' => 'type-community', 
        'официальный' => 'type-official',
        'блог' => 'type-blog',
        'форум' => 'type-forum',
        'исследование' => 'type-research'
    ];
    return $classes[$type] ?? 'type-default';
}

// Группируем источники по типам для отображения
$sources_by_type = [];
foreach ($sources as $source) {
    $type = $source['type'];
    if (!isset($sources_by_type[$type])) {
        $sources_by_type[$type] = [];
    }
    $sources_by_type[$type][] = $source;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Источники - Кибергигиена</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .sources-category {
            margin-bottom: 3rem;
        }
        .category-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid var(--primary);
        }
        .category-icon {
            font-size: 2rem;
        }
        .category-title {
            font-size: 1.5rem;
            margin: 0;
        }
        .category-count {
            background: var(--primary);
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
        }
        .sources-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        .source-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 1.5rem;
            transition: all 0.3s ease;
            height: 100%;
            display: flex;
            flex-direction: column;
        }
        .source-card:hover {
            transform: translateY(-5px);
            border-color: var(--primary);
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        }
        .source-type-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            margin-bottom: 1rem;
        }
        .type-news { background: rgba(59, 130, 246, 0.2); color: #3b82f6; }
        .type-community { background: rgba(16, 185, 129, 0.2); color: #10b981; }
        .type-official { background: rgba(139, 92, 246, 0.2); color: #8b5cf6; }
        .type-blog { background: rgba(245, 158, 11, 0.2); color: #f59e0b; }
        .type-forum { background: rgba(14, 165, 233, 0.2); color: #0ea5e9; }
        .type-research { background: rgba(239, 68, 68, 0.2); color: #ef4444; }
        .source-title {
            font-size: 1.2rem;
            margin: 0 0 1rem 0;
            color: var(--text-primary);
        }
        .source-description {
            color: var(--text-secondary);
            flex-grow: 1;
            margin-bottom: 1.5rem;
            line-height: 1.5;
        }
        .url-preview {
            background: rgba(255,255,255,0.05);
            padding: 0.75rem;
            border-radius: 8px;
            font-size: 0.9rem;
            color: var(--text-secondary);
            margin-bottom: 1rem;
            word-break: break-all;
        }
        .source-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: auto;
        }
        .source-link {
            background: var(--gradient);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .source-link:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin: 2rem 0;
        }
        .stat-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 1.5rem;
            text-align: center;
        }
        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            background: var(--gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin: 0.5rem 0;
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="container">
            <h1 class="site-title">Кибергигиена</h1>
        </div>
    </header>
    
    <nav class="nav">
        <div class="container">
            <div class="nav-links">
                <a href="index.php" class="nav-link">Главная</a>
                <a href="courses.php" class="nav-link">Мои курсы</a>
                <a href="literature.php" class="nav-link">Литература</a>
                <a href="sources.php" class="nav-link active">Источники</a>
                <?php if (isset($_SESSION['username'])): ?>
                    <?php if ($_SESSION['role'] === 'admin' || $_SESSION['role'] === 'moderator'): ?>
                        <a href="admin/index.php" class="nav-link">Админ-панель</a>
                    <?php endif; ?>
                    <a href="logout.php" class="nav-link">Выйти (<?= $_SESSION['username'] ?>)</a>
                <?php else: ?>
                    <a href="register.php" class="nav-link">Регистрация</a>
                    <a href="admin/login.php" class="nav-link">Вход</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <main class="main">
        <div class="container">
            <h1>Полезные источники</h1>
            <p class="text-secondary">Коллекция проверенных ресурсов по кибербезопасности для профессионалов и энтузиастов</p>
            
            <?php if (empty($sources)): ?>
                <div class="empty-state">
                    <h3>Источники пока не добавлены</h3>
                    <p>Скоро здесь появятся полезные ресурсы для изучения</p>
                </div>
            <?php else: ?>
                <!-- Статистика -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <h3>Всего источников</h3>
                        <div class="stat-number"><?= count($sources) ?></div>
                        <p>полезных ресурсов</p>
                    </div>
                    <?php foreach ($sources_by_type as $type => $type_sources): ?>
                    <div class="stat-card">
                        <h3><?= getSourceIcon($type) ?> <?= $type ?></h3>
                        <div class="stat-number"><?= count($type_sources) ?></div>
                        <p>источников</p>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Источники по категориям -->
                <?php foreach ($sources_by_type as $type => $type_sources): ?>
                <div class="sources-category">
                    <div class="category-header">
                        <span class="category-icon"><?= getSourceIcon($type) ?></span>
                        <h2 class="category-title"><?= ucfirst($type) ?></h2>
                        <span class="category-count"><?= count($type_sources) ?></span>
                    </div>
                    
                    <div class="sources-grid">
                        <?php foreach ($type_sources as $source): ?>
                        <div class="source-card">
                            <!-- Заголовок и тип -->
                            <div class="source-type-badge <?= getTypeClass($source['type']) ?>">
                                <?= getSourceIcon($source['type']) ?>
                                <?= htmlspecialchars($source['type']) ?>
                            </div>
                            
                            <h3 class="source-title"><?= htmlspecialchars($source['title']) ?></h3>
                            
                            <!-- Описание -->
                            <?php if (!empty($source['description'])): ?>
                                <p class="source-description"><?= htmlspecialchars($source['description']) ?></p>
                            <?php endif; ?>
                            
                            <!-- URL предпросмотр -->
                            <div class="url-preview">
                                🔗 <?= htmlspecialchars($source['url']) ?>
                            </div>
                            
                            <!-- Действия -->
                            <div class="source-meta">
                                <div style="color: var(--text-secondary); font-size: 0.8rem;">
                                    Добавлено: <?= date('d.m.Y', strtotime($source['created_at'])) ?>
                                </div>
                                
                                <a href="<?= htmlspecialchars($source['url']) ?>" target="_blank" class="source-link">
                                    Перейти к источнику
                                </a>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endforeach; ?>

                <!-- Легенда типов -->
                <div class="card" style="margin-top: 3rem;">
                    <h3 style="margin-bottom: 1rem;">Типы источников</h3>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1rem;">
                        <?php 
                        $type_descriptions = [
                            'новости' => 'Актуальные новости и события в сфере кибербезопасности',
                            'сообщество' => 'Сообщества и форумы для обсуждения и обмена опытом',
                            'официальный' => 'Официальные ресурсы и документация государственных органов',
                            'блог' => 'Экспертные блоги и авторские материалы специалистов',
                            'форум' => 'Площадки для обсуждения, вопросов и совместного обучения',
                            'исследование' => 'Научные исследования, отчеты и аналитические материалы'
                        ];
                        ?>
                        <?php foreach ($type_descriptions as $type => $description): ?>
                            <div style="display: flex; align-items: center; gap: 0.5rem; padding: 0.5rem;">
                                <span class="source-type-badge <?= getTypeClass($type) ?>" style="margin: 0;">
                                    <?= getSourceIcon($type) ?>
                                </span>
                                <div>
                                    <strong><?= $type ?></strong>
                                    <div style="font-size: 0.8rem; color: var(--text-secondary);"><?= $description ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <footer class="footer">
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> Кибергигиена - Проверенные источники кибербезопасности</p>
        </div>
    </footer>
</body>
</html>