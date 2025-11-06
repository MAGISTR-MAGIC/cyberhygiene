<?php
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'moderator')) {
    header('Location: login.php');
    exit;
}

$pdo = new PDO("mysql:host=localhost;dbname=cyberhygiene;charset=utf8", "root", "");

// Добавление нового курса
if (isset($_POST['add_course']) && $_POST['add_course']) {
    $title = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';
    $category = $_POST['category'] ?? '';
    $duration = $_POST['duration'] ?: '';
    $level = $_POST['level'] ?: 'Начальный';
    
    // Создаем базовую структуру разделов
    $sections = json_encode([
        [
            'title' => 'Введение в курс',
            'content' => '<h3>Добро пожаловать в курс!</h3><p>Это введение в материал курса. Здесь будет размещена основная информация о целях и задачах обучения.</p>'
        ],
        [
            'title' => 'Основные понятия',
            'content' => '<h3>Ключевые концепции</h3><p>В этом разделе вы изучите основные термины и понятия, необходимые для понимания материала.</p>'
        ],
        [
            'title' => 'Практическое применение',
            'content' => '<h3>Применение знаний на практике</h3><p>Раздел посвящен практическим аспектам и реальным кейсам применения изучаемых технологий.</p>'
        ]
    ], JSON_UNESCAPED_UNICODE);
    
    if (!empty($title) && !empty($description) && !empty($category)) {
        $stmt = $pdo->prepare("INSERT INTO courses (title, description, category, duration, level, sections) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$title, $description, $category, $duration, $level, $sections]);
        header('Location: courses.php?success=1');
        exit;
    }
}

// Редактирование курса
if (isset($_POST['edit_course']) && $_POST['edit_course']) {
    $course_id = $_POST['course_id'] ?? '';
    $title = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';
    $category = $_POST['category'] ?? '';
    $duration = $_POST['duration'] ?: '';
    $level = $_POST['level'] ?: 'Начальный';
    
    if (!empty($course_id) && !empty($title) && !empty($description) && !empty($category)) {
        $stmt = $pdo->prepare("UPDATE courses SET title = ?, description = ?, category = ?, duration = ?, level = ? WHERE id = ?");
        $stmt->execute([$title, $description, $category, $duration, $level, $course_id]);
        header('Location: courses.php?success=1');
        exit;
    }
}

// Удаление курса
if (isset($_GET['delete']) && $_GET['delete']) {
    $stmt = $pdo->prepare("DELETE FROM courses WHERE id = ?");
    $stmt->execute([$_GET['delete']]);
    header('Location: courses.php?success=1');
    exit;
}

// Получаем все курсы
$courses = $pdo->query("SELECT * FROM courses ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);

// Получаем курс для редактирования
$edit_course = null;
if (isset($_GET['edit']) && $_GET['edit']) {
    $stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $edit_course = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Управление курсами - Админ панель</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="admin-header">
        <h1>Управление курсами</h1>
        <div class="user-info">
            Вы вошли как: <strong><?php echo $_SESSION['username']; ?></strong> (<?php echo $_SESSION['role']; ?>)
            <a href="../logout.php" class="logout-btn">Выйти</a>
        </div>
    </div>

    <div class="admin-container">
        <nav class="admin-nav">
            <a href="index.php">Главная</a>
            <a href="dashboard.php">Дашборд</a>
            <a href="news.php">Управление новостями</a>
            <a href="courses.php" class="active">Управление курсами</a>
            <a href="literature.php">Управление литературой</a>
            <?php if ($_SESSION['role'] === 'admin'): ?>
                <a href="users.php">Управление пользователями</a>
            <?php endif; ?>
        </nav>

        <div class="admin-content">
            <?php if (isset($_GET['success']) && $_GET['success']): ?>
                <div class="alert alert-success">Курс успешно сохранен!</div>
            <?php endif; ?>

            <!-- Форма добавления/редактирования курса -->
            <div class="admin-section">
                <h2><?php echo $edit_course ? 'Редактировать курс' : 'Добавить новый курс'; ?></h2>
                <form method="POST" class="literature-form">
                    <?php if ($edit_course): ?>
                        <input type="hidden" name="course_id" value="<?php echo $edit_course['id']; ?>">
                        <input type="hidden" name="edit_course" value="1">
                    <?php else: ?>
                        <input type="hidden" name="add_course" value="1">
                    <?php endif; ?>
                    
                    <div class="form-group">
                        <input type="text" name="title" placeholder="Название курса" 
                               value="<?php echo $edit_course ? htmlspecialchars($edit_course['title']) : ''; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <textarea name="description" placeholder="Краткое описание" rows="3" required><?php echo $edit_course ? htmlspecialchars($edit_course['description']) : ''; ?></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <input type="text" name="category" placeholder="Категория" 
                                   value="<?php echo $edit_course ? htmlspecialchars($edit_course['category']) : ''; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <input type="text" name="duration" placeholder="Продолжительность (например: 10 часов)" 
                                   value="<?php echo $edit_course ? $edit_course['duration'] : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <select name="level">
                                <option value="Начальный" <?php echo ($edit_course && $edit_course['level'] === 'Начальный') ? 'selected' : ''; ?>>Начальный</option>
                                <option value="Средний" <?php echo ($edit_course && $edit_course['level'] === 'Средний') ? 'selected' : ''; ?>>Средний</option>
                                <option value="Продвинутый" <?php echo ($edit_course && $edit_course['level'] === 'Продвинутый') ? 'selected' : ''; ?>>Продвинутый</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <?php echo $edit_course ? 'Обновить курс' : 'Добавить курс'; ?>
                        </button>
                        <?php if ($edit_course): ?>
                            <a href="courses.php" class="btn btn-outline">Отмена</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- Список курсов -->
            <div class="admin-section">
                <h2>Список курсов (<?php echo count($courses); ?>)</h2>
                
                <?php if (empty($courses)): ?>
                    <p>Курсы пока не добавлены</p>
                <?php else: ?>
                    <div class="table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Название</th>
                                    <th>Описание</th>
                                    <th>Категория</th>
                                    <th>Уровень</th>
                                    <th>Длительность</th>
                                    <th>Разделы</th>
                                    <th>Действия</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($courses as $course): 
                                    $sections = json_decode($course['sections'] ?? '[]', true);
                                    $section_count = is_array($sections) ? count($sections) : 0;
                                ?>
                                <tr>
                                    <td><?php echo $course['id']; ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($course['title']); ?></strong>
                                    </td>
                                    <td>
                                        <?php echo strlen($course['description']) > 100 ? 
                                            substr(htmlspecialchars($course['description']), 0, 100) . '...' : 
                                            htmlspecialchars($course['description']); ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($course['category']); ?></td>
                                    <td>
                                        <span class="badge 
                                            <?php echo $course['level'] === 'Начальный' ? 'role-user' : 
                                                  ($course['level'] === 'Средний' ? 'role-moderator' : 'role-admin'); ?>">
                                            <?php echo $course['level']; ?>
                                        </span>
                                    </td>
                                    <td><?php echo $course['duration'] ?: '—'; ?></td>
                                    <td>
                                        <span class="badge"><?php echo $section_count; ?> разделов</span>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="?edit=<?php echo $course['id']; ?>" class="btn btn-primary btn-sm">Редакт.</a>
                                            <a href="../courses.php?id=<?php echo $course['id']; ?>" class="btn btn-outline btn-sm" target="_blank">Просмотр</a>
                                            <a href="?delete=<?php echo $course['id']; ?>" class="btn btn-danger btn-sm" 
                                               onclick="return confirm('Удалить этот курс?')">Удалить</a>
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