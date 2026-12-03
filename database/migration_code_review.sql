-- Migrasi untuk perbaikan hasil code review
-- Jalankan sekali pada database pos_minimart yang sudah ada:
--   mysql -u root pos_minimart < database/migration_code_review.sql

USE pos_minimart;

-- 1. Metode pembayaran pada transaksi penjualan (sebelumnya dipilih di UI
--    tetapi tidak pernah disimpan).
ALTER TABLE penjualan
    ADD COLUMN IF NOT EXISTS metode_pembayaran VARCHAR(50) NULL AFTER note;

-- 2. Status "rejected" dan alasan penolakan pada pembelian.
ALTER TABLE pembelian
    MODIFY COLUMN status ENUM('pending', 'completed', 'rejected') DEFAULT 'pending';

ALTER TABLE pembelian
    ADD COLUMN IF NOT EXISTS alasan_tolak TEXT NULL AFTER status;

-- 3. Tabel yang dirujuk kode tetapi belum ada di schema lama.
CREATE TABLE IF NOT EXISTS payment (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_payment VARCHAR(100) NOT NULL,
    alamat TEXT,
    telepon VARCHAR(20),
    email VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS mahasiswa (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    nim VARCHAR(30) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 4. Audit penyesuaian stok (sebelumnya alasan menimpa kolom deskripsi barang).
CREATE TABLE IF NOT EXISTS penyesuaian_stok (
    id INT AUTO_INCREMENT PRIMARY KEY,
    barang_id INT,
    user_id INT,
    perubahan INT NOT NULL,
    alasan TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (barang_id) REFERENCES barang(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);
