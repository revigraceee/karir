<?php
/**
 * Komponen Input Kategori Pekerjaan (Pilih, Tambah Baru, & Edit Nama)
 * Digunakan pada admin/jobs/create.php dan admin/jobs/edit.php
 */
$selectedCatVal = (string) ($form['category_id'] ?? '');
$newCategoryVal = (string) ($form['new_category'] ?? '');
$editCategoryVal = (string) ($form['edit_category_name'] ?? '');
?>
<div class="col-md-4" id="job-category-field" data-endpoint="<?= e(base_url('admin/jobs/category_action.php')) ?>">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <label for="category_id" class="form-label small fw-semibold mb-0">Kategori Pekerjaan</label>
        <div class="d-inline-flex gap-2 small">
            <button type="button" id="btn-edit-category" class="btn btn-link btn-sm p-0 text-decoration-none" title="Edit nama kategori terpilih">
                <i class="bi bi-pencil-square"></i> Edit
            </button>
            <button type="button" id="btn-add-category" class="btn btn-link btn-sm p-0 text-decoration-none text-success" title="Tambah kategori baru">
                <i class="bi bi-plus-circle"></i> Tambah Lain
            </button>
        </div>
    </div>

    <select id="category_id" name="category_id" class="form-select">
        <option value="">-- Pilih Kategori --</option>
        <?php foreach ($categories as $cat): ?>
            <option value="<?= (int) $cat['id'] ?>" <?= $selectedCatVal === (string) $cat['id'] ? 'selected' : '' ?>>
                <?= e($cat['name']) ?>
            </option>
        <?php endforeach; ?>
        <option value="__new__" <?= $selectedCatVal === '__new__' ? 'selected' : '' ?>>+ Tambah Kategori Lain...</option>
    </select>

    <!-- Panel Tambah Kategori Baru -->
    <div id="new-category-box" class="mt-2 p-2 bg-light border rounded-3 <?= $selectedCatVal === '__new__' || $newCategoryVal !== '' ? '' : 'd-none' ?>">
        <label for="new_category" class="form-label small text-muted mb-1">Nama Kategori Baru</label>
        <div class="input-group input-group-sm">
            <input type="text" id="new_category" name="new_category" class="form-control" value="<?= e($newCategoryVal) ?>" placeholder="Contoh: Keuangan & Akuntansi">
            <button type="button" id="btn-save-new-category" class="btn btn-uam">Simpan</button>
            <button type="button" id="btn-cancel-new-category" class="btn btn-outline-secondary" title="Batal"><i class="bi bi-x-lg"></i></button>
        </div>
    </div>

    <!-- Panel Edit Kategori Terpilih -->
    <div id="edit-category-box" class="mt-2 p-2 bg-light border rounded-3 <?= $editCategoryVal !== '' ? '' : 'd-none' ?>">
        <label for="edit_category_name" class="form-label small text-muted mb-1">Ubah Nama Kategori</label>
        <div class="input-group input-group-sm">
            <input type="text" id="edit_category_name" name="edit_category_name" class="form-control" value="<?= e($editCategoryVal) ?>" placeholder="Nama kategori baru...">
            <button type="button" id="btn-save-edit-category" class="btn btn-primary">Simpan</button>
            <button type="button" id="btn-cancel-edit-category" class="btn btn-outline-secondary" title="Batal"><i class="bi bi-x-lg"></i></button>
        </div>
    </div>

    <div id="category-feedback" class="small mt-1 d-none"></div>
</div>
