<?php
define('PUBLIC_PAGE', true);
require_once 'config.php';

// Sudah login? langsung ke dashboard
if (!empty($_SESSION['user_id'])) {
    redirect('index.php');
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        try {
            $stmt = $conn->prepare('SELECT id, nama, username, password FROM users WHERE username = ? LIMIT 1');
            $stmt->bind_param('s', $username);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($user && password_verify($password, $user['password'])) {
                session_regenerate_id(true);
                $_SESSION['user_id']  = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['nama']     = $user['nama'];
                redirect('index.php');
            }
            $error = 'Username atau password salah.';
        } catch (Throwable $e) {
            $error = 'Tabel users belum ada. Import file db/setup.sql lewat phpMyAdmin terlebih dahulu.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Kost Putra Rafael &amp; Gabriel</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-page">

<div class="login-card">

    <!-- Kiri: Logo -->
    <div class="login-left">
        <div class="login-logo">
            <img src="assets/img/logokos.jpg" alt="Logo Kost Putra Rafael &amp; Gabriel">
        </div>
        <h2>Kost Putra<br>Rafael &amp; Gabriel</h2>
        <p>Sistem Manajemen Kos-Kosan</p>
    </div>

    <!-- Kanan: Form Login -->
    <div class="login-right">
        <h1>Selamat Datang</h1>
        <p class="login-sub">Silakan login untuk mengelola kost.</p>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="login.php" autocomplete="on">
            <div class="login-field">
                <label for="username">Username</label>
                <div class="login-input">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 12a5 5 0 1 0 0-10 5 5 0 0 0 0 10zm0 2c-4.4 0-8 2.2-8 5v1h16v-1c0-2.8-3.6-5-8-5z"/></svg>
                    <input type="text" id="username" name="username" placeholder="Masukkan username"
                           value="<?= htmlspecialchars($username) ?>" autocomplete="username" required autofocus>
                </div>
            </div>

            <div class="login-field">
                <label for="password">Password</label>
                <div class="login-input">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M17 9V7a5 5 0 0 0-10 0v2H5v12h14V9h-2zm-8-2a3 3 0 0 1 6 0v2H9V7z"/></svg>
                    <input type="password" id="password" name="password" placeholder="Masukkan password"
                           autocomplete="current-password" required>
                    <button type="button" class="login-toggle" id="togglePw" aria-label="Tampilkan password">Lihat</button>
                </div>
            </div>

            <button type="submit" class="login-btn">Masuk</button>
        </form>

        <p class="login-footer">&copy; <?= date('Y') ?> KosKu - Kost Putra Rafael &amp; Gabriel</p>
    </div>
</div>

<script>
    const pw = document.getElementById('password');
    const tg = document.getElementById('togglePw');
    tg.addEventListener('click', () => {
        const show = pw.type === 'password';
        pw.type = show ? 'text' : 'password';
        tg.textContent = show ? 'Sembunyi' : 'Lihat';
    });
</script>
</body>
</html>
