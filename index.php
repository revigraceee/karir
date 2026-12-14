<?php
/**
 * Halaman Utama & Daftar Lowongan Kerja (Auto-Shift Real-Time)
 * Website Portal Karir UAM
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';

$pageTitle = 'Beranda Lowongan Kerja';
$siteSettings = get_site_settings($pdo);
$authUser = current_user($pdo);

// Proses pengiriman review / komentar pengguna terverifikasi
$reviewErrors = [];
$reviewForm = [
    'rating'       => 5,
    'job_position' => '',
    'company_name' => '',
    'comment'      => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'submit_review') {
    require_csrf();
    $verifiedUser = requireVerifiedUser();

    $reviewForm['rating'] = (int) ($_POST['rating'] ?? 5);
    $reviewForm['job_position'] = trim($_POST['job_position'] ?? '');
    $reviewForm['company_name'] = trim($_POST['company_name'] ?? '');
    $reviewForm['comment'] = trim($_POST['comment'] ?? '');

    if ($reviewForm['rating'] < 1 || $reviewForm['rating'] > 5) {
        $reviewErrors[] = 'Rating harus antara 1 sampai 5 bintang.';
    }
    if (mb_strlen($reviewForm['comment']) < 5) {
        $reviewErrors[] = 'Komentar / ulasan minimal 5 karakter.';
    }
    if (mb_strlen($reviewForm['job_position']) > 150 || mb_strlen($reviewForm['company_name']) > 150) {
        $reviewErrors[] = 'Posisi atau nama perusahaan terlalu panjang (maks. 150 karakter).';
    }

    if (empty($reviewErrors)) {
        $insRev = $pdo->prepare('
            INSERT INTO reviews (user_id, rating, job_position, company_name, comment, is_archived)
            VALUES (?, ?, ?, ?, ?, 0)
        ');
        $insRev->execute([
            $verifiedUser['id'],
            $reviewForm['rating'],
            $reviewForm['job_position'] !== '' ? $reviewForm['job_position'] : null,
            $reviewForm['company_name'] !== '' ? $reviewForm['company_name'] : null,
            $reviewForm['comment'],
        ]);

        set_flash('success', 'Terima kasih! Review dan komentar Anda telah dipublikasikan.');
        redirect('index.php#review-pengguna');
    }
}

// Parameter pencarian & filter
$search   = trim($_GET['q'] ?? '');
$category = (int) ($_GET['category'] ?? 0);
$audience = trim($_GET['audience'] ?? '');
$status   = trim($_GET['status'] ?? '');
$showAll  = (($_GET['all'] ?? '') === '1');

$allowedAudiences = ['semua', 'umum', 'alumni', 'mahasiswa'];
if (!in_array($audience, $allowedAudiences, true)) {
    $audience = '';
}

$allowedStatus = ['aktif', 'berakhir'];
if (!in_array($status, $allowedStatus, true)) {
    $status = '';
}

// Ambil daftar kategori untuk dropdown filter & bidang terpopuler
$categories = $pdo->query('SELECT id, name FROM job_categories ORDER BY name ASC')->fetchAll();
$popularCategories = $pdo->query("
    SELECT c.id, c.name, COUNT(j.id) AS total_jobs
    FROM job_categories c
    LEFT JOIN jobs j ON j.category_id = c.id AND j.approval_status = 'approved'
    GROUP BY c.id, c.name
    ORDER BY total_jobs DESC, c.name ASC
    LIMIT 10
")->fetchAll();

// Ambil review pengguna yang aktif (tidak diarsipkan)
$reviewSummary = $pdo->query('
    SELECT COUNT(*) AS total_reviews, COALESCE(AVG(rating), 0) AS avg_rating
    FROM reviews
    WHERE is_archived = 0
')->fetch();

$publishedReviews = $pdo->query('
    SELECT r.*, u.name AS user_name, u.user_category, u.prodi
    FROM reviews r
    INNER JOIN users u ON r.user_id = u.id
    WHERE r.is_archived = 0
    ORDER BY r.created_at DESC
    LIMIT 9
')->fetchAll();

// Bangun query dinamis dengan prepared statement + Auto-Shift (hanya loker disetujui)
$where = ["j.approval_status = 'approved'"];
$params = [];

if ($search !== '') {
    $where[] = '(j.title LIKE ? OR j.company_name LIKE ? OR j.location LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($category > 0) {
    $where[] = 'j.category_id = ?';
    $params[] = $category;
}

if ($audience !== '') {
    $where[] = 'j.target_audience = ?';
    $params[] = $audience;
}

if ($status === 'aktif') {
    $where[] = 'j.deadline >= CURDATE()';
} elseif ($status === 'berakhir') {
    $where[] = 'j.deadline < CURDATE()';
}

$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$sql = "SELECT
            j.*,
            c.name AS category_name,
            CASE
                WHEN j.deadline >= CURDATE() THEN 'aktif'
                ELSE 'berakhir'
            END AS status_loker,
            DATEDIFF(j.deadline, CURDATE()) AS sisa_hari
        FROM jobs j
        LEFT JOIN job_categories c ON j.category_id = c.id
        {$whereSql}
        ORDER BY
            (j.deadline < CURDATE()) ASC,
            j.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$allJobs = $stmt->fetchAll();

$hasActiveFilter = ($search !== '' || $category > 0 || $audience !== '' || $status !== '');
$previewLimit = 3;
$totalJobsCount = count($allJobs);
$isTruncated = (!$hasActiveFilter && !$showAll && $totalJobsCount > $previewLimit);
$jobs = $isTruncated ? array_slice($allJobs, 0, $previewLimit) : $allJobs;
$remainingJobsCount = max(0, $totalJobsCount - count($jobs));
$jobsBadgeText = $isTruncated
    ? 'Menampilkan ' . count($jobs) . ' dari ' . $totalJobsCount . ' Loker'
    : $totalJobsCount . ' Loker';

// Hitung statistik ringkas loker aktif & berakhir
$stats = $pdo->query("
    SELECT
        COUNT(*) AS total_jobs,
        SUM(CASE WHEN deadline >= CURDATE() THEN 1 ELSE 0 END) AS active_jobs,
        SUM(CASE WHEN deadline < CURDATE() THEN 1 ELSE 0 END) AS expired_jobs
    FROM jobs
    WHERE approval_status = 'approved'
")->fetch();

// Ambil daftar ID loker yang di-bookmark user (jika user terverifikasi login)
$bookmarkedIds = [];
if ($authUser && $authUser['role'] === 'user') {
    $bmStmt = $pdo->prepare('SELECT job_id FROM bookmarks WHERE user_id = ?');
    $bmStmt->execute([$authUser['id']]);
    $bookmarkedIds = array_map('intval', $bmStmt->fetchAll(PDO::FETCH_COLUMN));
}

// Render grid daftar loker agar bisa dipakai untuk tampilan penuh maupun respon AJAX
ob_start();
if (empty($jobs)): ?>
    <div class="card border-0 shadow-sm rounded-4 p-5 text-center">
        <i class="bi bi-briefcase text-muted display-4 mb-3"></i>
        <h5 class="fw-bold">Belum Ada Lowongan Ditemukan</h5>
        <p class="text-muted mb-3">Coba ubah kata kunci pencarian atau reset filter untuk melihat lowongan lainnya.</p>
        <div>
            <a href="<?= e(base_url('index.php')) ?>" class="btn btn-outline-primary btn-sm">Tampilkan Semua Loker</a>
        </div>
    </div>
<?php else: ?>
    <div class="row g-4">
        <?php foreach ($jobs as $job): ?>
            <?php
            $isExpired = $job['status_loker'] === 'berakhir';
            $sisaHari = (int) $job['sisa_hari'];
            $isBookmarked = in_array((int) $job['id'], $bookmarkedIds, true);
            ?>
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 job-card <?= $isExpired ? 'job-expired' : '' ?>">
                    <?php if (!empty($job['thumbnail'])): ?>
                        <img src="<?= e(media_url($job['thumbnail'])) ?>"
                             class="job-card-thumb"
                             alt="Thumbnail <?= e($job['title']) ?>"
                             loading="lazy"
                             onerror="this.style.display='none'">
                    <?php endif; ?>
                    <div class="card-body d-flex flex-column p-4 position-relative">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                            <div class="d-flex align-items-center gap-3 min-w-0 flex-grow-1">
                                <div class="company-logo-box">
                                    <?php if (!empty($job['company_logo'])): ?>
                                        <img src="<?= e(base_url($job['company_logo'])) ?>" alt="<?= e($job['company_name']) ?>">
                                    <?php else: ?>
                                        <span class="company-logo-fallback"><?= e(mb_strtoupper(mb_substr($job['company_name'], 0, 1))) ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="min-w-0 flex-grow-1">
                                    <div class="small text-muted text-truncate"><?= e($job['company_name']) ?></div>
                                    <h3 class="h6 fw-bold mb-0 job-card-title" title="<?= e($job['title']) ?>">
                                        <?php if ($authUser): ?>
                                            <a href="<?= e(base_url('job_detail.php?id=' . (int) $job['id'])) ?>" class="text-decoration-none text-dark stretched-link">
                                                <?= e($job['title']) ?>
                                            </a>
                                        <?php else: ?>
                                            <a href="#auth-gate-card" data-require-login="1" class="text-decoration-none text-dark stretched-link">
                                                <?= e($job['title']) ?>
                                            </a>
                                        <?php endif; ?>
                                    </h3>
                                </div>
                            </div>
                            <?php if ($isBookmarked): ?>
                                <span class="text-primary" title="Tersimpan di Bookmark">
                                    <i class="bi bi-bookmark-fill"></i>
                                </span>
                            <?php endif; ?>
                        </div>

                        <div class="d-flex flex-wrap gap-2 mb-3">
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
                                <?= e(target_audience_label($job['target_audience'])) ?>
                            </span>
                        </div>

                        <div class="small text-secondary d-grid gap-1 mb-3">
                            <div><i class="bi bi-geo-alt me-1 text-muted"></i> <?= e($job['location']) ?></div>
                            <div><i class="bi bi-tag me-1 text-muted"></i> <?= e($job['category_name'] ?? 'Umum') ?></div>
                            <div>
                                <i class="bi bi-calendar-event me-1 text-muted"></i>
                                Tenggat: <strong><?= e(format_date_id($job['deadline'])) ?></strong>
                            </div>
                        </div>

                        <p class="small text-muted mb-0 mt-auto">
                            <?= e(mb_strimwidth(strip_tags($job['description']), 0, 110, '...')) ?>
                        </p>
                        <?php if (!$authUser): ?>
                            <div class="mt-3 pt-2 border-top small text-primary fw-medium">
                                <i class="bi bi-lock-fill me-1"></i>Masuk untuk melihat detail loker
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if ($isTruncated): ?>
        <div class="text-center mt-4">
            <a href="<?= e(base_url('index.php?all=1#daftar-loker')) ?>"
               class="btn btn-outline-primary px-4 py-2 rounded-pill fw-semibold shadow-sm"
               data-toggle-jobs-all="1">
                Lihat Lowongan Lainnya (<?= $remainingJobsCount ?> Loker) <i class="bi bi-arrow-down-circle ms-1"></i>
            </a>
        </div>
    <?php elseif (!$hasActiveFilter && $showAll && $totalJobsCount > $previewLimit): ?>
        <div class="text-center mt-4">
            <a href="<?= e(base_url('index.php#daftar-loker')) ?>"
               class="btn btn-outline-secondary btn-sm px-4 rounded-pill"
               data-toggle-jobs-all="0">
                Tampilkan Lebih Ringkas <i class="bi bi-arrow-up-circle ms-1"></i>
            </a>
        </div>
    <?php endif; ?>
<?php endif;
$jobsGridHtml = ob_get_clean();

if (($_GET['ajax'] ?? '') === '1') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'count'      => $totalJobsCount,
        'badge_text' => $jobsBadgeText,
        'html'       => $jobsGridHtml,
    ]);
    exit;
}

include __DIR__ . '/includes/header.php';
?>

<section class="uam-hero pt-4 pt-lg-5 pb-4">
    <div class="uam-hero-soft-glow" aria-hidden="true"></div>
    <img src="<?= e(base_url('assets/images/uam-building.png')) ?>"
         alt="Gedung Universitas Anwar Medika"
         class="uam-hero-building-bg">

    <div class="container uam-hero-content pt-lg-2">
        <div class="row align-items-center gy-4">
            <div class="col-lg-6">
                <div class="hero-eyebrow mb-3">
                    <span class="hero-live-dot"></span>
                    <span><i class="bi bi-mortarboard-fill me-1"></i><?= e($siteSettings['site_tagline']) ?></span>
                </div>

                <h1 class="hero-display-title mb-3"><?= e($siteSettings['hero_title']) ?></h1>
                <div class="hero-accent-bar mb-3"></div>

                <p class="text-secondary mb-4" style="max-width: 36rem; font-size: 1.03rem; line-height: 1.65;">
                    <?= e($siteSettings['hero_subtitle']) ?>
                </p>

                <div class="d-flex flex-wrap align-items-center gap-3 mb-4">
                    <a href="#pencarian-loker" class="btn btn-hero-green" data-focus-target="q">
                        Cari Lowongan <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="<?= e(base_url('index.php?audience=mahasiswa#pencarian-loker')) ?>" class="hero-audience-pill" data-hero-audience="mahasiswa">
                            <i class="bi bi-mortarboard text-success"></i> Mahasiswa
                        </a>
                        <a href="<?= e(base_url('index.php?audience=alumni#pencarian-loker')) ?>" class="hero-audience-pill" data-hero-audience="alumni">
                            <i class="bi bi-award text-success"></i> Alumni
                        </a>
                        <a href="<?= e(base_url('index.php?audience=umum#pencarian-loker')) ?>" class="hero-audience-pill" data-hero-audience="umum">
                            <i class="bi bi-globe2 text-success"></i> Umum
                        </a>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2 gap-sm-3 small mb-4">
                    <div class="hero-stat-pill">
                        <span class="hero-stat-icon bg-success-subtle text-success">
                            <i class="bi bi-briefcase-fill"></i>
                        </span>
                        <div>
                            <span class="fw-bold fs-5 d-block lh-1 mb-1"><?= (int) ($stats['active_jobs'] ?? 0) ?></span>
                            <span class="text-muted">Loker Aktif</span>
                        </div>
                    </div>
                    <div class="hero-stat-pill">
                        <span class="hero-stat-icon bg-warning-subtle text-warning-emphasis">
                            <i class="bi bi-clock-history"></i>
                        </span>
                        <div>
                            <span class="fw-bold fs-5 d-block lh-1 mb-1"><?= (int) ($stats['expired_jobs'] ?? 0) ?></span>
                            <span class="text-muted">Loker Berakhir</span>
                        </div>
                    </div>
                    <div class="hero-stat-pill">
                        <span class="hero-stat-icon bg-primary-subtle text-primary">
                            <i class="bi bi-grid-fill"></i>
                        </span>
                        <div>
                            <span class="fw-bold fs-5 d-block lh-1 mb-1"><?= count($categories) ?></span>
                            <span class="text-muted">Bidang Karir</span>
                        </div>
                    </div>
                </div>

                <?php if (!$authUser): ?>
                    <?php $authRequired = isset($_GET['auth_required']); ?>
                    <div id="auth-gate-card" class="auth-gate-card <?= $authRequired ? 'auth-gate-highlight' : '' ?>">
                        <div class="auth-gate-ribbon"></div>
                        <div class="p-3 p-sm-4">
                            <div id="auth-gate-notice" class="alert alert-warning small py-2 px-3 mb-3 <?= $authRequired ? '' : 'd-none' ?>">
                                <i class="bi bi-lock-fill me-1"></i>Silakan masuk atau daftar terlebih dahulu untuk membuka lowongan kerja.
                            </div>
                            <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
                                <div class="d-flex align-items-center gap-3">
                                    <span class="auth-gate-icon">
                                        <i class="bi bi-person-workspace"></i>
                                    </span>
                                    <div>
                                        <h2 class="h6 fw-bold mb-1">Bergabung di <?= e($siteSettings['site_name']) ?></h2>
                                        <p class="small text-muted mb-0">Daftar atau masuk untuk membuka detail &amp; menyimpan loker favorit.</p>
                                    </div>
                                </div>
                                <div class="d-flex flex-wrap gap-2 flex-shrink-0">
                                    <a href="<?= e(base_url('register.php')) ?>" class="btn btn-uam-gradient btn-sm px-3 py-2 rounded-3">
                                        Daftar Sekarang
                                    </a>
                                    <a href="<?= e(base_url('login.php')) ?>" id="auth-gate-login-btn" class="btn btn-outline-secondary btn-sm px-3 py-2 rounded-3">
                                        Sudah Punya Akun? Masuk
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="hero-welcome-card p-3 p-sm-4 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
                        <div class="d-flex align-items-center gap-3 min-w-0">
                            <span class="auth-gate-icon">
                                <i class="bi bi-person-check-fill"></i>
                            </span>
                            <div class="min-w-0">
                                <div class="small text-muted">Selamat Datang,</div>
                                <div class="fw-bold text-truncate"><?= e($authUser['name']) ?></div>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap gap-2 flex-shrink-0">
                            <?php if (in_array($authUser['role'], ['admin', 'superadmin'], true)): ?>
                                <a href="<?= e(base_url('admin/jobs/create.php')) ?>" class="btn btn-outline-primary btn-sm px-3 py-2 rounded-3">
                                    <i class="bi bi-plus-circle me-1"></i> Bagikan Loker
                                </a>
                                <a href="<?= e(base_url('admin/dashboard.php')) ?>" class="btn btn-uam btn-sm px-3 py-2 rounded-3">
                                    <i class="bi bi-speedometer2 me-1"></i> Dashboard Pengelola
                                </a>
                            <?php else: ?>
                                <a href="<?= e(base_url('user/bookmarks.php')) ?>" class="btn btn-uam btn-sm px-3 py-2 rounded-3">
                                    <i class="bi bi-bookmark-heart me-1"></i> Loker Tersimpan
                                </a>
                                <a href="<?= e(base_url('user/profile.php')) ?>" class="btn btn-outline-secondary btn-sm px-3 py-2 rounded-3">
                                    <i class="bi bi-person-circle me-1"></i> Profil
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <div class="col-lg-6">
                <div class="hero-visual-stage">
                    <!-- Organic Green Shapes matching reference -->
                    <svg class="hero-blob-svg" viewBox="0 0 540 430" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <path d="M126 392C72 340 44 268 78 190C112 112 204 54 302 62C400 70 484 140 486 244C488 336 416 408 310 416C220 422 172 436 126 392Z" fill="url(#uamGreenBlob)"/>
                        <path d="M404 358C386 312 418 268 468 272C510 276 534 316 518 358C502 400 422 404 404 358Z" fill="#a3e635" opacity="0.72"/>
                        <path d="M148 56L164 78M170 42L178 68" stroke="#2e7d19" stroke-width="3" stroke-linecap="round"/>
                        <defs>
                            <linearGradient id="uamGreenBlob" x1="120" y1="62" x2="460" y2="416" gradientUnits="userSpaceOnUse">
                                <stop stop-color="#84cc16"/>
                                <stop offset="0.55" stop-color="#4d9c20"/>
                                <stop offset="1" stop-color="#1e6b14"/>
                            </linearGradient>
                        </defs>
                    </svg>

                    <!-- Floating Cards -->
                    <div class="hero-float-badge hero-float-badge-1">
                        <span class="hero-float-badge-icon"><i class="bi bi-graph-up-arrow"></i></span>
                        <span>Pengembangan<br>Karier</span>
                    </div>
                    <div class="hero-float-badge hero-float-badge-2">
                        <span class="hero-float-badge-icon"><i class="bi bi-briefcase-fill"></i></span>
                        <span>Kesempatan<br>Kerja Luas</span>
                    </div>

                    <!-- UAM Students in Orange Almamater Blazers -->
                    <div class="hero-students-pair">
                        <img src="<?= e(base_url('assets/images/student-2.png')) ?>"
                             alt="Mahasiswa UAM"
                             class="hero-student-img hero-student-left">
                        <img src="<?= e(base_url('assets/images/student-1.png')) ?>"
                             alt="Mahasiswa UAM dengan Tablet"
                             class="hero-student-img hero-student-right">
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="container mt-4">
    <?= render_flash() ?>

    <?php if (!empty($siteSettings['announcement_text'])): ?>
        <div class="alert alert-info uam-announcement-box border-0 shadow-sm d-flex align-items-start gap-2 rounded-3 mb-4" role="alert">
            <i class="bi bi-megaphone-fill fs-5 text-primary mt-1"></i>
            <div>
                <strong class="d-block">Pengumuman Resmi</strong>
                <span class="small"><?= e($siteSettings['announcement_text']) ?></span>
            </div>
        </div>
    <?php endif; ?>

    <!-- Pencarian & Filter -->
    <div id="pencarian-loker" class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3 p-md-4">
            <form id="job-search-form" method="GET" action="<?= e(base_url('index.php')) ?>" class="row g-3 align-items-end">
                <div class="col-lg-4 col-md-6">
                    <label for="q" class="form-label small fw-semibold text-secondary">Pencarian Lowongan Kerja</label>
                    <div class="input-group search-input-clickable">
                        <span class="input-group-text bg-white" data-focus-target="q"><i class="bi bi-search text-primary"></i></span>
                        <input type="search" id="q" name="q" class="form-control" placeholder="Apa pekerjaan yang ingin Anda cari?" value="<?= e($search) ?>" autocomplete="off">
                    </div>
                </div>
                <div class="col-lg-2 col-md-6">
                    <label for="category" class="form-label small fw-semibold text-secondary">Kategori</label>
                    <select id="category" name="category" class="form-select">
                        <option value="0">Semua Kategori</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= (int) $cat['id'] ?>" <?= $category === (int) $cat['id'] ? 'selected' : '' ?>>
                                <?= e($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-lg-2 col-md-4">
                    <label for="audience" class="form-label small fw-semibold text-secondary">Target Pelamar</label>
                    <select id="audience" name="audience" class="form-select">
                        <option value="">Semua Target</option>
                        <option value="semua" <?= $audience === 'semua' ? 'selected' : '' ?>>Semua Pelamar</option>
                        <option value="mahasiswa" <?= $audience === 'mahasiswa' ? 'selected' : '' ?>>Mahasiswa UAM</option>
                        <option value="alumni" <?= $audience === 'alumni' ? 'selected' : '' ?>>Alumni UAM</option>
                        <option value="umum" <?= $audience === 'umum' ? 'selected' : '' ?>>Masyarakat Umum</option>
                    </select>
                </div>
                <div class="col-lg-2 col-md-4">
                    <label for="status" class="form-label small fw-semibold text-secondary">Status</label>
                    <select id="status" name="status" class="form-select">
                        <option value="">Semua (Auto-Shift)</option>
                        <option value="aktif" <?= $status === 'aktif' ? 'selected' : '' ?>>Aktif Saja</option>
                        <option value="berakhir" <?= $status === 'berakhir' ? 'selected' : '' ?>>Berakhir Saja</option>
                    </select>
                </div>
                <div class="col-lg-2 col-md-4 d-grid">
                    <button type="submit" class="btn btn-uam" title="Cari Lowongan">
                        <i class="bi bi-search me-1"></i> Cari
                    </button>
                </div>
            </form>
            <div id="search-filter-status" class="mt-3 d-flex justify-content-between align-items-center small <?= ($search === '' && $category === 0 && $audience === '' && $status === '') ? 'd-none' : '' ?>">
                <span class="text-muted">Menampilkan <strong id="jobs-filtered-count"><?= count($jobs) ?></strong> lowongan sesuai filter.</span>
                <a href="<?= e(base_url('index.php')) ?>" id="reset-search-link" class="text-decoration-none">
                    <i class="bi bi-x-circle me-1"></i>Reset Filter
                </a>
            </div>
            <div class="search-marquee-wrapper mt-3 pt-2 border-top" aria-label="Contoh pencarian pekerjaan">
                <div class="search-marquee-track small text-muted">
                    <span class="search-marquee-item">
                        <i class="bi bi-stars text-primary me-1"></i><strong>Apa pekerjaan yang ingin Anda cari?</strong>
                        &bull; <button type="button" class="search-quick-term" data-search-term="Apoteker">Apoteker</button>
                        &bull; <button type="button" class="search-quick-term" data-search-term="Web Developer">Web Developer</button>
                        &bull; <button type="button" class="search-quick-term" data-search-term="Farmasi">Tenaga Teknis Kefarmasian</button>
                        &bull; <button type="button" class="search-quick-term" data-search-term="Administrasi">Staf Administrasi</button>
                        &bull; <button type="button" class="search-quick-term" data-search-term="Analis">Analis Laboratorium</button>
                        &bull; <button type="button" class="search-quick-term" data-search-term="Quality Control">Quality Control</button>
                        &bull; <button type="button" class="search-quick-term" data-search-term="Sidoarjo">Sidoarjo</button>
                        &bull; <button type="button" class="search-quick-term" data-search-term="Surabaya">Surabaya</button>
                    </span>
                    <span class="search-marquee-item" aria-hidden="true">
                        <i class="bi bi-stars text-primary me-1"></i><strong>Apa pekerjaan yang ingin Anda cari?</strong>
                        &bull; <button type="button" class="search-quick-term" data-search-term="Apoteker">Apoteker</button>
                        &bull; <button type="button" class="search-quick-term" data-search-term="Web Developer">Web Developer</button>
                        &bull; <button type="button" class="search-quick-term" data-search-term="Farmasi">Tenaga Teknis Kefarmasian</button>
                        &bull; <button type="button" class="search-quick-term" data-search-term="Administrasi">Staf Administrasi</button>
                        &bull; <button type="button" class="search-quick-term" data-search-term="Analis">Analis Laboratorium</button>
                        &bull; <button type="button" class="search-quick-term" data-search-term="Quality Control">Quality Control</button>
                        &bull; <button type="button" class="search-quick-term" data-search-term="Sidoarjo">Sidoarjo</button>
                        &bull; <button type="button" class="search-quick-term" data-search-term="Surabaya">Surabaya</button>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Daftar Lowongan Kerja -->
    <div id="daftar-loker" class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h2 class="h4 fw-bold mb-0">Daftar Lowongan Kerja</h2>
            <small class="text-muted">Loker aktif selalu tampil di bagian atas; loker lewat tenggat otomatis bergeser ke bawah.</small>
        </div>
        <span id="jobs-count-badge" class="badge bg-light text-dark border"><?= e($jobsBadgeText) ?></span>
    </div>

    <div id="jobs-list-container">
        <?= $jobsGridHtml ?>
    </div>

    <!-- Anwar Medika Corporate (Anwar Medika Grup) -->
    <?php
    $anwarMedikaCorporates = [
        [
            'name'   => 'Universitas Anwar Medika (UAM)',
            'sector' => 'Pendidikan Tinggi • Sidoarjo',
            'logo'   => 'assets/images/corporates/uam-official.png',
            'query'  => 'Universitas Anwar Medika',
        ],
        [
            'name'   => 'Rumah Sakit Umum Anwar Medika',
            'sector' => 'Rumah Sakit • Balongbendo',
            'logo'   => 'assets/images/corporates/rsu-anwar-medika.png',
            'query'  => 'Anwar Medika',
        ],
        [
            'name'   => 'Rumah Sakit Delta Surya',
            'sector' => 'Rumah Sakit • Sidoarjo',
            'logo'   => 'assets/images/corporates/rs-delta-surya.png',
            'query'  => 'Delta Surya',
        ],
        [
            'name'   => 'Rumah Sakit Arafah Sukodono',
            'sector' => 'Rumah Sakit • Sukodono',
            'logo'   => 'assets/images/corporates/rs-arafah-sukodono.png',
            'query'  => 'Arafah',
        ],
        [
            'name'   => 'Rumah Sakit Kencana Husada',
            'sector' => 'Rumah Sakit • Balongbendo',
            'logo'   => 'assets/images/corporates/rs-kencana-husada.svg',
            'query'  => 'Kencana Husada',
        ],
        [
            'name'   => 'Rumah Sakit Prima Sehat Pekalongan',
            'sector' => 'Rumah Sakit • Pekalongan',
            'logo'   => 'assets/images/corporates/rs-prima-sehat-pekalongan.jpg',
            'query'  => 'Prima Sehat',
        ],
        [
            'name'   => 'Rumah Sakit Pusura Candi',
            'sector' => 'Rumah Sakit • Candi, Sidoarjo',
            'logo'   => 'assets/images/corporates/rs-pusura-candi.webp',
            'query'  => 'Pusura',
        ],
        [
            'name'   => 'Klinik Pratama Pusura Candi',
            'sector' => 'Klinik Kesehatan • Candi, Sidoarjo',
            'logo'   => 'assets/images/corporates/klinik-pratama-pusura-candi.webp',
            'query'  => 'Pusura',
        ],
        [
            'name'   => 'Klinik Sukodono Sehat',
            'sector' => 'Klinik Kesehatan • Sukodono',
            'logo'   => 'assets/images/corporates/klinik-sukodono-sehat.png',
            'query'  => 'Sukodono',
        ],
        [
            'name'   => 'Klinik Puspa Anwar Medika',
            'sector' => 'Klinik Kesehatan • Sidoarjo',
            'logo'   => 'assets/images/corporates/klinik-puspa-anwar-medika.png',
            'query'  => 'Puspa',
        ],
        [
            'name'   => 'Klinik Alita Medika',
            'sector' => 'Klinik Kesehatan',
            'logo'   => 'assets/images/corporates/klinik-alita-medika.png',
            'query'  => 'Alita Medika',
        ],
        [
            'name'   => 'Klinik RA. Basoeni Mojokerto',
            'sector' => 'Klinik Kesehatan • Mojokerto',
            'logo'   => 'assets/images/corporates/klinik-ra-basoeni.svg',
            'query'  => 'Basoeni',
        ],
        [
            'name'   => 'Laboratorium Klinik Krian Kota',
            'sector' => 'Laboratorium • Krian',
            'logo'   => 'assets/images/corporates/lab-krian-kota.svg',
            'query'  => 'Krian',
        ],
        [
            'name'   => 'Apotek Krian Kota',
            'sector' => 'Apotek & Farmasi • Krian',
            'logo'   => 'assets/images/corporates/apotek-krian-kota.svg',
            'query'  => 'Apotek',
        ],
    ];
    ?>
    <section id="anwar-medika-corporate" class="mt-5 pt-4 border-top">
        <div class="text-center mb-4">
            <div class="small fw-semibold text-muted mb-1">Anwar Medika Corporate (Anwar Medika Grup)</div>
            <h2 class="h3 fw-bold mb-1">Jaringan Corporate Universitas Anwar Medika</h2>
            <p class="small text-muted mb-0">Unit pendidikan &amp; layanan kesehatan di bawah naungan Anwar Medika Grup</p>
        </div>

        <div class="corporate-logos-grid">
            <?php foreach ($anwarMedikaCorporates as $corp): ?>
                <a href="<?= e(base_url('index.php?q=' . urlencode($corp['query']) . '#pencarian-loker')) ?>"
                   class="corporate-logo-card"
                   data-corporate-search="<?= e($corp['query']) ?>"
                   title="Cari lowongan di <?= e($corp['name']) ?>">
                    <div class="corporate-logo-img-wrap mb-2">
                        <img src="<?= e(base_url($corp['logo'])) ?>" alt="Logo <?= e($corp['name']) ?>" loading="lazy">
                    </div>
                    <div class="corporate-logo-name"><?= e($corp['name']) ?></div>
                    <div class="corporate-logo-sector"><?= e($corp['sector']) ?></div>
                </a>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Bidang Pekerjaan Terpopuler -->
    <?php if (!empty($popularCategories)): ?>
        <section id="bidang-terpopuler" class="mt-5 pt-4 border-top">
            <h2 class="h3 fw-bold text-center mb-4">Bidang pekerjaan terpopuler</h2>
            <div class="popular-categories-grid">
                <?php foreach ($popularCategories as $popCat): ?>
                    <a href="<?= e(base_url('index.php?category=' . (int) $popCat['id'] . '#pencarian-loker')) ?>"
                       class="popular-category-card <?= $category === (int) $popCat['id'] ? 'is-active' : '' ?>"
                       data-popular-category="<?= (int) $popCat['id'] ?>">
                        <span class="fw-bold small lh-sm mb-2"><?= e($popCat['name']) ?></span>
                        <span class="text-muted small"><?= (int) $popCat['total_jobs'] ?> Lowongan</span>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <!-- Review & Komentar Pengguna -->
    <section id="review-pengguna" class="mt-5 pt-4 border-top">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-4">
            <div>
                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill mb-2">
                    <i class="bi bi-chat-heart-fill me-1"></i>Cerita Sukses &amp; Ulasan
                </span>
                <h2 class="h4 fw-bold mb-1">Review &amp; Komentar Pengguna</h2>
                <p class="small text-muted mb-0">Pengalaman Mahasiswa, Alumni, dan Pencari Kerja yang terbantu melalui <?= e($siteSettings['site_name']) ?>.</p>
            </div>
            <?php if ((int) ($reviewSummary['total_reviews'] ?? 0) > 0): ?>
                <div class="bg-white border rounded-3 px-3 py-2 small shadow-sm">
                    <i class="bi bi-star-fill text-warning me-1"></i>
                    <strong><?= number_format((float) $reviewSummary['avg_rating'], 1) ?> / 5.0</strong>
                    <span class="text-muted ms-1">(<?= (int) $reviewSummary['total_reviews'] ?> Ulasan)</span>
                </div>
            <?php endif; ?>
        </div>

        <div class="row g-4">
            <div class="col-lg-8">
                <?php if (empty($publishedReviews)): ?>
                    <div class="card border-0 shadow-sm rounded-4 p-4 text-center">
                        <i class="bi bi-chat-square-text text-muted fs-1 mb-2"></i>
                        <p class="small text-muted mb-0">Belum ada ulasan pengguna yang ditampilkan.</p>
                    </div>
                <?php else: ?>
                    <div class="row g-3">
                        <?php foreach ($publishedReviews as $rev): ?>
                            <div class="col-md-6">
                                <div class="card h-100 review-card shadow-sm">
                                    <div class="card-body p-4 d-flex flex-column">
                                        <div class="d-flex align-items-center gap-3 mb-3">
                                            <div class="review-avatar">
                                                <?= e(mb_strtoupper(mb_substr($rev['user_name'], 0, 1))) ?>
                                            </div>
                                            <div class="min-w-0 flex-grow-1">
                                                <div class="fw-bold small text-truncate"><?= e($rev['user_name']) ?></div>
                                                <div class="text-muted" style="font-size: 0.78rem;">
                                                    <?= e(user_category_label($rev['user_category'])) ?>
                                                    <?= !empty($rev['prodi']) ? ' • ' . e($rev['prodi']) : '' ?>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="mb-2 text-warning small" aria-label="Rating <?= (int) $rev['rating'] ?> dari 5">
                                            <?php for ($s = 1; $s <= 5; $s++): ?>
                                                <i class="bi <?= $s <= (int) $rev['rating'] ? 'bi-star-fill' : 'bi-star text-muted' ?>"></i>
                                            <?php endfor; ?>
                                        </div>

                                        <?php if (!empty($rev['job_position']) || !empty($rev['company_name'])): ?>
                                            <div class="mb-2">
                                                <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle text-wrap text-start fw-medium">
                                                    <i class="bi bi-briefcase-fill me-1"></i>
                                                    Diterima<?= !empty($rev['job_position']) ? ': ' . e($rev['job_position']) : '' ?><?= !empty($rev['company_name']) ? ' di ' . e($rev['company_name']) : '' ?>
                                                </span>
                                            </div>
                                        <?php endif; ?>

                                        <p class="small text-secondary mb-3" style="white-space: pre-line;">
                                            "<?= e($rev['comment']) ?>"
                                        </p>

                                        <div class="mt-auto small text-muted" style="font-size: 0.75rem;">
                                            <i class="bi bi-calendar3 me-1"></i><?= e(format_date_id($rev['created_at'])) ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="col-lg-4">
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-body p-4">
                        <h3 class="h6 fw-bold mb-2">Bagikan Pengalaman Anda</h3>
                        <p class="small text-muted mb-3">Sudah mendapat pekerjaan atau magang dari portal ini? Tulis review Anda untuk memotivasi pencari kerja lainnya.</p>

                        <?php if (!empty($reviewErrors)): ?>
                            <div class="alert alert-danger small">
                                <ul class="mb-0 ps-3">
                                    <?php foreach ($reviewErrors as $rErr): ?>
                                        <li><?= e($rErr) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>

                        <?php if ($authUser && $authUser['role'] === 'user' && (int) $authUser['is_verified'] === 1): ?>
                            <form method="POST" action="<?= e(base_url('index.php#review-pengguna')) ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="submit_review">

                                <div class="mb-2">
                                    <label for="review_rating" class="form-label small fw-semibold">Rating Kepuasan</label>
                                    <select id="review_rating" name="rating" class="form-select form-select-sm" required>
                                        <option value="5" <?= $reviewForm['rating'] === 5 ? 'selected' : '' ?>>★★★★★ (5/5 - Sangat Membantu)</option>
                                        <option value="4" <?= $reviewForm['rating'] === 4 ? 'selected' : '' ?>>★★★★☆ (4/5 - Bagus)</option>
                                        <option value="3" <?= $reviewForm['rating'] === 3 ? 'selected' : '' ?>>★★★☆☆ (3/5 - Cukup)</option>
                                        <option value="2" <?= $reviewForm['rating'] === 2 ? 'selected' : '' ?>>★★☆☆☆ (2/5 - Kurang)</option>
                                        <option value="1" <?= $reviewForm['rating'] === 1 ? 'selected' : '' ?>>★☆☆☆☆ (1/5 - Buruk)</option>
                                    </select>
                                </div>
                                <div class="mb-2">
                                    <label for="review_position" class="form-label small fw-semibold">Posisi yang Didapat (Opsional)</label>
                                    <input type="text" id="review_position" name="job_position" class="form-control form-control-sm" value="<?= e($reviewForm['job_position']) ?>" placeholder="Mis. Apoteker / Staf IT">
                                </div>
                                <div class="mb-2">
                                    <label for="review_company" class="form-label small fw-semibold">Nama Perusahaan (Opsional)</label>
                                    <input type="text" id="review_company" name="company_name" class="form-control form-control-sm" value="<?= e($reviewForm['company_name']) ?>" placeholder="Mis. RS Anwar Medika">
                                </div>
                                <div class="mb-3">
                                    <label for="review_comment" class="form-label small fw-semibold">Komentar / Ulasan <span class="text-danger">*</span></label>
                                    <textarea id="review_comment" name="comment" rows="3" class="form-control form-control-sm" required minlength="5" placeholder="Ceritakan pengalaman Anda..."><?= e($reviewForm['comment']) ?></textarea>
                                </div>
                                <button type="submit" class="btn btn-uam btn-sm w-100">
                                    <i class="bi bi-send me-1"></i> Kirim Review
                                </button>
                            </form>
                        <?php elseif ($authUser && $authUser['role'] === 'user'): ?>
                            <div class="alert alert-warning small mb-2">
                                Akun Anda belum terverifikasi. Verifikasi akun terlebih dahulu untuk mengirim review.
                            </div>
                            <a href="<?= e(base_url('user/profile.php')) ?>" class="btn btn-outline-warning btn-sm w-100">Cek Status Verifikasi</a>
                        <?php elseif ($authUser): ?>
                            <div class="alert alert-info small mb-0">
                                Anda masuk sebagai pengelola. Review hanya dikirim oleh akun pengguna (Mahasiswa / Alumni / Umum).
                            </div>
                        <?php else: ?>
                            <div class="d-grid gap-2">
                                <a href="<?= e(base_url('login.php')) ?>" class="btn btn-uam btn-sm">
                                    <i class="bi bi-box-arrow-in-right me-1"></i> Masuk untuk Tulis Review
                                </a>
                                <a href="<?= e(base_url('register.php')) ?>" class="btn btn-outline-secondary btn-sm">Daftar Akun</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<?php
$showFraudFlyer = (!$hasActiveFilter && !$showAll && !isset($_GET['auth_required']));
if ($showFraudFlyer):
?>
<!-- Flyer Peringatan Lowongan Kerja Palsu (Tampil 5 Detik) -->
<div class="modal fade" id="fraudWarningFlyerModal" tabindex="-1" aria-labelledby="fraudFlyerTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden flyer-modal-content">
            <div class="flyer-header text-white p-4 position-relative">
                <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3" data-bs-dismiss="modal" aria-label="Tutup"></button>
                <div class="d-flex align-items-center gap-3">
                    <div class="flyer-shield-badge">
                        <i class="bi bi-shield-exclamation fs-2"></i>
                    </div>
                    <div>
                        <span class="badge bg-white bg-opacity-25 text-white rounded-pill mb-1">
                            Peringatan Resmi • <?= e($siteSettings['site_name']) ?>
                        </span>
                        <h2 id="fraudFlyerTitle" class="h4 fw-bold mb-0">Hati-Hati Lowongan Kerja Palsu!</h2>
                    </div>
                </div>
            </div>

            <div class="modal-body p-4 bg-white">
                <p class="small text-secondary mb-3">
                    Lindungi diri Anda dari modus penipuan berkedok rekrutmen kerja. Perhatikan hal berikut sebelum melamar:
                </p>

                <div class="d-grid gap-2 small mb-3">
                    <div class="d-flex align-items-start gap-2 p-2 rounded-3 bg-danger-subtle bg-opacity-50 border border-danger-subtle">
                        <i class="bi bi-cash-coin text-danger fs-5 lh-sm mt-1"></i>
                        <div>
                            <strong class="d-block text-danger-emphasis">Tidak Dipungut Biaya Apapun</strong>
                            <span class="text-secondary">Rekrutmen resmi tidak pernah meminta biaya pendaftaran, tes, tiket perjalanan, atau transfer uang.</span>
                        </div>
                    </div>
                    <div class="d-flex align-items-start gap-2 p-2 rounded-3 bg-light border">
                        <i class="bi bi-patch-check-fill text-primary fs-5 lh-sm mt-1"></i>
                        <div>
                            <strong class="d-block text-dark">Pastikan Sumber &amp; Kontak Resmi</strong>
                            <span class="text-secondary">Gunakan tautan resmi di <?= e($siteSettings['site_name']) ?> dan waspadai pesan WhatsApp atau email mencurigakan.</span>
                        </div>
                    </div>
                    <div class="d-flex align-items-start gap-2 p-2 rounded-3 bg-light border">
                        <i class="bi bi-lock-fill text-warning-emphasis fs-5 lh-sm mt-1"></i>
                        <div>
                            <strong class="d-block text-dark">Jaga Kerahasiaan Data Pribadi</strong>
                            <span class="text-secondary">Jangan pernah membagikan kode OTP, PIN, atau data perbankan kepada pihak mana pun.</span>
                        </div>
                    </div>
                </div>

                <div class="flyer-progress-track mb-2" aria-hidden="true">
                    <div id="flyer-progress-bar" class="flyer-progress-bar"></div>
                </div>

                <div class="d-flex justify-content-between align-items-center gap-2 pt-1">
                    <span class="small text-muted">
                        <i class="bi bi-hourglass-split me-1"></i>Otomatis tertutup dalam <strong id="flyer-countdown">5</strong> detik
                    </span>
                    <button type="button" class="btn btn-danger btn-sm px-3" data-bs-dismiss="modal">
                        Saya Mengerti
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
