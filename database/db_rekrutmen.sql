-- ============================================================
--  DATABASE : db_rekrutmen
--  Aplikasi : Sistem Informasi Rekrutmen Karyawan
--  Cara pakai: phpMyAdmin > tab Import > pilih file ini > Go
-- ============================================================
CREATE DATABASE IF NOT EXISTS db_rekrutmen
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_rekrutmen;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS akun_pelamar;
DROP TABLE IF EXISTS log_email;
DROP TABLE IF EXISTS wawancara;
DROP TABLE IF EXISTS dokumen_pelamar;
DROP TABLE IF EXISTS lamaran;
DROP TABLE IF EXISTS lowongan;
DROP TABLE IF EXISTS pelamar;
DROP TABLE IF EXISTS tahapan_seleksi;
DROP TABLE IF EXISTS jabatan;
DROP TABLE IF EXISTS departemen;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------- Tabel pengguna (login) ----------
CREATE TABLE users (
  id_user    INT AUTO_INCREMENT PRIMARY KEY,
  nama_user  VARCHAR(100) NOT NULL,
  username   VARCHAR(50)  NOT NULL UNIQUE,
  password   VARCHAR(255) NOT NULL,
  role       VARCHAR(30)  NOT NULL DEFAULT 'Admin',
  status     VARCHAR(20)  NOT NULL DEFAULT 'Aktif'
) ENGINE=InnoDB;

-- ---------- MASTER DATA ----------
CREATE TABLE departemen (
  id_departemen   INT AUTO_INCREMENT PRIMARY KEY,
  kode_departemen VARCHAR(20)  NOT NULL UNIQUE,
  nama_departemen VARCHAR(100) NOT NULL,
  status          VARCHAR(20)  NOT NULL DEFAULT 'Aktif'
) ENGINE=InnoDB;

CREATE TABLE jabatan (
  id_jabatan    INT AUTO_INCREMENT PRIMARY KEY,
  kode_jabatan  VARCHAR(20)  NOT NULL UNIQUE,
  nama_jabatan  VARCHAR(100) NOT NULL,
  id_departemen INT NOT NULL,
  status        VARCHAR(20)  NOT NULL DEFAULT 'Aktif',
  CONSTRAINT fk_jabatan_departemen
    FOREIGN KEY (id_departemen) REFERENCES departemen(id_departemen)
) ENGINE=InnoDB;

CREATE TABLE tahapan_seleksi (
  id_tahapan   INT AUTO_INCREMENT PRIMARY KEY,
  nama_tahapan VARCHAR(100) NOT NULL UNIQUE,
  urutan       INT NOT NULL,
  status       VARCHAR(20) NOT NULL DEFAULT 'Aktif'
) ENGINE=InnoDB;

CREATE TABLE pelamar (
  id_pelamar          INT AUTO_INCREMENT PRIMARY KEY,
  kode_pelamar        VARCHAR(20)  NOT NULL UNIQUE,
  nama_lengkap        VARCHAR(150) NOT NULL,
  email               VARCHAR(100) NOT NULL,
  no_hp               VARCHAR(20)  NOT NULL,
  pendidikan_terakhir VARCHAR(20)  NOT NULL,
  alamat              TEXT NULL,
  status              VARCHAR(20)  NOT NULL DEFAULT 'Aktif'
) ENGINE=InnoDB;

CREATE TABLE lowongan (
  id_lowongan       INT AUTO_INCREMENT PRIMARY KEY,
  kode_lowongan     VARCHAR(20)  NOT NULL UNIQUE,
  judul_lowongan    VARCHAR(150) NOT NULL,
  id_jabatan        INT NOT NULL,
  jumlah_dibutuhkan INT NOT NULL DEFAULT 1,
  tanggal_buka      DATE NOT NULL,
  tanggal_tutup     DATE NOT NULL,
  deskripsi         TEXT NULL,
  status            VARCHAR(20) NOT NULL DEFAULT 'Buka',
  CONSTRAINT fk_lowongan_jabatan
    FOREIGN KEY (id_jabatan) REFERENCES jabatan(id_jabatan)
) ENGINE=InnoDB;

-- ---------- TRANSAKSI ----------
CREATE TABLE lamaran (
  id_lamaran      INT AUTO_INCREMENT PRIMARY KEY,
  id_lowongan     INT NOT NULL,
  id_pelamar      INT NOT NULL,
  id_tahapan      INT NOT NULL,
  tanggal_lamaran DATE NOT NULL,
  status_lamaran  VARCHAR(20) NOT NULL DEFAULT 'Proses',
  link_portofolio VARCHAR(255) NULL,
  UNIQUE KEY uq_lowongan_pelamar (id_lowongan, id_pelamar),
  CONSTRAINT fk_lamaran_lowongan FOREIGN KEY (id_lowongan) REFERENCES lowongan(id_lowongan),
  CONSTRAINT fk_lamaran_pelamar  FOREIGN KEY (id_pelamar)  REFERENCES pelamar(id_pelamar),
  CONSTRAINT fk_lamaran_tahapan  FOREIGN KEY (id_tahapan)  REFERENCES tahapan_seleksi(id_tahapan)
) ENGINE=InnoDB;

-- Berkas yang diunggah pelamar (CV, portofolio, ijazah, KTP, sertifikat, dll).
-- File fisik disimpan di folder storage/dokumen, di tabel ini hanya metadatanya.
CREATE TABLE dokumen_pelamar (
  id_dokumen     INT AUTO_INCREMENT PRIMARY KEY,
  id_lamaran     INT NOT NULL,
  jenis_dokumen  VARCHAR(30)  NOT NULL,
  nama_asli      VARCHAR(255) NOT NULL,
  nama_file      VARCHAR(100) NOT NULL UNIQUE,
  tipe_mime      VARCHAR(100) NOT NULL,
  ukuran         INT NOT NULL,
  tanggal_upload DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_dokumen_lamaran FOREIGN KEY (id_lamaran) REFERENCES lamaran(id_lamaran) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Hasil wawancara. Skor tiap kriteria 1-5; skor_total 0-100; rekomendasi dihitung aplikasi.
CREATE TABLE wawancara (
  id_wawancara      INT AUTO_INCREMENT PRIMARY KEY,
  id_lamaran        INT NOT NULL,
  tanggal_wawancara DATE NOT NULL,
  pewawancara       VARCHAR(100) NOT NULL,
  jenis_wawancara   VARCHAR(30)  NOT NULL DEFAULT 'HR',
  skor_komunikasi   TINYINT NOT NULL,
  skor_kompetensi   TINYINT NOT NULL,
  skor_pengalaman   TINYINT NOT NULL,
  skor_sikap        TINYINT NOT NULL,
  skor_total        TINYINT UNSIGNED NOT NULL,
  rekomendasi       VARCHAR(30) NOT NULL,
  catatan           TEXT NULL,
  dibuat_pada       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_wawancara_lamaran FOREIGN KEY (id_lamaran) REFERENCES lamaran(id_lamaran) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Riwayat email pemberitahuan hasil seleksi.
CREATE TABLE log_email (
  id_log       INT AUTO_INCREMENT PRIMARY KEY,
  id_lamaran   INT NOT NULL,
  jenis_email  VARCHAR(20)  NOT NULL,
  email_tujuan VARCHAR(100) NOT NULL,
  subjek       VARCHAR(200) NOT NULL,
  status_kirim VARCHAR(20)  NOT NULL,
  keterangan   VARCHAR(255) NULL,
  waktu_kirim  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_logemail_lamaran FOREIGN KEY (id_lamaran) REFERENCES lamaran(id_lamaran) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Akun login pelamar (terpisah dari tabel users milik admin). Login memakai email pelamar.
CREATE TABLE akun_pelamar (
  id_akun         INT AUTO_INCREMENT PRIMARY KEY,
  id_pelamar      INT NOT NULL UNIQUE,
  password_hash   VARCHAR(255) NOT NULL,
  gagal_login     TINYINT UNSIGNED NOT NULL DEFAULT 0,
  terkunci_sampai DATETIME NULL,
  dibuat_pada     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  terakhir_login  DATETIME NULL,
  CONSTRAINT fk_akun_pelamar FOREIGN KEY (id_pelamar) REFERENCES pelamar(id_pelamar) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
--  DATA CONTOH (untuk demonstrasi)
--  Akun admin dibuat lewat buat_admin.php (lihat README)
-- ============================================================
INSERT INTO departemen (id_departemen, kode_departemen, nama_departemen, status) VALUES
(1, 'D001', 'Human Resource', 'Aktif'),
(2, 'D002', 'Marketing', 'Aktif'),
(3, 'D003', 'Finance', 'Aktif'),
(4, 'D004', 'Information Technology', 'Aktif'),
(5, 'D005', 'Operasional', 'Aktif');

INSERT INTO jabatan (id_jabatan, kode_jabatan, nama_jabatan, id_departemen, status) VALUES
(1, 'J001', 'HR Staff', 1, 'Aktif'),
(2, 'J002', 'Recruitment Specialist', 1, 'Aktif'),
(3, 'J003', 'Marketing Executive', 2, 'Aktif'),
(4, 'J004', 'Digital Marketing Specialist', 2, 'Aktif'),
(5, 'J005', 'Accounting Staff', 3, 'Aktif'),
(6, 'J006', 'Web Developer', 4, 'Aktif'),
(7, 'J007', 'Network Administrator', 4, 'Aktif'),
(8, 'J008', 'Supervisor Operasional', 5, 'Aktif');

INSERT INTO tahapan_seleksi (id_tahapan, nama_tahapan, urutan, status) VALUES
(1, 'Seleksi Administrasi', 1, 'Aktif'),
(2, 'Tes Tertulis', 2, 'Aktif'),
(3, 'Wawancara HR', 3, 'Aktif'),
(4, 'Wawancara User', 4, 'Aktif'),
(5, 'Penawaran Kerja', 5, 'Aktif');

INSERT INTO pelamar (id_pelamar, kode_pelamar, nama_lengkap, email, no_hp, pendidikan_terakhir, alamat, status) VALUES
(1,  'P001', 'Andini Pratiwi',   'andini.pratiwi@example.com',  '081234560001', 'S1',     'Jl. Dago No. 12, Bandung', 'Aktif'),
(2,  'P002', 'Budi Santoso',     'budi.santoso@example.com',    '081234560002', 'S1',     'Jl. Cihampelas No. 45, Bandung', 'Aktif'),
(3,  'P003', 'Citra Lestari',    'citra.lestari@example.com',   '081234560003', 'S1',     'Jl. Buah Batu No. 8, Bandung', 'Aktif'),
(4,  'P004', 'Dimas Aditya',     'dimas.aditya@example.com',    '081234560004', 'D3',     'Jl. Setiabudi No. 30, Bandung', 'Aktif'),
(5,  'P005', 'Eka Wulandari',    'eka.wulandari@example.com',   '081234560005', 'S1',     'Jl. Soekarno-Hatta No. 101, Bandung', 'Aktif'),
(6,  'P006', 'Fajar Ramadhan',   'fajar.ramadhan@example.com',  '081234560006', 'SMA/SMK','Jl. Antapani No. 5, Bandung', 'Aktif'),
(7,  'P007', 'Gita Permata',     'gita.permata@example.com',    '081234560007', 'S1',     'Jl. Pasteur No. 22, Bandung', 'Aktif'),
(8,  'P008', 'Hendra Kusuma',    'hendra.kusuma@example.com',   '081234560008', 'S2',     'Jl. Riau No. 17, Bandung', 'Aktif'),
(9,  'P009', 'Intan Maharani',   'intan.maharani@example.com',  '081234560009', 'D3',     'Jl. Kiaracondong No. 64, Bandung', 'Aktif'),
(10, 'P010', 'Joko Susilo',      'joko.susilo@example.com',     '081234560010', 'S1',     'Jl. Gatot Subroto No. 9, Bandung', 'Nonaktif');

INSERT INTO lowongan (id_lowongan, kode_lowongan, judul_lowongan, id_jabatan, jumlah_dibutuhkan, tanggal_buka, tanggal_tutup, deskripsi, status) VALUES
(1, 'LWG001', 'Recruitment Specialist',          2, 2, '2026-11-01', '2026-12-15', 'Mengelola proses sourcing dan seleksi kandidat.', 'Buka'),
(2, 'LWG002', 'Digital Marketing Specialist',    4, 1, '2026-11-01', '2026-12-10', 'Mengelola kampanye digital dan konten media sosial.', 'Buka'),
(3, 'LWG003', 'Accounting Staff',                5, 2, '2026-11-05', '2026-12-20', 'Menyusun pencatatan dan laporan keuangan bulanan.', 'Buka'),
(4, 'LWG004', 'Web Developer',                   6, 3, '2026-11-08', '2026-12-31', 'Mengembangkan dan memelihara aplikasi web perusahaan.', 'Buka'),
(5, 'LWG005', 'Supervisor Operasional',          8, 1, '2026-10-01', '2026-11-10', 'Mengawasi kegiatan operasional harian.', 'Tutup');

INSERT INTO lamaran (id_lowongan, id_pelamar, id_tahapan, tanggal_lamaran, status_lamaran) VALUES
(1, 1, 3, '2026-11-03', 'Proses'),
(1, 2, 1, '2026-11-04', 'Proses'),
(1, 3, 5, '2026-11-02', 'Diterima'),
(2, 4, 2, '2026-11-05', 'Proses'),
(2, 5, 1, '2026-11-06', 'Proses'),
(2, 6, 1, '2026-11-06', 'Ditolak'),
(3, 7, 4, '2026-11-09', 'Proses'),
(3, 8, 2, '2026-11-10', 'Proses'),
(4, 1, 2, '2026-11-12', 'Proses'),
(4, 9, 3, '2026-11-13', 'Proses'),
(4, 8, 1, '2026-11-14', 'Proses'),
(5, 2, 5, '2026-10-05', 'Diterima'),
(5, 6, 4, '2026-10-07', 'Ditolak');

-- Akun contoh untuk uji coba: andini.pratiwi@example.com / pelamar123 (hapus/ganti sebelum dipakai sungguhan)
INSERT INTO akun_pelamar (id_pelamar, password_hash)
SELECT id_pelamar, '$2y$10$6nTboG4kNrGV1gqYvxN1aewv71lULYB6xObt2f9y3VJp2OuTk7ySm' FROM pelamar WHERE email = 'andini.pratiwi@example.com';
