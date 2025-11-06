<?php
session_start();

if (isset($_POST['username']) && isset($_POST['password'])) {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    
    try {
        $pdo = new PDO("mysql:host=localhost;dbname=cyberhygiene;charset=utf8mb4", "root", "");
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
        
        $stmt = $pdo->prepare("SELECT id, username, email, password, role FROM system_users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = htmlspecialchars($user['username']);
            $_SESSION['role'] = $user['role'];
            $_SESSION['email'] = htmlspecialchars($user['email']);
            
            if ($user['role'] === 'admin' || $user['role'] === 'moderator') {
                header('Location: admin/index.php');
            } else {
                header('Location: index.php');
            }
            exit;
        }
    } catch (PDOException $e) {
        // Логируем ошибку, но не показываем пользователю
        error_log("Auth error: " . $e->getMessage());
    }
}

header('Location: admin/login.php?error=1');
exit;
?>