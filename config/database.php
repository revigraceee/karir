<?php
/**
 * Koneksi Database PDO (MySQL / MariaDB)
 * Website Portal Karir UAM
 */

date_default_timezone_set('Asia/Jakarta');

$dbHost = '127.0.0.1';
$dbName = 'portal_karir_uam';
$dbUser = 'root';
$dbPass = '';
$dbCharset = 'utf8mb4';

$dsn = "mysql:host={$dbHost};dbname={$dbName};charset={$dbCharset}";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $dbUser, $dbPass, $options);
    $pdo->exec("SET time_zone = '+07:00'");
} catch (PDOException $e) {
    http_response_code(500);
    exit('Koneksi ke database gagal. Silakan periksa konfigurasi database Anda.');
}
