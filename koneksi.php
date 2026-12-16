<?php
$host = 'localhost';
$database = 'data_api_tugas';
$username = 'root';
$password = '';

try {
    $pdo = new PDO(
        "mysql:host={$host};dbname={$database};charset=utf8mb4",
        $username,
        $password,
        array(
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        )
    );
} catch (PDOException $exception) {
    http_response_code(500);
    die('Koneksi database gagal: ' . htmlspecialchars($exception->getMessage(), ENT_QUOTES, 'UTF-8'));
}
