<?php

declare(strict_types=1);

$appConfigPath = __DIR__ . '/app.php';
if (!is_file($appConfigPath)) {
    error_log('Missing config file: ' . $appConfigPath);
    die('File konfigurasi aplikasi tidak ditemukan.');
}

$config = require $appConfigPath;

if (!is_array($config) || !isset($config['database']) || !is_array($config['database'])) {
    error_log('Invalid database configuration structure in app.php');
    die('Konfigurasi database tidak valid.');
}

$db = $config['database'];

$host     = (string) ($db['host'] ?? 'localhost');
$username = (string) ($db['username'] ?? 'root');
$password = (string) ($db['password'] ?? '');
$database = (string) ($db['database'] ?? '');
$port     = isset($db['port']) ? (int) $db['port'] : 3306;

mysqli_report(MYSQLI_REPORT_OFF);

$conn = new mysqli($host, $username, $password, $database, $port);

if ($conn->connect_error) {
    error_log('Database connection failed: ' . $conn->connect_error);
    die('Koneksi database gagal.');
}

if (!$conn->set_charset('utf8mb4')) {
    error_log('Failed to set charset utf8mb4: ' . $conn->error);
    die('Gagal mengatur charset database.');
}
