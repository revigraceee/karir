<?php
/**
 * Tambah Lowongan Kerja Baru (Admin & Super Admin)
 * Website Portal Karir UAM
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';

$adminUser = requireAdmin();

$categories = $pdo->query('SELECT id, name FROM job_categories ORDER BY name ASC')->fetchAll();
$errors = [];
$form = [
    'title'            => '',
    'company_name'     => '',
    'location'         => '',
    'category_id'      => '',
    'target_audience'  => 'semua',
    'description'      => '',
    'requirements'     => '',
    'apply_url'        => '',
    'deadline'         => date('Y-m-d', strtotime('+14 days')),
    'thumbnail_source' => 'upload',
    'thumbnail_url'    => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $form['title'] = trim($_POST['title'] ?? '');
    $form['company_name'] = trim($_POST['company_name'] ?? '');
    $form['location'] = trim($_POST['location'] ?? '');
    $form['category_id'] = trim($_POST['category_id'] ?? '');
    $form['target_audience'] = trim($_POST['target_audience'] ?? 'semua');
    $form['description'] = trim($_POST['description'] ?? '');
    $form['requirements'] = trim($_POST['requirements'] ?? '');
    $form['apply_url'] = trim($_POST['apply_url'] ?? '');
    $form['deadline'] = trim($_POST['deadline'] ?? '');
    $form['thumbnail_source'] = ($_POST['thumbnail_source'] ?? 'upload') === 'url' ? 'url' : 'upload';
    $form['thumbnail_url'] = trim($_POST['thumbnail_url'] ?? '');

    if ($form['title'] === '') {
        $errors[] = 'Judul posisi wajib diisi.';
    }
    if ($form['company_name'] === '') {
        $errors[] = 'Nama perusahaan wajib diisi.';
    }
    if ($form['location'] === '') {
        $errors[] = 'Lokasi wajib diisi.';
    }
    if (!in_array($form['target_audience'], ['semua', 'umum', 'alumni', 'mahasiswa'], true)) {
        $errors[] = 'Target pelamar tidak valid.';
    }
    if ($form['description'] === '') {
        $errors[] = 'Deskripsi pekerjaan wajib diisi.';
    }
    if ($form['requirements'] === '') {
        $errors[] = 'Kualifikasi wajib diisi.';
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $form['deadline'])) {
        $errors[] = 'Format tanggal tenggat waktu tidak valid.';
    }

    $uploadedLogo = null;
    if (empty($errors) && isset($_FILES['company_logo'])) {
        $uploadResult = upload_image($_FILES['company_logo'], 'logos');
        if (!$uploadResult['success']) {
            $errors[] = $uploadResult['error'];
        } else {
            $uploadedLogo = $uploadResult['path'];
        }
    }

    $thumbnailValue = null;
    if (empty($errors)) {
        $thumbRes = process_thumbnail_input(
            $form['thumbnail_source'],
            $_FILES['thumbnail_file'] ?? [],
            $form['thumbnail_url']
        );
        if (!$thumbRes['success']) {
            $errors[] = $thumbRes['error'];
        } elseif ($thumbRes['has_new']) {
            $thumbnailValue = $thumbRes['path'];
        }
    }

    if (empty($errors)) {
        $categoryId = $form['category_id'] !== '' ? (int) $form['category_id'] : null;

        $stmt = $pdo->prepare('
            INSERT INTO jobs (category_id, created_by, title, company_name, company_logo, thumbnail, location, target_audience, description, requirements, apply_url, deadline)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        $stmt->execute([
            $categoryId,
            $adminUser['id'],
            $form['title'],
            $form['company_name'],
            $uploadedLogo,
            $thumbnailValue,
            $form['location'],
            $form['target_audience'],
            $form['description'],
            $form['requirements'],
            $form['apply_url'] !== '' ? $form['apply_url'] : null,
            $form['deadline'],
        ]);

        set_flash('success', 'Lowongan kerja "' . $form['title'] . '" berhasil dipublikasikan.');
        redirect('admin/jobs/index.php');
    }
}

$pageTitle = 'Tambah Lowongan Kerja';
include __DIR__ . '/../../includes/admin_sidebar.php';
?>

<div class="mb-3">
    <a href="<?= e(base_url('admin/jobs/index.php')) ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Loker
    </a>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-4">
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger small">
                <ul class="mb-0 ps-3">
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" action="<?= e(base_url('admin/jobs/create.php')) ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>

            <div class="row g-3">
                <div class="col-md-6">
                    <label for="title" class="form-label small fw-semibold">Judul Posisi <span class="text-danger">*</span></label>
                    <input type="text" id="title" name="title" class="form-control" value="<?= e($form['title']) ?>" required placeholder="Contoh: Apoteker Penanggung Jawab">
                </div>
                <div class="col-md-6">
                    <label for="company_name" class="form-label small fw-semibold">Nama Perusahaan / Instansi <span class="text-danger">*</span></label>
                    <input type="text" id="company_name" name="company_name" class="form-control" value="<?= e($form['company_name']) ?>" required placeholder="Contoh: RS Anwar Medika">
                </div>

                <div class="col-md-4">
                    <label for="location" class="form-label small fw-semibold">Lokasi <span class="text-danger">*</span></label>
                    <input type="text" id="location" name="location" class="form-control" value="<?= e($form['location']) ?>" required placeholder="Contoh: Sidoarjo, Jawa Timur">
                </div>
                <div class="col-md-4">
                    <label for="category_id" class="form-label small fw-semibold">Kategori Pekerjaan</label>
                    <select id="category_id" name="category_id" class="form-select">
                        <option value="">-- Pilih Kategori --</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= (int) $cat['id'] ?>" <?= (string) $form['category_id'] === (string) $cat['id'] ? 'selected' : '' ?>>
                                <?= e($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="target_audience" class="form-label small fw-semibold">Target Pelamar <span class="text-danger">*</span></label>
                    <select id="target_audience" name="target_audience" class="form-select" required>
                        <option value="semua" <?= $form['target_audience'] === 'semua' ? 'selected' : '' ?>>Semua Pelamar</option>
                        <option value="mahasiswa" <?= $form['target_audience'] === 'mahasiswa' ? 'selected' : '' ?>>Mahasiswa UAM</option>
                        <option value="alumni" <?= $form['target_audience'] === 'alumni' ? 'selected' : '' ?>>Alumni UAM</option>
                        <option value="umum" <?= $form['target_audience'] === 'umum' ? 'selected' : '' ?>>Masyarakat Umum</option>
                    </select>
                </div>

                <div class="col-md-4">
                    <label for="deadline" class="form-label small fw-semibold">Tanggal Tenggat Waktu (Deadline) <span class="text-danger">*</span></label>
                    <input type="date" id="deadline" name="deadline" class="form-control" value="<?= e($form['deadline']) ?>" required>
                    <div class="form-text">Jika melewati tanggal hari ini, loker otomatis turun ke urutan bawah.</div>
                </div>
                <div class="col-md-4">
                    <label for="apply_url" class="form-label small fw-semibold">Tautan / Kontak Melamar</label>
                    <input type="text" id="apply_url" name="apply_url" class="form-control" value="<?= e($form['apply_url']) ?>" placeholder="https://... atau mailto:hrd@...">
                </div>
                <div class="col-md-4">
                    <label for="company_logo" class="form-label small fw-semibold">Logo Perusahaan (Opsional)</label>
                    <input type="file" id="company_logo" name="company_logo" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                    <div class="form-text">Format JPG/PNG/WEBP, maks. 2 MB.</div>
                </div>

                <div class="col-12">
                    <div class="border rounded-3 p-3 bg-light">
                        <label class="form-label small fw-semibold d-block mb-2">Thumbnail / Poster Lowongan (Opsional)</label>
                        <div class="d-flex flex-wrap gap-3 mb-3 small">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="thumbnail_source" id="thumb_src_upload" value="upload" <?= $form['thumbnail_source'] === 'upload' ? 'checked' : '' ?>>
                                <label class="form-check-label fw-medium" for="thumb_src_upload">
                                    <i class="bi bi-upload me-1"></i>Upload File Gambar
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="thumbnail_source" id="thumb_src_url" value="url" <?= $form['thumbnail_source'] === 'url' ? 'checked' : '' ?>>
                                <label class="form-check-label fw-medium" for="thumb_src_url">
                                    <i class="bi bi-link-45deg me-1"></i>Link Google Drive / URL Gambar
                                </label>
                            </div>
                        </div>

                        <div id="thumbnail-upload-group">
                            <input type="file" id="thumbnail_file" name="thumbnail_file" class="form-control bg-white" accept=".jpg,.jpeg,.png,.webp">
                            <div class="form-text">Unggah poster/banner loker (JPG, PNG, WEBP, maks. 2 MB).</div>
                        </div>

                        <div id="thumbnail-url-group" class="d-none">
                            <input type="url" id="thumbnail_url" name="thumbnail_url" class="form-control bg-white" value="<?= e($form['thumbnail_url']) ?>" placeholder="https://drive.google.com/file/d/.../view?usp=sharing atau URL gambar">
                            <div class="form-text">Untuk link Google Drive, pastikan izin berbagi file diset ke <strong>"Siapa saja yang memiliki link"</strong>.</div>
                        </div>
                    </div>
                </div>

                <div class="col-12">
                    <label for="description" class="form-label small fw-semibold">Deskripsi Pekerjaan <span class="text-danger">*</span></label>
                    <textarea id="description" name="description" rows="4" class="form-control" required><?= e($form['description']) ?></textarea>
                </div>
                <div class="col-12">
                    <label for="requirements" class="form-label small fw-semibold">Kualifikasi &amp; Persyaratan <span class="text-danger">*</span></label>
                    <textarea id="requirements" name="requirements" rows="4" class="form-control" required><?= e($form['requirements']) ?></textarea>
                </div>
            </div>

            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn btn-uam px-4">Simpan Lowongan</button>
                <a href="<?= e(base_url('admin/jobs/index.php')) ?>" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../../includes/admin_footer.php'; ?>
