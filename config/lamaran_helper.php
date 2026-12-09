<?php
// Fungsi bersama untuk proses lamaran.
// Dipakai oleh halaman admin (transaksi/lamaran) dan halaman pelamar (lamar.php).
date_default_timezone_set('Asia/Jakarta');

// Proses = masih berjalan | Selesai = semua tahapan selesai, menunggu keputusan
// Diterima / Ditolak = keputusan akhir
const STATUS_LAMARAN = ['Proses', 'Selesai', 'Diterima', 'Ditolak'];
const PENDIDIKAN = ['SMA/SMK', 'D3', 'S1', 'S2'];

// Ambil data pelamar dari $_POST (atau array lain)
function ambil_input_pelamar($src)
{
    return [
        'nama_lengkap'        => trim($src['nama_lengkap'] ?? ''),
        'email'               => trim($src['email'] ?? ''),
        'no_hp'               => trim($src['no_hp'] ?? ''),
        'pendidikan_terakhir' => $src['pendidikan_terakhir'] ?? '',
        'alamat'              => trim($src['alamat'] ?? ''),
    ];
}

// Validasi data pelamar; hasilnya daftar pesan error (kosong = valid)
function validasi_pelamar($p)
{
    $error = [];
    if ($p['nama_lengkap'] === '') {
        $error[] = 'Nama lengkap wajib diisi.';
    } elseif (mb_strlen($p['nama_lengkap']) > 150) {
        $error[] = 'Nama lengkap maksimal 150 karakter.';
    }
    if ($p['email'] === '') {
        $error[] = 'Email wajib diisi.';
    } elseif (!filter_var($p['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($p['email']) > 100) {
        $error[] = 'Format email tidak valid.';
    }
    if (!preg_match('/^[0-9+\-\s]{8,20}$/', $p['no_hp'])) {
        $error[] = 'No. HP tidak valid (8-20 karakter, hanya angka, spasi, + atau -).';
    }
    if (!in_array($p['pendidikan_terakhir'], PENDIDIKAN, true)) {
        $error[] = 'Pendidikan terakhir tidak valid.';
    }
    if (mb_strlen($p['alamat']) > 500) {
        $error[] = 'Alamat maksimal 500 karakter.';
    }
    return $error;
}

// Tahapan pertama (urutan terkecil) yang aktif
function tahapan_awal($koneksi)
{
    $q = mysqli_query($koneksi,
        "SELECT id_tahapan FROM tahapan_seleksi WHERE status = 'Aktif' ORDER BY urutan LIMIT 1");
    $r = mysqli_fetch_assoc($q);
    return $r ? (int) $r['id_tahapan'] : 0;
}

// Menambah satu baris pelamar baru + kode otomatis (P001, P002, ...). Mengembalikan id_pelamar.
// Tidak memulai transaksi sendiri: pemanggil yang mengatur begin/commit/rollback.
function buat_pelamar($koneksi, $p)
{
    $sementara = 'TMP' . uniqid();
    $stmt = mysqli_prepare($koneksi,
        "INSERT INTO pelamar (kode_pelamar, nama_lengkap, email, no_hp, pendidikan_terakhir, alamat, status)
         VALUES (?, ?, ?, ?, ?, ?, 'Aktif')");
    mysqli_stmt_bind_param($stmt, 'ssssss', $sementara, $p['nama_lengkap'], $p['email'],
        $p['no_hp'], $p['pendidikan_terakhir'], $p['alamat']);
    mysqli_stmt_execute($stmt);
    $id_pelamar = (int) mysqli_insert_id($koneksi);

    $kode = 'P' . str_pad($id_pelamar, 3, '0', STR_PAD_LEFT);
    $stmt = mysqli_prepare($koneksi, "UPDATE pelamar SET kode_pelamar = ? WHERE id_pelamar = ?");
    mysqli_stmt_bind_param($stmt, 'si', $kode, $id_pelamar);
    mysqli_stmt_execute($stmt);
    return $id_pelamar;
}

// Menyimpan pelamar + lamaran sekaligus dalam satu transaksi.
// - Jika email sudah terdaftar, data pelamar lama dipakai ulang (tidak dobel).
// - Kode pelamar dibuat otomatis (P001, P002, ...).
// Melempar mysqli_sql_exception jika gagal (mis. kode 1062 = sudah melamar ke lowongan yang sama).
function simpan_lamaran($koneksi, $p, $id_lowongan, $id_tahapan, $status, $tanggal, $link_portofolio = null)
{
    mysqli_begin_transaction($koneksi);
    try {
        $stmt = mysqli_prepare($koneksi,
            "SELECT id_pelamar, kode_pelamar FROM pelamar WHERE email = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, 's', $p['email']);
        mysqli_stmt_execute($stmt);
        $ada = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        if ($ada) {
            $id_pelamar = (int) $ada['id_pelamar'];
            $kode = $ada['kode_pelamar'];
            $baru = false;
        } else {
            $id_pelamar = buat_pelamar($koneksi, $p);
            $kode = 'P' . str_pad($id_pelamar, 3, '0', STR_PAD_LEFT);
            $baru = true;
        }

        $stmt = mysqli_prepare($koneksi,
            "INSERT INTO lamaran (id_lowongan, id_pelamar, id_tahapan, tanggal_lamaran, status_lamaran, link_portofolio)
             VALUES (?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, 'iiisss', $id_lowongan, $id_pelamar, $id_tahapan, $tanggal, $status, $link_portofolio);
        mysqli_stmt_execute($stmt);
        $id_lamaran = (int) mysqli_insert_id($koneksi);

        mysqli_commit($koneksi);
        return ['id_lamaran' => $id_lamaran, 'kode' => $kode, 'pelamar_baru' => $baru];
    } catch (mysqli_sql_exception $e) {
        mysqli_rollback($koneksi);
        throw $e;
    }
}
