<?php
$current_page = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KosKu - Manajemen Kos-Kosan</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="layout">
    <aside class="sidebar">
        <div class="sidebar-logo">
            <div class="logo-circle">
                <img src="assets/img/logokos.jpg" alt="Logo Kost Putra Rafael & Gabriel">
            </div>
        </div>
        <nav class="sidebar-nav">
            <a href="index.php" class="<?= $current_page == 'index' ? 'active' : '' ?>">
                <span class="nav-icon">&#127968;</span>
                <span class="nav-text">Dashboard</span>
            </a>
            <a href="kamar.php" class="<?= $current_page == 'kamar' ? 'active' : '' ?>">
                <span class="nav-icon">&#128682;</span>
                <span class="nav-text">Kamar</span>
            </a>
            <a href="penyewa.php" class="<?= $current_page == 'penyewa' ? 'active' : '' ?>">
                <span class="nav-icon">&#128100;</span>
                <span class="nav-text">Penyewa</span>
            </a>
            <a href="pembayaran.php" class="<?= $current_page == 'pembayaran' ? 'active' : '' ?>">
                <span class="nav-icon">&#128176;</span>
                <span class="nav-text">Pembayaran</span>
            </a>
            <a href="logout.php" class="nav-logout" onclick="return confirm('Yakin ingin logout?')">
                <span class="nav-icon">&#128274;</span>
                <span class="nav-text">Logout</span>
            </a>
        </nav>
    </aside>

    <main class="main-content">