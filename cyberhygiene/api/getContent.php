<?php
// api/getContent.php - главная страница + новости
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");
header('Content-Type: application/json; charset=utf-8');

require_once 'config.php';

try {
    if (!$pdo) {
        throw new Exception('Database not available');
    }
    
    // Получаем последние 5 активных новостей (вместо случайных)
    $stmt = $pdo->query("
        SELECT 
            id,
            title,
            excerpt,
            content,
            url,
            author,
            image_url,
            views,
            created_at
        FROM news 
        WHERE is_active = TRUE 
        ORDER BY created_at DESC 
        LIMIT 5
    ");
    $news = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Форматируем дату для удобства
    foreach ($news as &$item) {
        $item['created_at'] = date('d.m.Y', strtotime($item['created_at']));
        // Создаем короткое описание если excerpt пустой
        if (empty($item['excerpt']) && !empty($item['content'])) {
            $item['excerpt'] = mb_substr(strip_tags($item['content']), 0, 150) . '...';
        }
    }
    unset($item);
    
    $response = [
        'success' => true,
        'data' => [
            'content' => [
                'title' => 'Кибергигиена - Ваша безопасность в цифровом мире',
                'content' => 'Мы предлагаем комплексное обучение основам кибербезопасности для всех пользователей. Наши курсы помогут вам защитить свои данные и безопасно работать в интернете.'
            ],
            'news' => $news,
            'news_count' => count($news),
            'updated' => date('Y-m-d H:i:s')
        ]
    ];
    
} catch (Exception $e) {
    error_log("getContent.php error: " . $e->getMessage());
    
    // Fallback данные
    $response = [
        'success' => true,
        'data' => [
            'content' => [
                'title' => 'Кибергигиена',
                'content' => 'Добро пожаловать на портал по кибербезопасности!'
            ],
            'news' => [],
            'news_count' => 0,
            'updated' => date('Y-m-d H:i:s')
        ]
    ];
}

echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
?>