<?php
require_once 'config.php';

$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);

// Filter
$filter_lokasi = (int)($_GET['lokasi'] ?? 0);
$filter_bulan = !empty($_GET['bulan']) ? $_GET['bulan'] : date('Y-m');
$filter_status = $_GET['status'] ?? '';

// Proses form sebelum output HTML
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $act = $_POST['action'] ?? '';
    
    if ($act == 'tambah') {
        $penyewa_id = (int)($_POST['penyewa_id'] ?? 0);
        $jumlah = (int)($_POST['jumlah'] ?? 0);
        $periode = $conn->real_escape_string(trim($_POST['periode'] ?? ''));
        $tanggal_bayar = $conn->real_escape_string(trim($_POST['tanggal_bayar'] ?? ''));
        $keterangan = $conn->real_escape_string(trim($_POST['keterangan'] ?? ''));
        
        if ($penyewa_id <= 0 || $jumlah <= 0 || empty($periode) || empty($tanggal_bayar)) {
            alert_redirect('Mohon lengkapi data pembayaran dengan benar!', 'pembayaran.php?action=tambah');
        }

        // Validasi nominal harus sesuai harga sewa kamar penyewa
        $kamar_row = $conn->query("
            SELECT k.harga 
            FROM penyewa p 
            JOIN kamar k ON k.id = p.kamar_id 
            WHERE p.id = $penyewa_id AND p.status_aktif = 1
        ")->fetch_assoc();
        if (!$kamar_row) {
            alert_redirect('Penyewa aktif atau data kamar tidak ditemukan!', 'pembayaran.php?action=tambah');
        }
        $harga_sewa = (int)$kamar_row['harga'];
        if ($jumlah !== $harga_sewa) {
            alert_redirect('Jumlah bayar harus sesuai harga sewa kamar (' . rupiah($harga_sewa) . ')!', "pembayaran.php?action=tambah&penyewa_id=$penyewa_id&periode=" . urlencode($periode));
        }
        
        // Cek apakah sudah bayar untuk periode ini
        $cek = $conn->query("SELECT id FROM pembayaran WHERE penyewa_id=$penyewa_id AND periode='$periode'")->num_rows;
        if ($cek > 0) {
            alert_redirect('Penyewa tersebut sudah membayar untuk periode ' . $periode . '!', 'pembayaran.php');
        }
        
        $conn->query("INSERT INTO pembayaran (penyewa_id, jumlah, periode, tanggal_bayar, keterangan) 
                       VALUES ($penyewa_id, $jumlah, '$periode', '$tanggal_bayar', '$keterangan')");
        alert_redirect('Pembayaran berhasil dicatat!', 'pembayaran.php');
    }
    
    if ($act == 'hapus') {
        $bid = (int)($_POST['id'] ?? 0);
        if ($bid > 0) {
            $conn->query("DELETE FROM pembayaran WHERE id=$bid");
            alert_redirect('Data pembayaran berhasil dihapus!', 'pembayaran.php');
        }
    }
}

// Ambil data lokasi
$lokasi_list = $conn->query("SELECT * FROM lokasi ORDER BY id");
$lokasi_arr = [];
while ($l = $lokasi_list->fetch_assoc()) {
    $lokasi_arr[] = $l;
}

// Ambil daftar penyewa aktif
$penyewa_aktif = $conn->query("
    SELECT p.*, k.nomor_kamar, k.harga, l.nama as lokasi_nama, l.id as lokasi_id
    FROM penyewa p 
    JOIN kamar k ON k.id = p.kamar_id 
    JOIN lokasi l ON l.id = k.lokasi_id
    WHERE p.status_aktif = 1 
    ORDER BY l.nama, k.nomor_kamar
");
$penyewa_arr = [];
while ($p = $penyewa_aktif->fetch_assoc()) {
    $penyewa_arr[] = $p;
}

include 'includes/header.php';
?>

<div class="container">
    <?php if ($action == 'list'): ?>
    <!-- LIST PEMBAYARAN -->
    <div class="page-header">
        <h1>&#128176; Pembayaran</h1>
        <a href="pembayaran.php?action=tambah" class="btn btn-success">+ Catat Pembayaran</a>
    </div>

    <!-- Filter -->
    <div class="card">
        <form method="GET" class="filter-bar">
            <label style="font-weight:600; font-size:0.9rem">Filter:</label>
            <select name="lokasi">
                <option value="">Semua Lokasi</option>
                <?php foreach ($lokasi_arr as $l): ?>
                    <option value="<?= $l['id'] ?>" <?= $filter_lokasi == $l['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($l['nama']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <input type="month" name="bulan" value="<?= htmlspecialchars($filter_bulan) ?>">
            <select name="status">
                <option value="">Semua Status</option>
                <option value="lunas" <?= $filter_status == 'lunas' ? 'selected' : '' ?>>Sudah Bayar</option>
                <option value="belum" <?= $filter_status == 'belum' ? 'selected' : '' ?>>Belum Bayar</option>
            </select>
            <button type="submit" class="btn btn-primary btn-sm">Terapkan</button>
            <?php if ($filter_lokasi || $filter_bulan != date('Y-m') || $filter_status): ?>
                <a href="pembayaran.php" class="btn btn-secondary btn-sm">Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Tabel status pembayaran per lokasi -->
    <?php 
    $total_lok = count($lokasi_arr);
    foreach ($lokasi_arr as $idx => $lok): 
        if ($filter_lokasi > 0 && $filter_lokasi != $lok['id']) continue;
    ?>
    <div class="lokasi-section">
        <div class="lokasi-header">
            <span>&#128205; <?= htmlspecialchars($lok['nama']) ?></span>
            <span class="alamat">Periode: <?= date('F Y', strtotime($filter_bulan . '-01')) ?></span>
        </div>
        <div class="lokasi-body">
            <?php
            $where_status = "";
            if ($filter_status == 'lunas') {
                $where_status = "HAVING sudah_bayar > 0";
            } elseif ($filter_status == 'belum') {
                $where_status = "HAVING sudah_bayar = 0";
            }
            
            $bayar_list = $conn->query("
                SELECT p.*, k.nomor_kamar, k.harga,
                       (SELECT COUNT(*) FROM pembayaran pb WHERE pb.penyewa_id = p.id AND pb.periode = '$filter_bulan') as sudah_bayar,
                       (SELECT pb.tanggal_bayar FROM pembayaran pb WHERE pb.penyewa_id = p.id AND pb.periode = '$filter_bulan' LIMIT 1) as tgl_bayar,
                       (SELECT pb.jumlah FROM pembayaran pb WHERE pb.penyewa_id = p.id AND pb.periode = '$filter_bulan' LIMIT 1) as jumlah_bayar,
                       (SELECT pb.id FROM pembayaran pb WHERE pb.penyewa_id = p.id AND pb.periode = '$filter_bulan' LIMIT 1) as pembayaran_id
                FROM penyewa p 
                JOIN kamar k ON k.id = p.kamar_id
                WHERE p.status_aktif = 1 AND k.lokasi_id = {$lok['id']}
                $where_status
                ORDER BY k.nomor_kamar
            ");
            ?>
            <?php if ($bayar_list && $bayar_list->num_rows > 0): ?>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Kamar</th>
                            <th>Penyewa</th>
                            <th>Harga Sewa</th>
                            <th>Jatuh Tempo</th>
                            <th>Status</th>
                            <th>Tgl Bayar</th>
                            <th>Jumlah Bayar</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $bayar_list->fetch_assoc()): 
                            $is_lunas = $row['sudah_bayar'] > 0;
                            $tgl_jt = (int)$row['tanggal_jatuh_tempo'];
                            $hari_ini = (int)date('j');
                        ?>
                        <tr class="<?= $is_lunas ? 'sudah-bayar' : 'belum-bayar' ?>">
                            <td><strong><?= htmlspecialchars($row['nomor_kamar']) ?></strong></td>
                            <td><?= htmlspecialchars($row['nama']) ?></td>
                            <td><?= rupiah($row['harga']) ?></td>
                            <td>Tanggal <?= $tgl_jt ?></td>
                            <td>
                                <?php if ($is_lunas): ?>
                                    <span class="badge badge-green">Lunas</span>
                                <?php elseif ($hari_ini >= $tgl_jt): ?>
                                    <span class="badge badge-red">Belum Bayar</span>
                                <?php else: ?>
                                    <span class="badge badge-orange">Menunggu</span>
                                <?php endif; ?>
                            </td>
                            <td><?= $row['tgl_bayar'] ? date('d/m/Y', strtotime($row['tgl_bayar'])) : '-' ?></td>
                            <td><?= $row['jumlah_bayar'] ? rupiah($row['jumlah_bayar']) : '-' ?></td>
                            <td class="actions">
                                <?php if (!$is_lunas): ?>
                                    <a href="pembayaran.php?action=tambah&penyewa_id=<?= $row['id'] ?>&periode=<?= urlencode($filter_bulan) ?>" class="btn btn-sm btn-success">Catat Bayar</a>
                                <?php else: ?>
                                    <form method="POST" style="display:inline" onsubmit="return confirm('Yakin hapus data pembayaran ini?')">
                                        <input type="hidden" name="action" value="hapus">
                                        <input type="hidden" name="id" value="<?= $row['pembayaran_id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="empty-state">
                <p>Tidak ada data penyewa / pembayaran untuk filter ini</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <?php if ($idx < $total_lok - 1): ?>
        <hr class="lokasi-divider">
    <?php endif; ?>
    <?php endforeach; ?>

    <!-- Riwayat Pembayaran -->
    <div class="card">
        <h2>&#128196; Riwayat Pembayaran Terbaru</h2>
        <?php
        $riwayat = $conn->query("
            SELECT pb.*, p.nama, k.nomor_kamar, l.nama as lokasi_nama
            FROM pembayaran pb
            JOIN penyewa p ON p.id = pb.penyewa_id
            LEFT JOIN kamar k ON k.id = p.kamar_id
            LEFT JOIN lokasi l ON l.id = k.lokasi_id
            ORDER BY pb.created_at DESC
            LIMIT 20
        ");
        ?>
        <?php if ($riwayat && $riwayat->num_rows > 0): ?>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Tanggal Bayar</th>
                        <th>Penyewa</th>
                        <th>Kamar</th>
                        <th>Lokasi</th>
                        <th>Periode</th>
                        <th>Jumlah</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($rw = $riwayat->fetch_assoc()): ?>
                    <tr>
                        <td><?= date('d/m/Y', strtotime($rw['tanggal_bayar'])) ?></td>
                        <td><?= htmlspecialchars($rw['nama']) ?></td>
                        <td><?= htmlspecialchars($rw['nomor_kamar'] ?: '-') ?></td>
                        <td><?= htmlspecialchars($rw['lokasi_nama'] ?: '-') ?></td>
                        <td><?= date('F Y', strtotime($rw['periode'] . '-01')) ?></td>
                        <td><?= rupiah($rw['jumlah']) ?></td>
                        <td><?= htmlspecialchars($rw['keterangan'] ?: '-') ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="empty-state">
            <p>Belum ada riwayat pembayaran</p>
        </div>
        <?php endif; ?>
    </div>

    <?php elseif ($action == 'tambah'): 
        $pre_penyewa = (int)($_GET['penyewa_id'] ?? 0);
        $pre_periode = !empty($_GET['periode']) ? $_GET['periode'] : date('Y-m');
    ?>
    <!-- FORM CATAT PEMBAYARAN -->
    <div class="form-card">
        <h2>Catat Pembayaran Kos</h2>
        
        <?php if (count($penyewa_arr) == 0): ?>
        <div class="alert alert-warning">Belum ada penyewa aktif. Tambahkan penyewa terlebih dahulu sebelum mencatat pembayaran.</div>
        <a href="penyewa.php" class="btn btn-secondary">Ke Halaman Penyewa</a>
        <?php else: ?>
        <form method="POST">
            <input type="hidden" name="action" value="tambah">
            
            <div class="form-group">
                <label>Penyewa <span style="color:var(--clr-accent)">*</span></label>
                <select name="penyewa_id" class="form-control" required id="select-penyewa">
                    <option value="">-- Pilih Penyewa --</option>
                    <?php foreach ($penyewa_arr as $py): ?>
                        <option value="<?= $py['id'] ?>" 
                                data-harga="<?= (int)$py['harga'] ?>"
                                <?= $pre_penyewa == $py['id'] ? 'selected' : '' ?>>
                            [<?= htmlspecialchars($py['lokasi_nama']) ?>] Kamar <?= htmlspecialchars($py['nomor_kamar']) ?> - <?= htmlspecialchars($py['nama']) ?> (<?= rupiah($py['harga']) ?>/bln)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Periode Pembayaran <span style="color:var(--clr-accent)">*</span></label>
                    <input type="month" name="periode" class="form-control" required value="<?= htmlspecialchars($pre_periode) ?>">
                </div>
                <div class="form-group">
                    <label>Tanggal Bayar <span style="color:var(--clr-accent)">*</span></label>
                    <input type="date" name="tanggal_bayar" class="form-control" required value="<?= date('Y-m-d') ?>">
                </div>
            </div>
            
            <div class="form-group">
                <label>Jumlah Bayar (Rp) <span style="color:var(--clr-accent)">*</span></label>
                <input type="number" name="jumlah" id="input-jumlah" class="form-control" required readonly placeholder="Pilih penyewa untuk menampilkan nominal" min="0">
                <small style="color:var(--clr-muted)">Nominal otomatis mengikuti harga sewa kamar penyewa.</small>
            </div>
            
            <div class="form-group">
                <label>Keterangan (opsional)</label>
                <textarea name="keterangan" class="form-control" placeholder="Catatan tambahan, misal: Transfer BCA / Tunai / Lunas"></textarea>
            </div>
            
            <div style="display:flex; gap:0.5rem; margin-top:1.5rem">
                <button type="submit" class="btn btn-success">Simpan Pembayaran</button>
                <a href="pembayaran.php" class="btn btn-secondary">Batal</a>
            </div>
        </form>
        
        <script>
            // Auto-fill jumlah dari harga kamar
            const selectPenyewa = document.getElementById('select-penyewa');
            const inputJumlah = document.getElementById('input-jumlah');

            function updateHarga() {
                const selected = selectPenyewa.options[selectPenyewa.selectedIndex];
                const harga = selected ? selected.getAttribute('data-harga') : '';
                if (harga) {
                    inputJumlah.value = harga;
                    inputJumlah.min = harga;
                    inputJumlah.max = harga;
                } else {
                    inputJumlah.value = '';
                    inputJumlah.min = 0;
                    inputJumlah.removeAttribute('max');
                }
            }

            selectPenyewa.addEventListener('change', updateHarga);

            // Trigger on load if pre-selected
            if (selectPenyewa.value) {
                updateHarga();
            }
        </script>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
