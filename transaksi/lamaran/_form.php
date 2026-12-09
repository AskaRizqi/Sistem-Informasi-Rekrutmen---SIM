<?php
// Form bersama untuk tambah.php dan edit.php.
// Variabel dari halaman pemanggil: $data, $action, $mode ('tambah' atau 'edit')
$opsi_tahapan = mysqli_query($koneksi,
    "SELECT id_tahapan, nama_tahapan FROM tahapan_seleksi
     WHERE status = 'Aktif' OR id_tahapan = " . (int) ($data['id_tahapan'] ?? 0) . "
     ORDER BY urutan");

if ($mode === 'tambah') {
    // Hanya lowongan yang statusnya Buka
    $opsi_lowongan = mysqli_query($koneksi,
        "SELECT l.id_lowongan, l.judul_lowongan, d.nama_departemen
         FROM lowongan l
         JOIN jabatan j ON l.id_jabatan = j.id_jabatan
         JOIN departemen d ON j.id_departemen = d.id_departemen
         WHERE l.status = 'Buka'
         ORDER BY l.judul_lowongan");
}
?>
<form method="post" action="<?= e($action) ?>" class="row g-3">

    <?php if ($mode === 'edit'): ?>
        <input type="hidden" name="id_lamaran" value="<?= (int) $data['id_lamaran'] ?>">
        <div class="col-12 order-0">
            <div class="kotak-info small">
                <div class="row g-3">
                    <div class="col-6 col-md-3"><div class="text-muted">Kode Pelamar</div><strong><?= e($data['kode_pelamar']) ?></strong></div>
                    <div class="col-6 col-md-3"><div class="text-muted">Posisi Dilamar</div><strong><?= e($data['judul_lowongan']) ?></strong></div>
                    <div class="col-6 col-md-3"><div class="text-muted">Departemen</div><strong><?= e($data['nama_departemen']) ?></strong></div>
                    <div class="col-6 col-md-3"><div class="text-muted">Tanggal Lamaran</div><strong><?= tgl($data['tanggal_lamaran']) ?></strong></div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Data pelamar -->
    <div class="col-12 <?= $mode === 'edit' ? 'order-2' : 'order-1' ?>">
        <h2 class="fs-6 fw-bold border-bottom pb-2 mb-3">Data Pelamar</h2>
        <div class="row g-3">
            <div class="col-md-6">
                <label for="nama_lengkap" class="form-label">Nama Lengkap</label>
                <input type="text" class="form-control" id="nama_lengkap" name="nama_lengkap"
                       value="<?= e($data['nama_lengkap'] ?? '') ?>" maxlength="150" required>
            </div>
            <div class="col-md-6">
                <label for="email" class="form-label">Email</label>
                <input type="email" class="form-control" id="email" name="email"
                       value="<?= e($data['email'] ?? '') ?>" maxlength="100" required>
                <?php if ($mode === 'tambah'): ?>
                    <div class="form-text">Jika email sudah terdaftar, lamaran ditambahkan ke data pelamar yang sama.</div>
                <?php endif; ?>
            </div>
            <div class="col-md-6">
                <label for="no_hp" class="form-label">No. HP</label>
                <input type="text" class="form-control" id="no_hp" name="no_hp"
                       value="<?= e($data['no_hp'] ?? '') ?>" maxlength="20" required>
            </div>
            <div class="col-md-6">
                <label for="pendidikan_terakhir" class="form-label">Pendidikan Terakhir</label>
                <select class="form-select" id="pendidikan_terakhir" name="pendidikan_terakhir" required>
                    <?php foreach (PENDIDIKAN as $opsi): ?>
                        <option value="<?= e($opsi) ?>" <?= ($data['pendidikan_terakhir'] ?? 'S1') === $opsi ? 'selected' : '' ?>><?= e($opsi) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12">
                <label for="alamat" class="form-label">Alamat</label>
                <textarea class="form-control" id="alamat" name="alamat" rows="2" maxlength="500"><?= e($data['alamat'] ?? '') ?></textarea>
            </div>
        </div>
    </div>

    <!-- Lamaran dan proses seleksi -->
    <div class="col-12 <?= $mode === 'edit' ? 'order-1' : 'order-2' ?>">
        <h2 class="fs-6 fw-bold border-bottom pb-2 mb-3">Lamaran dan Proses Seleksi</h2>
        <div class="row g-3">
            <?php if ($mode === 'tambah'): ?>
                <div class="col-md-8">
                    <label for="id_lowongan" class="form-label">Posisi yang Dilamar</label>
                    <select class="form-select" id="id_lowongan" name="id_lowongan" required>
                        <option value="">-- Pilih lowongan --</option>
                        <?php while ($o = mysqli_fetch_assoc($opsi_lowongan)): ?>
                            <option value="<?= (int) $o['id_lowongan'] ?>" <?= (int) ($data['id_lowongan'] ?? 0) === (int) $o['id_lowongan'] ? 'selected' : '' ?>>
                                <?= e($o['judul_lowongan']) ?> (<?= e($o['nama_departemen']) ?>)
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="tanggal_lamaran" class="form-label">Tanggal Lamaran</label>
                    <input type="date" class="form-control" id="tanggal_lamaran" name="tanggal_lamaran"
                           value="<?= e($data['tanggal_lamaran'] ?? date('Y-m-d')) ?>" required>
                </div>
            <?php endif; ?>

            <div class="col-md-6">
                <label for="id_tahapan" class="form-label">Tahapan Saat Ini</label>
                <select class="form-select" id="id_tahapan" name="id_tahapan" required>
                    <?php while ($o = mysqli_fetch_assoc($opsi_tahapan)): ?>
                        <option value="<?= (int) $o['id_tahapan'] ?>" <?= (int) ($data['id_tahapan'] ?? 0) === (int) $o['id_tahapan'] ? 'selected' : '' ?>>
                            <?= e($o['nama_tahapan']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label for="status_lamaran" class="form-label">Status Lamaran</label>
                <select class="form-select" id="status_lamaran" name="status_lamaran" required>
                    <?php foreach (STATUS_LAMARAN as $opsi): ?>
                        <option value="<?= e($opsi) ?>" <?= ($data['status_lamaran'] ?? 'Proses') === $opsi ? 'selected' : '' ?>><?= e($opsi) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 form-text mt-0">
                Proses = masih berjalan. Selesai = semua tahapan selesai, menunggu keputusan.
                Diterima / Ditolak = keputusan akhir.
            </div>
        </div>
    </div>

    <div class="col-12 order-3 d-flex gap-2">
        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Simpan</button>
        <a href="index.php" class="btn btn-outline-secondary">Batal</a>
    </div>
</form>
