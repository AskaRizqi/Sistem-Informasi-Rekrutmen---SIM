<?php
// Proses formulir lamaran. Hanya untuk pelamar yang sudah login; identitas diambil dari akunnya.
require_once __DIR__ . '/config/akun_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('lamar.php');
}

// Total ukuran berkas melebihi post_max_size: PHP mengosongkan $_POST dan $_FILES
if (empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    $_SESSION['lamar_error'] = 'Total ukuran berkas terlalu besar (batas server ' . ini_get('post_max_size')
        . '). Kecilkan ukuran berkas lalu kirim ulang.';
    redirect('lamar.php#form');
}

$pelamar = pelamar_login($koneksi);
if (!$pelamar) {
    $_SESSION['akun_error'] = 'Silakan masuk dengan akun pelamar untuk mengirim lamaran.';
    redirect('akun/masuk.php');
}
csrf_cek();

// Identitas dari akun yang login, bukan dari input form
$p = [
    'nama_lengkap'        => $pelamar['nama_lengkap'],
    'email'               => $pelamar['email'],
    'no_hp'               => $pelamar['no_hp'],
    'pendidikan_terakhir' => $pelamar['pendidikan_terakhir'],
    'alamat'              => (string) $pelamar['alamat'],
];
$id_lowongan = (int) ($_POST['id_lowongan'] ?? 0);

$error = [];

// Pastikan lowongan memang masih dibuka (jangan percaya input dari form)
$low = null;
if ($id_lowongan <= 0) {
    $error[] = 'Pilih posisi yang dilamar.';
} else {
    $stmt = mysqli_prepare($koneksi,
        "SELECT l.judul_lowongan, d.nama_departemen
         FROM lowongan l
         JOIN jabatan j ON l.id_jabatan = j.id_jabatan
         JOIN departemen d ON j.id_departemen = d.id_departemen
         WHERE l.id_lowongan = ? AND l.status = 'Buka'
           AND CURDATE() BETWEEN l.tanggal_buka AND l.tanggal_tutup");
    mysqli_stmt_bind_param($stmt, 'i', $id_lowongan);
    mysqli_stmt_execute($stmt);
    $low = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if (!$low) {
        $error[] = 'Lowongan tidak tersedia atau sudah ditutup.';
    }
}

// Berkas lamaran: CV wajib, lainnya opsional
[$berkas, $error_berkas] = kumpulkan_berkas_form(true);
$error = array_merge($error, $error_berkas);
$link_portofolio = trim($_POST['link_portofolio'] ?? '');
$err_link = validasi_link_portofolio($link_portofolio);
if ($err_link !== '') {
    $error[] = $err_link;
}

// Lamaran baru selalu mulai dari tahapan pertama
$id_tahapan = tahapan_awal($koneksi);
if ($id_tahapan <= 0) {
    $error[] = 'Proses seleksi belum disiapkan. Silakan coba lagi nanti.';
}

if ($error) {
    $_SESSION['lamar_old'] = $_POST;
    $_SESSION['lamar_error'] = implode(' ', $error) . ($berkas || $error_berkas ? ' Pilih ulang berkas Anda.' : '');
    redirect('lamar.php?lowongan=' . $id_lowongan . '#form');
}

try {
    $hasil = simpan_lamaran($koneksi, $p, $id_lowongan, $id_tahapan, 'Proses', date('Y-m-d'),
        $link_portofolio !== '' ? $link_portofolio : null);

    // Simpan berkas. Kegagalan satu berkas tidak membatalkan lamaran, pelamar diberi tahu.
    $tersimpan = 0;
    $peringatan = [];
    foreach ($berkas as $item) {
        if (simpan_dokumen($koneksi, $hasil['id_lamaran'], $item['jenis'], $item['berkas'], $item['info'])) {
            $tersimpan++;
        } else {
            $peringatan[] = 'Berkas "' . $item['berkas']['name'] . '" gagal disimpan. Hubungi tim HR untuk mengirim ulang.';
        }
    }

    $pesan = 'Lamaran untuk posisi ' . $low['judul_lowongan'] . ' (' . $low['nama_departemen'] . ') berhasil dikirim.'
        . ($tersimpan > 0 ? " $tersimpan berkas terunggah." : '');
    if ($peringatan) {
        set_flash('warning', $pesan . ' ' . implode(' ', $peringatan));
    } else {
        set_flash('success', $pesan . ' Pantau statusnya di halaman ini.');
    }
    redirect('akun/index.php');
} catch (mysqli_sql_exception $e) {
    $_SESSION['lamar_old'] = $_POST;
    // Pesan teknis tidak ditampilkan ke pelamar
    $_SESSION['lamar_error'] = ((int) $e->getCode() === 1062)
        ? 'Anda sudah pernah melamar ke posisi ini.'
        : 'Lamaran gagal dikirim. Silakan coba lagi.';
    redirect('lamar.php?lowongan=' . $id_lowongan . '#form');
}
