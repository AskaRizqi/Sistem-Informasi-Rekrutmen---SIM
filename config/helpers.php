<?php
// Fungsi bantu yang dipakai di seluruh halaman.

// Mencegah XSS: selalu bungkus data dari database / input dengan e()
function e($teks)
{
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

// Membuat alamat lengkap dari BASE_URL
function url($path = '')
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect($path)
{
    header('Location: ' . url($path));
    exit;
}

// Pesan sekali tampil (flash message) setelah tambah / edit / hapus
function set_flash($tipe, $pesan)
{
    $_SESSION['flash'] = ['tipe' => $tipe, 'pesan' => $pesan];
}

function tampil_flash()
{
    if (empty($_SESSION['flash'])) {
        return;
    }
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    echo '<div class="alert alert-' . e($f['tipe']) . ' alert-dismissible fade show" role="alert">'
        . e($f['pesan'])
        . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button></div>';
}

// Label status berwarna
function badge_status($status)
{
    $warna = [
        'Aktif'    => 'success',
        'Buka'     => 'success',
        'Diterima' => 'success',
        'Proses'   => 'warning',
        'Selesai'  => 'info',
        'Nonaktif' => 'secondary',
        'Tutup'    => 'secondary',
        'Ditolak'  => 'danger',
        'Direkomendasikan'       => 'success',
        'Tidak Direkomendasikan' => 'danger',
        'Terkirim' => 'success',
        'Gagal'    => 'danger',
    ];
    $kelas = $warna[$status] ?? 'secondary';
    return '<span class="badge text-bg-' . $kelas . '">' . e($status) . '</span>';
}

// Format tanggal: 2026-12-03 -> 03/12/2026
function tgl($tanggal)
{
    return $tanggal ? date('d/m/Y', strtotime($tanggal)) : '-';
}

// ---------- Perlindungan CSRF untuk form POST ----------
function csrf_token()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field()
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

// Hentikan proses jika token tidak cocok
function csrf_cek()
{
    $kirim = $_POST['csrf'] ?? '';
    if (!is_string($kirim) || !hash_equals(csrf_token(), $kirim)) {
        http_response_code(400);
        die('Permintaan tidak valid (token keamanan salah/kedaluwarsa). Muat ulang halaman lalu coba lagi.');
    }
}

// Tanggal + jam: 2026-12-03 14:05:00 -> 03/12/2026 14:05
function tgl_jam($waktu)
{
    return $waktu ? date('d/m/Y H:i', strtotime($waktu)) : '-';
}
