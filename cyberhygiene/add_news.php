<?php
// add_news.php - создание таблиц и добавление тестовых данных
error_reporting(E_ALL);
ini_set('display_errors', 1);

$host = 'localhost';
$dbname = 'cyberhygiene';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h2>Инициализация базы данных</h2>";
    
    // Создаем таблицу news если не существует
    $pdo->exec("CREATE TABLE IF NOT EXISTS news (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        excerpt TEXT,
        url VARCHAR(500) NOT NULL,
        author VARCHAR(100),
        is_active BOOLEAN DEFAULT TRUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    echo "✅ Таблица news готова<br>";
    
    // Проверяем есть ли уже новости
    $count = $pdo->query("SELECT COUNT(*) FROM news")->fetchColumn();
    
    if ($count == 0) {
        echo "Добавляем тестовые новости...<br>";
        
        $news = [
            [
                'Новые угрозы кибербезопасности в 2024',
                'Эксперты предупреждают о новых видах фишинговых атак и методах защиты.',
                'https://example.com/news1',
                'Алексей Петров'
            ],
            [
                'Защита персональных данных: новые правила',
                'Роскомнадзор опубликовал обновленные требования к защите данных.',
                'https://example.com/news2', 
                'Мария Иванова'
            ],
            [
                'Искусственный интеллект в безопасности',
                'Как ИИ помогает бороться с киберпреступностью и какие риски создает.',
                'https://example.com/news3',
                'Дмитрий Смирнов'
            ]
        ];
        
        $stmt = $pdo->prepare("INSERT INTO news (title, excerpt, url, author) VALUES (?, ?, ?, ?)");
        
        $added = 0;
        foreach ($news as $newsItem) {
            $stmt->execute($newsItem);
            $added++;
            echo "✅ Добавлена: <strong>{$newsItem[0]}</strong><br>";
        }
        
        echo "<h3>Итог:</h3>";
        echo "Добавлено новостей: <strong>$added</strong><br>";
    } else {
        echo "✅ В базе уже есть <strong>$count</strong> новостей<br>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Ошибка: " . $e->getMessage() . "</p>";
}
?>

<br><br>
<a href="index.php" style="background: #e67e22; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;">🏠 На главную</a>
<a href="api/getContent.php" target="_blank" style="background: #3498db; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;">🔍 Проверить API</a>