<?php
require_once __DIR__ . '/../config/auth.php';
$judul = 'Edit Tahapan Seleksi';
$menu_aktif = 'tahapan';

// Alur edit: GET id -> SELECT data lama -> tampil di form -> POST -> UPDATE
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    set_flash('danger', 'ID tidak valid.');
    redirect('tahapan/index.php');
}

$stmt = mysqli_prepare($koneksi, "SELECT * FROM tahapan_seleksi WHERE id_tahapan = ?");
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$data) {
    set_flash('danger', 'Data tidak ditemukan.');
    redirect('tahapan/index.php');
}

// Jika sebelumnya ada error validasi pada data ini, kembalikan isian terakhir
if (isset($_SESSION['old']) && (int) ($_SESSION['old']['id_tahapan'] ?? 0) === $id) {
    $data = array_merge($data, $_SESSION['old']);
}
unset($_SESSION['old']);
$action = 'proses_edit.php';

require_once __DIR__ . '/../layout/header.php';
require_once __DIR__ . '/../layout/sidebar.php';
?>
<main class="content p-4">
    <div class="page-head">
        <h1>Edit Tahapan Seleksi</h1>
    </div>

    <?php tampil_flash(); ?>

    <div class="panel">
        <?php require __DIR__ . '/_form.php'; ?>
    </div>
</main>
<?php require_once __DIR__ . '/../layout/footer.php'; ?>
