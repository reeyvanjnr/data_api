<?php
require_once __DIR__ . '/koneksi.php';

function fetchUsersJson()
{
    $url = 'https://jsonplaceholder.typicode.com/users';

    if (function_exists('curl_init')) {
        $curl = curl_init($url);
        curl_setopt_array($curl, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_SSL_VERIFYPEER => true
        ));
        $response = curl_exec($curl);
        $curlError = curl_error($curl);
        $statusCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        if ($response === false) {
            throw new RuntimeException('Gagal mengambil data: ' . $curlError);
        }
        if ($statusCode < 200 || $statusCode >= 300) {
            throw new RuntimeException('API mengembalikan HTTP ' . $statusCode . '.');
        }

        return $response;
    }

    $context = stream_context_create(array(
        'http' => array('timeout' => 20)
    ));
    $response = @file_get_contents($url, false, $context);

    if ($response === false) {
        throw new RuntimeException('Gagal mengambil data dari JSONPlaceholder.');
    }

    return $response;
}

try {
    $users = json_decode(fetchUsersJson(), true);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($users)) {
        throw new RuntimeException('Respons API bukan JSON users yang valid.');
    }

    $statement = $pdo->prepare(
        'INSERT INTO users (id, name, username, email, address)
         VALUES (:id, :name, :username, :email, :address)
         ON DUPLICATE KEY UPDATE
            name = VALUES(name),
            username = VALUES(username),
            email = VALUES(email),
            address = VALUES(address)'
    );

    $pdo->beginTransaction();
    foreach ($users as $user) {
        if (!isset($user['id'], $user['name'], $user['username'], $user['email'], $user['address'])) {
            throw new RuntimeException('Ada data user yang tidak memiliki field wajib.');
        }

        $address = $user['address'];
        $fullAddress = implode(', ', array(
            isset($address['street']) ? $address['street'] : '',
            isset($address['suite']) ? $address['suite'] : '',
            isset($address['city']) ? $address['city'] : '',
            isset($address['zipcode']) ? $address['zipcode'] : ''
        ));

        $statement->execute(array(
            ':id' => (int) $user['id'],
            ':name' => $user['name'],
            ':username' => $user['username'],
            ':email' => $user['email'],
            ':address' => $fullAddress
        ));
    }
    $pdo->commit();

    header('Content-Type: text/plain; charset=utf-8');
    echo count($users) . " data user berhasil diimpor atau diperbarui.\n";
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Impor data gagal: ' . $exception->getMessage();
}
