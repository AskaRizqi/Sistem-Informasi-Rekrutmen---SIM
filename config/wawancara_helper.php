<?php
// Fungsi bersama untuk penilaian wawancara dan rekomendasi penerimaan.
//
// Aturan rekomendasi (ubah angka di bawah jika kebijakan perusahaan berbeda):
//   - Tiap kriteria dinilai 1-5.
//   - Skor total = rata-rata semua kriteria x 20  (rentang 20-100).
//   - Skor total >= BATAS_REKOMENDASI  -> "Direkomendasikan" diterima.
//   - Selain itu                        -> "Tidak Direkomendasikan".
// Jika satu lamaran diwawancarai lebih dari sekali, rekomendasi memakai rata-rata skor total.
// Rekomendasi hanya saran; keputusan akhir (Diterima/Ditolak) tetap ditetapkan admin.

const BATAS_REKOMENDASI = 70;
const REKOM_YA = 'Direkomendasikan';
const REKOM_TIDAK = 'Tidak Direkomendasikan';
const JENIS_WAWANCARA = ['HR', 'User', 'Lainnya'];

// kolom database => label
const KRITERIA_WAWANCARA = [
    'skor_komunikasi' => 'Komunikasi',
    'skor_kompetensi' => 'Kompetensi / Keahlian',
    'skor_pengalaman' => 'Pengalaman Relevan',
    'skor_sikap'      => 'Sikap & Kecocokan Budaya',
];
const SKOR_LABEL = [1 => 'Sangat kurang', 2 => 'Kurang', 3 => 'Cukup', 4 => 'Baik', 5 => 'Sangat baik'];

function ambil_input_wawancara($src)
{
    $d = [
        'tanggal_wawancara' => trim($src['tanggal_wawancara'] ?? ''),
        'pewawancara'       => trim($src['pewawancara'] ?? ''),
        'jenis_wawancara'   => $src['jenis_wawancara'] ?? '',
        'catatan'           => trim($src['catatan'] ?? ''),
    ];
    foreach (KRITERIA_WAWANCARA as $kolom => $label) {
        $d[$kolom] = (int) ($src[$kolom] ?? 0);
    }
    return $d;
}

function validasi_wawancara($d)
{
    $error = [];
    $tgl = DateTime::createFromFormat('Y-m-d', $d['tanggal_wawancara']);
    if (!$tgl || $tgl->format('Y-m-d') !== $d['tanggal_wawancara']) {
        $error[] = 'Tanggal wawancara tidak valid.';
    }
    if ($d['pewawancara'] === '' || mb_strlen($d['pewawancara']) > 100) {
        $error[] = 'Nama pewawancara wajib diisi (maks. 100 karakter).';
    }
    if (!in_array($d['jenis_wawancara'], JENIS_WAWANCARA, true)) {
        $error[] = 'Jenis wawancara tidak valid.';
    }
    foreach (KRITERIA_WAWANCARA as $kolom => $label) {
        if ($d[$kolom] < 1 || $d[$kolom] > 5) {
            $error[] = "Nilai $label harus 1 sampai 5.";
        }
    }
    if (mb_strlen($d['catatan']) > 2000) {
        $error[] = 'Catatan maksimal 2000 karakter.';
    }
    return $error;
}

// Skor total 20-100 dari empat nilai 1-5
function hitung_skor_total($d)
{
    $jumlah = 0;
    foreach (KRITERIA_WAWANCARA as $kolom => $label) {
        $jumlah += (int) $d[$kolom];
    }
    return (int) round($jumlah / count(KRITERIA_WAWANCARA) * 20);
}

function rekomendasi_dari_skor($skor)
{
    return $skor >= BATAS_REKOMENDASI ? REKOM_YA : REKOM_TIDAK;
}

// Rata-rata skor semua wawancara sebuah lamaran (null jika belum pernah diwawancarai)
function rekomendasi_lamaran($koneksi, $id_lamaran)
{
    $stmt = mysqli_prepare($koneksi,
        "SELECT COUNT(*) AS jumlah, AVG(skor_total) AS rata FROM wawancara WHERE id_lamaran = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id_lamaran);
    mysqli_stmt_execute($stmt);
    $r = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if ((int) $r['jumlah'] === 0) {
        return ['jumlah' => 0, 'rata' => null, 'rekomendasi' => null];
    }
    $rata = (int) round((float) $r['rata']);
    return ['jumlah' => (int) $r['jumlah'], 'rata' => $rata, 'rekomendasi' => rekomendasi_dari_skor($rata)];
}

// Potongan SQL: ringkasan wawancara per lamaran, dipakai di berbagai daftar.
// Pakai: ... LEFT JOIN (SQL_RINGKASAN_WAWANCARA) w ON w.id_lamaran = a.id_lamaran
const SQL_RINGKASAN_WAWANCARA =
    "SELECT id_lamaran, COUNT(*) AS jumlah_wawancara, ROUND(AVG(skor_total)) AS rata_skor
     FROM wawancara GROUP BY id_lamaran";

// Dari kolom rata_skor (bisa NULL) ke teks rekomendasi (atau null)
function rekomendasi_dari_rata($rata)
{
    return $rata === null ? null : rekomendasi_dari_skor((int) $rata);
}

// Badge rekomendasi; '-' jika belum ada wawancara
function badge_rekomendasi($rekom)
{
    return $rekom === null ? '<span class="text-muted small">Belum diwawancara</span>' : badge_status($rekom);
}

// Ringkasan satu lamaran (pelamar + posisi + status) untuk judul halaman. null jika tidak ada.
function ambil_lamaran_ringkas($koneksi, $id_lamaran)
{
    $stmt = mysqli_prepare($koneksi,
        "SELECT a.id_lamaran, a.status_lamaran, a.tanggal_lamaran, a.link_portofolio, a.id_tahapan,
                p.kode_pelamar, p.nama_lengkap, p.email, p.no_hp, p.pendidikan_terakhir, p.alamat,
                l.judul_lowongan, j.nama_jabatan, d.nama_departemen, t.nama_tahapan
         FROM lamaran a
         JOIN pelamar p ON a.id_pelamar = p.id_pelamar
         JOIN lowongan l ON a.id_lowongan = l.id_lowongan
         JOIN jabatan j ON l.id_jabatan = j.id_jabatan
         JOIN departemen d ON j.id_departemen = d.id_departemen
         JOIN tahapan_seleksi t ON a.id_tahapan = t.id_tahapan
         WHERE a.id_lamaran = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id_lamaran);
    mysqli_stmt_execute($stmt);
    return mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) ?: null;
}
