<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../lib/http.php';

try {
    $pdo = getDatabaseConnection();
    $pdo->query('SELECT 1');
    jsonResponse([
        'success' => true,
        'message' => 'API dan database terhubung.',
        'time' => date(DATE_ATOM),
    ]);
} catch (Throwable $error) {
    databaseError($error);
}
