<?php
declare(strict_types=1);

/**
 * ITCS333 A5 starter — implement the products CRUD API per README contract.
 * Use db() from src/db.php and PREPARED STATEMENTS for all queries.
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../../src/db.php';

function send_json(int $status, array $payload): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function parse_json_body(): ?array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }

    $decoded = json_decode($raw, true);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
        return null;
    }

    return $decoded;
}

function parse_positive_int_id(mixed $value): ?int
{
    if ($value === null || is_array($value) || is_bool($value)) {
        return null;
    }

    $str = trim((string) $value);
    if ($str === '' || !preg_match('/^[1-9][0-9]*$/', $str)) {
        return null;
    }

    $intVal = filter_var($str, FILTER_VALIDATE_INT);
    return ($intVal !== false && $intVal > 0) ? $intVal : null;
}

function normalize_product_row(array $row): array
{
    return [
        'id'    => (int) $row['id'],
        'name'  => (string) $row['name'],
        'price' => (float) $row['price'],
        'stock' => (int) $row['stock'],
    ];
}

$pdo = db();
$method = strtoupper($_SERVER['REQUEST_METHOD']?? 'GET');

// TODO: implement GET (list + ?id=), POST, PUT ?id=, DELETE ?id=
// Return the correct HTTP status codes and JSON per the contract.

if ($method === 'GET') {
    if (array_key_exists('id', $_GET)) {
        $id = parse_positive_int_id($_GET['id']);
        if ($id === null) {
            send_json(404, ['error' => 'not found']);
        }
        $stmt = $pdo->prepare('SELECT id, name, price, stock FROM products WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        if (!$row) {
            send_json(404, ['error' => 'not found']);
        }
        send_json(200, normalize_product_row($row));
    }
    $stmt = $pdo->query('SELECT id, name, price, stock FROM products ORDER BY id ASC');
    $rows = $stmt->fetchAll();
    $products = array_map('normalize_product_row', $rows ?: []);

    send_json(200, $products);
}


send_json(501, ['error' => 'not implemented']);
