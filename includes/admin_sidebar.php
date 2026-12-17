<?php
/**
 * Layout Sidebar & Topbar Khusus Area Admin & Super Admin
 */

if (!isset($pdo)) {
    require_once __DIR__ . '/../config/database.php';
}
require_once __DIR__ . '/../config/auth.php';

$adminUser = $adminUser ?? requireAdmin();
$siteSettings = $siteSettings ?? get_site_settings($pdo);
$isSuperAdmin = $adminUser['role'] === 'superadmin';
$currentUri = $_SERVER['REQUEST_URI'] ?? '';

$navItems = [
    [
        'label'  => 'Dashboard',
        'href'   => base_url('admin/dashboard.php'),
        'icon'   => 'bi-speedometer2',
        'active' => str_contains($currentUri, '/admin/dashboard.php'),
        'show'   => true,
    ],
    [
        'label'  => 'Manajemen Loker',
        'href'   => base_url('admin/jobs/index.php'),
        'icon'   => 'bi-briefcase',
        'active' => str_contains($currentUri, '/admin/jobs/') && !str_contains($currentUri, '/admin/jobs/create.php') && !str_contains($currentUri, '/admin/jobs/share_requests.php') && !str_contains($currentUri, 'approval=pending'),
        'show'   => true,
    ],
    [
        'label'  => 'Bagikan Loker Baru',
        'href'   => base_url('admin/jobs/create.php'),
        'icon'   => 'bi-plus-circle',
        'active' => str_contains($currentUri, '/admin/jobs/create.php'),
        'show'   => true,
    ],
    [
        'label'  => 'Pengajuan Izin Loker',
        'href'   => base_url('admin/jobs/share_requests.php'),
        'icon'   => 'bi-person-check',
        'active' => str_contains($currentUri, '/admin/jobs/share_requests.php'),
        'show'   => true,
    ],
    [
        'label'  => 'Kiriman Loker User',
        'href'   => base_url('admin/jobs/index.php?approval=pending'),
        'icon'   => 'bi-megaphone',
        'active' => str_contains($currentUri, 'approval=pending'),
        'show'   => true,
    ],
    [
        'label'  => 'Verifikasi & Data User',
        'href'   => base_url('admin/users/index.php'),
        'icon'   => 'bi-people',
        'active' => str_contains($currentUri, '/admin/users/index.php'),
        'show'   => $isSuperAdmin,
    ],
    [
        'label'  => 'Kelola Akun Admin',
        'href'   => base_url('admin/users/admins.php'),
        'icon'   => 'bi-shield-lock',
        'active' => str_contains($currentUri, '/admin/users/admins.php'),
        'show'   => $isSuperAdmin,
    ],
    [
        'label'  => 'Kategori Pekerjaan',
        'href'   => base_url('admin/settings/categories.php'),
        'icon'   => 'bi-tags',
        'active' => str_contains($currentUri, '/admin/settings/categories.php'),
        'show'   => $isSuperAdmin,
    ],
    [
        'label'  => 'Moderasi Review',
        'href'   => base_url('admin/settings/reviews.php'),
        'icon'   => 'bi-chat-square-quote',
        'active' => str_contains($currentUri, '/admin/settings/reviews.php'),
        'show'   => $isSuperAdmin,
    ],
    [
        'label'  => 'Jaringan Corporate',
        'href'   => base_url('admin/settings/corporates.php'),
        'icon'   => 'bi-building',
        'active' => str_contains($currentUri, '/admin/settings/corporates.php'),
        'show'   => $isSuperAdmin,
    ],
    [
        'label'  => 'Pengaturan Website',
        'href'   => base_url('admin/settings/index.php'),
        'icon'   => 'bi-sliders',
        'active' => str_contains($currentUri, '/admin/settings/index.php'),
        'show'   => $isSuperAdmin,
    ],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'Panel Pengelola') ?> — <?= e($siteSettings['site_name']) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(base_url('assets/css/style.css')) ?>?v=<?= @filemtime(__DIR__ . '/../assets/css/style.css') ?: '1' ?>" rel="stylesheet">
</head>
<body>
<div class="admin-wrapper">
    <!-- Sidebar Desktop -->
    <aside class="admin-sidebar admin-sidebar-desktop d-none d-lg-flex flex-column p-3">
        <a href="<?= e(base_url('admin/dashboard.php')) ?>" class="d-flex align-items-center gap-2 text-white text-decoration-none mb-4 px-2">
            <span class="uam-brand-icon"><i class="bi bi-building-check"></i></span>
            <div>
                <div class="fw-bold lh-sm"><?= e($siteSettings['site_name']) ?></div>
                <small class="text-white-50"><?= $isSuperAdmin ? 'Super Admin' : 'Admin Loker' ?></small>
            </div>
        </a>

        <ul class="nav nav-pills flex-column gap-1 mb-auto">
            <?php foreach ($navItems as $item): ?>
                <?php if (!$item['show']) continue; ?>
                <li class="nav-item">
                    <a href="<?= e($item['href']) ?>" class="nav-link <?= $item['active'] ? 'active' : '' ?>">
                        <i class="bi <?= e($item['icon']) ?> me-2"></i><?= e($item['label']) ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>

        <hr class="border-light border-opacity-25">
        <div class="px-2 small">
            <div class="text-white fw-semibold"><?= e($adminUser['name']) ?></div>
            <div class="text-white-50 text-truncate mb-3"><?= e($adminUser['email']) ?></div>
            <div class="d-grid gap-2">
                <a href="<?= e(base_url('index.php')) ?>" class="btn btn-outline-light btn-sm" target="_blank">
                    <i class="bi bi-globe me-1"></i> Lihat Portal Publik
                </a>
                <a href="<?= e(base_url('admin/logout.php')) ?>" class="btn btn-danger btn-sm">
                    <i class="bi bi-box-arrow-right me-1"></i> Logout
                </a>
            </div>
        </div>
    </aside>

    <!-- Offcanvas Sidebar Mobile -->
    <div class="offcanvas offcanvas-start admin-sidebar text-white" tabindex="-1" id="adminMobileMenu">
        <div class="offcanvas-header">
            <h5 class="offcanvas-title fw-bold"><?= e($siteSettings['site_name']) ?></h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column">
            <ul class="nav nav-pills flex-column gap-1 mb-auto">
                <?php foreach ($navItems as $item): ?>
                    <?php if (!$item['show']) continue; ?>
                    <li class="nav-item">
                        <a href="<?= e($item['href']) ?>" class="nav-link <?= $item['active'] ? 'active' : '' ?>">
                            <i class="bi <?= e($item['icon']) ?> me-2"></i><?= e($item['label']) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
            <hr class="border-light border-opacity-25">
            <div class="d-grid gap-2">
                <a href="<?= e(base_url('index.php')) ?>" class="btn btn-outline-light btn-sm">Lihat Portal Publik</a>
                <a href="<?= e(base_url('admin/logout.php')) ?>" class="btn btn-danger btn-sm">Logout</a>
            </div>
        </div>
    </div>

    <div class="admin-content d-flex flex-column">
        <header class="bg-white border-bottom px-4 py-3 d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-outline-secondary btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#adminMobileMenu">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <h1 class="h5 mb-0 fw-bold text-dark"><?= e($pageTitle ?? 'Dashboard') ?></h1>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge <?= $isSuperAdmin ? 'bg-primary text-white' : 'bg-primary-subtle text-primary-emphasis border border-primary-subtle' ?>">
                    <?= $isSuperAdmin ? 'Super Admin' : 'Admin' ?>
                </span>
            </div>
        </header>

        <div class="p-4 flex-grow-1">
            <?= render_flash() ?>
