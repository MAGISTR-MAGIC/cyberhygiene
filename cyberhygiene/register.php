<?php
session_start();
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

// Безопасное подключение к БД
try {
    $pdo = new PDO("mysql:host=localhost;dbname=cyberhygiene;charset=utf8mb4", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch (PDOException $e) {
    die("Ошибка подключения к базе данных");
}

$errors = [];

if (isset($_POST['register'])) {
    // Валидация и санитизация
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Валидация
    if (empty($username) || empty($email) || empty($password)) {
        $errors[] = "Все поля обязательны для заполнения";
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Некорректный email адрес";
    }
    
    if ($password !== $confirm_password) {
        $errors[] = "Пароли не совпадают";
    }
    
    if (strlen($password) < 6) {
        $errors[] = "Пароль должен быть не менее 6 символов";
    }
    
    // Проверка существующего пользователя
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("SELECT id FROM system_users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);
            
            if ($stmt->fetch()) {
                $errors[] = "Пользователь с таким именем или email уже существует";
            }
        } catch (PDOException $e) {
            $errors[] = "Ошибка при проверке пользователя";
        }
    }
    
    // Создание пользователя
    if (empty($errors)) {
        try {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO system_users (username, email, password, role) VALUES (?, ?, ?, 'user')");
            
            if ($stmt->execute([$username, $email, $hashed_password])) {
                $user_id = $pdo->lastInsertId();
                $_SESSION['user_id'] = $user_id;
                $_SESSION['username'] = htmlspecialchars($username);
                $_SESSION['role'] = 'user';
                $_SESSION['email'] = htmlspecialchars($email);
                
                header('Location: index.php?success=1');
                exit;
            }
        } catch (PDOException $e) {
            $errors[] = "Ошибка при регистрации";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Регистрация - Кибергигиена</title>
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
                <a href="literature.php" class="nav-link">Литература</a>
                <a href="sources.php" class="nav-link">Источники</a>
                <a href="admin/login.php" class="nav-link">Вход</a>
            </div>
        </div>
    </nav>

    <main class="main">
        <div class="container">
            <div class="register-container">
                <div class="register-form">
                    <h2>Регистрация</h2>
                    
                    <?php if (!empty($errors)): ?>
                        <div class="error-list">
                            <ul>
                                <?php foreach ($errors as $error): ?>
                                    <li><?= htmlspecialchars($error) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (isset($_GET['success'])): ?>
                        <div class="success-message">
                            Регистрация прошла успешно! Вы автоматически вошли в систему.
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST">
                        <div class="form-group">
                            <label for="username">Имя пользователя:</label>
                            <input type="text" id="username" name="username" 
                                   value="<?= isset($_POST['username']) ? htmlspecialchars($_POST['username']) : '' ?>" 
                                   required maxlength="50">
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Email:</label>
                            <input type="email" id="email" name="email" 
                                   value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>" 
                                   required maxlength="100">
                        </div>
                        
                        <div class="form-group">
                            <label for="password">Пароль:</label>
                            <input type="password" id="password" name="password" required minlength="6">
                        </div>
                        
                        <div class="form-group">
                            <label for="confirm_password">Подтвердите пароль:</label>
                            <input type="password" id="confirm_password" name="confirm_password" required minlength="6">
                        </div>
                        
                        <button type="submit" name="register" value="1" class="btn-register">Зарегистрироваться</button>
                    </form>
                    
                    <div class="login-link">
                        <p>Уже есть аккаунт? <a href="admin/login.php">Войдите здесь</a></p>
                    </div>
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