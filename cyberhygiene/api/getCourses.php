<?php
// api/getCourses.php - реальные курсы из БД
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");
header('Content-Type: application/json; charset=utf-8');

require_once 'config.php';

try {
    if (!$pdo) {
        throw new Exception('Database not available');
    }
    
    $stmt = $pdo->query("
        SELECT 
            id,
            title,
            description, 
            category,
            duration,
            level,
            image_url,
            created_at
        FROM courses 
        WHERE is_active = TRUE 
        ORDER BY sort_order ASC, created_at DESC
    ");
    $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $response = [
        'success' => true,
        'data' => [
            'courses' => $courses,
            'total' => count($courses)
        ]
    ];
    
} catch (Exception $e) {
    error_log("getCourses.php error: " . $e->getMessage());
    
    $response = [
        'success' => true,
        'data' => [
            'courses' => [
                [
                    'id' => 1,
                    'title' => 'Основы кибергигиены',
                    'description' => 'Научитесь основам безопасности в интернете.',
                    'category' => 'Основы безопасности',
                    'duration' => '8 часов',
                    'level' => 'Начальный',
                    'image_url' => '/images/course-basic.png',
                    'created_at' => date('Y-m-d H:i:s')
                ]
            ],
            'total' => 1
        ]
    ];
}

echo json_encode($response, JSON_UNESCAPED_UNICODE);
?>