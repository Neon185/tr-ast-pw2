<?php
require_once 'config.php';

$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);

// Proses form sebelum output HTML
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $act = $_POST['action'] ?? '';
    
    if ($act == 'tambah') {
        $nama = $conn->real_escape_string(trim($_POST['nama'] ?? ''));
        $no_ktp = $conn->real_escape_string(trim($_POST['no_ktp'] ?? ''));
        $no_hp = $conn->real_escape_string(trim($_POST['no_hp'] ?? ''));
        $alamat_asal = $conn->real_escape_string(trim($_POST['alamat_asal'] ?? ''));
        $kamar_id = (int)($_POST['kamar_id'] ?? 0);
        $tanggal_masuk = $conn->real_escape_string($_POST['tanggal_masuk'] ?? date('Y-m-d'));
        $tanggal_jatuh_tempo = max(1, min(31, (int)($_POST['tanggal_jatuh_tempo'] ?? 1)));
        
        if ($kamar_id <= 0 || empty($nama)) {
            alert_redirect('Nama penyewa dan kamar wajib diisi!', 'penyewa.php?action=tambah');
        }
        
        $conn->query("INSERT INTO penyewa (kamar_id, nama, no_ktp, no_hp, alamat_asal, tanggal_masuk, tanggal_jatuh_tempo) 
                       VALUES ($kamar_id, '$nama', '$no_ktp', '$no_hp', '$alamat_asal', '$tanggal_masuk', $tanggal_jatuh_tempo)");
        
        // Update status kamar jadi terisi
        $conn->query("UPDATE kamar SET status='terisi' WHERE id=$kamar_id");
        
        alert_redirect('Penyewa berhasil ditambahkan!', 'penyewa.php');
    }
    
    if ($act == 'edit') {
        $pid = (int)($_POST['id'] ?? 0);
        $nama = $conn->real_escape_string(trim($_POST['nama'] ?? ''));
        $no_ktp = $conn->real_escape_string(trim($_POST['no_ktp'] ?? ''));
        $no_hp = $conn->real_escape_string(trim($_POST['no_hp'] ?? ''));
        $alamat_asal = $conn->real_escape_string(trim($_POST['alamat_asal'] ?? ''));
        $kamar_id_baru = (int)($_POST['kamar_id'] ?? 0);
        $tanggal_masuk = $conn->real_escape_string($_POST['tanggal_masuk'] ?? date('Y-m-d'));
        $tanggal_jatuh_tempo = max(1, min(31, (int)($_POST['tanggal_jatuh_tempo'] ?? 1)));
        
        if ($pid <= 0 || $kamar_id_baru <= 0 || empty($nama)) {
            alert_redirect('Data tidak valid!', 'penyewa.php');
        }
        
        // Ambil kamar lama
        $old = $conn->query("SELECT kamar_id FROM penyewa WHERE id=$pid")->fetch_assoc();
        $kamar_id_lama = (int)($old['kamar_id'] ?? 0);
        
        $conn->query("UPDATE penyewa SET kamar_id=$kamar_id_baru, nama='$nama', no_ktp='$no_ktp', no_hp='$no_hp', 
                       alamat_asal='$alamat_asal', tanggal_masuk='$tanggal_masuk', tanggal_jatuh_tempo=$tanggal_jatuh_tempo 
                       WHERE id=$pid");
        
        // Update status kamar jika pindah kamar
        if ($kamar_id_lama != $kamar_id_baru) {
            if ($kamar_id_lama > 0) {
                $conn->query("UPDATE kamar SET status='tersedia' WHERE id=$kamar_id_lama");
            }
            $conn->query("UPDATE kamar SET status='terisi' WHERE id=$kamar_id_baru");
        }
        
        alert_redirect('Data penyewa berhasil diupdate!', 'penyewa.php');
    }
    
    if ($act == 'hapus') {
        $pid = (int)($_POST['id'] ?? 0);
        $old = $conn->query("SELECT kamar_id FROM penyewa WHERE id=$pid")->fetch_assoc();
        
        // Set penyewa tidak aktif dan bebaskan kamar
        $conn->query("UPDATE penyewa SET status_aktif=0, kamar_id=NULL WHERE id=$pid");
        if (!empty($old['kamar_id'])) {
            $conn->query("UPDATE kamar SET status='tersedia' WHERE id={$old['kamar_id']}");
        }
        
        alert_redirect('Penyewa berhasil checkout! Kamar telah tersedia kembali.', 'penyewa.php');
    }
}

// Ambil data kamar tersedia untuk dropdown
$kamar_tersedia = $conn->query("SELECT k.*, l.nama as lokasi_nama FROM kamar k JOIN lokasi l ON l.id = k.lokasi_id WHERE k.status='tersedia' ORDER BY l.nama, k.nomor_kamar");
$kamar_arr = [];
while ($k = $kamar_tersedia->fetch_assoc()) {
    $kamar_arr[] = $k;
}

// Ambil data lokasi
$lokasi_list = $conn->query("SELECT * FROM lokasi ORDER BY id");
$lokasi_arr = [];
while ($l = $lokasi_list->fetch_assoc()) {
    $lokasi_arr[] = $l;
}

include 'includes/header.php';
?>

<div class="container">
    <?php if ($action == 'list'): ?>
    <!-- LIST PENYEWA -->
    <div class="page-header">
        <h1>&#128100; Data Penyewa</h1>
        <a href="penyewa.php?action=tambah" class="btn btn-primary">+ Tambah Penyewa</a>
    </div>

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
            <?php
            $penyewa_list = $conn->query("
                SELECT p.*, k.nomor_kamar, k.harga 
                FROM penyewa p 
                JOIN kamar k ON k.id = p.kamar_id 
                WHERE p.status_aktif = 1 AND k.lokasi_id = {$lok['id']}
                ORDER BY k.nomor_kamar
            ");
            ?>
            <?php if ($penyewa_list && $penyewa_list->num_rows > 0): ?>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Kamar</th>
                            <th>No. KTP</th>
                            <th>No. HP</th>
                            <th>Tgl Masuk</th>
                            <th>Jatuh Tempo</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($py = $penyewa_list->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($py['nama']) ?></strong></td>
                            <td><?= htmlspecialchars($py['nomor_kamar']) ?></td>
                            <td><?= htmlspecialchars($py['no_ktp'] ?: '-') ?></td>
                            <td><?= htmlspecialchars($py['no_hp'] ?: '-') ?></td>
                            <td><?= date('d/m/Y', strtotime($py['tanggal_masuk'])) ?></td>
                            <td>Tanggal <?= (int)$py['tanggal_jatuh_tempo'] ?></td>
                            <td class="actions">
                                <a href="penyewa.php?action=edit&id=<?= $py['id'] ?>" class="btn btn-sm btn-warning">Edit</a>
                                <form method="POST" style="display:inline" onsubmit="return confirm('Yakin checkout penyewa ini? Kamar akan menjadi tersedia.')">
                                    <input type="hidden" name="action" value="hapus">
                                    <input type="hidden" name="id" value="<?= $py['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-danger">Checkout</button>
                                </form>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="empty-state">
                <p>Belum ada penyewa aktif di lokasi ini</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <?php if ($idx < $total_lok - 1): ?>
        <hr class="lokasi-divider">
    <?php endif; ?>
    <?php endforeach; ?>

    <?php elseif ($action == 'tambah'): ?>
    <!-- FORM TAMBAH -->
    <div class="form-card">
        <h2>Tambah Penyewa Baru</h2>
        
        <?php if (count($kamar_arr) == 0): ?>
        <div class="alert alert-warning">Semua kamar sudah terisi. Tambah kamar baru atau tunggu kamar kosong.</div>
        <a href="penyewa.php" class="btn btn-secondary">Kembali</a>
        <?php else: ?>
        <form method="POST">
            <input type="hidden" name="action" value="tambah">
            
            <div class="form-group">
                <label>Nama Lengkap <span style="color:#e74c3c">*</span></label>
                <input type="text" name="nama" class="form-control" required placeholder="Nama lengkap penyewa">
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>No. KTP</label>
                    <input type="text" name="no_ktp" class="form-control" placeholder="Nomor KTP">
                </div>
                <div class="form-group">
                    <label>No. HP</label>
                    <input type="text" name="no_hp" class="form-control" placeholder="Nomor HP aktif (cth: 08123...)">
                </div>
            </div>
            
            <div class="form-group">
                <label>Alamat Asal</label>
                <textarea name="alamat_asal" class="form-control" placeholder="Alamat asal penyewa"></textarea>
            </div>
            
            <div class="form-group">
                <label>Pilih Kamar <span style="color:#e74c3c">*</span></label>
                <select name="kamar_id" class="form-control" required>
                    <option value="">-- Pilih Kamar Tersedia --</option>
                    <?php foreach ($kamar_arr as $km): ?>
                        <option value="<?= $km['id'] ?>">
                            [<?= htmlspecialchars($km['lokasi_nama']) ?>] Kamar <?= htmlspecialchars($km['nomor_kamar']) ?> - <?= rupiah($km['harga']) ?>/bln
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Tanggal Masuk Kost <span style="color:#e74c3c">*</span></label>
                    <input type="date" name="tanggal_masuk" class="form-control" required value="<?= date('Y-m-d') ?>">
                </div>
                <div class="form-group">
                    <label>Tanggal Jatuh Tempo Bayar (1-31) <span style="color:#e74c3c">*</span></label>
                    <input type="number" name="tanggal_jatuh_tempo" class="form-control" required min="1" max="31" value="1" placeholder="Contoh: 5">
                    <small style="color:#7f8c8d">Tanggal setiap bulan pembayaran sewa kos harus dibayar</small>
                </div>
            </div>
            
            <div style="display:flex; gap:0.5rem; margin-top:1.5rem">
                <button type="submit" class="btn btn-primary">Simpan</button>
                <a href="penyewa.php" class="btn btn-secondary">Batal</a>
            </div>
        </form>
        <?php endif; ?>
    </div>

    <?php elseif ($action == 'edit'):
        $data = $conn->query("SELECT p.*, k.lokasi_id FROM penyewa p LEFT JOIN kamar k ON k.id = p.kamar_id WHERE p.id=$id")->fetch_assoc();
        if (!$data) { alert_redirect('Penyewa tidak ditemukan!', 'penyewa.php'); }
        
        $kamar_id_current = (int)($data['kamar_id'] ?? 0);
        // Untuk edit, tampilkan kamar saat ini + kamar tersedia
        $kamar_edit = $conn->query("
            SELECT k.*, l.nama as lokasi_nama FROM kamar k 
            JOIN lokasi l ON l.id = k.lokasi_id 
            WHERE k.status='tersedia' OR k.id = $kamar_id_current
            ORDER BY l.nama, k.nomor_kamar
        ");
    ?>
    <!-- FORM EDIT -->
    <div class="form-card">
        <h2>Edit Data Penyewa: <?= htmlspecialchars($data['nama']) ?></h2>
        <form method="POST">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" value="<?= $data['id'] ?>">
            
            <div class="form-group">
                <label>Nama Lengkap <span style="color:#e74c3c">*</span></label>
                <input type="text" name="nama" class="form-control" required value="<?= htmlspecialchars($data['nama']) ?>">
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>No. KTP</label>
                    <input type="text" name="no_ktp" class="form-control" value="<?= htmlspecialchars($data['no_ktp']) ?>">
                </div>
                <div class="form-group">
                    <label>No. HP</label>
                    <input type="text" name="no_hp" class="form-control" value="<?= htmlspecialchars($data['no_hp']) ?>">
                </div>
            </div>
            
            <div class="form-group">
                <label>Alamat Asal</label>
                <textarea name="alamat_asal" class="form-control"><?= htmlspecialchars($data['alamat_asal']) ?></textarea>
            </div>
            
            <div class="form-group">
                <label>Pilih Kamar <span style="color:#e74c3c">*</span></label>
                <select name="kamar_id" class="form-control" required>
                    <?php while ($km = $kamar_edit->fetch_assoc()): ?>
                        <option value="<?= $km['id'] ?>" <?= $km['id'] == $kamar_id_current ? 'selected' : '' ?>>
                            [<?= htmlspecialchars($km['lokasi_nama']) ?>] Kamar <?= htmlspecialchars($km['nomor_kamar']) ?> - <?= rupiah($km['harga']) ?>/bln
                            <?= $km['id'] == $kamar_id_current ? ' (Kamar saat ini)' : '' ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Tanggal Masuk Kost <span style="color:#e74c3c">*</span></label>
                    <input type="date" name="tanggal_masuk" class="form-control" required value="<?= $data['tanggal_masuk'] ?>">
                </div>
                <div class="form-group">
                    <label>Tanggal Jatuh Tempo Bayar (1-31) <span style="color:#e74c3c">*</span></label>
                    <input type="number" name="tanggal_jatuh_tempo" class="form-control" required min="1" max="31" value="<?= (int)$data['tanggal_jatuh_tempo'] ?>">
                    <small style="color:#7f8c8d">Bisa diganti sesuai kesepakatan</small>
                </div>
            </div>
            
            <div style="display:flex; gap:0.5rem; margin-top:1.5rem">
                <button type="submit" class="btn btn-primary">Update</button>
                <a href="penyewa.php" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
