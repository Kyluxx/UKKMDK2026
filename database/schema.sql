-- ============================================================
--  SMART PARKING PRO — Database Schema
--  UKK RPL 2025/2026
-- ============================================================
--  Import: mysql -u root -p multilevel-parking < schema.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS multilevel-parking
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE multilevel-parking;

-- ─────────────────────────────────────────
--  Tabel: users
--  Menyimpan akun login petugas & admin
-- ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS users (
  id         INT          NOT NULL AUTO_INCREMENT,
  username   VARCHAR(50)  NOT NULL UNIQUE,
  password   VARCHAR(255) NOT NULL COMMENT 'bcrypt hash',
  role       ENUM('admin','petugas') NOT NULL DEFAULT 'petugas',
  nama       VARCHAR(100) NOT NULL,
  created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  INDEX idx_username (username)
) ENGINE=InnoDB;

-- ─────────────────────────────────────────
--  Tabel: kendaraan
--  Daftar kartu RFID yang diizinkan parkir
-- ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS kendaraan (
  id         INT          NOT NULL AUTO_INCREMENT,
  card_id    VARCHAR(20)  NOT NULL UNIQUE,
  jenis      ENUM('motor','mobil') NOT NULL DEFAULT 'motor',
  pemilik    VARCHAR(100) NOT NULL,
  created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  INDEX idx_card_id (card_id)
) ENGINE=InnoDB;

-- ─────────────────────────────────────────
--  Tabel: tarif
--  Tarif per jam berdasarkan jenis kendaraan
-- ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS tarif (
  id           INT          NOT NULL AUTO_INCREMENT,
  jenis        ENUM('motor','mobil') NOT NULL UNIQUE,
  harga_per_jam INT         NOT NULL DEFAULT 2000,
  updated_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB;

-- ─────────────────────────────────────────
--  Tabel: kapasitas
--  Batas maksimum kendaraan per jenis
-- ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS kapasitas (
  id            INT  NOT NULL AUTO_INCREMENT,
  jenis         ENUM('motor','mobil') NOT NULL UNIQUE,
  max_kapasitas INT  NOT NULL DEFAULT 20,
  PRIMARY KEY (id)
) ENGINE=InnoDB;

-- ─────────────────────────────────────────
--  Tabel: transaksi
--  Data parkir per kendaraan per sesi
-- ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS transaksi (
  id            INT          NOT NULL AUTO_INCREMENT,
  card_id       VARCHAR(20)  NOT NULL,
  jenis         ENUM('motor','mobil') NOT NULL DEFAULT 'motor',
  checkin_time  DATETIME     NOT NULL,
  checkout_time DATETIME     NULL DEFAULT NULL,
  duration      INT          NULL DEFAULT NULL COMMENT 'durasi dalam menit',
  fee           INT          NULL DEFAULT NULL COMMENT 'biaya dalam rupiah',
  status        ENUM('IN','OUT','DONE') NOT NULL DEFAULT 'IN',
  approved_by   INT          NULL DEFAULT NULL COMMENT 'FK users.id',
  PRIMARY KEY (id),
  INDEX idx_card_status  (card_id, status),
  INDEX idx_status       (status),
  INDEX idx_checkin_time (checkin_time),
  FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ─────────────────────────────────────────
--  Seed Data
-- ─────────────────────────────────────────

-- Tarif awal
INSERT INTO tarif (jenis, harga_per_jam) VALUES
  ('motor', 2000),
  ('mobil', 4000)
ON DUPLICATE KEY UPDATE jenis = jenis;

-- Kapasitas awal
INSERT INTO kapasitas (jenis, max_kapasitas) VALUES
  ('motor', 30),
  ('mobil', 10)
ON DUPLICATE KEY UPDATE jenis = jenis;

-- User default:
--   admin    / admin123
--   petugas  / petugas123
-- Password di-hash dengan bcrypt (cost=10)
INSERT INTO users (username, password, role, nama) VALUES
  ('admin',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin',   'Administrator'),
  ('petugas', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'petugas', 'Petugas Parkir')
ON DUPLICATE KEY UPDATE username = username;
-- NOTE: password hash di atas adalah "password" — ganti setelah pertama login

-- Kendaraan contoh
INSERT INTO kendaraan (card_id, jenis, pemilik) VALUES
  ('A1B2C3D4', 'motor', 'Budi Santoso'),
  ('E5F6A7B8', 'mobil', 'Siti Rahayu'),
  ('C9D0E1F2', 'motor', 'Joko Widodo')
ON DUPLICATE KEY UPDATE card_id = card_id;

-- Transaksi dummy
INSERT INTO transaksi (card_id, jenis, checkin_time, checkout_time, duration, fee, status) VALUES
  ('A1B2C3D4', 'motor', NOW() - INTERVAL 2 HOUR, NOW() - INTERVAL 30 MINUTE, 90,  3000, 'DONE'),
  ('E5F6A7B8', 'mobil', NOW() - INTERVAL 1 HOUR, NULL, NULL, NULL, 'IN');
