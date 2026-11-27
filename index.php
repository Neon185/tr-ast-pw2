<?php
require_once 'config.php';
include 'includes/header.php';

// Hitung statistik
$total_kamar = $conn->query("SELECT COUNT(*) as c FROM kamar")->fetch_assoc()['c'];
$kamar_terisi = $conn->query("SELECT COUNT(*) as c FROM kamar WHERE status='terisi'")->fetch_assoc()['c'];
$kamar_tersedia = $total_kamar - $kamar_terisi;
$total_penyewa = $conn->query("SELECT COUNT(*) as c FROM penyewa WHERE status_aktif=1")->fetch_assoc()['c'];

// Bulan ini
$bulan_ini = date('Y-m');
$sudah_bayar = $conn->query("SELECT COUNT(DISTINCT penyewa_id) as c FROM pembayaran WHERE periode='$bulan_ini'")->fetch_assoc()['c'];
$belum_bayar = $total_penyewa - $sudah_bayar;

// Ambil data lokasi
$lokasi_list = $conn->query("SELECT * FROM lokasi ORDER BY id");
?>

<div class="container">
    <div class="page-header">
        <h1>&#127968; Dashboard</h1>
        <span style="color:#7f8c8d">Periode: <?= strftime('%B %Y', strtotime(date('Y-m-01'))) ?: date('F Y') ?></span>
    </div>

    <!-- Statistik -->
    <div class="stats">
        <div class="stat-card blue">
            <div class="number"><?= $total_kamar ?></div>
            <div class="label">Total Kamar</div>
        </div>
        <div class="stat-card green">
            <div class="number"><?= $kamar_tersedia ?></div>
            <div class="label">Kamar Tersedia</div>
        </div>
        <div class="stat-card orange">
            <div class="number"><?= $kamar_terisi ?></div>
            <div class="label">Kamar Terisi</div>
        </div>
        <div class="stat-card red">
            <div class="number"><?= $belum_bayar ?></div>
            <div class="label">Belum Bayar (Bulan Ini)</div>
        </div>
    </div>

    <!-- Peta Kamar per Lokasi -->
    <?php while ($lok = $lokasi_list->fetch_assoc()): ?>
    <div class="lokasi-section">
        <div class="lokasi-header">
            <span>&#128205; <?= htmlspecialchars($lok['nama']) ?></span>
            <span class="alamat"><?= htmlspecialchars($lok['alamat']) ?></span>
        </div>
        <div class="lokasi-body">
            <div class="room-grid">
                <?php
                $kamar_list = $conn->query("
                    SELECT k.*, p.nama as penyewa_nama 
                    FROM kamar k 
                    LEFT JOIN penyewa p ON p.kamar_id = k.id AND p.status_aktif = 1
                    WHERE k.lokasi_id = {$lok['id']} 
                    ORDER BY k.nomor_kamar
                ");
                while ($km = $kamar_list->fetch_assoc()):
                ?>
                <div class="room-card <?= $km['status'] ?>">
                    <div class="room-number"><?= htmlspecialchars($km['nomor_kamar']) ?></div>
                    <div class="room-price"><?= rupiah($km['harga']) ?></div>
                    <div class="room-status">
                        <?php if ($km['status'] == 'tersedia'): ?>
                            <span class="badge badge-green">Tersedia</span>
                        <?php else: ?>
                            <span class="badge badge-red">Terisi</span>
                        <?php endif; ?>
                    </div>
                    <?php if ($km['penyewa_nama']): ?>
                        <div class="room-tenant"><?= htmlspecialchars($km['penyewa_nama']) ?></div>
                    <?php endif; ?>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
    </div>

    <?php if ($lokasi_list->num_rows > 1): ?>
        <hr class="lokasi-divider">
    <?php endif; ?>
    <?php endwhile; ?>

    <!-- Daftar pengingat pembayaran -->
    <div class="card">
        <h2>&#128276; Pengingat Pembayaran Bulan Ini</h2>
        <?php
        $pengingat = $conn->query("
            SELECT p.*, k.nomor_kamar, k.harga, l.nama as lokasi_nama,
                   (SELECT COUNT(*) FROM pembayaran pb WHERE pb.penyewa_id = p.id AND pb.periode = '$bulan_ini') as sudah_bayar
            FROM penyewa p
            JOIN kamar k ON k.id = p.kamar_id
            JOIN lokasi l ON l.id = k.lokasi_id
            WHERE p.status_aktif = 1
            ORDER BY p.tanggal_jatuh_tempo ASC
        ");
        ?>
        <?php if ($pengingat->num_rows > 0): ?>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Penyewa</th>
                        <th>Kamar</th>
                        <th>Lokasi</th>
                        <th>Jatuh Tempo</th>
                        <th>Harga</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $pengingat->fetch_assoc()): 
                        $tgl_jt = $row['tanggal_jatuh_tempo'];
                        $hari_ini = date('j');
                        $is_bayar = $row['sudah_bayar'] > 0;
                    ?>
                    <tr class="<?= $is_bayar ? 'sudah-bayar' : 'belum-bayar' ?>">
                        <td><?= htmlspecialchars($row['nama']) ?></td>
                        <td><?= htmlspecialchars($row['nomor_kamar']) ?></td>
                        <td><?= htmlspecialchars($row['lokasi_nama']) ?></td>
                        <td>Tanggal <?= $tgl_jt ?> setiap bulan</td>
                        <td><?= rupiah($row['harga']) ?></td>
                        <td>
                            <?php if ($is_bayar): ?>
                                <span class="badge badge-green">Sudah Bayar</span>
                            <?php elseif ($hari_ini >= $tgl_jt): ?>
                                <span class="badge badge-red">Belum Bayar (Lewat Jatuh Tempo)</span>
                            <?php else: ?>
                                <span class="badge badge-orange">Belum Bayar</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="empty-state">
            <div class="icon">&#128100;</div>
            <p>Belum ada penyewa terdaftar</p>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
