<?php
// ============================================================
// Konfigurasi Database untuk php-crud-api
// ============================================================

// Pengaturan koneksi database MySQL
$DB_CONFIG = [
    'address'  => 'localhost',    // host database (umumnya localhost)
    'port'     => 3306,           // port MySQL default
    'username' => 'root',         // username phpMyAdmin
    'password' => '',             // password (kosong jika default XAMPP)
    'database' => 'sekolah',      // nama database kamu
];

// ============================================================
// Pengaturan tambahan
// ============================================================

// Middleware php-crud-api
// "cors" digunakan agar frontend (misalnya dari folder berbeda) bisa mengakses API ini
$API_MIDDLEWARES = 'cors';

// Pengaturan URL (opsional, bisa dikosongkan)
$API_BASE_PATH = '';