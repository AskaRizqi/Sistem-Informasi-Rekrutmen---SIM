<?php
// Form bersama untuk tambah.php dan edit.php.
// Variabel dari halaman pemanggil: $data (nilai isian), $action (tujuan form)
$opsi_id_departemen = mysqli_query($koneksi,
    "SELECT id_departemen AS nilai, nama_departemen AS teks FROM departemen WHERE status = 'Aktif' OR id_departemen = " . (int) ($data['id_departemen'] ?? 0) . " ORDER BY nama_departemen");
?>
<form method="post" action="<?= e($action) ?>" class="row g-3">
    <?php if (!empty($data['id_jabatan'])): ?>
        <input type="hidden" name="id_jabatan" value="<?= (int) $data['id_jabatan'] ?>">
    <?php endif; ?>
    <div class="col-md-6">
        <label for="kode_jabatan" class="form-label">Kode Jabatan</label>
        <input type="text" class="form-control" id="kode_jabatan" name="kode_jabatan" value="<?= e($data['kode_jabatan'] ?? '') ?>" maxlength="20" placeholder="Contoh: J009" required>
    </div>
    <div class="col-md-6">
        <label for="nama_jabatan" class="form-label">Nama Jabatan</label>
        <input type="text" class="form-control" id="nama_jabatan" name="nama_jabatan" value="<?= e($data['nama_jabatan'] ?? '') ?>" maxlength="100" required>
    </div>
    <div class="col-md-6">
        <label for="id_departemen" class="form-label">Departemen</label>
        <select class="form-select" id="id_departemen" name="id_departemen" required>
            <option value="">-- Pilih Departemen --</option>
            <?php while ($o = mysqli_fetch_assoc($opsi_id_departemen)): ?>
                <option value="<?= (int) $o['nilai'] ?>" <?= (int) ($data['id_departemen'] ?? 0) === (int) $o['nilai'] ? 'selected' : '' ?>><?= e($o['teks']) ?></option>
            <?php endwhile; ?>
        </select>
    </div>
    <div class="col-md-6">
        <label for="status" class="form-label">Status</label>
        <select class="form-select" id="status" name="status" required>
            <?php foreach (['Aktif', 'Nonaktif'] as $opsi): ?>
                <option value="<?= e($opsi) ?>" <?= ($data['status'] ?? 'Aktif') === $opsi ? 'selected' : '' ?>><?= e($opsi) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-12 d-flex gap-2">
        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Simpan</button>
        <a href="index.php" class="btn btn-outline-secondary">Batal</a>
    </div>
</form>
