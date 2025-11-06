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

// Добавление новой литературы
if (isset($_POST['add_literature']) && $_POST['add_literature']) {
    $title = trim($_POST['title'] ?? '');
    $author = trim($_POST['author'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $pages = max(1, (int)($_POST['pages'] ?? 1));
    $reading_time = max(1, (int)($_POST['reading_time'] ?? 10));
    $type = in_array($_POST['type'] ?? '', ['учебник', 'статья', 'руководство', 'исследование']) ? $_POST['type'] : 'учебник';
    $year = !empty($_POST['year']) ? (int)$_POST['year'] : date('Y');
    
    if (!empty($title) && !empty($author) && !empty($description)) {
        try {
            // Если контент пустой, создаем базовую структуру
            if (empty($content)) {
                $content = '<div class="book-page">
                    <h2>' . htmlspecialchars($title) . '</h2>
                    <p><strong>Автор:</strong> ' . htmlspecialchars($author) . '</p>
                    <p>' . htmlspecialchars($description) . '</p>
                    <h3>Содержание</h3>
                    <p>Полный текст книги находится в разработке и будет добавлен в ближайшее время.</p>
                </div>';
            }
            
            $stmt = $pdo->prepare("INSERT INTO literature (title, author, description, content, pages, reading_time, type, year) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            
            if ($stmt->execute([$title, $author, $description, $content, $pages, $reading_time, $type, $year])) {
                $success = "Литература успешно добавлена";
            } else {
                $error = "Ошибка при добавлении литературы";
            }
        } catch (PDOException $e) {
            $error = "Ошибка базы данных: " . $e->getMessage();
        }
    } else {
        $error = "Все обязательные поля должны быть заполнены";
    }
}

// Удаление литературы
if (isset($_GET['delete']) && $_GET['delete']) {
    $literature_id = (int)$_GET['delete'];
    if ($literature_id > 0) {
        try {
            // Сначала удаляем связанные записи прогресса
            $stmt = $pdo->prepare("DELETE FROM user_literature_progress WHERE literature_id = ?");
            $stmt->execute([$literature_id]);
            
            // Затем удаляем саму литературу
            $stmt = $pdo->prepare("DELETE FROM literature WHERE id = ?");
            
            if ($stmt->execute([$literature_id])) {
                $success = "Литература успешно удалена";
            } else {
                $error = "Ошибка при удалении литературы";
            }
        } catch (PDOException $e) {
            $error = "Ошибка базы данных: " . $e->getMessage();
        }
    }
}

// Получаем всю литературу
try {
    $literature_stmt = $pdo->prepare("SELECT id, title, author, description, pages, reading_time, type, year, created_at FROM literature ORDER BY created_at DESC");
    $literature_stmt->execute();
    $literature = $literature_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $literature = [];
    $error = "Ошибка при загрузке литературы";
}

// Статистика по типам литературы
$stats_by_type = [];
$total_books = 0;
$total_pages = 0;

foreach ($literature as $item) {
    $type = $item['type'];
    if (!isset($stats_by_type[$type])) {
        $stats_by_type[$type] = 0;
    }
    $stats_by_type[$type]++;
    $total_books++;
    $total_pages += $item['pages'];
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Управление литературой - Админ панель</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="admin-header">
        <h1>Управление литературой</h1>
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
            <a href="literature.php" class="active">Управление литературой</a>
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

            <!-- Статистика -->
            <div class="admin-section">
                <h2>Статистика литературы</h2>
                <div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));">
                    <div class="stat-card">
                        <h3>Всего книг</h3>
                        <div class="stat-number"><?= $total_books ?></div>
                        <p>в библиотеке</p>
                    </div>
                    <div class="stat-card">
                        <h3>Всего страниц</h3>
                        <div class="stat-number"><?= $total_pages ?></div>
                        <p>для чтения</p>
                    </div>
                    <?php foreach ($stats_by_type as $type => $count): ?>
                    <div class="stat-card">
                        <h3><?= htmlspecialchars($type) ?></h3>
                        <div class="stat-number"><?= $count ?></div>
                        <p>материалов</p>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Форма добавления литературы -->
            <div class="admin-section">
                <h2>Добавить литературу</h2>
                <form method="POST" class="literature-form">
                    <div class="form-group">
                        <input type="text" name="title" placeholder="Название книги" required maxlength="255" value="<?= isset($_POST['title']) ? htmlspecialchars($_POST['title']) : '' ?>">
                    </div>
                    <div class="form-group">
                        <input type="text" name="author" placeholder="Автор" required maxlength="100" value="<?= isset($_POST['author']) ? htmlspecialchars($_POST['author']) : '' ?>">
                    </div>
                    <div class="form-group">
                        <textarea name="description" placeholder="Описание" rows="3" required maxlength="500"><?= isset($_POST['description']) ? htmlspecialchars($_POST['description']) : '' ?></textarea>
                    </div>
                    <div class="form-group">
                        <textarea name="content" placeholder="Содержание книги (HTML формат)" rows="6"><?= isset($_POST['content']) ? htmlspecialchars($_POST['content']) : '' ?></textarea>
                        <small style="color: var(--text-secondary);">Используйте &lt;div class=\"book-page\"&gt; для разделения на страницы</small>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <input type="number" name="pages" placeholder="Количество страниц" value="<?= isset($_POST['pages']) ? (int)$_POST['pages'] : '1' ?>" min="1" max="1000" required>
                        </div>
                        <div class="form-group">
                            <input type="number" name="reading_time" placeholder="Время чтения (мин)" value="<?= isset($_POST['reading_time']) ? (int)$_POST['reading_time'] : '30' ?>" min="1" max="500" required>
                        </div>
                        <div class="form-group">
                            <input type="number" name="year" placeholder="Год издания" value="<?= isset($_POST['year']) ? (int)$_POST['year'] : date('Y') ?>" min="1900" max="<?= date('Y') + 5 ?>" required>
                        </div>
                        <div class="form-group">
                            <select name="type" required>
                                <option value="учебник">📚 Учебник</option>
                                <option value="статья">📄 Статья</option>
                                <option value="руководство">📖 Руководство</option>
                                <option value="исследование">🔬 Исследование</option>
                            </select>
                        </div>
                    </div>
                    
                    <button type="submit" name="add_literature" value="1" class="btn btn-primary">Добавить литературу</button>
                </form>
            </div>

            <!-- Список литературы -->
            <div class="admin-section">
                <h2>Список литературы (<?= count($literature) ?>)</h2>
                
                <?php if (empty($literature)): ?>
                    <p>Литература пока не добавлена</p>
                <?php else: ?>
                    <div class="table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Название</th>
                                    <th>Автор</th>
                                    <th>Описание</th>
                                    <th>Тип</th>
                                    <th>Страниц</th>
                                    <th>Время</th>
                                    <th>Год</th>
                                    <th>Действия</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($literature as $item): ?>
                                <tr>
                                    <td><?= (int)$item['id'] ?></td>
                                    <td><strong><?= htmlspecialchars($item['title']) ?></strong></td>
                                    <td><?= htmlspecialchars($item['author']) ?></td>
                                    <td>
                                        <?= strlen($item['description']) > 80 ? 
                                            htmlspecialchars(substr($item['description'], 0, 80)) . '...' : 
                                            htmlspecialchars($item['description']) ?>
                                    </td>
                                    <td>
                                        <span class="badge 
                                            <?= $item['type'] === 'учебник' ? 'role-user' : 
                                               ($item['type'] === 'статья' ? 'role-moderator' : 
                                               ($item['type'] === 'руководство' ? 'role-admin' : 'type-research')) ?>">
                                            <?= htmlspecialchars($item['type']) ?>
                                        </span>
                                    </td>
                                    <td><?= (int)$item['pages'] ?></td>
                                    <td><?= (int)$item['reading_time'] ?> мин.</td>
                                    <td><?= (int)$item['year'] ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="../literature.php?id=<?= (int)$item['id'] ?>" class="btn btn-outline btn-sm" target="_blank">Просмотр</a>
                                            <a href="?delete=<?= (int)$item['id'] ?>" class="btn btn-danger btn-sm" 
                                               onclick="return confirm('Удалить эту литературу?')">Удалить</a>
                                        </div>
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