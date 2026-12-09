<?php
require_once __DIR__ . '/../config/akun_helper.php';
// Hanya keluar dari akun pelamar (tidak menyentuh sesi admin)
unset($_SESSION['pelamar_id']);
session_regenerate_id(true);
$_SESSION['akun_info'] = 'Anda sudah keluar.';
redirect('akun/masuk.php');
