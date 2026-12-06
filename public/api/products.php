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

function validate_product(array $input, bool $isUpdate = false, ?array $existing = null): array
{
    $errors = [];

     if (array_key_exists('name', $input)) {
    if (!is_string($input['name'])) {
            $errors['name'] = 'Name must be a string.';
    } 
    else {
            $trimmed = trim($input['name']);
            $len = function_exists('mb_strlen') ? mb_strlen($trimmed, 'UTF-8') : strlen($trimmed);
            if ($len < 1 || $len > 100) {
                $errors['name'] = 'Name must be between 1 and 100 characters.';
            } 
            else {
                $name = $trimmed;
            }
        }
    } 
    elseif ($isUpdate && $existing !== null) {
        $name = (string) $existing['name'];
    } 
    else {
        $errors['name'] = 'Name is required.';
    }

    if (array_key_exists('price', $input)) {
        $rawPrice = $input['price'];
        $isNumericInput = is_int($rawPrice)
            || is_float($rawPrice)
            || (is_string($rawPrice) && trim($rawPrice) !== '' && is_numeric(trim($rawPrice)));

        if (is_bool($rawPrice) || is_array($rawPrice) || !$isNumericInput) {
            $errors['price'] = 'Price must be a valid number.';
        } else {
            $priceVal = (float) $rawPrice;
            if (!is_finite($priceVal) || $priceVal < 0) {
                $errors['price'] = 'Price must be greater than or equal to 0.';
            } else {
                $price = $priceVal;
            }
        }
    }
    elseif ($isUpdate && $existing !== null) {
        $price = (float) $existing['price'];
        }
    else {
        $errors['price'] = 'Price is required.';
        }

    if (array_key_exists('stock', $input)) {
        $rawStock = $input['stock'];
     if (is_bool($rawStock) || is_array($rawStock)) {
            $errors['stock'] = 'Stock must be an integer greater than or equal to 0.';
        } elseif (is_int($rawStock)) {
            if ($rawStock < 0) {
                $errors['stock'] = 'Stock must be greater than or equal to 0.';
            } else {
                $stock = $rawStock;
            }
        }
     elseif (is_float($rawStock)) {
            if (!is_finite($rawStock) || $rawStock < 0 || floor($rawStock) !== $rawStock) {
                $errors['stock'] = 'Stock must be an integer greater than or equal to 0.';
            } else {
                $stock = (int) $rawStock;
            }
        } 
    elseif (is_string($rawStock) && preg_match('/^[0-9]+$/', trim($rawStock))) {
            $stockInt = filter_var(trim($rawStock), FILTER_VALIDATE_INT);
            if ($stockInt === false || $stockInt < 0) {
                $errors['stock'] = 'Stock must be an integer greater than or equal to 0.';
            } else {
                $stock = $stockInt;
            }
        } 
    else {
            $errors['stock'] = 'Stock must be an integer greater than or equal to 0.';
        }
    } 
    elseif ($isUpdate && $existing !== null) {
        $stock = (int) $existing['stock'];
    } 
    else {
        $stock = 0;
    }

    return [
        'errors' => $errors,
        'data'   => [
            'name'  => $name ?? '',
            'price' => $price ?? 0.0,
            'stock' => $stock ?? 0,
        ],
    ];

}


$pdo = db();
$method = = strtoupper($_SERVER['REQUEST_METHOD']?? 'GET');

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


if ($method === 'POST') {
    $body = parse_json_body();
    if ($body === null) {
        send_json(422, [
            'error'  => 'validation',
            'fields' => ['body' => 'Invalid JSON payload.'],
        ]);
    }

    $result = validate_product($body, false, null);
    if (!empty($result['errors'])) {
        send_json(422, [
            'error'  => 'validation',
            'fields' => $result['errors'],
        ]);
    }

    $data = $result['data'];
    $stmt = $pdo->prepare(
        'INSERT INTO products (name, price, stock) VALUES (:name, :price, :stock)'
    );
    $stmt->execute([
        ':name'  => $data['name'],
        ':price' => $data['price'],
        ':stock' => $data['stock'],
    ]);

    $newId = (int) $pdo->lastInsertId();
    send_json(201, [
        'id'    => $newId,
        'name'  => $data['name'],
        'price' => $data['price'],
        'stock' => $data['stock'],
    ]);
}

if ($method === 'PUT') {
    $id = isset($_GET['id']) ? parse_positive_int_id($_GET['id']) : null;
    if ($id === null) {
        send_json(404, ['error' => 'not found']);
    }

    $checkStmt = $pdo->prepare('SELECT id, name, price, stock FROM products WHERE id = :id');
    $checkStmt->execute([':id' => $id]);
    $existing = $checkStmt->fetch();

    if (!$existing) {
        send_json(404, ['error' => 'not found']);
    }

    $body = parse_json_body();
    if ($body === null) {
        send_json(422, [
            'error'  => 'validation',
            'fields' => ['body' => 'Invalid JSON payload.'],
        ]);
    }

    $result = validate_product($body, true, $existing);
    if (!empty($result['errors'])) {
        send_json(422, [
            'error'  => 'validation',
            'fields' => $result['errors'],
        ]);
    }

    $data = $result['data'];
    $updateStmt = $pdo->prepare(
        'UPDATE products SET name = :name, price = :price, stock = :stock WHERE id = :id'
    );
    $updateStmt->execute([
        ':name'  => $data['name'],
        ':price' => $data['price'],
        ':stock' => $data['stock'],
        ':id'    => $id,
    ]);

    send_json(200, [
        'id'    => $id,
        'name'  => $data['name'],
        'price' => $data['price'],
        'stock' => $data['stock'],
    ]);
}

if ($method === 'DELETE') {
    $id = isset($_GET['id']) ? parse_positive_int_id($_GET['id']) : null;
    if ($id === null) {
        send_json(404, ['error' => 'not found']);
    }

    $deleteStmt = $pdo->prepare('DELETE FROM products WHERE id = :id');
    $deleteStmt->execute([':id' => $id]);

    if ($deleteStmt->rowCount() === 0) {
        send_json(404, ['error' => 'not found']);
    }

    send_json(200, ['deleted' => true]);
}



send_json(405, ['error' => 'method not allowed']);
