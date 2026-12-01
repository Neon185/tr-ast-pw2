-- =============================================
-- Tabel Users untuk Autentikasi Login KosKu
-- =============================================

USE kos_db;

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
