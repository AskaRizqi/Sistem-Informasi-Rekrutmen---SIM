<?php
// Pengiriman email pemberitahuan hasil seleksi (Diterima / Ditolak).
// Tanpa library tambahan: SMTP ditulis langsung memakai socket PHP.
date_default_timezone_set('Asia/Jakarta');

function mail_config()
{
    static $cfg = null;
    if ($cfg === null) {
        $cfg = require __DIR__ . '/mail.php';
    }
    return $cfg;
}

// Hilangkan baris baru agar tidak bisa disisipi header palsu (header injection)
function bersihkan_header($teks)
{
    return trim(preg_replace('/[\r\n]+/', ' ', (string) $teks));
}

function header_utf8($teks)
{
    return '=?UTF-8?B?' . base64_encode(bersihkan_header($teks)) . '?=';
}

// Susun isi email sesuai hasil. $d: nama, posisi, departemen, kode
function susun_email_hasil($jenis, $d, $cfg)
{
    $perusahaan = $cfg['perusahaan'] ?: APP_NAME;
    $ttd = "Hormat kami,\n" . ($cfg['dari_nama'] ?: 'Tim HR') . "\n" . $perusahaan;

    if ($jenis === 'Diterima') {
        $subjek = 'Selamat! Anda diterima - ' . $d['posisi'];
        $teks = "Yth. {$d['nama']},\n\n"
            . "Terima kasih telah mengikuti seluruh proses seleksi di {$perusahaan}.\n\n"
            . "Dengan senang hati kami informasikan bahwa Anda dinyatakan DITERIMA untuk posisi "
            . "{$d['posisi']} ({$d['departemen']}).\n\n"
            . "Tim HR akan segera menghubungi Anda melalui email atau nomor HP yang terdaftar untuk "
            . "menginformasikan langkah selanjutnya. Mohon pastikan kontak Anda tetap aktif.\n\n"
            . "Kode pelamar Anda: {$d['kode']}\n\n"
            . "Selamat bergabung dan sampai jumpa.\n\n{$ttd}\n";
    } else {
        $subjek = 'Informasi hasil seleksi - ' . $d['posisi'];
        $teks = "Yth. {$d['nama']},\n\n"
            . "Terima kasih atas waktu dan usaha Anda dalam mengikuti proses seleksi posisi "
            . "{$d['posisi']} ({$d['departemen']}) di {$perusahaan}.\n\n"
            . "Setelah mempertimbangkan dengan cermat, mohon maaf, saat ini kami belum dapat melanjutkan "
            . "proses lamaran Anda. Keputusan ini bukan penilaian atas kemampuan Anda secara keseluruhan.\n\n"
            . "Kami menghargai ketertarikan Anda dan mengundang Anda untuk melamar kembali pada lowongan "
            . "kami berikutnya yang sesuai.\n\n"
            . "Kode pelamar Anda: {$d['kode']}\n\n"
            . "Semoga sukses dalam karier Anda.\n\n{$ttd}\n";
    }

    $html = '<div style="font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.6;color:#1c2733">'
        . nl2br(htmlspecialchars($teks, ENT_QUOTES, 'UTF-8')) . '</div>';
    return ['subjek' => $subjek, 'teks' => $teks, 'html' => $html];
}

// Rakit pesan MIME (teks + HTML)
function rakit_mime($dari_email, $dari_nama, $ke_email, $ke_nama, $subjek, $teks, $html)
{
    $batas = '=_b' . bin2hex(random_bytes(12));
    $host = preg_replace('/^.*@/', '', $dari_email) ?: 'localhost';
    $h = [
        'Date: ' . date('r'),
        'From: ' . header_utf8($dari_nama) . ' <' . bersihkan_header($dari_email) . '>',
        'To: ' . header_utf8($ke_nama) . ' <' . bersihkan_header($ke_email) . '>',
        'Subject: ' . header_utf8($subjek),
        'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $host . '>',
        'MIME-Version: 1.0',
        'Content-Type: multipart/alternative; boundary="' . $batas . '"',
    ];
    $bagian = function ($tipe, $isi) use ($batas) {
        return "--$batas\r\nContent-Type: $tipe; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($isi), 76, "\r\n");
    };
    return [
        implode("\r\n", $h),
        $bagian('text/plain', $teks) . $bagian('text/html', $html) . "--$batas--\r\n",
    ];
}

// Baca balasan SMTP (bisa beberapa baris). Mengembalikan [kode, teks]
function smtp_baca($fp)
{
    $teks = '';
    while (($baris = fgets($fp, 1024)) !== false) {
        $teks .= $baris;
        if (strlen($baris) < 4 || $baris[3] !== '-') {
            break;
        }
    }
    if ($teks === '') {
        throw new RuntimeException('Server SMTP tidak merespons (timeout).');
    }
    return [(int) substr($teks, 0, 3), trim($teks)];
}

function smtp_perintah($fp, $perintah, $harapan)
{
    if ($perintah !== null) {
        fwrite($fp, $perintah . "\r\n");
    }
    [$kode, $teks] = smtp_baca($fp);
    if (!in_array($kode, (array) $harapan, true)) {
        throw new RuntimeException('SMTP: ' . $teks);
    }
    return $teks;
}

// Cari file sertifikat CA (dibutuhkan agar koneksi TLS ke Gmail dkk bisa diverifikasi di XAMPP Windows)
function cari_cafile($cfg)
{
    $kandidat = [];
    if (!empty($cfg['cafile'])) {
        $kandidat[] = $cfg['cafile'];
    }
    $ini = ini_get('openssl.cafile');
    if ($ini) {
        $kandidat[] = $ini;
    }
    $php_dir = dirname(PHP_BINARY);
    $kandidat[] = $php_dir . '/extras/ssl/cacert.pem';
    $kandidat[] = dirname($php_dir) . '/apache/bin/curl-ca-bundle.crt';
    $kandidat[] = $php_dir . '/curl-ca-bundle.crt';
    foreach ($kandidat as $f) {
        if ($f && @is_file($f)) {
            return $f;
        }
    }
    return null;
}

function kirim_smtp($cfg, $dari_email, $ke_email, $header, $badan)
{
    $host = $cfg['host'];
    $port = (int) $cfg['port'];
    $alamat = ($cfg['enkripsi'] === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;

    if (($cfg['enkripsi'] === 'ssl' || $cfg['enkripsi'] === 'tls') && !extension_loaded('openssl')) {
        throw new RuntimeException('Ekstensi openssl PHP belum aktif. Aktifkan extension=openssl di php.ini lalu restart Apache.');
    }

    $verifikasi = $cfg['verifikasi_ssl'] ?? true;
    $ssl = ['verify_peer' => $verifikasi, 'verify_peer_name' => $verifikasi, 'peer_name' => $host,
            'allow_self_signed' => !$verifikasi];
    $ca = cari_cafile($cfg);
    if ($ca) {
        $ssl['cafile'] = $ca;
    }
    $konteks = stream_context_create(['ssl' => $ssl]);

    $fp = @stream_socket_client($alamat, $errno, $errstr, (int) $cfg['timeout'], STREAM_CLIENT_CONNECT, $konteks);
    if (!$fp) {
        throw new RuntimeException("Tidak bisa terhubung ke server SMTP $host:$port ($errstr). "
            . 'Cek host/port, koneksi internet, atau firewall/antivirus.');
    }
    stream_set_timeout($fp, (int) $cfg['timeout']);
    try {
        smtp_perintah($fp, null, 220);
        $nama_host = gethostname() ?: 'localhost';
        smtp_perintah($fp, "EHLO $nama_host", 250);
        if ($cfg['enkripsi'] === 'tls') {
            smtp_perintah($fp, 'STARTTLS', 220);
            $ok = @stream_socket_enable_crypto($fp, true,
                STREAM_CRYPTO_METHOD_TLS_CLIENT | (defined('STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT') ? STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT : 0));
            if (!$ok) {
                $e = error_get_last();
                throw new RuntimeException('Gagal mengaktifkan enkripsi TLS'
                    . ($e ? ': ' . $e['message'] : '') . '. '
                    . ($ca ? '' : 'Sertifikat CA tidak ditemukan: isi "cafile" di config/mail.php dengan path cacert.pem. ')
                    . 'Sebagai langkah terakhir untuk komputer lokal, set "verifikasi_ssl" => false.');
            }
            smtp_perintah($fp, "EHLO $nama_host", 250);
        }
        if ($cfg['username'] !== '') {
            smtp_perintah($fp, 'AUTH LOGIN', 334);
            smtp_perintah($fp, base64_encode($cfg['username']), 334);
            try {
                smtp_perintah($fp, base64_encode($cfg['password']), 235);
            } catch (RuntimeException $e) {
                throw new RuntimeException($e->getMessage() . ' (Login ditolak: untuk Gmail pakai App Password 16 karakter, bukan password akun.)');
            }
        }
        smtp_perintah($fp, 'MAIL FROM:<' . bersihkan_header($dari_email) . '>', 250);
        smtp_perintah($fp, 'RCPT TO:<' . bersihkan_header($ke_email) . '>', [250, 251]);
        smtp_perintah($fp, 'DATA', 354);
        // Titik di awal baris harus digandakan (dot-stuffing)
        $data = preg_replace('/^\./m', '..', $header . "\r\n\r\n" . $badan);
        fwrite($fp, $data . "\r\n.\r\n");
        smtp_perintah($fp, null, 250);
        @fwrite($fp, "QUIT\r\n");
    } finally {
        fclose($fp);
    }
}

// Kirim satu email. Mengembalikan [berhasil(bool), keterangan(string)]. Tidak melempar exception.
function kirim_email($ke_email, $ke_nama, $subjek, $teks, $html)
{
    $cfg = mail_config();
    $dari_email = $cfg['dari_email'] !== '' ? $cfg['dari_email'] : $cfg['username'];
    if ($dari_email === '') {
        $dari_email = 'noreply@localhost';
    }
    [$header, $badan] = rakit_mime($dari_email, $cfg['dari_nama'], $ke_email, $ke_nama, $subjek, $teks, $html);

    try {
        switch ($cfg['driver']) {
            case 'smtp':
                if ($cfg['username'] === '' || $cfg['password'] === '') {
                    return [false, 'SMTP belum dikonfigurasi. Isi username & password di config/mail.php.'];
                }
                kirim_smtp($cfg, $dari_email, $ke_email, $header, $badan);
                return [true, 'Terkirim via SMTP'];

            case 'mail':
                // mail() menambahkan header To & Subject sendiri, jadi dibuang dari $header
                $hdr = implode("\r\n", array_filter(explode("\r\n", $header),
                    fn($l) => !preg_match('/^(To|Subject):/i', $l)));
                if (!@mail($ke_email, header_utf8($subjek), $badan, $hdr)) {
                    return [false, 'Fungsi mail() PHP gagal. Cek pengaturan sendmail di php.ini atau gunakan driver smtp.'];
                }
                return [true, 'Terkirim via mail()'];

            default: // 'log' = simulasi
                $dir = dirname(__DIR__) . '/storage/email_log';
                if (!is_dir($dir)) {
                    mkdir($dir, 0775, true);
                }
                $nama = date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.eml';
                file_put_contents($dir . '/' . $nama, $header . "\r\n\r\n" . $badan);
                return [true, 'SIMULASI: disimpan di storage/email_log/' . $nama . ' (tidak benar-benar dikirim)'];
        }
    } catch (Throwable $e) {
        return [false, mb_substr($e->getMessage(), 0, 480)];
    }
}

// Kirim email hasil seleksi untuk satu lamaran + catat ke log_email.
// Hasil: ['ok' => bool, 'pesan' => string]
function kirim_email_hasil($koneksi, $id_lamaran)
{
    $stmt = mysqli_prepare($koneksi,
        "SELECT a.status_lamaran, p.kode_pelamar, p.nama_lengkap, p.email,
                l.judul_lowongan, d.nama_departemen
         FROM lamaran a
         JOIN pelamar p ON a.id_pelamar = p.id_pelamar
         JOIN lowongan l ON a.id_lowongan = l.id_lowongan
         JOIN jabatan j ON l.id_jabatan = j.id_jabatan
         JOIN departemen d ON j.id_departemen = d.id_departemen
         WHERE a.id_lamaran = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id_lamaran);
    mysqli_stmt_execute($stmt);
    $r = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if (!$r) {
        return ['ok' => false, 'pesan' => 'Data lamaran tidak ditemukan.'];
    }
    if (!in_array($r['status_lamaran'], ['Diterima', 'Ditolak'], true)) {
        return ['ok' => false, 'pesan' => 'Tetapkan keputusan (Diterima/Ditolak) terlebih dahulu sebelum mengirim email.'];
    }
    if (!filter_var($r['email'], FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'pesan' => 'Alamat email pelamar tidak valid.'];
    }

    $jenis = $r['status_lamaran'];
    $isi = susun_email_hasil($jenis, [
        'nama' => $r['nama_lengkap'], 'posisi' => $r['judul_lowongan'],
        'departemen' => $r['nama_departemen'], 'kode' => $r['kode_pelamar'],
    ], mail_config());

    [$ok, $ket] = kirim_email($r['email'], $r['nama_lengkap'], $isi['subjek'], $isi['teks'], $isi['html']);

    $status = $ok ? 'Terkirim' : 'Gagal';
    $stmt = mysqli_prepare($koneksi,
        "INSERT INTO log_email (id_lamaran, jenis_email, email_tujuan, subjek, status_kirim, keterangan)
         VALUES (?, ?, ?, ?, ?, ?)");
    $ket = mb_substr($ket, 0, 250);
    mysqli_stmt_bind_param($stmt, 'isssss', $id_lamaran, $jenis, $r['email'], $isi['subjek'], $status, $ket);
    mysqli_stmt_execute($stmt);

    return ['ok' => $ok, 'pesan' => $ok
        ? "Email \"$jenis\" untuk {$r['nama_lengkap']} ({$r['email']}) berhasil diproses. $ket"
        : "Email untuk {$r['nama_lengkap']} gagal dikirim: $ket"];
}
