<?php
// Jalankan SEKALI lewat browser: http://localhost/rekrutmen/buat_admin.php
// Membuat akun admin (username: admin, password: admin123) dengan password HASH.
// Setelah berhasil, HAPUS file ini dari folder aplikasi.
require_once __DIR__ . '/config/koneksi.php';

$username = 'admin';
$password = 'admin123';
$hash = password_hash($password, PASSWORD_DEFAULT);

$stmt = mysqli_prepare($koneksi, "SELECT id_user FROM users WHERE username = ?");
mysqli_stmt_bind_param($stmt, 's', $username);
mysqli_stmt_execute($stmt);
$ada = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if ($ada) {
    $stmt = mysqli_prepare($koneksi, "UPDATE users SET password = ?, status = 'Aktif' WHERE username = ?");
    mysqli_stmt_bind_param($stmt, 'ss', $hash, $username);
    $pesan = 'Password akun admin berhasil direset.';
} else {
    $stmt = mysqli_prepare($koneksi,
        "INSERT INTO users (nama_user, username, password, role, status) VALUES ('Administrator', ?, ?, 'Admin', 'Aktif')");
    mysqli_stmt_bind_param($stmt, 'ss', $username, $hash);
    $pesan = 'Akun admin berhasil dibuat.';
}
mysqli_stmt_execute($stmt);
?>
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Buat Admin</title></head>
<body style="font-family: sans-serif; max-width: 560px; margin: 60px auto;">
    <h2><?= e($pesan) ?></h2>
    <p>Username: <b>admin</b><br>Password: <b>admin123</b></p>
    <p style="color: #b42318;"><b>Penting:</b> hapus file <code>buat_admin.php</code> sekarang agar tidak disalahgunakan.</p>
    <p><a href="login.php">Ke halaman login</a></p>
</body>
</html>
