<?php
declare(strict_types=1);

function jsonResponse(array $payload, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function readJsonBody(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }

    $data = json_decode($raw, true);
    if (!is_array($data)) {
        jsonResponse(['success' => false, 'message' => 'Body JSON tidak valid.'], 400);
    }

    return $data;
}

function requireFields(array $data, array $fields): void
{
    foreach ($fields as $field) {
        if (!array_key_exists($field, $data) || $data[$field] === '' || $data[$field] === null) {
            jsonResponse([
                'success' => false,
                'message' => "Kolom {$field} wajib diisi."
            ], 422);
        }
    }
}

function positiveInt(mixed $value, string $field, bool $allowZero = false): int
{
    if (filter_var($value, FILTER_VALIDATE_INT) === false) {
        jsonResponse(['success' => false, 'message' => "{$field} harus berupa bilangan bulat."], 422);
    }

    $number = (int) $value;
    $valid = $allowZero ? $number >= 0 : $number > 0;

    if (!$valid) {
        $rule = $allowZero ? 'nol atau lebih' : 'lebih dari nol';
        jsonResponse(['success' => false, 'message' => "{$field} harus {$rule}."], 422);
    }

    return $number;
}

function routeId(): ?int
{
    if (!isset($_GET['id']) || $_GET['id'] === '') {
        return null;
    }

    return positiveInt($_GET['id'], 'id');
}

function activeLoanStatus(string $status): bool
{
    return in_array($status, ['Dipinjam', 'Terlambat'], true);
}

function databaseError(Throwable $error): never
{
    $message = 'Terjadi kesalahan pada server database.';

    if ($error instanceof PDOException && $error->getCode() === '23000') {
        $message = 'Data tidak dapat diproses karena masih berelasi atau melanggar data unik.';
    }

    jsonResponse([
        'success' => false,
        'message' => $message,
    ], 500);
}
