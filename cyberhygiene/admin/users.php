<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

try {
    $pdo = new PDO("mysql:host=localhost;dbname=cyberhygiene;charset=utf8mb4", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch (PDOException $e) {
    die("Ошибка подключения к базе данных: " . $e->getMessage());
}

$error = '';
$success = '';

// Создание нового пользователя
if (isset($_POST['create_user'])) {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = in_array($_POST['role'] ?? '', ['user', 'moderator', 'admin']) ? $_POST['role'] : 'user';
    
    // Валидация
    if (empty($username) || empty($email) || empty($password)) {
        $error = "Все поля обязательны для заполнения";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Некорректный email адрес";
    } elseif (strlen($password) < 6) {
        $error = "Пароль должен быть не менее 6 символов";
    } else {
        // Проверяем нет ли такого пользователя
        try {
            $stmt = $pdo->prepare("SELECT id FROM system_users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);
            
            if ($stmt->fetch()) {
                $error = "Пользователь с таким именем или email уже существует";
            } else {
                // Создаем пользователя
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO system_users (username, email, password, role) VALUES (?, ?, ?, ?)");
                
                if ($stmt->execute([$username, $email, $hashed_password, $role])) {
                    $success = "Пользователь успешно создан";
                } else {
                    $error = "Ошибка при создании пользователя";
                }
            }
        } catch (PDOException $e) {
            $error = "Ошибка базы данных: " . $e->getMessage();
        }
    }
}

// Изменение роли пользователя
if (isset($_POST['update_role']) && isset($_POST['user_id']) && isset($_POST['role'])) {
    $user_id = (int)$_POST['user_id'];
    $new_role = in_array($_POST['role'], ['user', 'moderator', 'admin']) ? $_POST['role'] : 'user';
    
    if ($user_id > 0 && $user_id != $_SESSION['user_id']) {
        try {
            $stmt = $pdo->prepare("UPDATE system_users SET role = ? WHERE id = ?");
            if ($stmt->execute([$new_role, $user_id])) {
                $success = "Роль пользователя успешно обновлена";
            } else {
                $error = "Ошибка при обновлении роли пользователя";
            }
        } catch (PDOException $e) {
            $error = "Ошибка базы данных: " . $e->getMessage();
        }
    } else {
        $error = "Вы не можете изменить свою собственную роль";
    }
}

// УДАЛЕНИЕ ПОЛЬЗОВАТЕЛЯ - ИСПРАВЛЕННАЯ ВЕРСИЯ
if (isset($_GET['delete'])) {
    $user_id = (int)$_GET['delete'];
    
    // Проверяем валидность ID
    if ($user_id <= 0) {
        $error = "Неверный ID пользователя";
    }
    // Нельзя удалить самого себя
    elseif ($user_id == $_SESSION['user_id']) {
        $error = "Вы не можете удалить свой собственный аккаунт";
    }
    else {
        try {
            // Сначала проверяем, существует ли пользователь
            $check_stmt = $pdo->prepare("SELECT username FROM system_users WHERE id = ?");
            $check_stmt->execute([$user_id]);
            $user = $check_stmt->fetch();
            
            if (!$user) {
                $error = "Пользователь с ID $user_id не найден";
            } else {
                // Удаляем связанные записи из таблиц прогресса
                $pdo->beginTransaction();
                
                try {
                    // Удаляем прогресс курсов
                    $stmt = $pdo->prepare("DELETE FROM user_course_progress WHERE user_id = ?");
                    $stmt->execute([$user_id]);
                    
                    // Удаляем прогресс литературы
                    $stmt = $pdo->prepare("DELETE FROM user_literature_progress WHERE user_id = ?");
                    $stmt->execute([$user_id]);
                    
                    // Удаляем самого пользователя
                    $stmt = $pdo->prepare("DELETE FROM system_users WHERE id = ?");
                    $stmt->execute([$user_id]);
                    
                    $pdo->commit();
                    
                    if ($stmt->rowCount() > 0) {
                        $success = "Пользователь " . htmlspecialchars($user['username']) . " успешно удален";
                    } else {
                        $error = "Не удалось удалить пользователя";
                    }
                    
                } catch (PDOException $e) {
                    $pdo->rollBack();
                    throw $e;
                }
            }
        } catch (PDOException $e) {
            $error = "Ошибка при удалении пользователя: " . $e->getMessage();
        }
    }
}

// Получаем всех пользователей
try {
    $users_stmt = $pdo->prepare("SELECT id, username, email, role, created_at FROM system_users ORDER BY created_at DESC");
    $users_stmt->execute();
    $users = $users_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $users = [];
    $error = "Ошибка при загрузке пользователей: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Управление пользователями - Админ панель</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="admin-header">
        <h1>Управление пользователями</h1>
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
            <a href="users.php" class="active">Управление пользователями</a>
        </nav>

        <div class="admin-content">
            <?php if (!empty($success)): ?>
                <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <!-- Форма создания пользователя -->
            <div class="admin-form">
                <h2>Создать нового пользователя</h2>
                <form method="POST">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Имя пользователя:</label>
                            <input type="text" name="username" required maxlength="50" value="<?= isset($_POST['username']) ? htmlspecialchars($_POST['username']) : '' ?>">
                        </div>
                        <div class="form-group">
                            <label>Email:</label>
                            <input type="email" name="email" required maxlength="100" value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">
                        </div>
                        <div class="form-group">
                            <label>Пароль:</label>
                            <input type="password" name="password" required minlength="6">
                        </div>
                        <div class="form-group">
                            <label>Роль:</label>
                            <select name="role" required>
                                <option value="user">user</option>
                                <option value="moderator">moderator</option>
                                <option value="admin">admin</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-actions">
                        <button type="submit" name="create_user" value="1" class="btn btn-primary">Создать пользователя</button>
                    </div>
                </form>
            </div>

            <!-- Список пользователей -->
            <div class="admin-section">
                <h2>Список пользователей (<?= count($users) ?>)</h2>
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Имя пользователя</th>
                                <th>Email</th>
                                <th>Роль</th>
                                <th>Дата регистрации</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                            <tr>
                                <td><?= (int)$user['id'] ?></td>
                                <td><?= htmlspecialchars($user['username']) ?></td>
                                <td><?= htmlspecialchars($user['email']) ?></td>
                                <td>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="user_id" value="<?= (int)$user['id'] ?>">
                                        <select name="role" onchange="this.form.submit()" <?= $user['id'] == $_SESSION['user_id'] ? 'disabled' : '' ?>>
                                            <option value="user" <?= $user['role'] == 'user' ? 'selected' : ''; ?>>user</option>
                                            <option value="moderator" <?= $user['role'] == 'moderator' ? 'selected' : ''; ?>>moderator</option>
                                            <option value="admin" <?= $user['role'] == 'admin' ? 'selected' : ''; ?>>admin</option>
                                        </select>
                                        <input type="hidden" name="update_role" value="1">
                                    </form>
                                </td>
                                <td><?= date('d.m.Y H:i', strtotime($user['created_at'])) ?></td>
                                <td>
                                    <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                        <a href="?delete=<?= (int)$user['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Вы уверены, что хотите удалить пользователя <?= htmlspecialchars($user['username']) ?>?')">Удалить</a>
                                    <?php else: ?>
                                        <span style="color: var(--text-secondary);">(это вы)</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>
</html>