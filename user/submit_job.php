<?php
/**
 * Form Bagikan Info Lowongan Kerja Baru (Untuk User Luar / Terverifikasi)
 * Website Portal Karir UAM
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

$user = requireJobShareApproved();
$categories = $pdo->query('SELECT id, name FROM job_categories ORDER BY name ASC')->fetchAll();

$errors = [];
$form = [
    'title'            => '',
    'company_name'     => '',
    'location'         => '',
    'job_type'         => 'Full-Time',
    'salary_range'     => '',
    'category_id'      => '',
    'target_audience'  => 'semua',
    'description'      => '',
    'requirements'     => '',
    'skills'           => '',
    'benefits'         => '',
    'company_info'     => '',
    'apply_url'        => '',
    'deadline'         => date('Y-m-d', strtotime('+14 days')),
    'thumbnail_source' => 'upload',
    'thumbnail_url'    => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $parsed = prepare_job_submission($_POST, $_FILES, null);
    $errors = $parsed['errors'];
    $form = $parsed['form'];

    if (empty($errors)) {
        $d = $parsed['data'];

        try {
            $pdo->beginTransaction();

            $lockStmt = $pdo->prepare('SELECT id FROM job_share_requests WHERE user_id = ? AND status = "approved" LIMIT 1 FOR UPDATE');
            $lockStmt->execute([(int) $user['id']]);
            $approvedReq = $lockStmt->fetch();

            if (!$approvedReq) {
                $pdo->rollBack();
                delete_uploaded_file($d['company_logo'] ?? null);
                delete_uploaded_file($d['thumbnail'] ?? null);
                set_flash('warning', 'Izin bagikan loker sudah digunakan atau tidak aktif. Silakan ajukan izin baru ke Admin.');
                redirect('user/my_jobs.php');
            }

            $stmt = $pdo->prepare('
                INSERT INTO jobs (category_id, created_by, title, company_name, company_logo, thumbnail, location, job_type, salary_range, target_audience, description, requirements, skills, benefits, company_info, apply_url, deadline, approval_status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "pending")
            ');
            $stmt->execute([
                $d['category_id'],
                $user['id'],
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
            ]);

            $consumeStmt = $pdo->prepare('UPDATE job_share_requests SET status = "used", used_at = NOW() WHERE id = ?');
            $consumeStmt->execute([(int) $approvedReq['id']]);

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            delete_uploaded_file($d['company_logo'] ?? null);
            delete_uploaded_file($d['thumbnail'] ?? null);
            throw $e;
        }

        set_flash('success', 'Info lowongan "' . $d['title'] . '" berhasil dikirim untuk ditinjau Admin. Kuota izin 1x telah digunakan—untuk membagikan loker lain, silakan ajukan izin kembali.');
        redirect('user/my_jobs.php');
    }
}

$pageTitle = 'Bagikan Info Lowongan Kerja';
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
            <div class="mb-3">
                <h1 class="h4 fw-bold mb-1">Bagikan Info Lowongan Kerja</h1>
                <p class="small text-muted mb-0">Lengkapi informasi lowongan secara jelas dan akurat. Admin akan meninjau kiriman Anda sebelum ditampilkan ke publik.</p>
            </div>

            <div class="alert alert-info small border-0 mb-4">
                <i class="bi bi-shield-lock-fill me-1"></i>
                <strong>Izin Sekali Pakai (Anti-Penipuan):</strong> Persetujuan ini berlaku untuk mengirim <strong>1 info lowongan kerja</strong>. Setelah dikirim, menu input akan terkunci kembali sampai Anda mengajukan &amp; disetujui Admin untuk loker berikutnya.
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

            <form method="POST" action="<?= e(base_url('user/submit_job.php')) ?>" enctype="multipart/form-data">
                <?= csrf_field() ?>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="title" class="form-label small fw-semibold">Judul Posisi <span class="text-danger">*</span></label>
                        <input type="text" id="title" name="title" class="form-control" value="<?= e($form['title']) ?>" required placeholder="Contoh: Staff Administrasi Keuangan">
                    </div>
                    <div class="col-md-6">
                        <label for="company_name" class="form-label small fw-semibold">Nama Perusahaan / Instansi <span class="text-danger">*</span></label>
                        <input type="text" id="company_name" name="company_name" class="form-control" value="<?= e($form['company_name']) ?>" required placeholder="Contoh: PT Sejahtera Medika">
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
                        <label for="job_type" class="form-label small fw-semibold">Tipe Pekerjaan <span class="text-danger">*</span></label>
                        <select id="job_type" name="job_type" class="form-select" required>
                            <?php foreach (['Full-Time', 'Part-Time', 'Magang / Part-Time', 'Magang', 'Kontrak', 'Freelance'] as $jt): ?>
                                <option value="<?= e($jt) ?>" <?= $form['job_type'] === $jt ? 'selected' : '' ?>><?= e($jt) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="salary_range" class="form-label small fw-semibold">Kisaran Gaji</label>
                        <input type="text" id="salary_range" name="salary_range" class="form-control" value="<?= e($form['salary_range']) ?>" placeholder="Mis. Rp 4.500.000 - Rp 6.000.000 / bulan">
                    </div>
                    <div class="col-md-4">
                        <label for="deadline" class="form-label small fw-semibold">Deadline Pendaftaran <span class="text-danger">*</span></label>
                        <input type="date" id="deadline" name="deadline" class="form-control" value="<?= e($form['deadline']) ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label for="apply_url" class="form-label small fw-semibold">Tautan / Email / Kontak Melamar</label>
                        <input type="text" id="apply_url" name="apply_url" class="form-control" value="<?= e($form['apply_url']) ?>" placeholder="https://... atau mailto:hrd@...">
                    </div>
                    <div class="col-md-6">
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
                                    <label class="form-check-label fw-medium" for="thumb_src_upload"><i class="bi bi-upload me-1"></i>Upload File Gambar</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="thumbnail_source" id="thumb_src_url" value="url" <?= $form['thumbnail_source'] === 'url' ? 'checked' : '' ?>>
                                    <label class="form-check-label fw-medium" for="thumb_src_url"><i class="bi bi-link-45deg me-1"></i>Link Google Drive / URL Gambar</label>
                                </div>
                            </div>
                            <div id="thumbnail-upload-group">
                                <input type="file" id="thumbnail_file" name="thumbnail_file" class="form-control bg-white" accept=".jpg,.jpeg,.png,.webp">
                                <div class="form-text">Unggah poster/flier loker (JPG, PNG, WEBP, maks. 2 MB).</div>
                            </div>
                            <div id="thumbnail-url-group" class="d-none">
                                <input type="url" id="thumbnail_url" name="thumbnail_url" class="form-control bg-white" value="<?= e($form['thumbnail_url']) ?>" placeholder="https://drive.google.com/file/d/.../view?usp=sharing">
                                <div class="form-text">Pastikan akses file Google Drive diset ke <strong>"Siapa saja yang memiliki link"</strong>.</div>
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
                    <button type="submit" class="btn btn-uam px-4">
                        <i class="bi bi-send me-1"></i> Kirim Info Lowongan
                    </button>
                    <a href="<?= e(base_url('user/my_jobs.php')) ?>" class="btn btn-outline-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
