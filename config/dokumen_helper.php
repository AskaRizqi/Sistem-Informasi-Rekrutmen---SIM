<?php
// Fungsi bersama untuk berkas yang diunggah pelamar (CV, portofolio, ijazah, dll).
// Dipakai oleh halaman pelamar (proses_lamar.php) dan halaman admin (dokumen/).
//
// Berkas disimpan di folder storage/dokumen (dilindungi .htaccess, tidak bisa dibuka langsung
// lewat browser). Admin mengunduhnya lewat dokumen/unduh.php yang mewajibkan login.

// kode jenis => [label, nama input di form pelamar, boleh lebih dari satu berkas?]
const DOKUMEN_JENIS = [
    'CV'         => ['CV / Resume',        'dok_cv',         false],
    'Portofolio' => ['Portofolio',         'dok_portofolio', false],
    'Ijazah'     => ['Ijazah / Transkrip', 'dok_ijazah',     false],
    'KTP'        => ['KTP',                'dok_ktp',        false],
    'Sertifikat' => ['Sertifikat',         'dok_sertifikat', true],
    'Lainnya'    => ['Dokumen Lainnya',    'dok_lainnya',    true],
];
const DOKUMEN_MAKS_BYTES = 5 * 1024 * 1024; // 5 MB per berkas
const DOKUMEN_MAKS_JUMLAH = 5;              // untuk input yang boleh banyak berkas

// ekstensi => tipe MIME yang diterima (dicek terhadap ISI berkas, bukan hanya namanya)
const DOKUMEN_EKSTENSI = [
    'pdf'  => ['application/pdf'],
    'doc'  => ['application/msword', 'application/vnd.ms-office', 'application/x-ole-storage', 'application/CDFV2'],
    'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream'],
    'jpg'  => ['image/jpeg'],
    'jpeg' => ['image/jpeg'],
    'png'  => ['image/png'],
    'zip'  => ['application/zip', 'application/x-zip-compressed'],
];

function dokumen_dir()
{
    $dir = dirname(__DIR__) . '/storage/dokumen';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    return $dir;
}

function dokumen_label($jenis)
{
    return DOKUMEN_JENIS[$jenis][0] ?? $jenis;
}

function format_ukuran($byte)
{
    $byte = (int) $byte;
    if ($byte >= 1048576) {
        return number_format($byte / 1048576, 1, ',', '.') . ' MB';
    }
    return max(1, (int) round($byte / 1024)) . ' KB';
}

function daftar_ekstensi_dokumen()
{
    return strtoupper(implode(', ', array_keys(DOKUMEN_EKSTENSI)));
}

// Ubah struktur $_FILES[$nama] (satu berkas atau banyak) menjadi daftar berkas yang rapi.
// Input yang dibiarkan kosong (UPLOAD_ERR_NO_FILE) dibuang.
function berkas_dari_input($nama)
{
    if (!isset($_FILES[$nama])) {
        return [];
    }
    $f = $_FILES[$nama];
    $hasil = [];
    if (is_array($f['name'])) {
        foreach ($f['name'] as $i => $n) {
            $hasil[] = ['name' => $n, 'tmp_name' => $f['tmp_name'][$i], 'size' => $f['size'][$i], 'error' => $f['error'][$i]];
        }
    } else {
        $hasil[] = $f;
    }
    return array_values(array_filter($hasil, fn($b) => (int) $b['error'] !== UPLOAD_ERR_NO_FILE));
}

// Periksa satu berkas. Mengembalikan teks error, atau '' jika lolos. Hasil tambahan lewat &$info.
function validasi_berkas($b, $label, &$info = null)
{
    switch ((int) $b['error']) {
        case UPLOAD_ERR_OK:
            break;
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return "$label: ukuran berkas melebihi batas server.";
        default:
            return "$label: berkas gagal diunggah, silakan coba lagi.";
    }
    if (!is_uploaded_file($b['tmp_name'])) {
        return "$label: berkas tidak valid.";
    }
    if ($b['size'] <= 0) {
        return "$label: berkas kosong.";
    }
    if ($b['size'] > DOKUMEN_MAKS_BYTES) {
        return "$label: ukuran maksimal " . format_ukuran(DOKUMEN_MAKS_BYTES) . '.';
    }
    $ext = strtolower(pathinfo((string) $b['name'], PATHINFO_EXTENSION));
    if (!isset(DOKUMEN_EKSTENSI[$ext])) {
        return "$label: format tidak didukung (boleh: " . daftar_ekstensi_dokumen() . ').';
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($b['tmp_name']);
    if (!in_array($mime, DOKUMEN_EKSTENSI[$ext], true)) {
        return "$label: isi berkas tidak sesuai dengan format .$ext.";
    }
    $info = ['ext' => $ext, 'mime' => $mime];
    return '';
}

// Kumpulkan & validasi semua berkas dari form pelamar.
// Hasil: [daftar berkas siap simpan, daftar pesan error]
function kumpulkan_berkas_form($cv_wajib = true)
{
    $siap = [];
    $error = [];
    foreach (DOKUMEN_JENIS as $jenis => [$label, $input, $banyak]) {
        $daftar = berkas_dari_input($input);
        if (!$daftar && $jenis === 'CV' && $cv_wajib) {
            $error[] = 'CV wajib diunggah.';
            continue;
        }
        if (count($daftar) > ($banyak ? DOKUMEN_MAKS_JUMLAH : 1)) {
            $error[] = "$label: maksimal " . ($banyak ? DOKUMEN_MAKS_JUMLAH : 1) . ' berkas.';
            continue;
        }
        foreach ($daftar as $b) {
            $info = null;
            $err = validasi_berkas($b, $label . ' (' . $b['name'] . ')', $info);
            if ($err !== '') {
                $error[] = $err;
            } else {
                $siap[] = ['jenis' => $jenis, 'berkas' => $b, 'info' => $info];
            }
        }
    }
    return [$siap, $error];
}

// Pindahkan berkas ke storage dan catat di database. Mengembalikan true/false.
function simpan_dokumen($koneksi, $id_lamaran, $jenis, $b, $info)
{
    $nama_file = bin2hex(random_bytes(16)) . '.' . $info['ext'];
    $tujuan = dokumen_dir() . '/' . $nama_file;
    if (!move_uploaded_file($b['tmp_name'], $tujuan)) {
        return false;
    }
    $nama_asli = mb_substr(preg_replace('/[\x00-\x1F\x7F]/u', '', basename((string) $b['name'])), 0, 255);
    try {
        $stmt = mysqli_prepare($koneksi,
            "INSERT INTO dokumen_pelamar (id_lamaran, jenis_dokumen, nama_asli, nama_file, tipe_mime, ukuran)
             VALUES (?, ?, ?, ?, ?, ?)");
        $ukuran = (int) $b['size'];
        mysqli_stmt_bind_param($stmt, 'issssi', $id_lamaran, $jenis, $nama_asli, $nama_file, $info['mime'], $ukuran);
        mysqli_stmt_execute($stmt);
        return true;
    } catch (mysqli_sql_exception $e) {
        @unlink($tujuan);
        return false;
    }
}

// Hapus file fisik (nama dibersihkan dengan basename agar tidak bisa keluar dari folder storage)
function hapus_file_dokumen($nama_file)
{
    $path = dokumen_dir() . '/' . basename((string) $nama_file);
    if ($nama_file !== '' && is_file($path)) {
        @unlink($path);
    }
}

// Nama file semua dokumen sebuah lamaran (dipakai sebelum lamaran dihapus)
function nama_file_dokumen_lamaran($koneksi, $id_lamaran)
{
    $stmt = mysqli_prepare($koneksi, "SELECT nama_file FROM dokumen_pelamar WHERE id_lamaran = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id_lamaran);
    mysqli_stmt_execute($stmt);
    $hasil = [];
    $r = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($r)) {
        $hasil[] = $row['nama_file'];
    }
    return $hasil;
}

// Link portofolio opsional: kosong boleh, kalau diisi harus http(s)
function validasi_link_portofolio($link)
{
    if ($link === '') {
        return '';
    }
    if (mb_strlen($link) > 255 || !preg_match('#^https?://#i', $link) || !filter_var($link, FILTER_VALIDATE_URL)) {
        return 'Link portofolio harus berupa alamat web yang diawali http:// atau https:// (maks. 255 karakter).';
    }
    return '';
}
