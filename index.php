<?php
require_once 'config.php';
include 'includes/header.php';

// Hitung statistik
$total_kamar = (int)($conn->query("SELECT COUNT(*) as c FROM kamar")->fetch_assoc()['c'] ?? 0);
$kamar_terisi = (int)($conn->query("SELECT COUNT(*) as c FROM kamar WHERE status='terisi'")->fetch_assoc()['c'] ?? 0);
$kamar_tersedia = max(0, $total_kamar - $kamar_terisi);
$total_penyewa = (int)($conn->query("SELECT COUNT(*) as c FROM penyewa WHERE status_aktif=1")->fetch_assoc()['c'] ?? 0);

// Bulan ini
$bulan_ini = date('Y-m');
$sudah_bayar = (int)($conn->query("
    SELECT COUNT(DISTINCT pb.penyewa_id) as c 
    FROM pembayaran pb 
    JOIN penyewa p ON p.id = pb.penyewa_id 
    WHERE pb.periode='$bulan_ini' AND p.status_aktif=1
")->fetch_assoc()['c'] ?? 0);
$belum_bayar = max(0, $total_penyewa - $sudah_bayar);

// Nama bulan dalam Bahasa Indonesia
$nama_bulan = [
    '01' => 'Januari', '02' => 'Februari', '03' => 'Maret',
    '04' => 'April', '05' => 'Mei', '06' => 'Juni',
    '07' => 'Juli', '08' => 'Agustus', '09' => 'September',
    '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
];
$periode_teks = ($nama_bulan[date('m')] ?? date('F')) . ' ' . date('Y');

// Ambil data lokasi
$lokasi_list = $conn->query("SELECT * FROM lokasi ORDER BY id");
$lokasi_arr = [];
while ($lok = $lokasi_list->fetch_assoc()) {
    $lokasi_arr[] = $lok;
}
?>

<div class="container">
    <div class="page-header">
        <h1>&#127968; Dashboard</h1>
        <span style="color:#7f8c8d; font-weight:500">Periode: <?= $periode_teks ?></span>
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
    <?php 
    $total_lok = count($lokasi_arr);
    foreach ($lokasi_arr as $idx => $lok): 
    ?>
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
                        <div class="room-tenant">&#128100; <?= htmlspecialchars($km['penyewa_nama']) ?></div>
                    <?php endif; ?>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
    </div>

    <?php if ($idx < $total_lok - 1): ?>
        <hr class="lokasi-divider">
    <?php endif; ?>
    <?php endforeach; ?>

    <!-- Daftar pengingat pembayaran -->
    <div class="card">
        <h2>&#128276; Pengingat Pembayaran Bulan Ini (<?= $periode_teks ?>)</h2>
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
        <?php if ($pengingat && $pengingat->num_rows > 0): ?>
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
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $pengingat->fetch_assoc()): 
                        $tgl_jt = (int)$row['tanggal_jatuh_tempo'];
                        $hari_ini = (int)date('j');
                        $is_bayar = $row['sudah_bayar'] > 0;
                    ?>
                    <tr class="<?= $is_bayar ? 'sudah-bayar' : 'belum-bayar' ?>">
                        <td><strong><?= htmlspecialchars($row['nama']) ?></strong></td>
                        <td><?= htmlspecialchars($row['nomor_kamar']) ?></td>
                        <td><?= htmlspecialchars($row['lokasi_nama']) ?></td>
                        <td>Tanggal <?= $tgl_jt ?> setiap bulan</td>
                        <td><?= rupiah($row['harga']) ?></td>
                        <td>
                            <?php if ($is_bayar): ?>
                                <span class="badge badge-green">Sudah Bayar</span>
                            <?php elseif ($hari_ini >= $tgl_jt): ?>
                                <span class="badge badge-red">Lewat Jatuh Tempo</span>
                            <?php else: ?>
                                <span class="badge badge-orange">Menunggu Bayar</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!$is_bayar): ?>
                                <a href="pembayaran.php?action=tambah&penyewa_id=<?= $row['id'] ?>&periode=<?= $bulan_ini ?>" class="btn btn-sm btn-success">Catat Bayar</a>
                            <?php else: ?>
                                <span style="color:#27ae60; font-size:0.85rem">&#10004; Lunas</span>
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
            <p>Belum ada penyewa aktif terdaftar</p>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
