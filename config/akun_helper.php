<?php
// Akun login PELAMAR (portal "Lamaran Saya"). Terpisah dari login admin (tabel users).
// Sesi pelamar memakai kunci $_SESSION['pelamar_id'] sehingga tidak pernah dianggap sebagai admin.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/lamaran_helper.php';
require_once __DIR__ . '/dokumen_helper.php';

const PASSWORD_MIN = 8;
const AKUN_MAKS_GAGAL = 5;     // salah password berturut-turut sebelum akun dikunci sementara
const AKUN_KUNCI_MENIT = 10;

// true  = hasil akhir (Diterima/Ditolak) baru tampil ke pelamar setelah email hasilnya terkirim,
//         supaya pelamar tidak melihat keputusan sebelum diumumkan resmi oleh HR.
// false = hasil langsung tampil begitu admin menetapkan keputusan.
const TAMPIL_HASIL_SETELAH_EMAIL = true;

// Dipakai di halaman portal: pastikan pelamar sudah login; kembalikan data pelamarnya.
function wajib_login_pelamar($koneksi)
{
    $id = (int) ($_SESSION['pelamar_id'] ?? 0);
    if ($id > 0) {
        $stmt = mysqli_prepare($koneksi,
            "SELECT id_pelamar, kode_pelamar, nama_lengkap, email, no_hp, pendidikan_terakhir, alamat
             FROM pelamar WHERE id_pelamar = ? AND status = 'Aktif'");
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        $p = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        if ($p) {
            return $p;
        }
    }
    unset($_SESSION['pelamar_id']);
    redirect('akun/masuk.php');
}

// Data pelamar yang sedang login, atau null (untuk halaman publik seperti lamar.php)
function pelamar_login($koneksi)
{
    $id = (int) ($_SESSION['pelamar_id'] ?? 0);
    if ($id <= 0) {
        return null;
    }
    $stmt = mysqli_prepare($koneksi,
        "SELECT id_pelamar, kode_pelamar, nama_lengkap, email, no_hp, pendidikan_terakhir, alamat
         FROM pelamar WHERE id_pelamar = ? AND status = 'Aktif'");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    return mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) ?: null;
}

function validasi_password($pw, $konfirmasi)
{
    $error = [];
    if (mb_strlen($pw) < PASSWORD_MIN) {
        $error[] = 'Password minimal ' . PASSWORD_MIN . ' karakter.';
    } elseif (strlen($pw) > 72) {
        $error[] = 'Password maksimal 72 karakter.';
    }
    if ($pw !== $konfirmasi) {
        $error[] = 'Konfirmasi password tidak sama.';
    }
    return $error;
}

// Buat akun baru, atau ganti password akun yang sudah ada (sekaligus membuka kunci).
function simpan_akun($koneksi, $id_pelamar, $password)
{
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = mysqli_prepare($koneksi,
        "INSERT INTO akun_pelamar (id_pelamar, password_hash) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash), gagal_login = 0, terkunci_sampai = NULL");
    mysqli_stmt_bind_param($stmt, 'is', $id_pelamar, $hash);
    mysqli_stmt_execute($stmt);
}

// Password acak yang mudah dibaca (tanpa huruf/angka yang mirip: 0 O 1 l I)
function password_acak($panjang = 10)
{
    $huruf = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $hasil = '';
    for ($i = 0; $i < $panjang; $i++) {
        $hasil .= $huruf[random_int(0, strlen($huruf) - 1)];
    }
    return $hasil;
}

// Apakah hasil akhir lamaran boleh ditampilkan ke pelamar?
function hasil_boleh_tampil($koneksi, $id_lamaran, $status)
{
    if (!in_array($status, ['Diterima', 'Ditolak'], true)) {
        return false;
    }
    if (!TAMPIL_HASIL_SETELAH_EMAIL) {
        return true;
    }
    $stmt = mysqli_prepare($koneksi,
        "SELECT 1 FROM log_email WHERE id_lamaran = ? AND jenis_email = ? AND status_kirim = 'Terkirim' LIMIT 1");
    mysqli_stmt_bind_param($stmt, 'is', $id_lamaran, $status);
    mysqli_stmt_execute($stmt);
    return (bool) mysqli_fetch_row(mysqli_stmt_get_result($stmt));
}

// Daftar tahapan aktif berurutan
function daftar_tahapan($koneksi)
{
    $q = mysqli_query($koneksi,
        "SELECT id_tahapan, nama_tahapan, urutan FROM tahapan_seleksi WHERE status = 'Aktif' ORDER BY urutan");
    return mysqli_fetch_all($q, MYSQLI_ASSOC);
}

// Menyusun status lamaran yang AMAN ditampilkan ke pelamar.
// Hanya berisi tahapan, status umum, dan hasil akhir (jika sudah boleh tampil).
// Nilai, rekomendasi, dan catatan wawancara tidak pernah disertakan.
// Hasil: ['langkah' => [[nama, kelas]...], 'judul' => ..., 'pesan' => ..., 'badge' => ..., 'hasil' => null|Diterima|Ditolak]
function status_untuk_pelamar($koneksi, $lamaran, $tahapan)
{
    $status = $lamaran['status_lamaran'];
    $hasil = hasil_boleh_tampil($koneksi, (int) $lamaran['id_lamaran'], $status) ? $status : null;
    // Keputusan yang belum diumumkan resmi dianggap masih berjalan
    $efektif = $hasil ?? ($status === 'Selesai' ? 'Selesai' : 'Proses');

    $posisi = null;
    foreach ($tahapan as $i => $t) {
        if ((int) $t['id_tahapan'] === (int) $lamaran['id_tahapan']) {
            $posisi = $i;
        }
    }
    if ($posisi === null) {
        $posisi = 0;
    }

    $langkah = [];
    foreach ($tahapan as $i => $t) {
        if ($efektif === 'Diterima' || $efektif === 'Selesai') {
            $kelas = 'done';
        } elseif ($i < $posisi) {
            $kelas = 'done';
        } elseif ($i === $posisi) {
            $kelas = ($efektif === 'Ditolak') ? 'gagal' : 'now';
        } else {
            $kelas = '';
        }
        $langkah[] = [$t['nama_tahapan'], $kelas];
    }
    $langkah[] = ['Keputusan', $efektif === 'Diterima' ? 'done' : ($efektif === 'Ditolak' ? 'gagal' : ($efektif === 'Selesai' ? 'now' : ''))];

    $nama_tahap = $tahapan[$posisi]['nama_tahapan'] ?? '-';
    switch ($efektif) {
        case 'Diterima':
            $info = ['Selamat, Anda diterima!', 'Tim HR akan menghubungi Anda melalui email atau nomor HP yang terdaftar untuk langkah selanjutnya.', 'Diterima'];
            break;
        case 'Ditolak':
            $info = ['Belum berhasil kali ini', 'Terima kasih sudah mengikuti proses seleksi. Mohon maaf, kami belum dapat melanjutkan lamaran Anda. Anda dipersilakan melamar kembali pada lowongan berikutnya.', 'Ditolak'];
            break;
        case 'Selesai':
            $info = ['Menunggu keputusan akhir', 'Seluruh tahapan seleksi telah selesai. Tim HR sedang menyusun keputusan akhir.', 'Selesai'];
            break;
        default:
            $info = ['Sedang diproses: ' . $nama_tahap, 'Lamaran Anda sedang berjalan di tahap ini. Status akan diperbarui otomatis oleh tim HR.', 'Proses'];
    }
    return ['langkah' => $langkah, 'judul' => $info[0], 'pesan' => $info[1], 'badge' => $info[2], 'hasil' => $hasil];
}
