<?php
require_once __DIR__ . '/../config/auth.php';
$judul = 'Tambah Tahapan Seleksi';
$menu_aktif = 'tahapan';

// Nilai awal form; jika sebelumnya ada error validasi, isian lama dikembalikan
$data = ['urutan' => '1', 'status' => 'Aktif'];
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
        <h1>Tambah Tahapan Seleksi</h1>
    </div>

    <?php tampil_flash(); ?>

    <div class="panel">
        <?php require __DIR__ . '/_form.php'; ?>
    </div>
</main>
<?php require_once __DIR__ . '/../layout/footer.php'; ?>
