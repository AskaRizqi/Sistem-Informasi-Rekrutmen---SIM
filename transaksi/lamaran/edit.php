<?php
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/lamaran_helper.php';
$judul = 'Ubah Proses Lamaran';
$menu_aktif = 'lamaran';

// Alur: GET id -> SELECT data lama -> tampil di form -> POST -> UPDATE
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    set_flash('danger', 'ID tidak valid.');
    redirect('transaksi/lamaran/index.php');
}

$stmt = mysqli_prepare($koneksi,
    "SELECT a.*, p.kode_pelamar, p.nama_lengkap, p.email, p.no_hp, p.pendidikan_terakhir, p.alamat,
            l.judul_lowongan, d.nama_departemen
     FROM lamaran a
     JOIN pelamar p ON a.id_pelamar = p.id_pelamar
     JOIN lowongan l ON a.id_lowongan = l.id_lowongan
     JOIN jabatan j ON l.id_jabatan = j.id_jabatan
     JOIN departemen d ON j.id_departemen = d.id_departemen
     WHERE a.id_lamaran = ?");
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$data) {
    set_flash('danger', 'Data lamaran tidak ditemukan.');
    redirect('transaksi/lamaran/index.php');
}

// Jika sebelumnya ada error validasi, kembalikan isian terakhir
if (isset($_SESSION['old']) && (int) ($_SESSION['old']['id_lamaran'] ?? 0) === $id) {
    $data = array_merge($data, $_SESSION['old']);
}
unset($_SESSION['old']);
$action = 'proses_edit.php';
$mode = 'edit';

require_once __DIR__ . '/../../layout/header.php';
require_once __DIR__ . '/../../layout/sidebar.php';
?>
<main class="content p-4">
    <div class="page-head">
        <h1>Ubah Proses Lamaran</h1>
    </div>

    <?php tampil_flash(); ?>

    <div class="panel">
        <?php require __DIR__ . '/_form.php'; ?>
    </div>
</main>
<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
