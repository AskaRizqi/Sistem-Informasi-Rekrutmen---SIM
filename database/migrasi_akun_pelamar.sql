-- ============================================================
--  MIGRASI: akun login pelamar (portal pantau status)
--  Jalankan sekali di phpMyAdmin (tab SQL) pada database db_rekrutmen yang SUDAH ada.
--  Aman dijalankan ulang. Untuk instalasi baru cukup import db_rekrutmen.sql.
-- ============================================================
USE db_rekrutmen;

-- Akun login pelamar (terpisah dari tabel users milik admin). Login memakai email pelamar.
CREATE TABLE IF NOT EXISTS akun_pelamar (
  id_akun         INT AUTO_INCREMENT PRIMARY KEY,
  id_pelamar      INT NOT NULL UNIQUE,
  password_hash   VARCHAR(255) NOT NULL,
  gagal_login     TINYINT UNSIGNED NOT NULL DEFAULT 0,
  terkunci_sampai DATETIME NULL,
  dibuat_pada     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  terakhir_login  DATETIME NULL,
  CONSTRAINT fk_akun_pelamar FOREIGN KEY (id_pelamar) REFERENCES pelamar(id_pelamar) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Akun contoh untuk uji coba: andini.pratiwi@example.com / pelamar123 (hapus/ganti sebelum dipakai sungguhan)
INSERT IGNORE INTO akun_pelamar (id_pelamar, password_hash)
SELECT id_pelamar, '$2y$10$6nTboG4kNrGV1gqYvxN1aewv71lULYB6xObt2f9y3VJp2OuTk7ySm' FROM pelamar WHERE email = 'andini.pratiwi@example.com';
