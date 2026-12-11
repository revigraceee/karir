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

// Parameter pencarian & filter
$search   = trim($_GET['q'] ?? '');
$category = (int) ($_GET['category'] ?? 0);
$audience = trim($_GET['audience'] ?? '');
$status   = trim($_GET['status'] ?? '');

$allowedAudiences = ['semua', 'umum', 'alumni', 'mahasiswa'];
if (!in_array($audience, $allowedAudiences, true)) {
    $audience = '';
}

$allowedStatus = ['aktif', 'berakhir'];
if (!in_array($status, $allowedStatus, true)) {
    $status = '';
}

// Ambil daftar kategori untuk dropdown filter
$categories = $pdo->query('SELECT id, name FROM job_categories ORDER BY name ASC')->fetchAll();

// Bangun query dinamis dengan prepared statement + Auto-Shift
$where = [];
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
$jobs = $stmt->fetchAll();

// Hitung statistik ringkas loker aktif & berakhir
$stats = $pdo->query("
    SELECT
        COUNT(*) AS total_jobs,
        SUM(CASE WHEN deadline >= CURDATE() THEN 1 ELSE 0 END) AS active_jobs,
        SUM(CASE WHEN deadline < CURDATE() THEN 1 ELSE 0 END) AS expired_jobs
    FROM jobs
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
<?php endif;
$jobsGridHtml = ob_get_clean();

if (($_GET['ajax'] ?? '') === '1') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'count' => count($jobs),
        'html'  => $jobsGridHtml,
    ]);
    exit;
}

$heroBgStyle = '';
$heroClass = 'uam-hero';
if (!empty($siteSettings['hero_banner'])) {
    $heroClass .= ' uam-hero-with-bg';
    $heroBgStyle = 'style="background-image: url(\'' . e(base_url($siteSettings['hero_banner'])) . '\');"';
}

include __DIR__ . '/includes/header.php';
?>

<section class="<?= $heroClass ?>" <?= $heroBgStyle ?>>
    <div class="<?= !empty($siteSettings['hero_banner']) ? 'uam-hero-overlay' : '' ?> py-5">
        <div class="container py-lg-3">
            <div class="row align-items-center gy-4">
                <div class="col-lg-8">
                    <span class="badge bg-white bg-opacity-25 text-white px-3 py-2 rounded-pill mb-3">
                        <i class="bi bi-mortarboard-fill me-1"></i> <?= e($siteSettings['site_tagline']) ?>
                    </span>
                    <h1 class="display-6 fw-bold mb-3"><?= e($siteSettings['hero_title']) ?></h1>
                    <p class="lead text-white-50 mb-4" style="max-width: 44rem;">
                        <?= e($siteSettings['hero_subtitle']) ?>
                    </p>
                    <div class="d-flex flex-wrap gap-3 small">
                        <div class="bg-white bg-opacity-10 rounded-3 px-3 py-2">
                            <span class="fw-bold fs-5 d-block"><?= (int) ($stats['active_jobs'] ?? 0) ?></span>
                            <span class="text-white-50">Loker Aktif</span>
                        </div>
                        <div class="bg-white bg-opacity-10 rounded-3 px-3 py-2">
                            <span class="fw-bold fs-5 d-block"><?= (int) ($stats['expired_jobs'] ?? 0) ?></span>
                            <span class="text-white-50">Loker Berakhir</span>
                        </div>
                        <div class="bg-white bg-opacity-10 rounded-3 px-3 py-2">
                            <span class="fw-bold fs-5 d-block"><?= count($categories) ?></span>
                            <span class="text-white-50">Bidang Karir</span>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <?php if (!$authUser): ?>
                        <?php $authRequired = isset($_GET['auth_required']); ?>
                        <div id="auth-gate-card" class="bg-white text-dark rounded-4 p-4 shadow text-start auth-gate-card <?= $authRequired ? 'auth-gate-highlight' : '' ?>">
                            <div id="auth-gate-notice" class="alert alert-warning small py-2 px-3 mb-3 <?= $authRequired ? '' : 'd-none' ?>">
                                <i class="bi bi-lock-fill me-1"></i>Silakan masuk atau daftar terlebih dahulu untuk membuka lowongan kerja.
                            </div>
                            <h6 class="fw-bold mb-2">Bergabung di Portal Karir UAM</h6>
                            <p class="small text-muted mb-3">
                                Daftar sebagai Mahasiswa, Alumni UAM, atau Masyarakat Umum untuk menyimpan loker favorit dan mengakses panduan lamaran khusus.
                            </p>
                            <div class="d-grid gap-2">
                                <a href="<?= e(base_url('register.php')) ?>" class="btn btn-uam">Daftar Sekarang</a>
                                <a href="<?= e(base_url('login.php')) ?>" id="auth-gate-login-btn" class="btn btn-outline-secondary btn-sm">Sudah Punya Akun? Masuk</a>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="container mt-4">
    <?= render_flash() ?>

    <?php if (!empty($siteSettings['announcement_text'])): ?>
        <div class="alert alert-info border-0 shadow-sm d-flex align-items-start gap-2 rounded-3 mb-4" role="alert">
            <i class="bi bi-megaphone-fill fs-5 text-info-emphasis mt-1"></i>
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
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h2 class="h4 fw-bold mb-0">Daftar Lowongan Kerja</h2>
            <small class="text-muted">Loker aktif selalu tampil di bagian atas; loker lewat tenggat otomatis bergeser ke bawah.</small>
        </div>
        <span id="jobs-count-badge" class="badge bg-light text-dark border"><?= count($jobs) ?> Loker</span>
    </div>

    <div id="jobs-list-container">
        <?= $jobsGridHtml ?>
    </div>
</div>

<?php
$showFraudFlyer = ($search === '' && $category === 0 && $audience === '' && $status === '' && !isset($_GET['auth_required']));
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
