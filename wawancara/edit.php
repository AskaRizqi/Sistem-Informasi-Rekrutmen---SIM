<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/wawancara_helper.php';
$judul = 'Edit Wawancara';
$menu_aktif = 'wawancara';

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    set_flash('danger', 'ID tidak valid.');
    redirect('wawancara/index.php');
}
$stmt = mysqli_prepare($koneksi, "SELECT * FROM wawancara WHERE id_wawancara = ?");
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
if (!$data) {
    set_flash('danger', 'Data wawancara tidak ditemukan.');
    redirect('wawancara/index.php');
}
$lamaran = ambil_lamaran_ringkas($koneksi, (int) $data['id_lamaran']);

if (isset($_SESSION['old']) && (int) ($_SESSION['old']['id_wawancara'] ?? 0) === $id) {
    $data = array_merge($data, $_SESSION['old']);
}
unset($_SESSION['old']);
$action = 'proses_edit.php';

require_once __DIR__ . '/../layout/header.php';
require_once __DIR__ . '/../layout/sidebar.php';
?>
<main class="content p-4">
    <div class="page-head">
        <h1>Edit Data Wawancara</h1>
    </div>

    <?php tampil_flash(); ?>
    <?php require __DIR__ . '/_info_lamaran.php'; ?>

    <div class="panel">
        <?php require __DIR__ . '/_form.php'; ?>
    </div>
</main>
<?php require_once __DIR__ . '/../layout/footer.php'; ?>
