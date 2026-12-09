<?php
require_once __DIR__ . '/../config/auth.php';
$judul = 'Edit Lowongan';
$menu_aktif = 'lowongan';

// Alur edit: GET id -> SELECT data lama -> tampil di form -> POST -> UPDATE
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    set_flash('danger', 'ID tidak valid.');
    redirect('lowongan/index.php');
}

$stmt = mysqli_prepare($koneksi, "SELECT * FROM lowongan WHERE id_lowongan = ?");
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$data) {
    set_flash('danger', 'Data tidak ditemukan.');
    redirect('lowongan/index.php');
}

// Jika sebelumnya ada error validasi pada data ini, kembalikan isian terakhir
if (isset($_SESSION['old']) && (int) ($_SESSION['old']['id_lowongan'] ?? 0) === $id) {
    $data = array_merge($data, $_SESSION['old']);
}
unset($_SESSION['old']);
$action = 'proses_edit.php';

require_once __DIR__ . '/../layout/header.php';
require_once __DIR__ . '/../layout/sidebar.php';
?>
<main class="content p-4">
    <div class="page-head">
        <h1>Edit Lowongan</h1>
    </div>

    <?php tampil_flash(); ?>

    <div class="panel">
        <?php require __DIR__ . '/_form.php'; ?>
    </div>
</main>
<?php require_once __DIR__ . '/../layout/footer.php'; ?>
