<?php
$host = 'localhost';
$user = 'root';
$pass = '';
$db   = 'kos_db';

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Koneksi database gagal: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

function rupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

function redirect($url) {
    header("Location: $url");
    exit;
}

function alert_redirect($msg, $url) {
    $safe_msg = json_encode($msg);
    $safe_url = json_encode($url);
    echo "<script>alert($safe_msg); window.location=$safe_url;</script>";
    exit;
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!defined('PUBLIC_PAGE') && empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
