<?php
// Pengaturan pengiriman email hasil seleksi.
//
// driver:
//   'log'  = SIMULASI. Email TIDAK dikirim, hanya disimpan sebagai file .eml di storage/email_log/.
//            Cocok untuk demo di komputer tanpa internet / tanpa akun email.
//   'smtp' = kirim sungguhan lewat server SMTP (isi host, port, username, password di bawah).
//   'mail' = pakai fungsi mail() bawaan PHP (butuh sendmail/SMTP terkonfigurasi di php.ini).
//
// Contoh Gmail: host smtp.gmail.com, port 587, enkripsi 'tls', username = alamat Gmail,
// password = "App Password" 16 karakter dari akun Google (bukan password login biasa).
return [
    'driver'     => 'log',

    'host'       => 'smtp.gmail.com',
    'port'       => 587,
    'enkripsi'   => 'tls',          // 'tls' (STARTTLS, port 587) | 'ssl' (port 465) | '' (tanpa enkripsi)
    'username'   => '',
    'password'   => '',

    'dari_email' => '',             // alamat pengirim; kosong = pakai username
    'dari_nama'  => 'Tim HR',
    'perusahaan' => 'Perusahaan Kami',   // <- ganti dengan nama perusahaan (tampil di isi email)
    'timeout'    => 15,
    'cafile'         => '',     // path cacert.pem jika muncul error sertifikat/TLS (biasanya otomatis ketemu)
    'verifikasi_ssl' => true,   // false hanya jika error sertifikat tak bisa diatasi, dan hanya di komputer lokal
];
