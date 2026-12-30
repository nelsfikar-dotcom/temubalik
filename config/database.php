<?php
$host = 'localhost';
$db = 'temubalik';
$user = 'root';
$pass = ''; // Sesuaikan dengan konfigurasi MySQL XAMPP Anda.
$charset = 'utf8mb4';

$dsn = "mysql:host={$host};dbname={$db};charset={$charset}";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    exit('Koneksi database gagal. Periksa config/database.php dan pastikan MySQL aktif.');
}
