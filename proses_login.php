<?php
session_start();
require_once __DIR__ . '/config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('login.php');
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if ($username === '' || $password === '') {
    $_SESSION['login_error'] = 'Username dan password wajib diisi.';
    redirect('login.php');
}

// Cari user aktif dengan prepared statement
$stmt = mysqli_prepare($koneksi,
    "SELECT id_user, nama_user, password, role FROM users WHERE username = ? AND status = 'Aktif'");
mysqli_stmt_bind_param($stmt, 's', $username);
mysqli_stmt_execute($stmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

// Cocokkan password dengan hash yang tersimpan
if ($user && password_verify($password, $user['password'])) {
    session_regenerate_id(true);
    $_SESSION['login']     = true;
    $_SESSION['id_user']   = $user['id_user'];
    $_SESSION['nama_user'] = $user['nama_user'];
    $_SESSION['role']      = $user['role'];
    redirect('dashboard.php');
}

$_SESSION['login_error'] = 'Username atau password salah.';
redirect('login.php');
