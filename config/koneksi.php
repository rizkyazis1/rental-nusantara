<?php
date_default_timezone_set('Asia/Jakarta');
session_start();

$host = 'localhost';
$dbname = 'rental_nusantara';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec("SET time_zone = '+07:00'");
} catch (PDOException $e) {
    die(json_encode(['status' => 'error', 'message' => 'Koneksi database gagal: ' . $e->getMessage()]));
}
