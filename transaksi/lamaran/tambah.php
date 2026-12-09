<?php
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/lamaran_helper.php';
$judul = 'Tambah Lamaran';
$menu_aktif = 'lamaran';

// Nilai awal: tahapan pertama, status Proses, tanggal hari ini
$data = [
    'pendidikan_terakhir' => 'S1',
    'tanggal_lamaran'     => date('Y-m-d'),
    'id_tahapan'          => tahapan_awal($koneksi),
    'status_lamaran'      => 'Proses',
];
if (isset($_SESSION['old'])) {
    $data = array_merge($data, $_SESSION['old']);
    unset($_SESSION['old']);
}
$action = 'proses_tambah.php';
$mode = 'tambah';

require_once __DIR__ . '/../../layout/header.php';
require_once __DIR__ . '/../../layout/sidebar.php';
?>
<main class="content p-4">
    <div class="page-head">
        <h1>Tambah Lamaran</h1>
    </div>

    <?php tampil_flash(); ?>

    <div class="panel">
        <?php require __DIR__ . '/_form.php'; ?>
    </div>
</main>
<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
