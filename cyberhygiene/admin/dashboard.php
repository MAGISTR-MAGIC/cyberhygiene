<?php
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'moderator')) {
    header('Location: login.php');
    exit;
}

try {
    $pdo = new PDO("mysql:host=localhost;dbname=cyberhygiene;charset=utf8mb4", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch (PDOException $e) {
    die("Ошибка подключения к базе данных");
}

// Получаем статистику
try {
    $users_count = (int)$pdo->query("SELECT COUNT(*) FROM system_users")->fetchColumn();
    $news_count = (int)$pdo->query("SELECT COUNT(*) FROM news")->fetchColumn();
    $courses_count = (int)$pdo->query("SELECT COUNT(*) FROM courses")->fetchColumn();
    $literature_count = (int)$pdo->query("SELECT COUNT(*) FROM literature")->fetchColumn();
    
    // Дополнительная статистика
    $active_courses = (int)$pdo->query("SELECT COUNT(*) FROM courses WHERE is_active = 1")->fetchColumn();
    $completed_courses = (int)$pdo->query("SELECT COUNT(*) FROM user_course_progress WHERE completed_at IS NOT NULL")->fetchColumn();
    
} catch (PDOException $e) {
    $users_count = $news_count = $courses_count = $literature_count = $active_courses = $completed_courses = 0;
    $error = "Ошибка при загрузке статистики";
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Дашборд - Админ панель</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="admin-header">
        <h1>Дашборд</h1>
        <div class="user-info">
            Вы вошли как: <strong><?= htmlspecialchars($_SESSION['username']) ?></strong> (<?= htmlspecialchars($_SESSION['role']) ?>)
            <a href="../logout.php" class="logout-btn">Выйти</a>
        </div>
    </div>

    <div class="admin-container">
        <nav class="admin-nav">
            <a href="index.php">Главная</a>
            <a href="dashboard.php" class="active">Дашборд</a>
            <a href="news.php">Управление новостями</a>
            <a href="courses.php">Управление курсами</a>
            <a href="literature.php">Управление литературой</a>
            <?php if ($_SESSION['role'] === 'admin'): ?>
                <a href="users.php">Управление пользователями</a>
            <?php endif; ?>
        </nav>

        <div class="admin-content">
            <h2>Статистика сайта</h2>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Пользователи</h3>
                    <div class="stat-number"><?= $users_count ?></div>
                    <p>зарегистрированных пользователей</p>
                </div>
                <div class="stat-card">
                    <h3>Новости</h3>
                    <div class="stat-number"><?= $news_count ?></div>
                    <p>опубликованных новостей</p>
                </div>
                <div class="stat-card">
                    <h3>Курсы</h3>
                    <div class="stat-number"><?= $courses_count ?></div>
                    <p>доступных курсов</p>
                    <small>(<?= $active_courses ?> активных)</small>
                </div>
                <div class="stat-card">
                    <h3>Литература</h3>
                    <div class="stat-number"><?= $literature_count ?></div>
                    <p>материалов для изучения</p>
                </div>
                <div class="stat-card">
                    <h3>Завершено курсов</h3>
                    <div class="stat-number"><?= $completed_courses ?></div>
                    <p>всего пройдено</p>
                </div>
            </div>
            
            <div class="admin-section">
                <h3>Быстрые действия</h3>
                <div style="display: flex; gap: 1rem; flex-wrap: wrap; margin-top: 1rem;">
                    <a href="news.php" class="btn btn-primary">Добавить новость</a>
                    <a href="courses.php" class="btn btn-primary">Добавить курс</a>
                    <a href="literature.php" class="btn btn-primary">Добавить литературу</a>
                    <?php if ($_SESSION['role'] === 'admin'): ?>
                        <a href="users.php" class="btn btn-primary">Управление пользователями</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>