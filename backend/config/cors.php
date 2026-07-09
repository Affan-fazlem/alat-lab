<?php
declare(strict_types=1);

// Untuk proyek sederhana/demo. Pada produksi, ganti "*" dengan domain GitHub Pages Anda.
$allowedOrigin = getenv('ALLOWED_ORIGIN') ?: '*';

header("Access-Control-Allow-Origin: {$allowedOrigin}");
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}
