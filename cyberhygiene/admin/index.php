<?php
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'moderator')) {
    header('Location: login.php');
    exit;
}

// Получаем базовую статистику
try {
    $pdo = new PDO("mysql:host=localhost;dbname=cyberhygiene;charset=utf8mb4", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $users_count = (int)$pdo->query("SELECT COUNT(*) FROM system_users")->fetchColumn();
    $news_count = (int)$pdo->query("SELECT COUNT(*) FROM news")->fetchColumn();
    $courses_count = (int)$pdo->query("SELECT COUNT(*) FROM courses")->fetchColumn();
    $literature_count = (int)$pdo->query("SELECT COUNT(*) FROM literature")->fetchColumn();
    
} catch (PDOException $e) {
    $users_count = $news_count = $courses_count = $literature_count = 0;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Главная - Админ панель</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="admin-header">
        <h1>Админ панель</h1>
        <div class="user-info">
            Вы вошли как: <strong><?= htmlspecialchars($_SESSION['username']) ?></strong> (<?= htmlspecialchars($_SESSION['role']) ?>)
            <a href="../logout.php" class="logout-btn">Выйти</a>
        </div>
    </div>

    <div class="admin-container">
        <nav class="admin-nav">
            <a href="index.php" class="active">Главная</a>
            <a href="dashboard.php">Дашборд</a>
            <a href="news.php">Управление новостями</a>
            <a href="courses.php">Управление курсами</a>
            <a href="literature.php">Управление литературой</a>
            <?php if ($_SESSION['role'] === 'admin'): ?>
                <a href="users.php">Управление пользователями</a>
            <?php endif; ?>
        </nav>

        <div class="admin-content">
            <h2>Добро пожаловать в админ-панель!</h2>
            <p>Выберите раздел для управления контентом сайта.</p>
            
            <div class="stats-grid" style="margin-top: 2rem;">
                <div class="stat-card">
                    <h3>👥 Пользователи</h3>
                    <div class="stat-number"><?= $users_count ?></div>
                    <p>зарегистрировано</p>
                    <a href="users.php" class="btn btn-primary" style="margin-top: 1rem;">Управление</a>
                </div>
                <div class="stat-card">
                    <h3>📰 Новости</h3>
                    <div class="stat-number"><?= $news_count ?></div>
                    <p>опубликовано</p>
                    <a href="news.php" class="btn btn-primary" style="margin-top: 1rem;">Управление</a>
                </div>
                <div class="stat-card">
                    <h3>🎓 Курсы</h3>
                    <div class="stat-number"><?= $courses_count ?></div>
                    <p>доступно</p>
                    <a href="courses.php" class="btn btn-primary" style="margin-top: 1rem;">Управление</a>
                </div>
                <div class="stat-card">
                    <h3>📚 Литература</h3>
                    <div class="stat-number"><?= $literature_count ?></div>
                    <p>материалов</p>
                    <a href="literature.php" class="btn btn-primary" style="margin-top: 1rem;">Управление</a>
                </div>
            </div>
            
            <div class="admin-section" style="margin-top: 2rem;">
                <h3>Ваши права доступа</h3>
                <p>
                    <strong>Роль:</strong> <?= htmlspecialchars($_SESSION['role']) ?><br>
                    <?php if ($_SESSION['role'] === 'admin'): ?>
                        <span style="color: var(--accent);">✓ У вас есть полный доступ ко всем функциям</span>
                    <?php elseif ($_SESSION['role'] === 'moderator'): ?>
                        <span style="color: var(--warning);">✓ Вы можете управлять контентом, но не пользователями</span>
                    <?php endif; ?>
                </p>
            </div>
        </div>
    </div>
</body>
</html>