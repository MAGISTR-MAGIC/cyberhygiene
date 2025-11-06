<?php
session_start();
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin' || $_SESSION['role'] === 'moderator') {
        header('Location: index.php');
    } else {
        header('Location: ../index.php');
    }
    exit;
}

$error = '';
if (isset($_GET['error'])) {
    $error = 'Неверный логин или пароль!';
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Вход в админ-панель</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="login-body">
    <div class="login-container">
        <div class="login-form">
            <h2>Вход в панель управления</h2>
            
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <form action="../auth.php" method="post">
                <div class="form-group">
                    <input type="text" name="username" placeholder="Логин или Email" required maxlength="100">
                </div>
                <div class="form-group">
                    <input type="password" name="password" placeholder="Пароль" required>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary btn-block">Войти</button>
                </div>
            </form>
            
            <div style="text-align: center; margin-top: 1.5rem;">
                <p>Нет аккаунта? <a href="../register.php">Зарегистрируйтесь здесь</a></p>
                <p style="margin-top: 0.5rem; font-size: 0.9rem; color: var(--text-secondary);">
                    Для теста: admin / password
                </p>
            </div>
        </div>
    </div>
</body>
</html>