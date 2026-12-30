-- CREATE DATABASE IF NOT EXISTS temubalik CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- USE temubalik;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  nim VARCHAR(30) NULL UNIQUE,
  email VARCHAR(120) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('mahasiswa','admin') NOT NULL DEFAULT 'mahasiswa',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama_kategori VARCHAR(80) NOT NULL UNIQUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE reports (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  category_id INT UNSIGNED NOT NULL,
  jenis ENUM('hilang','ditemukan') NOT NULL,
  judul VARCHAR(150) NOT NULL,
  deskripsi TEXT NOT NULL,
  lokasi VARCHAR(150) NOT NULL,
  tanggal_kejadian DATE NOT NULL,
  foto VARCHAR(255) NULL,
  status ENUM('menunggu','terverifikasi','ditolak','diklaim','selesai') NOT NULL DEFAULT 'menunggu',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_reports_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
  CONSTRAINT fk_reports_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
  INDEX idx_reports_search (jenis, status, tanggal_kejadian)
) ENGINE=InnoDB;

CREATE TABLE claims (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  report_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  pesan TEXT NOT NULL,
  bukti_kepemilikan TEXT NULL,
  status ENUM('menunggu','disetujui','ditolak') NOT NULL DEFAULT 'menunggu',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_claims_report FOREIGN KEY (report_id) REFERENCES reports(id) ON DELETE RESTRICT,
  CONSTRAINT fk_claims_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
  INDEX idx_claims_status (status)
) ENGINE=InnoDB;

CREATE TABLE claim_updates (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  claim_id INT UNSIGNED NOT NULL,
  admin_id INT UNSIGNED NOT NULL,
  status ENUM('menunggu','disetujui','ditolak') NOT NULL,
  catatan VARCHAR(500) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_updates_claim FOREIGN KEY (claim_id) REFERENCES claims(id) ON DELETE CASCADE,
  CONSTRAINT fk_updates_admin FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

INSERT INTO categories (nama_kategori) VALUES
('Elektronik'),('Dokumen & Kartu'),('Aksesori'),('Barang Pribadi'),('Lainnya');

-- Password demo untuk kedua akun: password
-- Ganti password setelah login pertama kali.
INSERT INTO users (nama,nim,email,password,role) VALUES
('Administrator TemuBalik',NULL,'admin@temubalik.test',
 '$2y$10$FGAqj2C/hk/0dodP7eGR2.LALZYCQ0fvNVud99nJ9ZviVMJb9hgpq', 'admin'),
('Mahasiswa Demo','20260001','mahasiswa@temubalik.test',
 '$2y$10$FGAqj2C/hk/0dodP7eGR2.LALZYCQ0fvNVud99nJ9ZviVMJb9hgpq', 'mahasiswa');
