<?php
declare(strict_types=1);

$dbHost = getenv('INDLAB_DB_HOST') ?: 'localhost';
$dbName = getenv('INDLAB_DB_NAME') ?: 'db_peminjaman_lab';
$dbUser = getenv('INDLAB_DB_USER') ?: 'root';
$dbPassword = getenv('INDLAB_DB_PASSWORD') ?: '';

try {
    $pdo = new PDO(
        "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4",
        $dbUser,
        $dbPassword,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $exception) {
    error_log('IndLab+ database connection failed: ' . $exception->getMessage());
    http_response_code(500);
    exit('Koneksi database gagal. Pastikan MySQL XAMPP aktif dan database db_peminjaman_lab tersedia.');
}
