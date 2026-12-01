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

        $cek_dup = $conn->query("SELECT id FROM kamar WHERE lokasi_id=$lokasi_id AND nomor_kamar='$nomor' LIMIT 1")->num_rows;
        if ($cek_dup > 0) {
            alert_redirect("Nomor kamar $nomor sudah ada di lokasi ini!", 'kamar.php?action=tambah');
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

        $cek_dup = $conn->query("SELECT id FROM kamar WHERE lokasi_id=$lokasi_id AND nomor_kamar='$nomor' AND id!=$kid LIMIT 1")->num_rows;
        if ($cek_dup > 0) {
            alert_redirect("Nomor kamar $nomor sudah ada di lokasi ini!", "kamar.php?action=edit&id=$kid");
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
    <!-- LIST KAMAR: Grid kartu -->
    <div class="page-header">
        <h1>&#128682; Katalog Kamar</h1>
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
            <div class="room-grid">
                <?php while ($km = $kamar_list->fetch_assoc()): ?>
                <a href="kamar.php?action=detail&id=<?= $km['id'] ?>" class="room-card <?= $km['status'] ?>">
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
                </a>
                <?php endwhile; ?>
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

    <?php elseif ($action == 'detail'):
        // DETAIL KAMAR
        $data = $conn->query("
            SELECT k.*, l.nama as lokasi_nama, l.alamat as lokasi_alamat,
                   p.nama as penyewa_nama, p.no_hp as penyewa_hp, p.tanggal_masuk as penyewa_masuk
            FROM kamar k 
            JOIN lokasi l ON l.id = k.lokasi_id
            LEFT JOIN penyewa p ON p.kamar_id = k.id AND p.status_aktif = 1
            WHERE k.id=$id
        ")->fetch_assoc();
        if (!$data) { alert_redirect('Kamar tidak ditemukan!', 'kamar.php'); }
    ?>
    <div class="page-header">
        <h1>&#128682; Detail Kamar</h1>
        <a href="kamar.php" class="btn btn-secondary">&#8592; Kembali</a>
    </div>

    <div class="detail-card">
        <div class="detail-header">
            <h2>Kamar <?= htmlspecialchars($data['nomor_kamar']) ?></h2>
            <div class="detail-price"><?= rupiah($data['harga']) ?> / bulan</div>
        </div>
        <div class="detail-body">
            <div class="detail-row">
                <span class="detail-label">Lokasi</span>
                <span class="detail-value"><?= htmlspecialchars($data['lokasi_nama']) ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Alamat</span>
                <span class="detail-value"><?= htmlspecialchars($data['lokasi_alamat']) ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Fasilitas</span>
                <span class="detail-value"><?= htmlspecialchars($data['fasilitas'] ?: '-') ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Status</span>
                <span class="detail-value">
                    <?php if ($data['status'] == 'tersedia'): ?>
                        <span class="badge badge-green">Tersedia</span>
                    <?php else: ?>
                        <span class="badge badge-red">Terisi</span>
                    <?php endif; ?>
                </span>
            </div>
            <?php if ($data['penyewa_nama']): ?>
            <div class="detail-row">
                <span class="detail-label">Penyewa</span>
                <span class="detail-value"><?= htmlspecialchars($data['penyewa_nama']) ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">No. HP Penyewa</span>
                <span class="detail-value"><?= htmlspecialchars($data['penyewa_hp'] ?: '-') ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Tanggal Masuk</span>
                <span class="detail-value"><?= $data['penyewa_masuk'] ? date('d/m/Y', strtotime($data['penyewa_masuk'])) : '-' ?></span>
            </div>
            <?php endif; ?>
        </div>
        <div class="detail-actions">
            <a href="kamar.php?action=edit&id=<?= $data['id'] ?>" class="btn btn-warning">&#9998; Edit</a>
            <form method="POST" style="display:inline" onsubmit="return confirm('Yakin hapus kamar ini?')">
                <input type="hidden" name="action" value="hapus">
                <input type="hidden" name="id" value="<?= $data['id'] ?>">
                <button type="submit" class="btn btn-danger">&#128465; Hapus</button>
            </form>
        </div>
    </div>

    <?php elseif ($action == 'tambah'): ?>
    <!-- FORM TAMBAH -->
    <div class="form-card">
        <h2>Tambah Kamar Baru</h2>
        <form method="POST">
            <input type="hidden" name="action" value="tambah">
            
            <div class="form-group">
                <label>Lokasi Kos <span style="color:var(--clr-accent)">*</span></label>
                <select name="lokasi_id" class="form-control" required>
                    <option value="">-- Pilih Lokasi --</option>
                    <?php foreach ($lokasi_arr as $l): ?>
                        <option value="<?= $l['id'] ?>"><?= htmlspecialchars($l['nama']) ?> - <?= htmlspecialchars($l['alamat']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Nomor Kamar <span style="color:var(--clr-accent)">*</span></label>
                    <input type="text" name="nomor_kamar" class="form-control" required placeholder="Contoh: A1">
                </div>
                <div class="form-group">
                    <label>Harga per Bulan (Rp) <span style="color:var(--clr-accent)">*</span></label>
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
                <label>Lokasi Kos <span style="color:var(--clr-accent)">*</span></label>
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
                    <label>Nomor Kamar <span style="color:var(--clr-accent)">*</span></label>
                    <input type="text" name="nomor_kamar" class="form-control" required value="<?= htmlspecialchars($data['nomor_kamar']) ?>">
                </div>
                <div class="form-group">
                    <label>Harga per Bulan (Rp) <span style="color:var(--clr-accent)">*</span></label>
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
