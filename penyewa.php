<?php
require_once 'config.php';

$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);

/**
 * Resize (maks 1280px) dan kompres gambar KTP via GD agar ukuran file tetap ringan.
 */
function compress_ktp_image($tmp_path, $dest_path, $img_type) {
    if (!extension_loaded('gd')) {
        return false;
    }

    switch ($img_type) {
        case IMAGETYPE_JPEG:
            $src = @imagecreatefromjpeg($tmp_path);
            if ($src && function_exists('exif_read_data')) {
                $exif = @exif_read_data($tmp_path);
                $orientation = $exif['Orientation'] ?? 1;
                if ($orientation == 3) { $src = imagerotate($src, 180, 0); }
                elseif ($orientation == 6) { $src = imagerotate($src, -90, 0); }
                elseif ($orientation == 8) { $src = imagerotate($src, 90, 0); }
            }
            break;
        case IMAGETYPE_PNG:
            $src = @imagecreatefrompng($tmp_path);
            break;
        case IMAGETYPE_WEBP:
            $src = @imagecreatefromwebp($tmp_path);
            break;
        default:
            return false;
    }

    if (!$src) {
        return false;
    }

    $orig_w = imagesx($src);
    $orig_h = imagesy($src);
    $max_dim = 1280;

    if ($orig_w > $max_dim || $orig_h > $max_dim) {
        $ratio = min($max_dim / $orig_w, $max_dim / $orig_h);
        $new_w = max(1, (int)round($orig_w * $ratio));
        $new_h = max(1, (int)round($orig_h * $ratio));
        $dst = imagecreatetruecolor($new_w, $new_h);
        if ($img_type === IMAGETYPE_PNG || $img_type === IMAGETYPE_WEBP) {
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
        }
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $new_w, $new_h, $orig_w, $orig_h);
        imagedestroy($src);
    } else {
        $dst = $src;
    }

    $saved = false;
    if ($img_type === IMAGETYPE_JPEG) {
        $saved = imagejpeg($dst, $dest_path, 80);
    } elseif ($img_type === IMAGETYPE_PNG) {
        $saved = imagepng($dst, $dest_path, 6);
    } elseif ($img_type === IMAGETYPE_WEBP) {
        $saved = imagewebp($dst, $dest_path, 80);
    }

    imagedestroy($dst);
    return $saved;
}

/**
 * Validasi dan simpan upload foto KTP (maksimal 5 MB).
 * Mengembalikan ['ok' => bool, 'filename' => ?string, 'error' => ?string].
 */
function upload_foto_ktp($file, $old_filename = null) {
    if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'filename' => $old_filename, 'error' => null];
    }

    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
        return ['ok' => false, 'filename' => null, 'error' => 'Ukuran foto KTP maksimal 5 MB!'];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'filename' => null, 'error' => 'Gagal mengupload foto KTP!'];
    }

    $max_size = 5 * 1024 * 1024; // 5 MB
    if ($file['size'] > $max_size) {
        return ['ok' => false, 'filename' => null, 'error' => 'Ukuran foto KTP maksimal 5 MB!'];
    }

    $allowed_ext = ['jpg', 'jpeg', 'png', 'webp'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed_ext, true)) {
        return ['ok' => false, 'filename' => null, 'error' => 'Format foto KTP harus JPG, JPEG, PNG, atau WEBP!'];
    }

    $img_info = @getimagesize($file['tmp_name']);
    $allowed_types = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];
    if ($img_info === false || !in_array($img_info[2], $allowed_types, true)) {
        return ['ok' => false, 'filename' => null, 'error' => 'File yang diupload bukan gambar yang valid!'];
    }

    $upload_dir = __DIR__ . '/uploads/ktp';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }

    $new_filename = 'ktp_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $dest = $upload_dir . '/' . $new_filename;

    // Kompres otomatis via GD, fallback ke move_uploaded_file jika gagal
    if (!compress_ktp_image($file['tmp_name'], $dest, $img_info[2])) {
        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            return ['ok' => false, 'filename' => null, 'error' => 'Gagal menyimpan file foto KTP!'];
        }
    }

    // Hapus file lama jika ada
    if (!empty($old_filename)) {
        $old_path = $upload_dir . '/' . basename($old_filename);
        if (is_file($old_path)) {
            @unlink($old_path);
        }
    }

    return ['ok' => true, 'filename' => $new_filename, 'error' => null];
}

// Proses form sebelum output HTML
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $act = $_POST['action'] ?? '';
    
    if ($act == 'tambah') {
        $nama = $conn->real_escape_string(trim($_POST['nama'] ?? ''));
        $no_hp = $conn->real_escape_string(trim($_POST['no_hp'] ?? ''));
        $alamat_asal = $conn->real_escape_string(trim($_POST['alamat_asal'] ?? ''));
        $kamar_id = (int)($_POST['kamar_id'] ?? 0);
        $tanggal_masuk = $conn->real_escape_string($_POST['tanggal_masuk'] ?? date('Y-m-d'));
        $tanggal_jatuh_tempo = max(1, min(31, (int)($_POST['tanggal_jatuh_tempo'] ?? 1)));
        
        if ($kamar_id <= 0 || empty($nama) || empty($no_hp)) {
            alert_redirect('Nama penyewa, No. HP, dan kamar wajib diisi!', 'penyewa.php?action=tambah');
        }

        $upload = upload_foto_ktp($_FILES['foto_ktp'] ?? null);
        if (!$upload['ok']) {
            alert_redirect($upload['error'], 'penyewa.php?action=tambah');
        }
        if (empty($upload['filename'])) {
            alert_redirect('Foto KTP wajib diupload!', 'penyewa.php?action=tambah');
        }
        $foto_ktp_sql = "'" . $conn->real_escape_string($upload['filename']) . "'";
        
        $conn->query("INSERT INTO penyewa (kamar_id, nama, foto_ktp, no_hp, alamat_asal, tanggal_masuk, tanggal_jatuh_tempo) 
                       VALUES ($kamar_id, '$nama', $foto_ktp_sql, '$no_hp', '$alamat_asal', '$tanggal_masuk', $tanggal_jatuh_tempo)");
        
        // Update status kamar jadi terisi
        $conn->query("UPDATE kamar SET status='terisi' WHERE id=$kamar_id");
        
        alert_redirect('Penyewa berhasil ditambahkan!', 'penyewa.php');
    }
    
    if ($act == 'edit') {
        $pid = (int)($_POST['id'] ?? 0);
        $nama = $conn->real_escape_string(trim($_POST['nama'] ?? ''));
        $no_hp = $conn->real_escape_string(trim($_POST['no_hp'] ?? ''));
        $alamat_asal = $conn->real_escape_string(trim($_POST['alamat_asal'] ?? ''));
        $kamar_id_baru = (int)($_POST['kamar_id'] ?? 0);
        $tanggal_masuk = $conn->real_escape_string($_POST['tanggal_masuk'] ?? date('Y-m-d'));
        $tanggal_jatuh_tempo = max(1, min(31, (int)($_POST['tanggal_jatuh_tempo'] ?? 1)));
        
        if ($pid <= 0 || $kamar_id_baru <= 0 || empty($nama) || empty($no_hp)) {
            alert_redirect('Nama penyewa, No. HP, dan kamar wajib diisi!', $pid > 0 ? "penyewa.php?action=edit&id=$pid" : 'penyewa.php');
        }
        
        // Ambil kamar lama dan foto KTP lama
        $old = $conn->query("SELECT kamar_id, foto_ktp FROM penyewa WHERE id=$pid")->fetch_assoc();
        $kamar_id_lama = (int)($old['kamar_id'] ?? 0);

        $upload = upload_foto_ktp($_FILES['foto_ktp'] ?? null, $old['foto_ktp'] ?? null);
        if (!$upload['ok']) {
            alert_redirect($upload['error'], "penyewa.php?action=edit&id=$pid");
        }
        if (empty($upload['filename'])) {
            alert_redirect('Foto KTP wajib diupload!', "penyewa.php?action=edit&id=$pid");
        }
        $foto_ktp_sql = "'" . $conn->real_escape_string($upload['filename']) . "'";
        
        $conn->query("UPDATE penyewa SET kamar_id=$kamar_id_baru, nama='$nama', foto_ktp=$foto_ktp_sql, no_hp='$no_hp', 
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
                            <th>Foto KTP</th>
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
                            <td>
                                <?php if (!empty($py['foto_ktp'])): ?>
                                    <a href="uploads/ktp/<?= htmlspecialchars($py['foto_ktp']) ?>" target="_blank" title="Klik untuk perbesar Foto KTP">
                                        <img src="uploads/ktp/<?= htmlspecialchars($py['foto_ktp']) ?>" alt="Foto KTP" class="ktp-thumb" loading="lazy">
                                    </a>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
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
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="tambah">
            
            <div class="form-group">
                <label>Nama Lengkap <span style="color:var(--clr-accent)">*</span></label>
                <input type="text" name="nama" class="form-control" required placeholder="Nama lengkap penyewa">
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Foto KTP (Maks. 5 MB) <span style="color:var(--clr-accent)">*</span></label>
                    <input type="file" name="foto_ktp" class="form-control" required accept="image/jpeg,image/png,image/webp">
                    <small style="color:var(--clr-muted)">Format: JPG, JPEG, PNG, WEBP. Maksimal 5 MB (otomatis dikompres)</small>
                </div>
                <div class="form-group">
                    <label>No. HP <span style="color:var(--clr-accent)">*</span></label>
                    <input type="tel" name="no_hp" class="form-control" required pattern="[0-9+\-\s]{8,20}" title="Masukkan nomor HP yang valid (8-20 karakter)" placeholder="Nomor HP aktif (cth: 08123...)">
                </div>
            </div>
            
            <div class="form-group">
                <label>Alamat Asal</label>
                <textarea name="alamat_asal" class="form-control" placeholder="Alamat asal penyewa"></textarea>
            </div>
            
            <div class="form-group">
                <label>Pilih Kamar <span style="color:var(--clr-accent)">*</span></label>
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
                    <label>Tanggal Masuk Kost <span style="color:var(--clr-accent)">*</span></label>
                    <input type="date" name="tanggal_masuk" class="form-control" required value="<?= date('Y-m-d') ?>">
                </div>
                <div class="form-group">
                    <label>Tanggal Jatuh Tempo Bayar (1-31) <span style="color:var(--clr-accent)">*</span></label>
                    <input type="number" name="tanggal_jatuh_tempo" class="form-control" required min="1" max="31" value="1" placeholder="Contoh: 5">
                    <small style="color:var(--clr-muted)">Tanggal setiap bulan pembayaran sewa kos harus dibayar</small>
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
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" value="<?= $data['id'] ?>">
            
            <div class="form-group">
                <label>Nama Lengkap <span style="color:var(--clr-accent)">*</span></label>
                <input type="text" name="nama" class="form-control" required value="<?= htmlspecialchars($data['nama']) ?>">
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Foto KTP (Maks. 5 MB)<?php if (empty($data['foto_ktp'])): ?> <span style="color:var(--clr-accent)">*</span><?php endif; ?></label>
                    <?php if (!empty($data['foto_ktp'])): ?>
                        <a href="uploads/ktp/<?= htmlspecialchars($data['foto_ktp']) ?>" target="_blank" title="Lihat Foto KTP saat ini">
                            <img src="uploads/ktp/<?= htmlspecialchars($data['foto_ktp']) ?>" alt="Foto KTP" class="ktp-preview">
                        </a>
                    <?php endif; ?>
                    <input type="file" name="foto_ktp" class="form-control" <?= empty($data['foto_ktp']) ? 'required' : '' ?> accept="image/jpeg,image/png,image/webp">
                    <small style="color:var(--clr-muted)"><?= empty($data['foto_ktp']) ? 'Wajib diisi. ' : 'Kosongkan jika tidak ingin mengganti. ' ?>Maksimal 5 MB (otomatis dikompres)</small>
                </div>
                <div class="form-group">
                    <label>No. HP <span style="color:var(--clr-accent)">*</span></label>
                    <input type="tel" name="no_hp" class="form-control" required pattern="[0-9+\-\s]{8,20}" title="Masukkan nomor HP yang valid (8-20 karakter)" value="<?= htmlspecialchars($data['no_hp']) ?>">
                </div>
            </div>
            
            <div class="form-group">
                <label>Alamat Asal</label>
                <textarea name="alamat_asal" class="form-control"><?= htmlspecialchars($data['alamat_asal']) ?></textarea>
            </div>
            
            <div class="form-group">
                <label>Pilih Kamar <span style="color:var(--clr-accent)">*</span></label>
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
                    <label>Tanggal Masuk Kost <span style="color:var(--clr-accent)">*</span></label>
                    <input type="date" name="tanggal_masuk" class="form-control" required value="<?= $data['tanggal_masuk'] ?>">
                </div>
                <div class="form-group">
                    <label>Tanggal Jatuh Tempo Bayar (1-31) <span style="color:var(--clr-accent)">*</span></label>
                    <input type="number" name="tanggal_jatuh_tempo" class="form-control" required min="1" max="31" value="<?= (int)$data['tanggal_jatuh_tempo'] ?>">
                    <small style="color:var(--clr-muted)">Bisa diganti sesuai kesepakatan</small>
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
