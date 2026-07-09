<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../lib/http.php';

try {
    $pdo = getDatabaseConnection();
    $method = $_SERVER['REQUEST_METHOD'];
    $id = routeId();

    if ($method === 'GET') {
        if ($id !== null) {
            $stmt = $pdo->prepare('SELECT * FROM ruangan WHERE id_ruangan = ?');
            $stmt->execute([$id]);
            $row = $stmt->fetch();

            if (!$row) {
                jsonResponse(['success' => false, 'message' => 'Ruangan tidak ditemukan.'], 404);
            }

            jsonResponse(['success' => true, 'data' => $row]);
        }

        $search = trim((string) ($_GET['search'] ?? ''));
        if ($search !== '') {
            $stmt = $pdo->prepare(
                'SELECT * FROM ruangan
                 WHERE nama_ruangan LIKE ? OR lokasi LIKE ?
                 ORDER BY id_ruangan DESC'
            );
            $term = "%{$search}%";
            $stmt->execute([$term, $term]);
            $rows = $stmt->fetchAll();
        } else {
            $rows = $pdo->query('SELECT * FROM ruangan ORDER BY id_ruangan DESC')->fetchAll();
        }

        jsonResponse(['success' => true, 'data' => $rows]);
    }

    if ($method === 'POST') {
        $data = readJsonBody();
        requireFields($data, ['nama_ruangan']);

        $stmt = $pdo->prepare(
            'INSERT INTO ruangan (nama_ruangan, lokasi) VALUES (?, ?)'
        );
        $stmt->execute([
            trim((string) $data['nama_ruangan']),
            trim((string) ($data['lokasi'] ?? '')) ?: null,
        ]);

        jsonResponse([
            'success' => true,
            'message' => 'Ruangan berhasil ditambahkan.',
            'id' => (int) $pdo->lastInsertId(),
        ], 201);
    }

    if ($method === 'PUT') {
        if ($id === null) {
            jsonResponse(['success' => false, 'message' => 'ID ruangan diperlukan.'], 400);
        }

        $data = readJsonBody();
        requireFields($data, ['nama_ruangan']);

        $stmt = $pdo->prepare(
            'UPDATE ruangan SET nama_ruangan = ?, lokasi = ? WHERE id_ruangan = ?'
        );
        $stmt->execute([
            trim((string) $data['nama_ruangan']),
            trim((string) ($data['lokasi'] ?? '')) ?: null,
            $id,
        ]);

        jsonResponse(['success' => true, 'message' => 'Ruangan berhasil diperbarui.']);
    }

    if ($method === 'DELETE') {
        if ($id === null) {
            jsonResponse(['success' => false, 'message' => 'ID ruangan diperlukan.'], 400);
        }

        $stmt = $pdo->prepare('DELETE FROM ruangan WHERE id_ruangan = ?');
        $stmt->execute([$id]);

        jsonResponse(['success' => true, 'message' => 'Ruangan berhasil dihapus.']);
    }

    jsonResponse(['success' => false, 'message' => 'Metode tidak didukung.'], 405);
} catch (Throwable $error) {
    databaseError($error);
}
