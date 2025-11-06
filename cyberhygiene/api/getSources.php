<?php
// api/getSources.php - полезные источники
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");
header('Content-Type: application/json; charset=utf-8');

require_once 'config.php';

try {
    if (!$pdo) {
        throw new Exception('Database not available');
    }
    
    $stmt = $pdo->query("SELECT * FROM sources WHERE is_active = TRUE ORDER BY created_at DESC");
    $sources = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $response = [
        'success' => true,
        'data' => [
            'sources' => $sources,
            'total' => count($sources)
        ]
    ];
    
} catch (Exception $e) {
    error_log("getSources.php error: " . $e->getMessage());
    
    $response = [
        'success' => true,
        'data' => [
            'sources' => [
                [
                    'title' => 'Security Media',
                    'url' => 'https://securitymedia.org',
                    'description' => 'Новости и аналитические статьи по кибербезопасности',
                    'type' => 'новости'
                ]
            ],
            'total' => 1
        ]
    ];
}

echo json_encode($response, JSON_UNESCAPED_UNICODE);
?>