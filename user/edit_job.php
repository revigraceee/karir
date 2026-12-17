<?php
/**
 * Edit Info Lowongan Kerja Milik Pengguna (Untuk User Luar / Terverifikasi)
 * Website Portal Karir UAM
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

$user = requireVerifiedUser();

$jobId = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM jobs WHERE id = ? AND created_by = ? LIMIT 1');
$stmt->execute([$jobId, $user['id']]);
$job = $stmt->fetch();

if (!$job) {
    set_flash('warning', 'Lowongan tidak ditemukan atau Anda tidak memiliki akses.');
    redirect('user/my_jobs.php');
}

$shareReq = get_job_share_request($pdo, (int) $user['id']);
if (($shareReq['status'] ?? null) === 'rejected') {
    set_flash('warning', 'Izin berbagi loker Anda sedang ditolak/dicabut oleh Admin sehingga lowongan tidak dapat diubah.');
    redirect('user/my_jobs.php');
}

if (($job['approval_status'] ?? 'approved') === 'approved') {
    set_flash('warning', 'Lowongan yang sudah disetujui dan tayang tidak dapat diubah langsung oleh pengguna untuk mencegah penyalahgunaan. Hubungi Admin jika ada pembaruan.');
    redirect('user/my_jobs.php');
}

$categories = $pdo->query('SELECT id, name FROM job_categories ORDER BY name ASC')->fetchAll();
$errors = [];

$currentThumb = (string) ($job['thumbnail'] ?? '');
$isThumbUrl = $currentThumb !== '' && preg_match('#^https?://#i', $currentThumb);

$form = [
    'title'            => $job['title'],
    'company_name'     => $job['company_name'],
    'location'         => $job['location'],
    'job_type'         => $job['job_type'] ?: 'Full-Time',
    'salary_range'     => (string) ($job['salary_range'] ?? ''),
    'category_id'      => (string) ($job['category_id'] ?? ''),
    'target_audience'  => $job['target_audience'],
    'description'      => $job['description'],
    'requirements'     => $job['requirements'],
    'skills'           => (string) ($job['skills'] ?? ''),
    'benefits'         => (string) ($job['benefits'] ?? ''),
    'company_info'     => (string) ($job['company_info'] ?? ''),
    'apply_url'        => (string) ($job['apply_url'] ?? ''),
    'deadline'         => $job['deadline'],
    'thumbnail_source' => $isThumbUrl ? 'url' : 'upload',
    'thumbnail_url'    => $isThumbUrl ? $currentThumb : '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $parsed = prepare_job_submission($_POST, $_FILES, $job);
    $errors = $parsed['errors'];
    $form = $parsed['form'];

    if (empty($errors)) {
        $d = $parsed['data'];
        $upd = $pdo->prepare('
            UPDATE jobs
            SET category_id = ?, title = ?, company_name = ?, company_logo = ?, thumbnail = ?, location = ?, job_type = ?, salary_range = ?, target_audience = ?, description = ?, requirements = ?, skills = ?, benefits = ?, company_info = ?, apply_url = ?, deadline = ?, approval_status = "pending", rejection_note = NULL
            WHERE id = ? AND created_by = ?
        ');
        $upd->execute([
            $d['category_id'],
            $d['title'],
            $d['company_name'],
            $d['company_logo'],
            $d['thumbnail'],
            $d['location'],
            $d['job_type'],
            $d['salary_range'],
            $d['target_audience'],
            $d['description'],
            $d['requirements'],
            $d['skills'],
            $d['benefits'],
            $d['company_info'],
            $d['apply_url'],
            $d['deadline'],
            $jobId,
            $user['id'],
        ]);

        set_flash('success', 'Perubahan info lowongan disimpan dan dikirim ulang untuk ditinjau Admin.');
        redirect('user/my_jobs.php');
    }
}

$pageTitle = 'Edit Info Lowongan';
include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <div class="mb-3">
        <a href="<?= e(base_url('user/my_jobs.php')) ?>" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Dasbor Bagikan Loker
        </a>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4 p-md-5">
            <div class="mb-4">
                <h1 class="h4 fw-bold mb-1">Edit Info Lowongan Kerja</h1>
                <p class="small text-muted mb-0">Setelah diperbarui, info lowongan akan ditinjau kembali oleh Admin sebelum tayang.</p>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger small">
                    <ul class="mb-0 ps-3">
                        <?php foreach ($errors as $err): ?>
                            <li><?= e($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" action="<?= e(base_url('user/edit_job.php?id=' . $jobId)) ?>" enctype="multipart/form-data">
                <?= csrf_field() ?>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="title" class="form-label small fw-semibold">Judul Posisi <span class="text-danger">*</span></label>
                        <input type="text" id="title" name="title" class="form-control" value="<?= e($form['title']) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label for="company_name" class="form-label small fw-semibold">Nama Perusahaan / Instansi <span class="text-danger">*</span></label>
                        <input type="text" id="company_name" name="company_name" class="form-control" value="<?= e($form['company_name']) ?>" required>
                    </div>

                    <div class="col-md-4">
                        <label for="location" class="form-label small fw-semibold">Lokasi <span class="text-danger">*</span></label>
                        <input type="text" id="location" name="location" class="form-control" value="<?= e($form['location']) ?>" required>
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
                        <label for="job_type" class="form-label small fw-semibold">Tipe Pekerjaan <span class="text-danger">*</span></label>
                        <select id="job_type" name="job_type" class="form-select" required>
                            <?php foreach (['Full-Time', 'Part-Time', 'Magang / Part-Time', 'Magang', 'Kontrak', 'Freelance'] as $jt): ?>
                                <option value="<?= e($jt) ?>" <?= $form['job_type'] === $jt ? 'selected' : '' ?>><?= e($jt) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="salary_range" class="form-label small fw-semibold">Kisaran Gaji</label>
                        <input type="text" id="salary_range" name="salary_range" class="form-control" value="<?= e($form['salary_range']) ?>">
                    </div>
                    <div class="col-md-4">
                        <label for="deadline" class="form-label small fw-semibold">Deadline Pendaftaran <span class="text-danger">*</span></label>
                        <input type="date" id="deadline" name="deadline" class="form-control" value="<?= e($form['deadline']) ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label for="apply_url" class="form-label small fw-semibold">Tautan / Email / Kontak Melamar</label>
                        <input type="text" id="apply_url" name="apply_url" class="form-control" value="<?= e($form['apply_url']) ?>">
                    </div>
                    <div class="col-md-6">
                        <label for="company_logo" class="form-label small fw-semibold">Ganti Logo Perusahaan</label>
                        <input type="file" id="company_logo" name="company_logo" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                        <?php if (!empty($job['company_logo'])): ?>
                            <div class="mt-2 d-flex align-items-center gap-2">
                                <img src="<?= e(base_url($job['company_logo'])) ?>" alt="Logo" style="height: 34px;" class="rounded border">
                                <div class="form-check small mb-0">
                                    <input class="form-check-input" type="checkbox" id="remove_logo" name="remove_logo">
                                    <label class="form-check-label text-danger" for="remove_logo">Hapus logo</label>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="col-12">
                        <div class="border rounded-3 p-3 bg-light">
                            <label class="form-label small fw-semibold d-block mb-2">Thumbnail / Poster Lowongan (Opsional)</label>
                            <?php if (!empty($job['thumbnail'])): ?>
                                <div class="mb-3 d-flex align-items-center gap-3 p-2 bg-white rounded border">
                                    <img src="<?= e(media_url($job['thumbnail'])) ?>" alt="Thumbnail" style="height: 60px; width: 100px; object-fit: cover;" class="rounded border">
                                    <div class="form-check small mb-0">
                                        <input class="form-check-input" type="checkbox" id="remove_thumbnail" name="remove_thumbnail">
                                        <label class="form-check-label text-danger" for="remove_thumbnail">Hapus thumbnail saat ini</label>
                                    </div>
                                </div>
                            <?php endif; ?>
                            <div class="d-flex flex-wrap gap-3 mb-3 small">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="thumbnail_source" id="thumb_src_upload" value="upload" <?= $form['thumbnail_source'] === 'upload' ? 'checked' : '' ?>>
                                    <label class="form-check-label fw-medium" for="thumb_src_upload"><i class="bi bi-upload me-1"></i>Upload File Gambar</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="thumbnail_source" id="thumb_src_url" value="url" <?= $form['thumbnail_source'] === 'url' ? 'checked' : '' ?>>
                                    <label class="form-check-label fw-medium" for="thumb_src_url"><i class="bi bi-link-45deg me-1"></i>Link Google Drive / URL Gambar</label>
                                </div>
                            </div>
                            <div id="thumbnail-upload-group">
                                <input type="file" id="thumbnail_file" name="thumbnail_file" class="form-control bg-white" accept=".jpg,.jpeg,.png,.webp">
                            </div>
                            <div id="thumbnail-url-group" class="d-none">
                                <input type="url" id="thumbnail_url" name="thumbnail_url" class="form-control bg-white" value="<?= e($form['thumbnail_url']) ?>" placeholder="https://drive.google.com/file/d/.../view?usp=sharing">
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
                    <?php include __DIR__ . '/../includes/job_detail_inputs.php'; ?>
                </div>

                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-uam px-4">Simpan &amp; Ajukan Ulang</button>
                    <a href="<?= e(base_url('user/my_jobs.php')) ?>" class="btn btn-outline-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
