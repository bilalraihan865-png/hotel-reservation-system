<?php
// Konfigurasi database. Default XAMPP: user "root" tanpa password.
// Ubah nilai di bawah ini jika MySQL Anda memakai kredensial berbeda.
const DB_HOST = 'localhost';
const DB_NAME = 'hotel_reservation';
const DB_USER = 'root';
const DB_PASS = '';

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false, // prepared statement asli
        ]);
    }
    return $pdo;
}
