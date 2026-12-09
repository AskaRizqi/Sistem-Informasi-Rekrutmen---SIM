<?php
// Proteksi halaman: panggil file ini di bagian paling atas setiap halaman yang butuh login.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/koneksi.php';

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}
