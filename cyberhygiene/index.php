<?php
session_start();

// Безопасное подключение к БД
try {
    $pdo = new PDO("mysql:host=localhost;dbname=cyberhygiene;charset=utf8mb4", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
    
    // Получаем последние новости
    $news_stmt = $pdo->prepare("SELECT id, title, description, content, created_at FROM news ORDER BY created_at DESC LIMIT 6");
    $news_stmt->execute();
    $news = $news_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Получаем последние курсы
    $courses_stmt = $pdo->prepare("SELECT id, title, description, level, duration FROM courses WHERE is_active = 1 ORDER BY created_at DESC LIMIT 3");
    $courses_stmt->execute();
    $courses = $courses_stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    // Если ошибка БД - показываем пустые данные
    $news = [];
    $courses = [];
    error_log("Database error: " . $e->getMessage());
}

// Статистика для зарегистрированных пользователей
$completed_courses = 0;
$total_courses = 0;
$read_literature = 0;
$days_with_us = 1;

if (isset($_SESSION['user_id']) && isset($pdo)) {
    try {
        // Считаем пройденные курсы
        $stmt = $pdo->prepare("SELECT COUNT(*) as completed_courses FROM user_course_progress WHERE user_id = ? AND completed_at IS NOT NULL");
        $stmt->execute([$_SESSION['user_id']]);
        $completed_courses = (int)$stmt->fetch(PDO::FETCH_ASSOC)['completed_courses'];
        
        // Считаем начатые курсы
        $stmt = $pdo->prepare("SELECT COUNT(*) as total_courses FROM user_course_progress WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $total_courses = (int)$stmt->fetch(PDO::FETCH_ASSOC)['total_courses'];
        
        // Считаем прочитанную литературу
        $stmt = $pdo->prepare("SELECT COUNT(*) as read_literature FROM user_literature_progress WHERE user_id = ? AND completed_at IS NOT NULL");
        $stmt->execute([$_SESSION['user_id']]);
        $read_literature = (int)$stmt->fetch(PDO::FETCH_ASSOC)['read_literature'];
        
        // Дней с нами
        $stmt = $pdo->prepare("SELECT DATEDIFF(CURRENT_DATE, created_at) as days FROM system_users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $days_result = $stmt->fetch(PDO::FETCH_ASSOC);
        $days_with_us = $days_result ? max(1, (int)$days_result['days'] + 1) : 1;
        
    } catch (PDOException $e) {
        error_log("Statistics error: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Кибергигиена - Главная</title>
    <link rel="stylesheet" href="css/style.css">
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
                <a href="index.php" class="nav-link active">Главная</a>
                <a href="courses.php" class="nav-link">Мои курсы</a>
                <a href="literature.php" class="nav-link">Литература</a>
                <a href="sources.php" class="nav-link">Источники</a>
                <?php if (isset($_SESSION['username'])): ?>
                    <?php if ($_SESSION['role'] === 'admin' || $_SESSION['role'] === 'moderator'): ?>
                        <a href="admin/index.php" class="nav-link">Админ-панель</a>
                    <?php endif; ?>
                    <a href="logout.php" class="nav-link">Выйти (<?= htmlspecialchars($_SESSION['username']) ?>)</a>
                <?php else: ?>
                    <a href="register.php" class="nav-link">Регистрация</a>
                    <a href="admin/login.php" class="nav-link">Вход</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <main class="main">
        <div class="container">
            <!-- Приветствие -->
            <section class="card fade-in" style="text-align: center; margin-bottom: 3rem;">
                <?php if (isset($_SESSION['username'])): ?>
                    <h2 style="font-size: 2.5rem; margin-bottom: 1rem;">Добро пожаловать, <?= htmlspecialchars($_SESSION['username']) ?>!</h2>
                    <p style="font-size: 1.2rem; color: var(--text-secondary);">Ваша роль: <strong><?= htmlspecialchars($_SESSION['role']) ?></strong></p>
                <?php else: ?>
                    <h2 style="font-size: 2.5rem; margin-bottom: 1rem;">Добро пожаловать на Кибергигиену!</h2>
                    <p style="font-size: 1.2rem; color: var(--text-secondary);">Изучайте кибербезопасность с нами</p>
                <?php endif; ?>
            </section>

            <!-- Быстрый доступ к курсам -->
            <?php if (!empty($courses)): ?>
            <section style="margin-bottom: 3rem;">
                <h2 style="margin-bottom: 1.5rem;">Популярные курсы</h2>
                <div class="grid grid-3">
                    <?php foreach ($courses as $course): ?>
                    <div class="card">
                        <h3 style="margin-bottom: 1rem;"><?= htmlspecialchars($course['title']) ?></h3>
                        <p style="color: var(--text-secondary); margin-bottom: 1.5rem; min-height: 60px;">
                            <?= !empty($course['description']) ? 
                                (strlen($course['description']) > 100 ? htmlspecialchars(substr($course['description'], 0, 100)) . '...' : htmlspecialchars($course['description'])) 
                                : 'Описание отсутствует' ?>
                        </p>
                        <a href="courses.php?id=<?= (int)$course['id'] ?>" class="btn btn-primary">Начать обучение</a>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div style="text-align: center; margin-top: 1.5rem;">
                    <a href="courses.php" class="btn btn-outline">Все курсы</a>
                </div>
            </section>
            <?php endif; ?>

            <!-- Последние новости -->
            <?php if (!empty($news)): ?>
            <section>
                <h2 style="margin-bottom: 1.5rem;">Последние новости</h2>
                <div class="news-grid">
                    <?php foreach ($news as $item): ?>
                    <div class="news-card">
                        <h3 class="news-title"><?= htmlspecialchars($item['title']) ?></h3>
                        <?php if (!empty($item['description'])): ?>
                            <p class="news-description"><?= htmlspecialchars($item['description']) ?></p>
                        <?php elseif (!empty($item['content'])): ?>
                            <p class="news-description"><?= htmlspecialchars(strip_tags(substr($item['content'], 0, 150))) ?>...</p>
                        <?php else: ?>
                            <p class="news-description">Новость от <?= date('d.m.Y', strtotime($item['created_at'])) ?></p>
                        <?php endif; ?>
                        <div class="news-meta">
                            <span class="news-date"><?= date('d.m.Y', strtotime($item['created_at'])) ?></span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endif; ?>

            <!-- Статистика для зарегистрированных пользователей -->
            <?php if (isset($_SESSION['user_id'])): ?>
            <section class="card" style="margin-top: 3rem;">
                <h2 style="text-align: center; margin-bottom: 2rem;">Ваш прогресс</h2>
                <div class="stats-grid">
                    <div class="stat-card">
                        <h3>Пройдено курсов</h3>
                        <div class="stat-number"><?= $completed_courses ?></div>
                        <p>из <?= $total_courses ?> начатых</p>
                    </div>
                    <div class="stat-card">
                        <h3>Прочитано книг</h3>
                        <div class="stat-number"><?= $read_literature ?></div>
                        <p>литературы изучено</p>
                    </div>
                    <div class="stat-card">
                        <h3>Дней с нами</h3>
                        <div class="stat-number"><?= $days_with_us ?></div>
                        <p>Продолжайте в том же духе!</p>
                    </div>
                </div>
                
                <?php if ($completed_courses > 0): ?>
                <div style="text-align: center; margin-top: 2rem;">
                    <div class="alert alert-success">
                        <strong>🎉 Отлично!</strong> Вы уже завершили <?= $completed_courses ?> курс(ов) и прочитали <?= $read_literature ?> книг(и)
                    </div>
                </div>
                <?php elseif ($total_courses > 0): ?>
                <div style="text-align: center; margin-top: 2rem;">
                    <div class="alert alert-success">
                        <strong>📚 Вы начали обучение!</strong> Продолжайте изучать курсы и литературу
                    </div>
                </div>
                <?php else: ?>
                <div style="text-align: center; margin-top: 2rem;">
                    <a href="courses.php" class="btn btn-primary">Начать первый курс</a>
                    <a href="literature.php" class="btn btn-outline" style="margin-left: 1rem;">Читать литературу</a>
                </div>
                <?php endif; ?>
            </section>
            <?php endif; ?>
        </div>
    </main>

    <footer class="footer">
        <div class="container">
            <p>&copy; <?= date('Y') ?> Кибергигиена - Платформа для изучения кибербезопасности</p>
        </div>
    </footer>
</body>
</html>