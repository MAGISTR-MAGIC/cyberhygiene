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

if (isset($_POST['create_news'])) {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $content = trim($_POST['content'] ?? '');
    
    if (!empty($title) && !empty($description) && !empty($content)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO news (title, description, content) VALUES (?, ?, ?)");
            $stmt->execute([$title, $description, $content]);
            header('Location: news.php?success=1');
            exit;
        } catch (PDOException $e) {
            $error = "Ошибка при создании новости";
        }
    } else {
        $error = "Все поля обязательны для заполнения";
    }
}

if (isset($_POST['update_news'])) {
    $id = (int)($_POST['news_id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $content = trim($_POST['content'] ?? '');
    
    if ($id > 0 && !empty($title) && !empty($description) && !empty($content)) {
        try {
            $stmt = $pdo->prepare("UPDATE news SET title = ?, description = ?, content = ? WHERE id = ?");
            $stmt->execute([$title, $description, $content, $id]);
            header('Location: news.php?success=1');
            exit;
        } catch (PDOException $e) {
            $error = "Ошибка при обновлении новости";
        }
    }
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    if ($id > 0) {
        try {
            $stmt = $pdo->prepare("DELETE FROM news WHERE id = ?");
            $stmt->execute([$id]);
            header('Location: news.php?success=1');
            exit;
        } catch (PDOException $e) {
            $error = "Ошибка при удалении новости";
        }
    }
}

try {
    $news = $pdo->query("SELECT * FROM news ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $news = [];
    $error = "Ошибка при загрузке новостей";
}

$edit_news = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    if ($id > 0) {
        try {
            $stmt = $pdo->prepare("SELECT * FROM news WHERE id = ?");
            $stmt->execute([$id]);
            $edit_news = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $error = "Ошибка при загрузке новости для редактирования";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Управление новостями - Админ панель</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="admin-header">
        <h1>Управление новостями</h1>
        <div class="user-info">
            Вы вошли как: <strong><?= htmlspecialchars($_SESSION['username']) ?></strong> (<?= htmlspecialchars($_SESSION['role']) ?>)
            <a href="../logout.php" class="logout-btn">Выйти</a>
        </div>
    </div>

    <div class="admin-container">
        <nav class="admin-nav">
            <a href="index.php">Главная</a>
            <a href="dashboard.php">Дашборд</a>
            <a href="news.php" class="active">Управление новостями</a>
            <a href="courses.php">Управление курсами</a>
            <a href="literature.php">Управление литературой</a>
            <?php if ($_SESSION['role'] === 'admin'): ?>
                <a href="users.php">Управление пользователями</a>
            <?php endif; ?>
        </nav>

        <div class="admin-content">
            <?php if (isset($_GET['success'])): ?>
                <div class="alert alert-success">Новость успешно сохранена!</div>
            <?php endif; ?>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <div class="admin-form">
                <h2><?= $edit_news ? 'Редактировать новость' : 'Создать новость' ?></h2>
                <form method="POST">
                    <?php if ($edit_news): ?>
                        <input type="hidden" name="news_id" value="<?= (int)$edit_news['id'] ?>">
                    <?php endif; ?>
                    
                    <div class="form-group">
                        <label>Заголовок новости:</label>
                        <input type="text" name="title" value="<?= $edit_news ? htmlspecialchars($edit_news['title']) : '' ?>" required maxlength="255">
                    </div>
                    
                    <div class="form-group">
                        <label>Краткое описание:</label>
                        <textarea name="description" rows="3" required maxlength="500"><?= $edit_news ? htmlspecialchars($edit_news['description']) : '' ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>Полный текст новости:</label>
                        <textarea name="content" rows="10" required><?= $edit_news ? htmlspecialchars($edit_news['content']) : '' ?></textarea>
                    </div>
                    
                    <div class="form-actions">
                        <?php if ($edit_news): ?>
                            <button type="submit" name="update_news" value="1" class="btn btn-primary">Обновить новость</button>
                            <a href="news.php" class="btn btn-outline">Отмена</a>
                        <?php else: ?>
                            <button type="submit" name="create_news" value="1" class="btn btn-primary">Создать новость</button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <div class="admin-section">
                <h2>Все новости (<?= count($news) ?>)</h2>
                
                <?php if (empty($news)): ?>
                    <p>Новости пока не созданы</p>
                <?php else: ?>
                    <div class="table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Заголовок</th>
                                    <th>Описание</th>
                                    <th>Дата создания</th>
                                    <th>Действия</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($news as $item): ?>
                                <tr>
                                    <td><?= (int)$item['id'] ?></td>
                                    <td><strong><?= htmlspecialchars($item['title']) ?></strong></td>
                                    <td><?= !empty($item['description']) ? htmlspecialchars(substr($item['description'], 0, 100)) . '...' : 'нет описания' ?></td>
                                    <td><?= date('d.m.Y H:i', strtotime($item['created_at'])) ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="?edit=<?= (int)$item['id'] ?>" class="btn btn-primary btn-sm">Редактировать</a>
                                            <a href="?delete=<?= (int)$item['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Удалить эту новость?')">Удалить</a>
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