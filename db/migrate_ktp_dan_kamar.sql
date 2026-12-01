-- =============================================
-- Migrasi Database:
-- 1. Ganti kolom no_ktp -> foto_ktp pada tabel penyewa
-- 2. Tambah kamar A6-A8 (total 8 kamar di Kos A) dan B6 (total 6 kamar di Kos B)
-- =============================================

USE kos_db;

-- 1. Ubah kolom no_ktp menjadi foto_ktp
ALTER TABLE penyewa
    CHANGE COLUMN no_ktp foto_ktp VARCHAR(255) DEFAULT NULL;

-- 2. Tambah kamar A6, A7, A8 untuk Lokasi A jika belum ada
INSERT INTO kamar (lokasi_id, nomor_kamar, harga, fasilitas, status)
SELECT 1, 'A6', 800000, 'Kasur, Lemari, Meja, Kamar Mandi Dalam', 'tersedia'
WHERE NOT EXISTS (SELECT 1 FROM kamar WHERE lokasi_id = 1 AND nomor_kamar = 'A6');

INSERT INTO kamar (lokasi_id, nomor_kamar, harga, fasilitas, status)
SELECT 1, 'A7', 850000, 'Kasur, Lemari, Meja, Kamar Mandi Dalam, AC', 'tersedia'
WHERE NOT EXISTS (SELECT 1 FROM kamar WHERE lokasi_id = 1 AND nomor_kamar = 'A7');

INSERT INTO kamar (lokasi_id, nomor_kamar, harga, fasilitas, status)
SELECT 1, 'A8', 900000, 'Kasur, Lemari, Meja, Kamar Mandi Dalam, AC, WiFi', 'tersedia'
WHERE NOT EXISTS (SELECT 1 FROM kamar WHERE lokasi_id = 1 AND nomor_kamar = 'A8');

-- 3. Tambah kamar B6 untuk Lokasi B jika belum ada
INSERT INTO kamar (lokasi_id, nomor_kamar, harga, fasilitas, status)
SELECT 2, 'B6', 800000, 'Kasur, Lemari, Meja, Kamar Mandi Dalam', 'tersedia'
WHERE NOT EXISTS (SELECT 1 FROM kamar WHERE lokasi_id = 2 AND nomor_kamar = 'B6');
