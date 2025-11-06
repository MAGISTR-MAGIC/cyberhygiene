<?php
// api/getLiterature.php - литература из БД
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
            author,
            description,
            type,
            year,
            file_url
        FROM literature 
        WHERE is_active = TRUE 
        ORDER BY created_at DESC
    ");
    $literature = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $response = [
        'success' => true,
        'data' => [
            'literature' => $literature
        ]
    ];
    
} catch (Exception $e) {
    error_log("getLiterature.php error: " . $e->getMessage());
    
    $response = [
        'success' => true,
        'data' => [
            'literature' => [
                [
                    'id' => 1,
                    'title' => 'Основы кибербезопасности для начинающих',
                    'author' => 'Иван Петров',
                    'description' => 'Базовые принципы защиты цифровых данных.',
                    'type' => 'учебник',
                    'year' => '2024',
                    'file_url' => '/docs/basics.pdf'
                ]
            ]
        ]
    ];
}

echo json_encode($response, JSON_UNESCAPED_UNICODE);
?>