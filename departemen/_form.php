<?php
// Form bersama untuk tambah.php dan edit.php.
// Variabel dari halaman pemanggil: $data (nilai isian), $action (tujuan form)

?>
<form method="post" action="<?= e($action) ?>" class="row g-3">
    <?php if (!empty($data['id_departemen'])): ?>
        <input type="hidden" name="id_departemen" value="<?= (int) $data['id_departemen'] ?>">
    <?php endif; ?>
    <div class="col-md-6">
        <label for="kode_departemen" class="form-label">Kode Departemen</label>
        <input type="text" class="form-control" id="kode_departemen" name="kode_departemen" value="<?= e($data['kode_departemen'] ?? '') ?>" maxlength="20" placeholder="Contoh: D006" required>
    </div>
    <div class="col-md-6">
        <label for="nama_departemen" class="form-label">Nama Departemen</label>
        <input type="text" class="form-control" id="nama_departemen" name="nama_departemen" value="<?= e($data['nama_departemen'] ?? '') ?>" maxlength="100" required>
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
