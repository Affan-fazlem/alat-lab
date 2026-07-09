<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../lib/http.php';

try {
    $pdo = getDatabaseConnection();

    $summary = [
        'jumlah_ruangan' => (int) $pdo->query('SELECT COUNT(*) FROM ruangan')->fetchColumn(),
        'jenis_barang' => (int) $pdo->query('SELECT COUNT(*) FROM barang')->fetchColumn(),
        'stok_tersedia' => (int) $pdo->query('SELECT COALESCE(SUM(jumlah_tersedia), 0) FROM barang')->fetchColumn(),
        'sedang_dipinjam' => (int) $pdo->query(
            "SELECT COUNT(*) FROM peminjaman WHERE status_peminjaman IN ('Dipinjam', 'Terlambat')"
        )->fetchColumn(),
    ];

    $latest = $pdo->query(
        "SELECT p.*, b.nama_barang, b.kode_barang
         FROM peminjaman p
         JOIN barang b ON b.id_barang = p.id_barang
         ORDER BY p.id_peminjaman DESC
         LIMIT 5"
    )->fetchAll();

    jsonResponse([
        'success' => true,
        'data' => [
            'summary' => $summary,
            'latest' => $latest,
        ],
    ]);
} catch (Throwable $error) {
    databaseError($error);
}
