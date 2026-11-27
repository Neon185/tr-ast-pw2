# 🏠 KosKu - Website Manajemen Kos-Kosan

Sistem informasi manajemen kos-kosan berbasis PHP Native, MySQL, HTML, dan CSS dengan desain simpel dan minimalis.

## 📋 Fitur Utama
1. **Manajemen Kamar & Lokasi (Multi-Lokasi)**
   - Mendukung 2 lokasi kos yang terpisah dengan pembatas visual yang jelas.
   - Status kamar: Tersedia vs Terisi.
   - Harga kamar dapat diedit sewaktu-waktu (fleksibel untuk kenaikan tahunan).
   - Fasilitas kamar berupa textarea/textfield yang mudah disesuaikan.
2. **Data Diri Penyewa (CRUD)**
   - Input & kelola data penyewa (Nama, No KTP, No HP, Alamat Asal).
   - Input tanggal pertama masuk kost.
   - Pengaturan tanggal jatuh tempo pembayaran per kamar (bisa disesuaikan per penyewa).
   - Fitur checkout penyewa (otomatis membebaskan kamar menjadi tersedia kembali).
3. **Pencatatan Pembayaran Kos**
   - Catat transaksi pembayaran kos bulanan (auto-fill jumlah dari harga sewa kamar).
   - Riwayat pembayaran lengkap.
   - Filter status pembayaran (Semua, Sudah Bayar, Belum Bayar) per bulan dan per lokasi.
   - Pengingat jatuh tempo pembayaran di Dashboard.

## 📁 Struktur Direktori
```
trastpw/
├── assets/
│   └── css/
│       └── style.css       # File styling minimalis dan responsif
├── db/
│   └── setup.sql           # Schema database dan data awal (lokasi & kamar)
├── includes/
│   ├── header.php          # Komponen navigasi & header
│   └── footer.php          # Komponen footer
├── config.php              # Konfigurasi koneksi database MySQL
├── index.php               # Halaman Dashboard & statistik
├── kamar.php               # Kelola kamar (tambah, edit, hapus)
├── penyewa.php             # Kelola penyewa (tambah, edit, checkout)
└── pembayaran.php          # Catat & pantau pembayaran bulanan
```

## 🚀 Cara Menjalankan

### 1. Database Setup
1. Buka **phpMyAdmin** (misal melalui Laragon / XAMPP).
2. Buat database baru bernama `kos_db` atau langsung import file `db/setup.sql`.
3. Skema tabel dan data awal untuk 2 lokasi serta contoh kamar akan otomatis terisi.

### 2. Konfigurasi
Sesuaikan kredensial database di [`config.php`](config.php) jika diperlukan:
```php
$host = 'localhost';
$user = 'root';
$pass = '';
$db   = 'kos_db';
```

### 3. Akses Website
Jalankan Apache & MySQL di Laragon/XAMPP, lalu akses via browser:
```
http://localhost/trastpw/
```
