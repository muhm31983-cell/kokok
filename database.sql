-- ============================================
-- DATABASE SCHEMA - SIAKAD SMKN 1 LEMAHABANG
-- Versi 2.0 - PHP/MySQL/Tailwind Migration
-- ============================================

-- Create Database
CREATE DATABASE IF NOT EXISTS siakad_smkn1
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE siakad_smkn1la;

-- ============================================
-- A. TABEL USERS
-- Menyimpan data login utama
-- ============================================
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL COMMENT 'Hashed with password_hash()',
    role ENUM('admin', 'guru', 'siswa', 'petugas') NOT NULL DEFAULT 'siswa',
    full_name VARCHAR(100) NOT NULL,
    foto VARCHAR(255) DEFAULT 'default.png',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- B. TABEL SISWA_DETAILS
-- Detail khusus siswa (One-to-One dengan users)
-- ============================================
CREATE TABLE IF NOT EXISTS siswa_details (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    nis VARCHAR(20) NOT NULL,
    kelas VARCHAR(20) NOT NULL COMMENT 'e.g., XII RPL 1',
    kompetensi_keahlian VARCHAR(100) NOT NULL,
    email VARCHAR(100) NULL,
    hp VARCHAR(20) NULL,
    alamat TEXT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- C. TABEL MAPEL (Mata Pelajaran)
-- Menyimpan data mata pelajaran dan jadwal
-- ============================================
CREATE TABLE IF NOT EXISTS mapel (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nama_mapel VARCHAR(100) NOT NULL,
    guru_id INT NOT NULL COMMENT 'Guru yang mengajar',
    hari VARCHAR(20) NOT NULL,
    jam_mulai TIME NOT NULL,
    jam_selesai TIME NOT NULL,
    FOREIGN KEY (guru_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- D. TABEL NILAI
-- Menyimpan nilai siswa per mata pelajaran
-- ============================================
CREATE TABLE IF NOT EXISTS nilai (
    id INT PRIMARY KEY AUTO_INCREMENT,
    siswa_id INT NOT NULL,
    mapel_id INT NOT NULL,
    nilai_pengetahuan INT NULL CHECK (nilai_pengetahuan >= 0 AND nilai_pengetahuan <= 100),
    nilai_keterampilan INT NULL CHECK (nilai_keterampilan >= 0 AND nilai_keterampilan <= 100),
    semester ENUM('Ganjil', 'Genap') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (siswa_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (mapel_id) REFERENCES mapel(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- E. TABEL ABSENSI
-- Menyimpan data kehadiran siswa (via QR Scan)
-- ============================================
CREATE TABLE IF NOT EXISTS absensi (
    id INT PRIMARY KEY AUTO_INCREMENT,
    siswa_id INT NOT NULL,
    waktu_scan DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status ENUM('Hadir', 'Terlambat') NOT NULL DEFAULT 'Hadir',
    FOREIGN KEY (siswa_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- SAMPLE DATA (Optional - untuk testing)
-- Password default: 123456
-- Hash: password_hash('123456', PASSWORD_DEFAULT)
-- ============================================

-- Admin User
INSERT INTO users (username, password, role, full_name) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'Administrator'),
('guru1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'guru', 'Budi Santoso, S.Pd'),
('guru2', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'guru', 'Siti Aminah, S.Kom'),
('siswa1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'siswa', 'Ahmad Rizki'),
('siswa2', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'siswa', 'Dewi Lestari'),
('petugas', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'petugas', 'Satpam Sekolah');

-- Siswa Details
INSERT INTO siswa_details (user_id, nis, kelas, kompetensi_keahlian, email, hp, alamat) VALUES
(4, '2024001', 'XII RPL 1', 'Rekayasa Perangkat Lunak', 'ahmad@email.com', '081234567890', 'Jl. Merdeka No. 123, Lemahabang'),
(5, '2024002', 'XII RPL 1', 'Rekayasa Perangkat Lunak', 'dewi@email.com', '081234567891', 'Jl. Sudirman No. 456, Lemahabang');

-- Mapel (Mata Pelajaran)
INSERT INTO mapel (nama_mapel, guru_id, hari, jam_mulai, jam_selesai) VALUES
('Pemrograman Web', 2, 'Senin', '07:00:00', '09:30:00'),
('Basis Data', 3, 'Senin', '10:00:00', '12:00:00'),
('Pemrograman Berorientasi Objek', 2, 'Selasa', '07:00:00', '09:30:00'),
('Produk Kreatif & Kewirausahaan', 3, 'Rabu', '07:00:00', '09:30:00'),
('Matematika', 2, 'Kamis', '07:00:00', '08:30:00');

-- Nilai
INSERT INTO nilai (siswa_id, mapel_id, nilai_pengetahuan, nilai_keterampilan, semester) VALUES
(4, 1, 85, 88, 'Ganjil'),
(4, 2, 90, 87, 'Ganjil'),
(4, 3, 82, 85, 'Ganjil'),
(5, 1, 88, 90, 'Ganjil'),
(5, 2, 85, 82, 'Ganjil');

-- Absensi
INSERT INTO absensi (siswa_id, waktu_scan, status) VALUES
(4, NOW(), 'Hadir'),
(5, NOW(), 'Hadir');
