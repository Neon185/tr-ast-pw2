<?php
require_once 'config.php';

// Handle form actions
$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);

// Proses simpan/update/hapus sebelum HTML
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $act = $_POST['action'] ?? '';
    
    if ($act == 'tambah') {
        $lokasi_id = (int)($_POST['lokasi_id'] ?? 0);
        $nomor = $conn->real_escape_string(trim($_POST['nomor_kamar'] ?? ''));
        $harga = (int)($_POST['harga'] ?? 0);
        $fasilitas = $conn->real_escape_string(trim($_POST['fasilitas'] ?? ''));
        
        if ($lokasi_id <= 0 || empty($nomor) || $harga <= 0) {
            alert_redirect('Mohon isi semua data kamar dengan benar!', 'kamar.php?action=tambah');
        }
        
        $conn->query("INSERT INTO kamar (lokasi_id, nomor_kamar, harga, fasilitas) VALUES ($lokasi_id, '$nomor', $harga, '$fasilitas')");
        alert_redirect('Kamar berhasil ditambahkan!', 'kamar.php');
    }
    
    if ($act == 'edit') {
        $kid = (int)($_POST['id'] ?? 0);
        $lokasi_id = (int)($_POST['lokasi_id'] ?? 0);
        $nomor = $conn->real_escape_string(trim($_POST['nomor_kamar'] ?? ''));
        $harga = (int)($_POST['harga'] ?? 0);
        $fasilitas = $conn->real_escape_string(trim($_POST['fasilitas'] ?? ''));
        
        if ($kid <= 0 || $lokasi_id <= 0 || empty($nomor) || $harga <= 0) {
            alert_redirect('Mohon isi semua data kamar dengan benar!', "kamar.php?action=edit&id=$kid");
        }
        
        $conn->query("UPDATE kamar SET lokasi_id=$lokasi_id, nomor_kamar='$nomor', harga=$harga, fasilitas='$fasilitas' WHERE id=$kid");
        alert_redirect('Kamar berhasil diupdate!', 'kamar.php');
    }
    
    if ($act == 'hapus') {
        $kid = (int)($_POST['id'] ?? 0);
        // Cek apakah kamar terisi
        $cek = $conn->query("SELECT status FROM kamar WHERE id=$kid")->fetch_assoc();
        if ($cek && $cek['status'] == 'terisi') {
            alert_redirect('Kamar tidak bisa dihapus karena masih terisi oleh penyewa aktif!', 'kamar.php');
        } else {
            $conn->query("DELETE FROM kamar WHERE id=$kid");
            alert_redirect('Kamar berhasil dihapus!', 'kamar.php');
        }
    }
}

// Ambil data lokasi untuk dropdown
$lokasi_list = $conn->query("SELECT * FROM lokasi ORDER BY id");
$lokasi_arr = [];
while ($l = $lokasi_list->fetch_assoc()) {
    $lokasi_arr[] = $l;
}

include 'includes/header.php';
?>

<div class="container">
    <?php if ($action == 'list'): ?>
    <!-- LIST KAMAR -->
    <div class="page-header">
        <h1>&#128682; Manajemen Kamar</h1>
        <a href="kamar.php?action=tambah" class="btn btn-primary">+ Tambah Kamar</a>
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
            $kamar_list = $conn->query("
                SELECT k.*, p.nama as penyewa_nama 
                FROM kamar k 
                LEFT JOIN penyewa p ON p.kamar_id = k.id AND p.status_aktif = 1
                WHERE k.lokasi_id = {$lok['id']} 
                ORDER BY k.nomor_kamar
            ");
            ?>
            <?php if ($kamar_list && $kamar_list->num_rows > 0): ?>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>No. Kamar</th>
                            <th>Harga/Bulan</th>
                            <th>Fasilitas</th>
                            <th>Status</th>
                            <th>Penyewa</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($km = $kamar_list->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($km['nomor_kamar']) ?></strong></td>
                            <td><?= rupiah($km['harga']) ?></td>
                            <td><?= htmlspecialchars($km['fasilitas'] ?: '-') ?></td>
                            <td>
                                <?php if ($km['status'] == 'tersedia'): ?>
                                    <span class="badge badge-green">Tersedia</span>
                                <?php else: ?>
                                    <span class="badge badge-red">Terisi</span>
                                <?php endif; ?>
                            </td>
                            <td><?= $km['penyewa_nama'] ? htmlspecialchars($km['penyewa_nama']) : '-' ?></td>
                            <td class="actions">
                                <a href="kamar.php?action=edit&id=<?= $km['id'] ?>" class="btn btn-sm btn-warning">Edit</a>
                                <form method="POST" style="display:inline" onsubmit="return confirm('Yakin hapus kamar ini?')">
                                    <input type="hidden" name="action" value="hapus">
                                    <input type="hidden" name="id" value="<?= $km['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                </form>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="empty-state">
                <p>Belum ada kamar di lokasi ini</p>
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
        <h2>Tambah Kamar Baru</h2>
        <form method="POST">
            <input type="hidden" name="action" value="tambah">
            
            <div class="form-group">
                <label>Lokasi Kos <span style="color:#e74c3c">*</span></label>
                <select name="lokasi_id" class="form-control" required>
                    <option value="">-- Pilih Lokasi --</option>
                    <?php foreach ($lokasi_arr as $l): ?>
                        <option value="<?= $l['id'] ?>"><?= htmlspecialchars($l['nama']) ?> - <?= htmlspecialchars($l['alamat']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Nomor Kamar <span style="color:#e74c3c">*</span></label>
                    <input type="text" name="nomor_kamar" class="form-control" required placeholder="Contoh: A1">
                </div>
                <div class="form-group">
                    <label>Harga per Bulan (Rp) <span style="color:#e74c3c">*</span></label>
                    <input type="number" name="harga" class="form-control" required placeholder="Contoh: 800000" min="0">
                </div>
            </div>
            
            <div class="form-group">
                <label>Fasilitas (Textfield)</label>
                <textarea name="fasilitas" class="form-control" placeholder="Contoh: Kasur, Lemari, Meja, AC, Kamar Mandi Dalam"></textarea>
            </div>
            
            <div style="display:flex; gap:0.5rem; margin-top:1.5rem">
                <button type="submit" class="btn btn-primary">Simpan</button>
                <a href="kamar.php" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>

    <?php elseif ($action == 'edit'): 
        $data = $conn->query("SELECT * FROM kamar WHERE id=$id")->fetch_assoc();
        if (!$data) { alert_redirect('Kamar tidak ditemukan!', 'kamar.php'); }
    ?>
    <!-- FORM EDIT -->
    <div class="form-card">
        <h2>Edit Kamar <?= htmlspecialchars($data['nomor_kamar']) ?></h2>
        <form method="POST">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" value="<?= $data['id'] ?>">
            
            <div class="form-group">
                <label>Lokasi Kos <span style="color:#e74c3c">*</span></label>
                <select name="lokasi_id" class="form-control" required>
                    <?php foreach ($lokasi_arr as $l): ?>
                        <option value="<?= $l['id'] ?>" <?= $l['id'] == $data['lokasi_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($l['nama']) ?> - <?= htmlspecialchars($l['alamat']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Nomor Kamar <span style="color:#e74c3c">*</span></label>
                    <input type="text" name="nomor_kamar" class="form-control" required value="<?= htmlspecialchars($data['nomor_kamar']) ?>">
                </div>
                <div class="form-group">
                    <label>Harga per Bulan (Rp) <span style="color:#e74c3c">*</span></label>
                    <input type="number" name="harga" class="form-control" required value="<?= (int)$data['harga'] ?>" min="0">
                </div>
            </div>
            
            <div class="form-group">
                <label>Fasilitas (Textfield)</label>
                <textarea name="fasilitas" class="form-control"><?= htmlspecialchars($data['fasilitas']) ?></textarea>
            </div>
            
            <div style="display:flex; gap:0.5rem; margin-top:1.5rem">
                <button type="submit" class="btn btn-primary">Update</button>
                <a href="kamar.php" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
