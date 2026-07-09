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
            $stmt = $pdo->prepare(
                'SELECT b.*, r.nama_ruangan, r.lokasi
                 FROM barang b
                 JOIN ruangan r ON r.id_ruangan = b.id_ruangan
                 WHERE b.id_barang = ?'
            );
            $stmt->execute([$id]);
            $row = $stmt->fetch();

            if (!$row) {
                jsonResponse(['success' => false, 'message' => 'Barang tidak ditemukan.'], 404);
            }

            jsonResponse(['success' => true, 'data' => $row]);
        }

        $search = trim((string) ($_GET['search'] ?? ''));
        $sql = 'SELECT b.*, r.nama_ruangan
                FROM barang b
                JOIN ruangan r ON r.id_ruangan = b.id_ruangan';
        $params = [];

        if ($search !== '') {
            $sql .= ' WHERE b.nama_barang LIKE ?
                      OR b.kode_barang LIKE ?
                      OR b.kondisi LIKE ?
                      OR b.status LIKE ?
                      OR r.nama_ruangan LIKE ?';
            $term = "%{$search}%";
            $params = [$term, $term, $term, $term, $term];
        }

        $sql .= ' ORDER BY b.id_barang DESC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        jsonResponse(['success' => true, 'data' => $stmt->fetchAll()]);
    }

    if ($method === 'POST' || $method === 'PUT') {
        $data = readJsonBody();
        requireFields($data, [
            'nama_barang',
            'kode_barang',
            'id_ruangan',
            'jumlah_total',
            'jumlah_tersedia',
            'kondisi',
            'status',
        ]);

        $idRuangan = positiveInt($data['id_ruangan'], 'id_ruangan');
        $jumlahTotal = positiveInt($data['jumlah_total'], 'jumlah_total', true);
        $jumlahTersedia = positiveInt($data['jumlah_tersedia'], 'jumlah_tersedia', true);

        if ($jumlahTersedia > $jumlahTotal) {
            jsonResponse([
                'success' => false,
                'message' => 'Jumlah tersedia tidak boleh melebihi jumlah total.',
            ], 422);
        }

        $values = [
            trim((string) $data['nama_barang']),
            trim((string) $data['kode_barang']),
            $idRuangan,
            $jumlahTotal,
            $jumlahTersedia,
            trim((string) $data['kondisi']),
            trim((string) $data['status']),
        ];

        if ($method === 'POST') {
            $stmt = $pdo->prepare(
                'INSERT INTO barang
                (nama_barang, kode_barang, id_ruangan, jumlah_total, jumlah_tersedia, kondisi, status)
                VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute($values);

            jsonResponse([
                'success' => true,
                'message' => 'Barang berhasil ditambahkan.',
                'id' => (int) $pdo->lastInsertId(),
            ], 201);
        }

        if ($id === null) {
            jsonResponse(['success' => false, 'message' => 'ID barang diperlukan.'], 400);
        }

        $values[] = $id;
        $stmt = $pdo->prepare(
            'UPDATE barang SET
                nama_barang = ?,
                kode_barang = ?,
                id_ruangan = ?,
                jumlah_total = ?,
                jumlah_tersedia = ?,
                kondisi = ?,
                status = ?
             WHERE id_barang = ?'
        );
        $stmt->execute($values);

        jsonResponse(['success' => true, 'message' => 'Barang berhasil diperbarui.']);
    }

    if ($method === 'DELETE') {
        if ($id === null) {
            jsonResponse(['success' => false, 'message' => 'ID barang diperlukan.'], 400);
        }

        $stmt = $pdo->prepare('DELETE FROM barang WHERE id_barang = ?');
        $stmt->execute([$id]);

        jsonResponse(['success' => true, 'message' => 'Barang berhasil dihapus.']);
    }

    jsonResponse(['success' => false, 'message' => 'Metode tidak didukung.'], 405);
} catch (Throwable $error) {
    databaseError($error);
}
