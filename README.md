# SI Rekrutmen Karyawan

Tugas kelompok UTS - Komputer Aplikasi Manajemen V.
Teknologi: PHP Native, MySQL (mysqli + prepared statement), Bootstrap 5.

## Cara menjalankan (XAMPP)

1. Salin folder `rekrutmen` ke `C:\xampp\htdocs\`.
2. Nyalakan **Apache** dan **MySQL** di XAMPP Control Panel.
3. Buka phpMyAdmin, tab **Import**, pilih `database/db_rekrutmen.sql`, klik **Go**.
4. Buka `http://localhost/rekrutmen/buat_admin.php` **sekali saja** untuk membuat akun admin, lalu **hapus file `buat_admin.php`**.
5. Buka `http://localhost/rekrutmen/` dan masuk dengan `admin` / `admin123`.

Catatan:
- Kalau folder diberi nama lain, ubah `BASE_URL` di `config/app.php`.
- Kalau MySQL memakai password, ubah di `config/koneksi.php`.
- Perlu internet saat menjalankan karena Bootstrap dimuat dari CDN.

## Fitur tambahan: dokumen, wawancara, rekomendasi, email

**Sudah pernah import database sebelumnya?** Jalankan `database/migrasi_fitur_dokumen_wawancara_email.sql`
di phpMyAdmin (tab SQL) agar data lama tetap ada. Instalasi baru cukup import `db_rekrutmen.sql`.

1. **Upload dokumen (halaman pelamar, `lamar.php`)**: CV (wajib), portofolio (file dan/atau link), ijazah/transkrip,
   KTP, sertifikat, dan dokumen lain. Format PDF/DOC/DOCX/JPG/PNG/ZIP, maks. 5 MB per berkas.
   Isi berkas dicek (bukan hanya ekstensinya). File disimpan di `storage/dokumen/` dengan nama acak, metadata di
   tabel `dokumen_pelamar`. Folder itu tidak bisa dibuka langsung dari browser; admin mengunduh lewat `dokumen/unduh.php`.
2. **Dokumen Pelamar (admin)**: menu Transaksi > Dokumen Pelamar (cari, filter jenis, lihat/unduh/hapus).
   Admin juga bisa menambah dokumen dari halaman **Detail** lamaran.
3. **Wawancara & Rekomendasi (admin)**: menu Transaksi > Wawancara & Rekomendasi. Admin mengisi tanggal, pewawancara,
   jenis, 4 penilaian (1-5: komunikasi, kompetensi, pengalaman, sikap) dan catatan.
   Skor total = rata-rata x 20. **Skor >= 70 = Direkomendasikan diterima**, di bawah itu = Tidak Direkomendasikan
   (ubah `BATAS_REKOMENDASI` di `config/wawancara_helper.php`). Jika ada beberapa wawancara, dipakai rata-ratanya.
   Rekomendasi hanya saran: keputusan akhir (Diterima/Ditolak) ditetapkan admin di halaman **Detail** lamaran.
4. **Email hasil (Laporan > Hasil Seleksi & Email)**: tiap pelamar punya tombol **Kirim Email**. Tombol aktif
   setelah keputusan Diterima/Ditolak; isi email menyesuaikan keputusan. Riwayat pengiriman tersimpan di `log_email`.

### Pengaturan email (`config/mail.php`)

- `driver => 'log'` (bawaan): **simulasi**, email tidak dikirim, hanya disimpan sebagai `.eml` di `storage/email_log/`.
- `driver => 'smtp'`: kirim sungguhan. Untuk Gmail: host `smtp.gmail.com`, port `587`, enkripsi `tls`,
  username = alamat Gmail, password = *App Password* (butuh verifikasi 2 langkah). Isi juga `perusahaan` dan `dari_nama`.
- `driver => 'mail'`: memakai `mail()` PHP (di XAMPP perlu sendmail dikonfigurasi, umumnya lebih sulit).

Catatan: batas upload PHP (`upload_max_filesize`, `post_max_size` di `php.ini`) harus cukup untuk beberapa berkas
sekaligus; bawaan XAMPP (2 MB / 8 MB) membuat berkas di atas 2 MB ditolak dengan pesan ukuran melebihi batas server.

## Akun pelamar (portal pantau status)

**Sudah punya database sebelumnya?** Jalankan `database/migrasi_akun_pelamar.sql` di phpMyAdmin (aman diulang).
Instalasi baru cukup import `db_rekrutmen.sql`. Akun contoh: `andini.pratiwi@example.com` / `pelamar123`
(hapus atau ganti sebelum dipakai sungguhan).

- **Daftar / masuk:** `akun/daftar.php`, `akun/masuk.php` (login pakai email + password, disimpan sebagai hash di tabel `akun_pelamar`).
  Akun pelamar terpisah dari akun admin: sesi pelamar tidak bisa membuka halaman admin.
- **Melamar wajib login:** halaman `lamar.php` tetap publik untuk melihat lowongan, tetapi formulirnya hanya muncul setelah login.
  Identitas (nama, email, HP) diambil dari akun, jadi tidak perlu diisi ulang.
- **Lamaran Saya** (`akun/index.php`): tiap lamaran menampilkan tahapan seleksi, posisi saat ini, dokumen yang diunggah, dan hasil akhir.
  Pelamar hanya bisa membuka lamaran dan dokumennya sendiri. **Nilai, rekomendasi, dan catatan wawancara tidak pernah ditampilkan ke pelamar.**
- **Hasil akhir tampil setelah email hasil terkirim.** Selama email belum dikirim dari Laporan > Hasil Seleksi & Email,
  pelamar tetap melihat status "Sedang diproses". Ubah `TAMPIL_HASIL_SETELAH_EMAIL` di `config/akun_helper.php` ke `false`
  jika hasil ingin langsung tampil saat keputusan ditetapkan. (Di mode email simulasi, email dianggap terkirim.)
- **Keamanan:** akun dikunci 10 menit setelah 5 kali salah password; password minimal 8 karakter; semua form memakai token CSRF.
- **Lupa password / pelamar lama:** pelamar yang tercatat sebelum fitur ini tidak bisa mendaftar ulang dengan emailnya (agar akunnya
  tidak bisa diambil orang lain). Admin membuatkan akun atau mereset password dari halaman **Detail** lamaran (tombol *Buat Akun* / *Reset Password*);
  password sementara tampil sekali, sampaikan ke pelamar lalu minta menggantinya di menu Password.

## Yang perlu diisi kelompok

- `config/anggota.php`: nama, NIM, dan peran anggota (tampil di footer).
- `config/app.php`: `NAMA_KELOMPOK`.

## Struktur database (db_rekrutmen)

| Tabel | Jenis | Relasi |
|---|---|---|
| departemen | master | - |
| jabatan | master | jabatan.id_departemen -> departemen |
| tahapan_seleksi | master | - |
| pelamar | master | - |
| lowongan | master | lowongan.id_jabatan -> jabatan |
| lamaran | transaksi | -> lowongan, pelamar, tahapan_seleksi |
| dokumen_pelamar | transaksi | -> lamaran (hapus lamaran = dokumen ikut terhapus) |
| wawancara | transaksi | -> lamaran (CASCADE) |
| log_email | log | -> lamaran (CASCADE) |
| akun_pelamar | akun | -> pelamar (CASCADE), login portal pelamar |
| users | login | - |

## Struktur folder

```
rekrutmen/
├── dashboard.php, login.php, proses_login.php, logout.php, buat_admin.php
├── config/      app.php, koneksi.php, helpers.php, auth.php, anggota.php
├── layout/      header.php, sidebar.php, footer.php
├── departemen/ jabatan/ lowongan/ pelamar/ tahapan/
│     index.php (tampil + cari), tambah.php, proses_tambah.php,
│     edit.php, proses_edit.php, hapus.php, _form.php
├── transaksi/lamaran/  index.php, detail.php (dokumen + wawancara + keputusan), CRUD lamaran
├── akun/        portal pelamar: daftar, masuk, index (Lamaran Saya), lamaran, unduh, ganti_password
├── dokumen/     index.php, unduh.php, hapus.php, proses_upload.php
├── wawancara/   index.php, tambah/edit (+proses), hapus.php, keputusan.php, _form.php
├── laporan/     lamaran_per_lowongan.php, rekap_tahapan.php, hasil_seleksi.php, kirim_email.php
├── storage/     dokumen/ (berkas pelamar), email_log/ (hasil simulasi email) - jangan dihapus .htaccess-nya
├── assets/css/style.css
└── database/db_rekrutmen.sql
```

## Alur CRUD (sama untuk semua master)

- **Tampil + Cari**: `index.php` (GET `keyword` + `LIKE`)
- **Tambah**: `tambah.php` -> `proses_tambah.php` (INSERT)
- **Edit**: `edit.php?id=` (SELECT data lama) -> `proses_edit.php` (UPDATE ... WHERE)
- **Hapus**: tombol Hapus (konfirmasi) -> `hapus.php` (DELETE). Jika data masih dipakai tabel lain, MySQL menolak (foreign key) dan aplikasi menampilkan pesan.
- **Dropdown relasi**: `jabatan` memilih `departemen`, `lowongan` memilih `jabatan` (lihat `_form.php`).

## Checklist demo UTS

- [ ] Database dan tabel terbuka tanpa error; PK, FK, relationship dapat dijelaskan
- [ ] Login berhasil; akses `dashboard.php` tanpa login ditolak
- [ ] Dashboard tampil dengan header, sidebar, footer, dan informasi ringkas
- [ ] Sidebar mengarah ke modul yang benar
- [ ] Tiap master: tampil, tambah, edit, hapus, cari
- [ ] Coba hapus departemen yang sudah dipakai jabatan (pesan penolakan FK)
- [ ] Setiap anggota paham bagian yang dikerjakan
