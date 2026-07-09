<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../lib/http.php';

function validateLoanData(array $data): array
{
    requireFields($data, [
        'id_barang',
        'nama_peminjam',
        'nim',
        'tanggal_pinjam',
        'jumlah_pinjam',
        'status_peminjaman',
    ]);

    $idBarang = positiveInt($data['id_barang'], 'id_barang');
    $jumlahPinjam = positiveInt($data['jumlah_pinjam'], 'jumlah_pinjam');

    $tanggalPinjam = trim((string) $data['tanggal_pinjam']);
    $tanggalKembali = trim((string) ($data['tanggal_kembali'] ?? ''));

    if ($tanggalKembali !== '' && $tanggalKembali < $tanggalPinjam) {
        jsonResponse([
            'success' => false,
            'message' => 'Tanggal kembali tidak boleh sebelum tanggal pinjam.',
        ], 422);
    }

    return [
        'id_barang' => $idBarang,
        'nama_peminjam' => trim((string) $data['nama_peminjam']),
        'nim' => trim((string) $data['nim']),
        'tanggal_pinjam' => $tanggalPinjam,
        'tanggal_kembali' => $tanggalKembali !== '' ? $tanggalKembali : null,
        'jumlah_pinjam' => $jumlahPinjam,
        'status_peminjaman' => trim((string) $data['status_peminjaman']),
        'keterangan' => trim((string) ($data['keterangan'] ?? '')) ?: null,
    ];
}

function changeStock(PDO $pdo, int $idBarang, int $delta): void
{
    if ($delta < 0) {
        $amount = abs($delta);
        $stmt = $pdo->prepare(
            'UPDATE barang
             SET jumlah_tersedia = jumlah_tersedia - ?
             WHERE id_barang = ?
               AND jumlah_tersedia >= ?'
        );
        $stmt->execute([$amount, $idBarang, $amount]);

        if ($stmt->rowCount() !== 1) {
            jsonResponse([
                'success' => false,
                'message' => 'Stok barang tidak mencukupi.',
            ], 422);
        }

        return;
    }

    if ($delta > 0) {
        $stmt = $pdo->prepare(
            'UPDATE barang
             SET jumlah_tersedia = LEAST(jumlah_total, jumlah_tersedia + ?)
             WHERE id_barang = ?'
        );
        $stmt->execute([$delta, $idBarang]);
    }
}

try {
    $pdo = getDatabaseConnection();
    $method = $_SERVER['REQUEST_METHOD'];
    $id = routeId();

    if ($method === 'GET') {
        if ($id !== null) {
            $stmt = $pdo->prepare(
                'SELECT p.*, b.nama_barang, b.kode_barang
                 FROM peminjaman p
                 JOIN barang b ON b.id_barang = p.id_barang
                 WHERE p.id_peminjaman = ?'
            );
            $stmt->execute([$id]);
            $row = $stmt->fetch();

            if (!$row) {
                jsonResponse(['success' => false, 'message' => 'Peminjaman tidak ditemukan.'], 404);
            }

            jsonResponse(['success' => true, 'data' => $row]);
        }

        $search = trim((string) ($_GET['search'] ?? ''));
        $sql = 'SELECT p.*, b.nama_barang, b.kode_barang
                FROM peminjaman p
                JOIN barang b ON b.id_barang = p.id_barang';
        $params = [];

        if ($search !== '') {
            $sql .= ' WHERE p.nama_peminjam LIKE ?
                      OR p.nim LIKE ?
                      OR p.status_peminjaman LIKE ?
                      OR b.nama_barang LIKE ?
                      OR b.kode_barang LIKE ?';
            $term = "%{$search}%";
            $params = [$term, $term, $term, $term, $term];
        }

        $sql .= ' ORDER BY p.id_peminjaman DESC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        jsonResponse(['success' => true, 'data' => $stmt->fetchAll()]);
    }

    if ($method === 'POST') {
        $data = validateLoanData(readJsonBody());

        $pdo->beginTransaction();

        if (activeLoanStatus($data['status_peminjaman'])) {
            changeStock($pdo, $data['id_barang'], -$data['jumlah_pinjam']);
        }

        $stmt = $pdo->prepare(
            'INSERT INTO peminjaman
            (id_barang, nama_peminjam, nim, tanggal_pinjam, tanggal_kembali,
             jumlah_pinjam, status_peminjaman, keterangan)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $data['id_barang'],
            $data['nama_peminjam'],
            $data['nim'],
            $data['tanggal_pinjam'],
            $data['tanggal_kembali'],
            $data['jumlah_pinjam'],
            $data['status_peminjaman'],
            $data['keterangan'],
        ]);

        $pdo->commit();

        jsonResponse([
            'success' => true,
            'message' => 'Peminjaman berhasil ditambahkan.',
            'id' => (int) $pdo->lastInsertId(),
        ], 201);
    }

    if ($method === 'PUT') {
        if ($id === null) {
            jsonResponse(['success' => false, 'message' => 'ID peminjaman diperlukan.'], 400);
        }

        $data = validateLoanData(readJsonBody());

        $pdo->beginTransaction();

        $stmt = $pdo->prepare('SELECT * FROM peminjaman WHERE id_peminjaman = ? FOR UPDATE');
        $stmt->execute([$id]);
        $old = $stmt->fetch();

        if (!$old) {
            $pdo->rollBack();
            jsonResponse(['success' => false, 'message' => 'Peminjaman tidak ditemukan.'], 404);
        }

        if (activeLoanStatus((string) $old['status_peminjaman'])) {
            changeStock($pdo, (int) $old['id_barang'], (int) $old['jumlah_pinjam']);
        }

        if (activeLoanStatus($data['status_peminjaman'])) {
            changeStock($pdo, $data['id_barang'], -$data['jumlah_pinjam']);
        }

        $stmt = $pdo->prepare(
            'UPDATE peminjaman SET
                id_barang = ?,
                nama_peminjam = ?,
                nim = ?,
                tanggal_pinjam = ?,
                tanggal_kembali = ?,
                jumlah_pinjam = ?,
                status_peminjaman = ?,
                keterangan = ?
             WHERE id_peminjaman = ?'
        );
        $stmt->execute([
            $data['id_barang'],
            $data['nama_peminjam'],
            $data['nim'],
            $data['tanggal_pinjam'],
            $data['tanggal_kembali'],
            $data['jumlah_pinjam'],
            $data['status_peminjaman'],
            $data['keterangan'],
            $id,
        ]);

        $pdo->commit();

        jsonResponse(['success' => true, 'message' => 'Peminjaman berhasil diperbarui.']);
    }

    if ($method === 'DELETE') {
        if ($id === null) {
            jsonResponse(['success' => false, 'message' => 'ID peminjaman diperlukan.'], 400);
        }

        $pdo->beginTransaction();

        $stmt = $pdo->prepare('SELECT * FROM peminjaman WHERE id_peminjaman = ? FOR UPDATE');
        $stmt->execute([$id]);
        $loan = $stmt->fetch();

        if (!$loan) {
            $pdo->rollBack();
            jsonResponse(['success' => false, 'message' => 'Peminjaman tidak ditemukan.'], 404);
        }

        if (activeLoanStatus((string) $loan['status_peminjaman'])) {
            changeStock($pdo, (int) $loan['id_barang'], (int) $loan['jumlah_pinjam']);
        }

        $stmt = $pdo->prepare('DELETE FROM peminjaman WHERE id_peminjaman = ?');
        $stmt->execute([$id]);

        $pdo->commit();

        jsonResponse(['success' => true, 'message' => 'Peminjaman berhasil dihapus.']);
    }

    jsonResponse(['success' => false, 'message' => 'Metode tidak didukung.'], 405);
} catch (Throwable $error) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    databaseError($error);
}
