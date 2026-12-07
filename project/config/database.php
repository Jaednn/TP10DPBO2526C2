<?php

// Konfigurasi kredensial dan DSN koneksi database MySQL utf8mb4
$host = 'localhost';
$database = 'db_music_catalog';
$username = 'root';
$password = '';

$dsn = "mysql:host={$host};dbname={$database};charset=utf8mb4";

// Membuat koneksi database menggunakan PDO
$pdo = new PDO($dsn, $username, $password, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
]);
