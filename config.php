<?php
// Konfigurasi Database
$host = 'localhost';
$user = 'root';
$pass = '';
$db   = 'kos_db';

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Koneksi database gagal: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

// Helper: format rupiah
function rupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

// Helper: redirect
function redirect($url) {
    header("Location: $url");
    exit;
}

// Helper: alert dan redirect
function alert_redirect($msg, $url) {
    echo "<script>alert('$msg'); window.location='$url';</script>";
    exit;
}
