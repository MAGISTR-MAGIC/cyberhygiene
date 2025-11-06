<?php
session_start();
try {
    $pdo = new PDO("mysql:host=localhost;dbname=cyberhygiene;charset=utf8mb4", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch (PDOException $e) {
    die("Ошибка подключения к базе данных");
}

// Получаем все активные курсы
try {
    $courses_stmt = $pdo->prepare("SELECT id, title, description, level, duration, category FROM courses WHERE is_active = 1 ORDER BY sort_order, created_at DESC");
    $courses_stmt->execute();
    $courses = $courses_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $courses = [];
    $error = "Ошибка при загрузке курсов";
}

// Если выбран конкретный курс
$current_course = null;
$user_progress = null;
$sections = [];
$current_section = 1;

if (isset($_GET['id'])) {
    $course_id = (int)$_GET['id'];
    
    try {
        $stmt = $pdo->prepare("SELECT id, title, description, content, sections, level, duration, category FROM courses WHERE id = ? AND is_active = 1");
        $stmt->execute([$course_id]);
        $current_course = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($current_course && isset($_SESSION['user_id'])) {
            // Получаем прогресс пользователя
            $stmt = $pdo->prepare("SELECT progress, current_section, completed_at FROM user_course_progress WHERE user_id = ? AND course_id = ?");
            $stmt->execute([$_SESSION['user_id'], $course_id]);
            $user_progress = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Если прогресса нет - создаем запись
            if (!$user_progress) {
                $stmt = $pdo->prepare("INSERT INTO user_course_progress (user_id, course_id, progress, current_section) VALUES (?, ?, 0, 1)");
                $stmt->execute([$_SESSION['user_id'], $course_id]);
                $user_progress = ['progress' => 0, 'current_section' => 1, 'completed_at' => null];
            }
            
            // Получаем разделы курса
            if (!empty($current_course['sections'])) {
                $sections_data = json_decode($current_course['sections'], true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($sections_data)) {
                    $sections = $sections_data;
                }
            }
            
            // Если разделов нет, создаем один раздел из основного контента
            if (empty($sections) && !empty($current_course['content'])) {
                $sections = [[
                    'title' => 'Содержание курса',
                    'content' => $current_course['content']
                ]];
            }
            
            $current_section = (int)($user_progress['current_section'] ?? 1);
            
            // Ограничиваем текущий раздел количеством доступных разделов
            if ($current_section > count($sections)) {
                $current_section = count($sections);
            }
            
            // Обработка действий
            if (isset($_POST['start_course'])) {
                $stmt = $pdo->prepare("INSERT INTO user_course_progress (user_id, course_id, progress, current_section) VALUES (?, ?, 0, 1) ON DUPLICATE KEY UPDATE started_at = CURRENT_TIMESTAMP");
                $stmt->execute([$_SESSION['user_id'], $course_id]);
                header("Location: courses.php?id=$course_id");
                exit;
            }
            
            if (isset($_POST['complete_section'])) {
                $section_num = (int)$_POST['section_number'];
                $next_section = $section_num + 1;
                $total_sections = count($sections);
                $progress = $total_sections > 0 ? min(100, ($section_num / $total_sections) * 100) : 100;
                
                if ($section_num >= $total_sections) {
                    // Завершаем курс
                    $stmt = $pdo->prepare("UPDATE user_course_progress SET current_section = ?, progress = ?, completed_at = CURRENT_TIMESTAMP WHERE user_id = ? AND course_id = ?");
                } else {
                    // Переходим к следующему разделу
                    $stmt = $pdo->prepare("UPDATE user_course_progress SET current_section = ?, progress = ? WHERE user_id = ? AND course_id = ?");
                }
                $stmt->execute([$next_section, $progress, $_SESSION['user_id'], $course_id]);
                header("Location: courses.php?id=$course_id");
                exit;
            }
            
            if (isset($_POST['restart_course'])) {
                $stmt = $pdo->prepare("UPDATE user_course_progress SET current_section = 1, progress = 0, completed_at = NULL WHERE user_id = ? AND course_id = ?");
                $stmt->execute([$_SESSION['user_id'], $course_id]);
                header("Location: courses.php?id=$course_id");
                exit;
            }
        }
    } catch (PDOException $e) {
        $error = "Ошибка при загрузке курса";
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Курсы - Кибергигиена</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/courses.css">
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
                <a href="courses.php" class="nav-link active">Мои курсы</a>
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
            <h1>Мои курсы</h1>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <div class="courses-container">
                <!-- Сайдбар со списком курсов -->
                <div class="courses-sidebar">
                    <h3>Доступные курсы</h3>
                    <div class="courses-list">
                        <?php foreach ($courses as $course): ?>
                            <a href="courses.php?id=<?= (int)$course['id'] ?>" 
                               class="course-item <?= isset($current_course) && $current_course['id'] == $course['id'] ? 'active' : '' ?>">
                                <strong><?= htmlspecialchars($course['title']) ?></strong>
                                <div class="course-meta-small">
                                    <div>Уровень: <?= htmlspecialchars($course['level']) ?></div>
                                    <div>Длительность: <?= htmlspecialchars($course['duration']) ?></div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <!-- Контент курса -->
                <div class="course-content">
                    <?php if ($current_course): ?>
                        <a href="courses.php" class="back-link">← Назад к списку курсов</a>
                        <h2 class="course-title"><?= htmlspecialchars($current_course['title']) ?></h2>
                        <p class="course-description"><?= htmlspecialchars($current_course['description']) ?></p>
                        
                        <div class="course-meta-info">
                            <div class="meta-grid">
                                <div class="meta-item">
                                    <strong>Уровень:</strong> <?= htmlspecialchars($current_course['level']) ?>
                                </div>
                                <div class="meta-item">
                                    <strong>Длительность:</strong> <?= htmlspecialchars($current_course['duration']) ?>
                                </div>
                                <div class="meta-item">
                                    <strong>Категория:</strong> <?= htmlspecialchars($current_course['category']) ?>
                                </div>
                            </div>
                        </div>

                        <?php if (isset($_SESSION['user_id'])): ?>
                            <!-- Прогресс курса -->
                            <div class="progress-container">
                                <h3>Ваш прогресс</h3>
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: <?= (int)($user_progress['progress'] ?? 0) ?>%"></div>
                                </div>
                                <div class="progress-info">
                                    <span>Прогресс: <?= (int)($user_progress['progress'] ?? 0) ?>%</span>
                                    <span class="progress-status">
                                        <?php if ($user_progress && $user_progress['completed_at']): ?>
                                            ✅ Завершено
                                        <?php elseif ($user_progress && $user_progress['progress'] > 0): ?>
                                            🔄 В процессе
                                        <?php else: ?>
                                            🆕 Не начато
                                        <?php endif; ?>
                                    </span>
                                </div>
                            </div>

                            <?php if (!empty($sections)): ?>
                                <!-- Навигация по разделам -->
                                <div class="section-list">
                                    <h3>Содержание курса</h3>
                                    <?php foreach ($sections as $index => $section): ?>
                                        <?php
                                        $section_num = $index + 1;
                                        $is_completed = $section_num < $current_section;
                                        $is_current = $section_num == $current_section;
                                        $is_available = $section_num <= $current_section;
                                        ?>
                                        <div class="section-item <?= $is_completed ? 'completed' : '' ?> <?= $is_current ? 'current' : '' ?>">
                                            <span class="section-status <?= $is_completed ? 'status-completed' : ($is_current ? 'status-in-progress' : 'status-not-started') ?>">
                                                <?= $is_completed ? '✅' : ($is_current ? '🔄' : '⏳') ?>
                                                Раздел <?= $section_num ?>
                                            </span>
                                            <h4><?= htmlspecialchars($section['title'] ?? 'Без названия') ?></h4>
                                            
                                            <?php if ($is_available): ?>
                                                <div class="section-content">
                                                    <?= $section['content'] ?? 'Содержание раздела готовится...' ?>
                                                </div>
                                            <?php else: ?>
                                                <div class="section-locked">
                                                    <p>🔒 Этот раздел станет доступен после завершения предыдущих разделов</p>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <?php if ($is_current && !($user_progress['completed_at'] ?? false)): ?>
                                                <form method="POST" class="section-nav">
                                                    <input type="hidden" name="section_number" value="<?= $section_num ?>">
                                                    <button type="submit" name="complete_section" class="btn btn-primary">
                                                        <?= $section_num >= count($sections) ? 'Завершить курс' : 'Следующий раздел' ?>
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>

                                <!-- Завершение курса -->
                                <?php if ($user_progress && $user_progress['completed_at']): ?>
                                    <div class="completion-badge">
                                        <h3>🎉 Поздравляем!</h3>
                                        <p>Вы успешно завершили курс "<?= htmlspecialchars($current_course['title']) ?>"</p>
                                        <p class="completion-date">Завершено: <?= date('d.m.Y', strtotime($user_progress['completed_at'])) ?></p>
                                        <form method="POST" class="completion-actions">
                                            <button type="submit" name="restart_course" class="btn btn-outline">Повторить курс</button>
                                        </form>
                                    </div>
                                <?php endif; ?>

                            <?php else: ?>
                                <!-- Если разделов нет -->
                                <div class="course-actions">
                                    <?php if (!$user_progress || $user_progress['progress'] == 0): ?>
                                        <form method="POST">
                                            <button type="submit" name="start_course" class="btn btn-primary">Начать курс</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="course-text">
                                    <?php if (isset($current_course['content']) && !empty(trim($current_course['content']))): ?>
                                        <?= $current_course['content'] ?>
                                    <?php else: ?>
                                        <div class="empty-state">
                                            <h3>Содержание курса готовится</h3>
                                            <p>Материалы для этого курса находятся в разработке.</p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>

                        <?php else: ?>
                            <div class="alert alert-success">
                                <h4>💡 Для прохождения курса необходимо войти в систему</h4>
                                <p>Войдите или зарегистрируйтесь, чтобы начать обучение и отслеживать свой прогресс.</p>
                                <div class="auth-actions">
                                    <a href="register.php" class="btn btn-primary">Зарегистрироваться</a>
                                    <a href="admin/login.php" class="btn btn-outline">Войти</a>
                                </div>
                            </div>
                        <?php endif; ?>

                    <?php else: ?>
                        <div class="no-course">
                            <h3>Выберите курс для изучения</h3>
                            <p>В левой части страницы отображаются все доступные курсы.</p>
                            <p>Нажмите на любой курс, чтобы начать обучение.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <footer class="footer">
        <div class="container">
            <p>&copy; <?= date('Y') ?> Кибергигиена</p>
        </div>
    </footer>
</body>
</html>