<?php
/**
 * Header & Navbar Halaman Publik / Pengguna
 */

if (!isset($pdo)) {
    require_once __DIR__ . '/../config/database.php';
}
require_once __DIR__ . '/../config/auth.php';

$siteSettings = get_site_settings($pdo);
$authUser = current_user($pdo);
$pageTitle = $pageTitle ?? $siteSettings['site_name'];
$currentScript = basename($_SERVER['PHP_SELF'] ?? '');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> — <?= e($siteSettings['site_name']) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(base_url('assets/css/style.css')) ?>?v=<?= @filemtime(__DIR__ . '/../assets/css/style.css') ?: '1' ?>" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-xl uam-navbar sticky-top shadow-sm">
    <div class="container-xxl py-2">
        <a class="navbar-brand d-flex align-items-center gap-2 gap-xl-3 fw-bold text-dark py-0 flex-shrink-0" href="<?= e(base_url('index.php')) ?>">
            <?php if (!empty($siteSettings['site_logo'])): ?>
                <img src="<?= e(base_url($siteSettings['site_logo'])) ?>" alt="<?= e($siteSettings['site_name']) ?>" class="uam-brand-logo">
            <?php else: ?>
                <span class="uam-brand-icon"><i class="bi bi-briefcase-fill"></i></span>
            <?php endif; ?>
            <span>
                <span class="d-block uam-brand-title"><?= e($siteSettings['site_name']) ?></span>
                <small class="text-muted d-none d-xxl-block uam-brand-tagline"><?= e($siteSettings['site_tagline']) ?></small>
            </span>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigasi">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNavbar">
            <ul class="navbar-nav me-auto mb-2 mb-xl-0 ms-xl-3 uam-nav-links">
                <li class="nav-item">
                    <a class="nav-link <?= $currentScript === 'index.php' ? 'active fw-semibold text-primary' : '' ?>" id="nav-search-link" href="<?= e(base_url('index.php#pencarian-loker')) ?>">
                        <i class="bi bi-briefcase"></i><span>Lowongan Kerja</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $currentScript === 'tips_hrd.php' ? 'active fw-semibold text-primary' : '' ?>" href="<?= e(base_url('tips_hrd.php')) ?>">
                        <i class="bi bi-lightbulb"></i><span>Tips HRD</span>
                    </a>
                </li>
                <?php
                $isShareJobPage = in_array($currentScript, ['bagikan_loker.php', 'my_jobs.php', 'submit_job.php', 'edit_job.php'], true);
                if ($authUser && in_array($authUser['role'], ['admin', 'superadmin'], true)) {
                    $shareJobUrl = base_url('admin/jobs/create.php');
                } elseif ($authUser && $authUser['role'] === 'user') {
                    $shareJobUrl = base_url('user/my_jobs.php');
                } else {
                    $shareJobUrl = base_url('bagikan_loker.php');
                }
                ?>
                <li class="nav-item">
                    <a class="nav-link <?= $isShareJobPage ? 'active fw-semibold text-primary' : '' ?>" href="<?= e($shareJobUrl) ?>">
                        <i class="bi bi-megaphone"></i><span>Bagikan Loker</span>
                    </a>
                </li>
                <?php if ($authUser && $authUser['role'] === 'user'): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $currentScript === 'bookmarks.php' ? 'active fw-semibold text-primary' : '' ?>" href="<?= e(base_url('user/bookmarks.php')) ?>">
                            <i class="bi bi-bookmark-heart"></i><span>Loker Tersimpan</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $currentScript === 'profile.php' ? 'active fw-semibold text-primary' : '' ?>" href="<?= e(base_url('user/profile.php')) ?>">
                            <i class="bi bi-person-circle"></i><span>Profil Saya</span>
                        </a>
                    </li>
                <?php endif; ?>
            </ul>

            <form method="GET" action="<?= e(base_url('index.php#pencarian-loker')) ?>" class="d-flex me-xl-3 my-2 my-xl-0 uam-navbar-search flex-shrink-0" role="search">
                <div class="input-group input-group-sm">
                    <input type="search"
                           id="navbar-job-search"
                           name="q"
                           class="form-control"
                           placeholder="Cari lowongan kerja..."
                           aria-label="Cari lowongan kerja"
                           value="<?= e($currentScript === 'index.php' ? ($_GET['q'] ?? '') : '') ?>">
                    <button class="btn btn-outline-primary" type="submit" title="Cari Lowongan">
                        <i class="bi bi-search"></i>
                    </button>
                </div>
            </form>

            <div class="d-flex align-items-center gap-2 flex-wrap">
                <?php if ($authUser): ?>
                    <?php if (in_array($authUser['role'], ['admin', 'superadmin'], true)): ?>
                        <a href="<?= e(base_url('admin/dashboard.php')) ?>" class="btn btn-uam btn-sm">
                            <i class="bi bi-speedometer2 me-1"></i> Dashboard <?= $authUser['role'] === 'superadmin' ? 'Super Admin' : 'Admin' ?>
                        </a>
                        <a href="<?= e(base_url('admin/logout.php')) ?>" class="btn btn-outline-danger btn-sm">
                            <i class="bi bi-box-arrow-right me-1"></i> Keluar
                        </a>
                    <?php else: ?>
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge rounded-pill <?= (int) $authUser['is_verified'] === 1 ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-warning-subtle text-warning-emphasis border border-warning-subtle' ?>">
                                <?= (int) $authUser['is_verified'] === 1 ? '<i class="bi bi-patch-check-fill me-1"></i>Terverifikasi' : '<i class="bi bi-hourglass-split me-1"></i>Belum Terverifikasi' ?>
                            </span>
                            <span class="small fw-semibold text-secondary d-none d-xxl-inline text-truncate" style="max-width: 140px;">
                                <?= e($authUser['name']) ?>
                            </span>
                            <a href="<?= e(base_url('logout.php')) ?>" class="btn btn-outline-danger btn-sm text-nowrap">
                                <i class="bi bi-box-arrow-right me-1"></i> Keluar
                            </a>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <a href="<?= e(base_url('login.php')) ?>" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-box-arrow-in-right me-1"></i> Masuk
                    </a>
                    <a href="<?= e(base_url('register.php')) ?>" class="btn btn-uam btn-sm">
                        <i class="bi bi-person-plus me-1"></i> Daftar Akun
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
<main>
