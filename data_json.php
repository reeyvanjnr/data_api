<?php
require_once __DIR__ . '/koneksi.php';

header('Content-Type: application/json; charset=utf-8');

class ApiException extends RuntimeException
{
    public $statusCode;

    public function __construct($message, $statusCode)
    {
        parent::__construct($message);
        $this->statusCode = $statusCode;
    }
}

function respond($data, $statusCode)
{
    http_response_code($statusCode);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function readInput()
{
    $rawInput = file_get_contents('php://input');
    if ($rawInput === false || trim($rawInput) === '') {
        return array();
    }

    $data = json_decode($rawInput, true);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($data)) {
        throw new ApiException('Body harus berupa JSON object yang valid.', 400);
    }

    return $data;
}

function getAddressParts($address)
{
    if (isset($address['address']) && is_array($address['address'])) {
        $source = $address['address'];
        return array(
            'street' => trim(isset($source['street']) ? (string) $source['street'] : ''),
            'suite' => trim(isset($source['suite']) ? (string) $source['suite'] : ''),
            'city' => trim(isset($source['city']) ? (string) $source['city'] : ''),
            'zipcode' => trim(isset($source['zipcode']) ? (string) $source['zipcode'] : '')
        );
    }

    if (array_key_exists('street', $address) || array_key_exists('suite', $address)
        || array_key_exists('city', $address) || array_key_exists('zipcode', $address)) {
        return array(
            'street' => trim(isset($address['street']) ? (string) $address['street'] : ''),
            'suite' => trim(isset($address['suite']) ? (string) $address['suite'] : ''),
            'city' => trim(isset($address['city']) ? (string) $address['city'] : ''),
            'zipcode' => trim(isset($address['zipcode']) ? (string) $address['zipcode'] : '')
        );
    }

    $fullAddress = isset($address['address_full']) ? (string) $address['address_full'] : '';
    $parts = array_pad(explode(',', $fullAddress, 4), 4, '');
    return array(
        'street' => trim($parts[0]),
        'suite' => trim($parts[1]),
        'city' => trim($parts[2]),
        'zipcode' => trim($parts[3])
    );
}

function formatUser($row)
{
    $parts = array_pad(explode(',', (string) $row['address'], 4), 4, '');
    return array(
        'id' => (int) $row['id'],
        'name' => $row['name'],
        'username' => $row['username'],
        'email' => $row['email'],
        'address_full' => $row['address'],
        'address' => array(
            'street' => trim($parts[0]),
            'suite' => trim($parts[1]),
            'city' => trim($parts[2]),
            'zipcode' => trim($parts[3])
        )
    );
}

function requiredText($data, $field)
{
    $value = isset($data[$field]) ? trim((string) $data[$field]) : '';
    if ($value === '') {
        throw new ApiException('Field ' . $field . ' wajib diisi.', 400);
    }
    return $value;
}

try {
    $method = $_SERVER['REQUEST_METHOD'];

    if ($method === 'GET') {
        $statement = $pdo->query('SELECT id, name, username, email, address FROM users ORDER BY id ASC');
        $users = array_map('formatUser', $statement->fetchAll());
        respond($users, 200);
    }

    if ($method === 'POST') {
        $data = readInput();
        $parts = getAddressParts($data);
        $address = implode(', ', array_values($parts));

        $statement = $pdo->prepare(
            'INSERT INTO users (name, username, email, address)
             VALUES (:name, :username, :email, :address)'
        );
        $statement->execute(array(
            ':name' => requiredText($data, 'name'),
            ':username' => requiredText($data, 'username'),
            ':email' => requiredText($data, 'email'),
            ':address' => $address
        ));

        $statement = $pdo->prepare('SELECT id, name, username, email, address FROM users WHERE id = :id');
        $statement->execute(array(':id' => $pdo->lastInsertId()));
        respond(array('message' => 'User berhasil ditambahkan.', 'user' => formatUser($statement->fetch())), 201);
    }

    if ($method === 'PUT') {
        $data = readInput();
        $id = isset($data['id']) ? (int) $data['id'] : (isset($_GET['id']) ? (int) $_GET['id'] : 0);
        if ($id < 1) {
            throw new ApiException('ID user wajib berupa angka positif.', 400);
        }

        $parts = getAddressParts($data);
        $statement = $pdo->prepare(
            'UPDATE users
             SET name = :name, username = :username, email = :email, address = :address
             WHERE id = :id'
        );
        $statement->execute(array(
            ':name' => requiredText($data, 'name'),
            ':username' => requiredText($data, 'username'),
            ':email' => requiredText($data, 'email'),
            ':address' => implode(', ', array_values($parts)),
            ':id' => $id
        ));

        if ($statement->rowCount() === 0) {
            $check = $pdo->prepare('SELECT id FROM users WHERE id = :id');
            $check->execute(array(':id' => $id));
            if (!$check->fetch()) {
                throw new ApiException('User tidak ditemukan.', 404);
            }
        }

        $statement = $pdo->prepare('SELECT id, name, username, email, address FROM users WHERE id = :id');
        $statement->execute(array(':id' => $id));
        respond(array('message' => 'User berhasil diperbarui.', 'user' => formatUser($statement->fetch())), 200);
    }

    if ($method === 'DELETE') {
        $data = readInput();
        $id = isset($data['id']) ? (int) $data['id'] : (isset($_GET['id']) ? (int) $_GET['id'] : 0);
        if ($id < 1) {
            throw new ApiException('ID user wajib berupa angka positif.', 400);
        }

        $statement = $pdo->prepare('DELETE FROM users WHERE id = :id');
        $statement->execute(array(':id' => $id));
        if ($statement->rowCount() === 0) {
            throw new ApiException('User tidak ditemukan.', 404);
        }
        respond(array('message' => 'User berhasil dihapus.', 'id' => $id), 200);
    }

    header('Allow: GET, POST, PUT, DELETE');
    throw new ApiException('Method tidak didukung.', 405);
} catch (ApiException $exception) {
    respond(array('error' => $exception->getMessage()), $exception->statusCode);
} catch (PDOException $exception) {
    respond(array('error' => 'Terjadi kesalahan pada database.'), 500);
} catch (Throwable $exception) {
    respond(array('error' => 'Terjadi kesalahan pada server.'), 500);
}
