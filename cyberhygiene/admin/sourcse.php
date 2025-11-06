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

$error = '';
$success = '';

// Добавление нового источника
if (isset($_POST['add_source']) && $_POST['add_source']) {
    $title = trim($_POST['title'] ?? '');
    $url = trim($_POST['url'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $type = in_array($_POST['type'] ?? '', ['новости', 'сообщество', 'официальный', 'блог', 'форум', 'исследование']) ? $_POST['type'] : 'блог';
    
    if (!empty($title) && !empty($url) && !empty($description)) {
        try {
            // Проверяем валидность URL
            if (!filter_var($url, FILTER_VALIDATE_URL)) {
                $error = "Некорректный URL адрес";
            } else {
                $stmt = $pdo->prepare("INSERT INTO sources (title, url, description, type) VALUES (?, ?, ?, ?)");
                
                if ($stmt->execute([$title, $url, $description, $type])) {
                    $success = "Источник успешно добавлен";
                } else {
                    $error = "Ошибка при добавлении источника";
                }
            }
        } catch (PDOException $e) {
            $error = "Ошибка базы данных: " . $e->getMessage();
        }
    } else {
        $error = "Все обязательные поля должны быть заполнены";
    }
}

// Удаление источника
if (isset($_GET['delete']) && $_GET['delete']) {
    $source_id = (int)$_GET['delete'];
    if ($source_id > 0) {
        try {
            $stmt = $pdo->prepare("DELETE FROM sources WHERE id = ?");
            if ($stmt->execute([$source_id])) {
                $success = "Источник успешно удален";
            } else {
                $error = "Ошибка при удалении источника";
            }
        } catch (PDOException $e) {
            $error = "Ошибка базы данных: " . $e->getMessage();
        }
    }
}

// Получаем все источники
try {
    $sources_stmt = $pdo->prepare("SELECT id, title, url, description, type, created_at FROM sources ORDER BY type, created_at DESC");
    $sources_stmt->execute();
    $sources = $sources_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $sources = [];
    $error = "Ошибка при загрузке источников";
}

// Группируем источники по типам для статистики
$sources_by_type = [];
foreach ($sources as $source) {
    $type = $source['type'];
    if (!isset($sources_by_type[$type])) {
        $sources_by_type[$type] = 0;
    }
    $sources_by_type[$type]++;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Управление источниками - Админ панель</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="admin-header">
        <h1>Управление источниками</h1>
        <div class="user-info">
            Вы вошли как: <strong><?= htmlspecialchars($_SESSION['username']) ?></strong> (<?= htmlspecialchars($_SESSION['role']) ?>)
            <a href="../logout.php" class="logout-btn">Выйти</a>
        </div>
    </div>

    <div class="admin-container">
        <nav class="admin-nav">
            <a href="index.php">Главная</a>
            <a href="dashboard.php">Дашборд</a>
            <a href="news.php">Управление новостями</a>
            <a href="courses.php">Управление курсами</a>
            <a href="literature.php">Управление литературой</a>
            <a href="sources.php" class="active">Управление источниками</a>
            <?php if ($_SESSION['role'] === 'admin'): ?>
                <a href="users.php">Управление пользователями</a>
            <?php endif; ?>
        </nav>

        <div class="admin-content">
            <?php if (!empty($success)): ?>
                <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <!-- Статистика по типам -->
            <div class="admin-section">
                <h2>Статистика источников</h2>
                <div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));">
                    <?php foreach ($sources_by_type as $type => $count): ?>
                        <div class="stat-card">
                            <h3><?= htmlspecialchars($type) ?></h3>
                            <div class="stat-number"><?= $count ?></div>
                            <p>источников</p>
                        </div>
                    <?php endforeach; ?>
                    <div class="stat-card">
                        <h3>Всего</h3>
                        <div class="stat-number"><?= count($sources) ?></div>
                        <p>источников</p>
                    </div>
                </div>
            </div>

            <!-- Форма добавления источника -->
            <div class="admin-section">
                <h2>Добавить новый источник</h2>
                <form method="POST" class="literature-form">
                    <div class="form-group">
                        <input type="text" name="title" placeholder="Название источника" required maxlength="255" value="<?= isset($_POST['title']) ? htmlspecialchars($_POST['title']) : '' ?>">
                    </div>
                    <div class="form-group">
                        <input type="url" name="url" placeholder="URL (https://example.com)" required maxlength="500" value="<?= isset($_POST['url']) ? htmlspecialchars($_POST['url']) : '' ?>">
                    </div>
                    <div class="form-group">
                        <textarea name="description" placeholder="Описание источника" rows="3" required maxlength="500"><?= isset($_POST['description']) ? htmlspecialchars($_POST['description']) : '' ?></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <select name="type" required>
                                <option value="новости">📰 Новости</option>
                                <option value="сообщество">👥 Сообщество</option>
                                <option value="официальный">🏛️ Официальный</option>
                                <option value="блог">✍️ Блог</option>
                                <option value="форум">💬 Форум</option>
                                <option value="исследование">🔬 Исследование</option>
                            </select>
                        </div>
                    </div>
                    
                    <button type="submit" name="add_source" value="1" class="btn btn-primary">Добавить источник</button>
                </form>
            </div>

            <!-- Список источников -->
            <div class="admin-section">
                <h2>Список источников (<?= count($sources) ?>)</h2>
                
                <?php if (empty($sources)): ?>
                    <p>Источники пока не добавлены</p>
                <?php else: ?>
                    <div class="table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Название</th>
                                    <th>URL</th>
                                    <th>Описание</th>
                                    <th>Тип</th>
                                    <th>Дата добавления</th>
                                    <th>Действия</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($sources as $source): ?>
                                <tr>
                                    <td><?= (int)$source['id'] ?></td>
                                    <td><strong><?= htmlspecialchars($source['title']) ?></strong></td>
                                    <td>
                                        <a href="<?= htmlspecialchars($source['url']) ?>" target="_blank" style="word-break: break-all;">
                                            <?= htmlspecialchars($source['url']) ?>
                                        </a>
                                    </td>
                                    <td>
                                        <?= strlen($source['description']) > 100 ? 
                                            htmlspecialchars(substr($source['description'], 0, 100)) . '...' : 
                                            htmlspecialchars($source['description']) ?>
                                    </td>
                                    <td>
                                        <span class="badge 
                                            <?= $source['type'] === 'новости' ? 'type-news' : 
                                               ($source['type'] === 'сообщество' ? 'type-community' : 
                                               ($source['type'] === 'официальный' ? 'type-official' : 
                                               ($source['type'] === 'блог' ? 'type-blog' : 
                                               ($source['type'] === 'форум' ? 'type-forum' : 'type-research')))) ?>">
                                            <?= htmlspecialchars($source['type']) ?>
                                        </span>
                                    </td>
                                    <td><?= date('d.m.Y H:i', strtotime($source['created_at'])) ?></td>
                                    <td>
                                        <a href="?delete=<?= (int)$source['id'] ?>" class="btn btn-danger btn-sm" 
                                           onclick="return confirm('Удалить этот источник?')">Удалить</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>