<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/wawancara_helper.php';
$judul = 'Input Wawancara';
$menu_aktif = 'wawancara';

$id_lamaran = (int) ($_GET['id_lamaran'] ?? 0);
$lamaran = $id_lamaran > 0 ? ambil_lamaran_ringkas($koneksi, $id_lamaran) : null;
if (!$lamaran) {
    set_flash('danger', 'Lamaran tidak ditemukan.');
    redirect('wawancara/index.php');
}

// Nilai awal form; jika sebelumnya ada error validasi, isian lama dikembalikan
$data = ['tanggal_wawancara' => date('Y-m-d'), 'pewawancara' => $_SESSION['nama_user'] ?? '', 'jenis_wawancara' => 'HR'];
if (isset($_SESSION['old'])) {
    $data = array_merge($data, $_SESSION['old']);
    unset($_SESSION['old']);
}
$action = 'proses_tambah.php';

require_once __DIR__ . '/../layout/header.php';
require_once __DIR__ . '/../layout/sidebar.php';
?>
<main class="content p-4">
    <div class="page-head">
        <h1>Input Data Wawancara</h1>
    </div>

    <?php tampil_flash(); ?>
    <?php require __DIR__ . '/_info_lamaran.php'; ?>

    <div class="panel">
        <?php require __DIR__ . '/_form.php'; ?>
    </div>
</main>
<?php require_once __DIR__ . '/../layout/footer.php'; ?>
