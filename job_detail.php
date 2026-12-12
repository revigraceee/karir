<?php
/**
 * Halaman Detail Lowongan Kerja & Bookmark
 * Website Portal Karir UAM
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';

$jobId = (int) ($_GET['id'] ?? 0);
if ($jobId <= 0) {
    set_flash('warning', 'Lowongan kerja tidak ditemukan.');
    redirect('index.php');
}

$authUser = current_user($pdo);

// Loker tidak dapat diakses/dibuka sebelum login: arahkan otomatis ke kartu Bergabung/Login
if (!$authUser) {
    $_SESSION['intended_url'] = 'job_detail.php?id=' . $jobId;
    set_flash('warning', 'Silakan masuk atau daftar akun terlebih dahulu untuk membuka detail lowongan kerja.');
    redirect('index.php?auth_required=1#auth-gate-card');
}

// Proses toggle bookmark via POST (khusus user terverifikasi)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle_bookmark') {
    require_csrf();
    $verifiedUser = requireVerifiedUser();

    $checkStmt = $pdo->prepare('SELECT id FROM bookmarks WHERE user_id = ? AND job_id = ?');
    $checkStmt->execute([$verifiedUser['id'], $jobId]);
    $existingBookmark = $checkStmt->fetch();

    if ($existingBookmark) {
        $delStmt = $pdo->prepare('DELETE FROM bookmarks WHERE id = ?');
        $delStmt->execute([$existingBookmark['id']]);
        set_flash('info', 'Lowongan berhasil dihapus dari daftar simpanan Anda.');
    } else {
        $insStmt = $pdo->prepare('INSERT INTO bookmarks (user_id, job_id) VALUES (?, ?)');
        $insStmt->execute([$verifiedUser['id'], $jobId]);
        set_flash('success', 'Lowongan berhasil disimpan ke daftar Bookmark Anda.');
    }

    redirect('job_detail.php?id=' . $jobId);
}

$stmt = $pdo->prepare("
    SELECT
        j.*,
        c.name AS category_name,
        u.name AS author_name,
        CASE
            WHEN j.deadline >= CURDATE() THEN 'aktif'
            ELSE 'berakhir'
        END AS status_loker,
        DATEDIFF(j.deadline, CURDATE()) AS sisa_hari
    FROM jobs j
    LEFT JOIN job_categories c ON j.category_id = c.id
    LEFT JOIN users u ON j.created_by = u.id
    WHERE j.id = ?
    LIMIT 1
");
$stmt->execute([$jobId]);
$job = $stmt->fetch();

if (!$job) {
    set_flash('warning', 'Lowongan kerja tidak ditemukan atau telah dihapus.');
    redirect('index.php');
}

$isOwnerOrAdmin = in_array($authUser['role'], ['admin', 'superadmin'], true) || ((int) $authUser['id'] === (int) $job['created_by']);
if (($job['approval_status'] ?? 'approved') !== 'approved' && !$isOwnerOrAdmin) {
    set_flash('warning', 'Lowongan kerja ini belum disetujui untuk tayang ke publik.');
    redirect('index.php');
}

$isExpired = $job['status_loker'] === 'berakhir';
$sisaHari = (int) $job['sisa_hari'];

$isBookmarked = false;
if ($authUser && $authUser['role'] === 'user') {
    $bmStmt = $pdo->prepare('SELECT id FROM bookmarks WHERE user_id = ? AND job_id = ?');
    $bmStmt->execute([$authUser['id'], $jobId]);
    $isBookmarked = (bool) $bmStmt->fetch();
}

// Hak lihat tautan lamaran khusus mahasiswa / alumni (PRD 4.1)
$requiresVerifiedForApply = in_array($job['target_audience'], ['mahasiswa', 'alumni'], true);
$canSeeApplyLink = true;
if ($requiresVerifiedForApply) {
    $isAdminViewing = $authUser && in_array($authUser['role'], ['admin', 'superadmin'], true);
    $isVerifiedMember = $authUser && $authUser['role'] === 'user' && (int) $authUser['is_verified'] === 1;
    $canSeeApplyLink = $isAdminViewing || $isVerifiedMember;
}

$pageTitle = $job['title'];
include __DIR__ . '/includes/header.php';
?>

<div class="container py-4">
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="<?= e(base_url('index.php')) ?>" class="text-decoration-none">Beranda</a></li>
            <li class="breadcrumb-item active" aria-current="page"><?= e($job['title']) ?></li>
        </ol>
    </nav>

    <?= render_flash() ?>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4 <?= $isExpired ? 'job-expired' : '' ?>">
                <div class="card-body p-4 p-md-5">
                    <div class="d-flex flex-column flex-sm-row align-items-sm-center gap-3 mb-4">
                        <div class="company-logo-box" style="width: 72px; height: 72px;">
                            <?php if (!empty($job['company_logo'])): ?>
                                <img src="<?= e(base_url($job['company_logo'])) ?>" alt="<?= e($job['company_name']) ?>">
                            <?php else: ?>
                                <span class="company-logo-fallback fs-3"><?= e(mb_strtoupper(mb_substr($job['company_name'], 0, 1))) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="min-w-0 flex-grow-1">
                            <div class="text-muted fw-medium mb-1 text-break"><?= e($job['company_name']) ?></div>
                            <h1 class="h3 fw-bold mb-2 text-break"><?= e($job['title']) ?></h1>
                            <div class="d-flex flex-wrap gap-2">
                                <?php if ($isExpired): ?>
                                    <span class="badge rounded-pill badge-status-expired">
                                        <i class="bi bi-clock-history me-1"></i>Ditutup / Berakhir
                                    </span>
                                <?php else: ?>
                                    <span class="badge rounded-pill badge-status-active">
                                        <i class="bi bi-check-circle-fill me-1"></i>
                                        <?= $sisaHari === 0 ? 'Aktif • Hari Terakhir' : "Aktif • Sisa {$sisaHari} hari" ?>
                                    </span>
                                <?php endif; ?>
                                <span class="badge rounded-pill badge-audience">
                                    Target: <?= e(target_audience_label($job['target_audience'])) ?>
                                </span>
                                <span class="badge rounded-pill bg-light text-dark border">
                                    <i class="bi bi-briefcase me-1"></i><?= e($job['job_type'] ?: 'Full-Time') ?>
                                </span>
                                <span class="badge rounded-pill bg-light text-dark border">
                                    <?= e($job['category_name'] ?? 'Umum') ?>
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Highlight Lokasi, Tipe, Gaji, & Deadline -->
                    <div class="row g-2 mb-4">
                        <div class="col-sm-6 col-xl-3">
                            <div class="p-3 rounded-3 bg-light border h-100 small">
                                <div class="text-muted mb-1"><i class="bi bi-geo-alt me-1 text-primary"></i>Lokasi</div>
                                <div class="fw-semibold text-dark"><?= e($job['location']) ?></div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-xl-3">
                            <div class="p-3 rounded-3 bg-light border h-100 small">
                                <div class="text-muted mb-1"><i class="bi bi-briefcase me-1 text-primary"></i>Tipe Pekerjaan</div>
                                <div class="fw-semibold text-dark"><?= e($job['job_type'] ?: 'Full-Time') ?></div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-xl-3">
                            <div class="p-3 rounded-3 bg-light border h-100 small">
                                <div class="text-muted mb-1"><i class="bi bi-cash-stack me-1 text-success"></i>Kisaran Gaji</div>
                                <div class="fw-semibold text-dark"><?= e(!empty($job['salary_range']) ? $job['salary_range'] : 'Kompetitif / Sesuai kesepakatan') ?></div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-xl-3">
                            <div class="p-3 rounded-3 bg-light border h-100 small">
                                <div class="text-muted mb-1"><i class="bi bi-calendar-event me-1 text-danger"></i>Deadline</div>
                                <div class="fw-semibold text-dark"><?= e(format_date_id($job['deadline'])) ?></div>
                            </div>
                        </div>
                    </div>

                    <?php if (($job['approval_status'] ?? 'approved') !== 'approved'): ?>
                        <div class="alert alert-warning border-0 rounded-3 mb-4">
                            <i class="bi bi-hourglass-split me-2"></i>
                            Status lowongan ini: <strong><?= ($job['approval_status'] ?? '') === 'rejected' ? 'Ditolak' : 'Menunggu Persetujuan Admin' ?></strong> (belum tayang di halaman publik).
                        </div>
                    <?php endif; ?>

                    <?php if ($isExpired): ?>
                        <div class="alert alert-danger border-0 rounded-3 mb-4">
                            <i class="bi bi-exclamation-triangle-fill me-2"></i>
                            Lowongan ini telah melewati batas waktu pendaftaran (<strong><?= e(format_date_id($job['deadline'])) ?></strong>).
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($job['thumbnail'])): ?>
                        <div class="mb-4">
                            <a href="<?= e(media_url($job['thumbnail'])) ?>" target="_blank" rel="noopener noreferrer" title="Lihat gambar ukuran penuh">
                                <img src="<?= e(media_url($job['thumbnail'])) ?>"
                                     alt="Thumbnail <?= e($job['title']) ?>"
                                     class="job-detail-thumb"
                                     onerror="this.closest('div').style.display='none'">
                            </a>
                        </div>
                    <?php endif; ?>

                    <h2 class="h5 fw-bold mb-2"><i class="bi bi-file-text text-primary me-2"></i>Deskripsi Pekerjaan (Job Description)</h2>
                    <div class="text-secondary mb-4" style="white-space: pre-line;"><?= e($job['description']) ?></div>

                    <h2 class="h5 fw-bold mb-2"><i class="bi bi-list-check text-primary me-2"></i>Kualifikasi dan Persyaratan</h2>
                    <div class="text-secondary mb-4" style="white-space: pre-line;"><?= e($job['requirements']) ?></div>

                    <h2 class="h5 fw-bold mb-2"><i class="bi bi-tools text-primary me-2"></i>Skill yang Dibutuhkan</h2>
                    <?php
                    $skillList = array_values(array_filter(array_map('trim', preg_split('/[,\r\n]+/', (string) ($job['skills'] ?? '')))));
                    ?>
                    <?php if (!empty($skillList)): ?>
                        <div class="d-flex flex-wrap gap-2 mb-4">
                            <?php foreach ($skillList as $skill): ?>
                                <span class="badge rounded-pill bg-primary-subtle text-primary border border-primary-subtle px-3 py-2 fw-medium">
                                    <?= e($skill) ?>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="small text-muted mb-4">Mengikuti kualifikasi utama pada deskripsi persyaratan di atas.</p>
                    <?php endif; ?>

                    <h2 class="h5 fw-bold mb-2"><i class="bi bi-gift text-success me-2"></i>Benefit dan Fasilitas</h2>
                    <div class="p-3 rounded-3 bg-success-subtle bg-opacity-50 border border-success-subtle text-secondary small mb-4" style="white-space: pre-line;">
                        <?= e(!empty($job['benefits']) ? $job['benefits'] : 'Gaji kompetitif serta fasilitas pendukung sesuai kebijakan perusahaan.') ?>
                    </div>

                    <h2 class="h5 fw-bold mb-3"><i class="bi bi-building text-primary me-2"></i>Informasi Perusahaan</h2>
                    <div class="p-4 rounded-4 bg-light border d-flex flex-column flex-sm-row align-items-start gap-3">
                        <div class="company-logo-box" style="width: 58px; height: 58px;">
                            <?php if (!empty($job['company_logo'])): ?>
                                <img src="<?= e(base_url($job['company_logo'])) ?>" alt="<?= e($job['company_name']) ?>">
                            <?php else: ?>
                                <span class="company-logo-fallback fs-4"><?= e(mb_strtoupper(mb_substr($job['company_name'], 0, 1))) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="min-w-0 flex-grow-1">
                            <h3 class="h6 fw-bold mb-1"><?= e($job['company_name']) ?></h3>
                            <div class="small text-muted mb-2">
                                <i class="bi bi-geo-alt me-1"></i><?= e($job['location']) ?>
                            </div>
                            <p class="small text-secondary mb-0" style="white-space: pre-line;">
                                <?= e(!empty($job['company_info']) ? $job['company_info'] : $job['company_name'] . ' merupakan mitra penyedia lowongan kerja resmi pada ' . ($siteSettings['site_name'] ?? 'Portal Karir UAM') . '.') ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-body p-4">
                    <h2 class="h6 fw-bold text-uppercase text-muted mb-3">Ringkasan Informasi</h2>
                    <ul class="list-unstyled small d-grid gap-3 mb-4">
                        <li class="d-flex align-items-start gap-2">
                            <i class="bi bi-building text-primary mt-1"></i>
                            <div>
                                <div class="text-muted">Perusahaan / Instansi</div>
                                <div class="fw-semibold"><?= e($job['company_name']) ?></div>
                            </div>
                        </li>
                        <li class="d-flex align-items-start gap-2">
                            <i class="bi bi-geo-alt text-primary mt-1"></i>
                            <div>
                                <div class="text-muted">Lokasi &amp; Tipe Pekerjaan</div>
                                <div class="fw-semibold"><?= e($job['location']) ?> • <?= e($job['job_type'] ?: 'Full-Time') ?></div>
                            </div>
                        </li>
                        <li class="d-flex align-items-start gap-2">
                            <i class="bi bi-cash-stack text-success mt-1"></i>
                            <div>
                                <div class="text-muted">Kisaran Gaji</div>
                                <div class="fw-semibold"><?= e(!empty($job['salary_range']) ? $job['salary_range'] : 'Kompetitif / Sesuai kesepakatan') ?></div>
                            </div>
                        </li>
                        <li class="d-flex align-items-start gap-2">
                            <i class="bi bi-calendar-check text-primary mt-1"></i>
                            <div>
                                <div class="text-muted">Deadline Pendaftaran</div>
                                <div class="fw-semibold"><?= e(format_date_id($job['deadline'])) ?></div>
                            </div>
                        </li>
                        <li class="d-flex align-items-start gap-2">
                            <i class="bi bi-people text-primary mt-1"></i>
                            <div>
                                <div class="text-muted">Target Pelamar</div>
                                <div class="fw-semibold"><?= e(target_audience_label($job['target_audience'])) ?></div>
                            </div>
                        </li>
                    </ul>

                    <div class="d-grid gap-2">
                        <?php if ($isExpired): ?>
                            <button type="button" class="btn btn-secondary" disabled>
                                <i class="bi bi-lock-fill me-1"></i> Pendaftaran Sudah Ditutup
                            </button>
                        <?php elseif (!$canSeeApplyLink): ?>
                            <div class="alert alert-warning small mb-2">
                                <i class="bi bi-shield-lock me-1"></i>
                                Tautan lamaran khusus <strong><?= e(target_audience_label($job['target_audience'])) ?></strong> hanya dapat dilihat oleh akun yang sudah login dan terverifikasi.
                            </div>
                            <?php if (!$authUser): ?>
                                <a href="<?= e(base_url('login.php')) ?>" class="btn btn-uam">
                                    <i class="bi bi-box-arrow-in-right me-1"></i> Login untuk Melamar
                                </a>
                            <?php else: ?>
                                <a href="<?= e(base_url('user/profile.php')) ?>" class="btn btn-outline-warning">
                                    <i class="bi bi-person-check me-1"></i> Cek Status Verifikasi
                                </a>
                            <?php endif; ?>
                        <?php elseif (!empty($job['apply_url'])): ?>
                            <?php
                            $applyHref = $job['apply_url'];
                            $isSafeScheme = preg_match('#^(https?://|mailto:)#i', $applyHref);
                            ?>
                            <?php if ($isSafeScheme): ?>
                                <a href="<?= e($applyHref) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-uam">
                                    <i class="bi bi-send-fill me-1"></i> Lamar Sekarang
                                </a>
                            <?php else: ?>
                                <div class="alert alert-info small mb-0">
                                    <strong>Panduan Melamar:</strong><br><?= e($applyHref) ?>
                                </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="alert alert-info small mb-0">
                                Silakan hubungi bagian HR perusahaan atau pusat karir UAM untuk informasi pengiriman lamaran.
                            </div>
                        <?php endif; ?>

                        <?php if ($authUser && $authUser['role'] === 'user'): ?>
                            <?php if ((int) $authUser['is_verified'] === 1): ?>
                                <form method="POST" action="<?= e(base_url('job_detail.php?id=' . $jobId)) ?>" class="d-grid">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="toggle_bookmark">
                                    <button type="submit" class="btn <?= $isBookmarked ? 'btn-outline-danger' : 'btn-outline-primary' ?>">
                                        <i class="bi <?= $isBookmarked ? 'bi-bookmark-x-fill' : 'bi-bookmark-plus' ?> me-1"></i>
                                        <?= $isBookmarked ? 'Hapus dari Simpanan' : 'Simpan Loker (Bookmark)' ?>
                                    </button>
                                </form>
                            <?php else: ?>
                                <button type="button" class="btn btn-outline-secondary" disabled title="Verifikasi akun untuk menyimpan loker">
                                    <i class="bi bi-bookmark me-1"></i> Simpan Loker (Perlu Verifikasi)
                                </button>
                            <?php endif; ?>
                        <?php elseif (!$authUser): ?>
                            <a href="<?= e(base_url('login.php')) ?>" class="btn btn-outline-secondary">
                                <i class="bi bi-bookmark me-1"></i> Masuk untuk Menyimpan Loker
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-4">
                    <h2 class="h6 fw-bold mb-3">
                        <i class="bi bi-lightbulb-fill text-warning me-1"></i> Tips Agar Dilirik HRD
                    </h2>
                    <ul class="small text-secondary ps-3 mb-3 d-grid gap-2">
                        <li>Sesuaikan CV PDF Anda dengan kata kunci di bagian <strong>Kualifikasi</strong>.</li>
                        <li>Gunakan subjek email jelas dan tulis pengantar singkat yang sopan.</li>
                        <li>Lampirkan portofolio atau sertifikat pendukung yang relevan.</li>
                    </ul>
                    <a href="<?= e(base_url('tips_hrd.php')) ?>" class="btn btn-outline-primary btn-sm w-100">
                        Baca Semua Tips HRD
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
