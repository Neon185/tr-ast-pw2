<?php
$current_page = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Kos-Kosan</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="navbar">
    <a href="index.php" class="brand">Kos<span>Ku</span></a>
    <nav>
        <a href="index.php" class="<?= $current_page == 'index' ? 'active' : '' ?>">&#127968; Dashboard</a>
        <a href="kamar.php" class="<?= $current_page == 'kamar' ? 'active' : '' ?>">&#128682; Kamar</a>
        <a href="penyewa.php" class="<?= $current_page == 'penyewa' ? 'active' : '' ?>">&#128100; Penyewa</a>
        <a href="pembayaran.php" class="<?= $current_page == 'pembayaran' ? 'active' : '' ?>">&#128176; Pembayaran</a>
    </nav>
</div>
