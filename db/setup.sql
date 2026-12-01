-- =============================================
-- Database Setup untuk Website Kos-Kosan
-- =============================================

CREATE DATABASE IF NOT EXISTS kos_db CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE kos_db;

-- Tabel Lokasi Kos
CREATE TABLE IF NOT EXISTS lokasi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    alamat TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Tabel Kamar
CREATE TABLE IF NOT EXISTS kamar (
    id INT AUTO_INCREMENT PRIMARY KEY,
    lokasi_id INT NOT NULL,
    nomor_kamar VARCHAR(20) NOT NULL,
    harga DECIMAL(12,0) NOT NULL DEFAULT 0,
    fasilitas TEXT,
    status ENUM('tersedia','terisi') DEFAULT 'tersedia',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (lokasi_id) REFERENCES lokasi(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Tabel Penyewa
CREATE TABLE IF NOT EXISTS penyewa (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kamar_id INT DEFAULT NULL,
    nama VARCHAR(100) NOT NULL,
    foto_ktp VARCHAR(255) DEFAULT NULL,
    no_hp VARCHAR(20),
    alamat_asal TEXT,
    tanggal_masuk DATE,
    tanggal_jatuh_tempo INT DEFAULT 1 COMMENT 'Tanggal jatuh tempo bayar setiap bulan (1-31)',
    status_aktif TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (kamar_id) REFERENCES kamar(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Tabel Pembayaran
CREATE TABLE IF NOT EXISTS pembayaran (
    id INT AUTO_INCREMENT PRIMARY KEY,
    penyewa_id INT NOT NULL,
    jumlah DECIMAL(12,0) NOT NULL,
    periode VARCHAR(7) NOT NULL COMMENT 'Format: YYYY-MM',
    tanggal_bayar DATE NOT NULL,
    keterangan TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (penyewa_id) REFERENCES penyewa(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Tabel Users untuk Autentikasi Login
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Akun admin default (username: admin, password: admin123)
INSERT INTO users (nama, username, password)
SELECT 'Administrator', 'admin', '$2y$10$s8YiGT7InXnBEmyqsSdkdOZZFaEZ0Gln3avK.rLwv1/WIFDnqYVMm'
WHERE NOT EXISTS (SELECT 1 FROM users WHERE username = 'admin');

-- Data awal: 2 Lokasi Kos
INSERT INTO lokasi (nama, alamat) VALUES
('Kos Lokasi A', 'Alamat Lokasi A - silakan edit'),
('Kos Lokasi B', 'Alamat Lokasi B - silakan edit');

-- Contoh kamar untuk Lokasi A (id=1): 8 kamar
INSERT INTO kamar (lokasi_id, nomor_kamar, harga, fasilitas, status) VALUES
(1, 'A1', 800000, 'Kasur, Lemari, Meja, Kamar Mandi Dalam', 'tersedia'),
(1, 'A2', 850000, 'Kasur, Lemari, Meja, Kamar Mandi Dalam, AC', 'tersedia'),
(1, 'A3', 800000, 'Kasur, Lemari, Meja, Kamar Mandi Dalam', 'tersedia'),
(1, 'A4', 900000, 'Kasur, Lemari, Meja, Kamar Mandi Dalam, AC, WiFi', 'tersedia'),
(1, 'A5', 800000, 'Kasur, Lemari, Meja, Kamar Mandi Dalam', 'tersedia'),
(1, 'A6', 800000, 'Kasur, Lemari, Meja, Kamar Mandi Dalam', 'tersedia'),
(1, 'A7', 850000, 'Kasur, Lemari, Meja, Kamar Mandi Dalam, AC', 'tersedia'),
(1, 'A8', 900000, 'Kasur, Lemari, Meja, Kamar Mandi Dalam, AC, WiFi', 'tersedia');

-- Contoh kamar untuk Lokasi B (id=2): 6 kamar
INSERT INTO kamar (lokasi_id, nomor_kamar, harga, fasilitas, status) VALUES
(2, 'B1', 750000, 'Kasur, Lemari, Kamar Mandi Luar', 'tersedia'),
(2, 'B2', 750000, 'Kasur, Lemari, Kamar Mandi Luar', 'tersedia'),
(2, 'B3', 800000, 'Kasur, Lemari, Meja, Kamar Mandi Dalam', 'tersedia'),
(2, 'B4', 850000, 'Kasur, Lemari, Meja, Kamar Mandi Dalam, AC', 'tersedia'),
(2, 'B5', 750000, 'Kasur, Lemari, Kamar Mandi Luar', 'tersedia'),
(2, 'B6', 800000, 'Kasur, Lemari, Meja, Kamar Mandi Dalam', 'tersedia');
