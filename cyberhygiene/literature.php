<?php
session_start();
try {
    $pdo = new PDO("mysql:host=localhost;dbname=cyberhygiene;charset=utf8mb4", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch (PDOException $e) {
    die("Ошибка подключения к базе данных");
}

// Получаем всю активную литературу
try {
    $literature_stmt = $pdo->prepare("SELECT id, title, author, description, pages, reading_time, type, year FROM literature WHERE is_active = 1 ORDER BY created_at DESC");
    $literature_stmt->execute();
    $literature = $literature_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $literature = [];
    $error = "Ошибка при загрузке литературы";
}

// Если выбрана конкретная литература
$current_literature = null;
$user_progress = null;
$current_page = 1;
$total_pages = 1;
$book_content = [];
$page_content = '';

if (isset($_GET['id'])) {
    $literature_id = (int)$_GET['id'];
    
    try {
        $stmt = $pdo->prepare("SELECT id, title, author, description, content, pages, reading_time FROM literature WHERE id = ? AND is_active = 1");
        $stmt->execute([$literature_id]);
        $current_literature = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($current_literature) {
            $total_pages = (int)($current_literature['pages'] ?? 1);
            
            // Разбиваем контент на страницы
            if (!empty($current_literature['content'])) {
                $book_content = extractBookPages($current_literature['content']);
                $total_pages = max($total_pages, count($book_content));
            }
            
            if (isset($_SESSION['user_id'])) {
                // Получаем прогресс пользователя
                $stmt = $pdo->prepare("SELECT last_page, total_pages, completed_at FROM user_literature_progress WHERE user_id = ? AND literature_id = ?");
                $stmt->execute([$_SESSION['user_id'], $literature_id]);
                $user_progress = $stmt->fetch(PDO::FETCH_ASSOC);
                
                // Определяем текущую страницу
                $current_page = (int)($user_progress['last_page'] ?? 1);
                if ($current_page < 1) $current_page = 1;
                if ($current_page > $total_pages) $current_page = $total_pages;
                
                // Получаем контент текущей страницы
                $page_content = getBookPageContent($book_content, $current_page, $total_pages);
                
                // Обработка действий
                if (isset($_POST['start_reading'])) {
                    $stmt = $pdo->prepare("INSERT INTO user_literature_progress (user_id, literature_id, total_pages, last_page) VALUES (?, ?, ?, 1) ON DUPLICATE KEY UPDATE started_at = CURRENT_TIMESTAMP, last_page = 1");
                    $stmt->execute([$_SESSION['user_id'], $literature_id, $total_pages]);
                    header("Location: literature.php?id=$literature_id");
                    exit;
                }
                
                if (isset($_POST['complete_reading'])) {
                    $stmt = $pdo->prepare("UPDATE user_literature_progress SET completed_at = CURRENT_TIMESTAMP, last_page = ? WHERE user_id = ? AND literature_id = ?");
                    $stmt->execute([$total_pages, $_SESSION['user_id'], $literature_id]);
                    header("Location: literature.php?id=$literature_id");
                    exit;
                }
                
                if (isset($_POST['update_page'])) {
                    $new_page = max(1, min((int)$_POST['page'], $total_pages));
                    $stmt = $pdo->prepare("UPDATE user_literature_progress SET last_page = ? WHERE user_id = ? AND literature_id = ?");
                    $stmt->execute([$new_page, $_SESSION['user_id'], $literature_id]);
                    header("Location: literature.php?id=$literature_id&page=$new_page");
                    exit;
                }
                
                if (isset($_POST['restart_reading'])) {
                    $stmt = $pdo->prepare("UPDATE user_literature_progress SET last_page = 1, completed_at = NULL WHERE user_id = ? AND literature_id = ?");
                    $stmt->execute([$_SESSION['user_id'], $literature_id]);
                    header("Location: literature.php?id=$literature_id");
                    exit;
                }
                
                if (isset($_GET['page'])) {
                    $requested_page = (int)$_GET['page'];
                    if ($requested_page >= 1 && $requested_page <= $total_pages) {
                        $current_page = $requested_page;
                        $page_content = getBookPageContent($book_content, $current_page, $total_pages);
                    }
                }
            } else {
                // Для незарегистрированных пользователей показываем первую страницу
                $current_page = 1;
                $page_content = getBookPageContent($book_content, $current_page, $total_pages);
            }
        }
    } catch (PDOException $e) {
        $error = "Ошибка при загрузке литературы";
    }
}

// Функция для извлечения страниц из контента книги
function extractBookPages($content) {
    $pages = [];
    
    // Пытаемся найти разделы с классом book-page
    if (preg_match_all('/<div class="book-page">(.*?)<\/div>/s', $content, $matches)) {
        $pages = $matches[1];
    } else {
        // Если нет разделов, разбиваем контент на части по заголовкам
        $sections = preg_split('/(<h[1-6][^>]*>.*?<\/h[1-6]>)/i', $content, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
        
        $current_page = '';
        foreach ($sections as $section) {
            if (preg_match('/<h[1-6][^>]*>/i', $section)) {
                if (!empty($current_page)) {
                    $pages[] = $current_page;
                    $current_page = '';
                }
            }
            $current_page .= $section;
            
            // Если текущая страница стала достаточно большой, сохраняем ее
            if (strlen($current_page) > 1500) {
                $pages[] = $current_page;
                $current_page = '';
            }
        }
        
        if (!empty($current_page)) {
            $pages[] = $current_page;
        }
    }
    
    // Если все еще нет страниц, используем весь контент как одну страницу
    if (empty($pages)) {
        $pages[] = $content;
    }
    
    return $pages;
}

// Функция для получения контента конкретной страницы
function getBookPageContent($book_content, $current_page, $total_pages) {
    if (empty($book_content)) {
        return '<div class="book-page"><p>Содержание книги готовится...</p></div>';
    }
    
    $page_index = $current_page - 1;
    
    if (isset($book_content[$page_index])) {
        return '<div class="book-page">' . $book_content[$page_index] . '</div>';
    } else {
        // Если запрошенной страницы нет, показываем последнюю доступную
        $last_index = count($book_content) - 1;
        return '<div class="book-page">' . $book_content[$last_index] . '</div>';
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Литература - Кибергигиена</title>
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
                <a href="index.php" class="nav-link">Главная</a>
                <a href="courses.php" class="nav-link">Мои курсы</a>
                <a href="literature.php" class="nav-link active">Литература</a>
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
            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <?php if ($current_literature): ?>
                <!-- Режим чтения -->
                <a href="literature.php" class="back-link">← Назад к списку литературы</a>
                
                <div class="literature-reader">
                    <div class="reader-header">
                        <h1><?= htmlspecialchars($current_literature['title']) ?></h1>
                        <p class="reader-author">Автор: <?= htmlspecialchars($current_literature['author']) ?></p>
                    </div>

                    <?php if (isset($_SESSION['user_id'])): ?>
                        <!-- Прогресс чтения -->
                        <div class="reading-progress">
                            <h3>Ваш прогресс чтения</h3>
                            <?php
                            $progress = $user_progress ? min(100, ($current_page / max(1, $total_pages)) * 100) : 0;
                            ?>
                            
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?= $progress ?>%"></div>
                            </div>
                            
                            <div class="page-counter">
                                <span>Страница <?= $current_page ?> из <?= $total_pages ?></span>
                                <span><?= round($progress) ?>% прочитано</span>
                            </div>
                            
                            <div class="literature-stats">
                                <div class="stat-item">
                                    <div class="stat-value"><?= $total_pages ?></div>
                                    <div class="stat-label">страниц</div>
                                </div>
                                <div class="stat-item">
                                    <div class="stat-value"><?= (int)($current_literature['reading_time'] ?? 10) ?></div>
                                    <div class="stat-label">минут чтения</div>
                                </div>
                                <div class="stat-item">
                                    <div class="stat-value">
                                        <?php if ($user_progress && $user_progress['completed_at']): ?>
                                            ✅
                                        <?php elseif ($user_progress): ?>
                                            📖
                                        <?php else: ?>
                                            📚
                                        <?php endif; ?>
                                    </div>
                                    <div class="stat-label">
                                        <?php if ($user_progress && $user_progress['completed_at']): ?>
                                            Прочитано
                                        <?php elseif ($user_progress): ?>
                                            В процессе
                                        <?php else: ?>
                                            Не начато
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <div class="reader-navigation">
                                <?php if (!$user_progress): ?>
                                    <form method="POST">
                                        <button type="submit" name="start_reading" class="btn btn-primary">Начать чтение</button>
                                    </form>
                                <?php elseif ($user_progress && !$user_progress['completed_at']): ?>
                                    <!-- Навигация по страницам -->
                                    <div class="page-navigation">
                                        <div class="nav-buttons">
                                            <?php if ($current_page > 1): ?>
                                                <form method="POST" class="nav-form">
                                                    <input type="hidden" name="page" value="<?= $current_page - 1 ?>">
                                                    <button type="submit" name="update_page" class="btn btn-outline">← Предыдущая</button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <div class="page-info">
                                            Страница <?= $current_page ?> из <?= $total_pages ?>
                                        </div>
                                        
                                        <div class="nav-buttons">
                                            <?php if ($current_page < $total_pages): ?>
                                                <form method="POST" class="nav-form">
                                                    <input type="hidden" name="page" value="<?= $current_page + 1 ?>">
                                                    <button type="submit" name="update_page" class="btn btn-outline">Следующая →</button>
                                                </form>
                                            <?php else: ?>
                                                <form method="POST" class="nav-form">
                                                    <button type="submit" name="complete_reading" class="btn btn-primary">Завершить чтение</button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div class="completion-badge">
                                        <h3>📖 Прочитано!</h3>
                                        <p>Вы завершили чтение "<?= htmlspecialchars($current_literature['title']) ?>"</p>
                                        <div class="page-navigation">
                                            <form method="POST">
                                                <button type="submit" name="restart_reading" class="btn btn-outline">Перечитать</button>
                                            </form>
                                            <div class="page-info">
                                                Страница <?= $current_page ?> из <?= $total_pages ?>
                                            </div>
                                            <div>
                                                <a href="literature.php" class="btn btn-primary">К списку литературы</a>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-success">
                            <h4>📚 Для чтения литературы необходимо войти в систему</h4>
                            <p>Войдите или зарегистрируйтесь, чтобы отслеживать прогресс чтения.</p>
                            <div class="auth-actions">
                                <a href="register.php" class="btn btn-primary">Зарегистрироваться</a>
                                <a href="admin/login.php" class="btn btn-outline">Войти</a>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Содержание книги -->
                    <div class="reader-content">
                        <?php if (!empty($page_content)): ?>
                            <?= $page_content ?>
                        <?php else: ?>
                            <h2><?= htmlspecialchars($current_literature['title']) ?></h2>
                            <p><strong>Автор:</strong> <?= htmlspecialchars($current_literature['author']) ?></p>
                            <p><?= htmlspecialchars($current_literature['description']) ?></p>
                            <div class="empty-state">
                                <h3>Полный текст готовится</h3>
                                <p>Содержание этой книги или статьи находится в процессе добавления.</p>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Навигация для незарегистрированных пользователей -->
                        <?php if (!isset($_SESSION['user_id']) && $total_pages > 1): ?>
                            <div class="page-navigation">
                                <div class="nav-buttons">
                                    <?php if ($current_page > 1): ?>
                                        <a href="literature.php?id=<?= $literature_id ?>&page=<?= $current_page - 1 ?>" class="btn btn-outline">← Предыдущая</a>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="page-info">
                                    Страница <?= $current_page ?> из <?= $total_pages ?>
                                </div>
                                
                                <div class="nav-buttons">
                                    <?php if ($current_page < $total_pages): ?>
                                        <a href="literature.php?id=<?= $literature_id ?>&page=<?= $current_page + 1 ?>" class="btn btn-outline">Следующая →</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

            <?php else: ?>
                <!-- Список литературы -->
                <h1>Литература по кибербезопасности</h1>
                <p class="text-secondary">Подборка полезных материалов и книг для изучения</p>
                
                <?php if (empty($literature)): ?>
                    <div class="empty-state">
                        <h3>Литература пока не добавлена</h3>
                        <p>Скоро здесь появятся полезные материалы для изучения</p>
                    </div>
                <?php else: ?>
                    <div class="literature-grid">
                        <?php foreach ($literature as $item): ?>
                        <div class="literature-card">
                            <h3 class="literature-title"><?= htmlspecialchars($item['title']) ?></h3>
                            <p class="literature-description"><?= htmlspecialchars($item['description']) ?></p>
                            <div class="literature-meta">
                                <span class="literature-author">Автор: <?= htmlspecialchars($item['author']) ?></span>
                                <span class="literature-pages">📄 <?= (int)$item['pages'] ?> стр.</span>
                                <a href="literature.php?id=<?= (int)$item['id'] ?>" class="read-more">Читать</a>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </main>

    <footer class="footer">
        <div class="container">
            <p>&copy; <?= date('Y') ?> Кибергигиена</p>
        </div>
    </footer>
</body>
</html>