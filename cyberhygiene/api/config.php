<?php
// api/config.php - подключение к базе данных
error_reporting(0);
ini_set('display_errors', 0);

$host = 'localhost';
$dbname = 'cyberhygiene';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    $pdo = null;
    error_log("Database connection failed: " . $e->getMessage());
}
?>