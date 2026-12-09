-- ============================================================
--  MIGRASI: fitur upload dokumen, wawancara + rekomendasi, email hasil
--  Pakai file ini jika database db_rekrutmen SUDAH diimport sebelumnya
--  dan datanya ingin dipertahankan. Jalankan sekali di phpMyAdmin (tab SQL).
--  Untuk instalasi baru cukup import db_rekrutmen.sql.
-- ============================================================
USE db_rekrutmen;

ALTER TABLE lamaran ADD COLUMN IF NOT EXISTS link_portofolio VARCHAR(255) NULL;


-- Berkas yang diunggah pelamar (CV, portofolio, ijazah, KTP, sertifikat, dll).
-- File fisik disimpan di folder storage/dokumen, di tabel ini hanya metadatanya.
CREATE TABLE IF NOT EXISTS dokumen_pelamar (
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
CREATE TABLE IF NOT EXISTS wawancara (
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
CREATE TABLE IF NOT EXISTS log_email (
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
