<?php
/**
 * Gerbang Menu "Bagikan Loker" untuk User Luar / Mitra / Alumni
 * Website Portal Karir UAM
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';

$authUser = current_user($pdo);
if ($authUser) {
    if (in_array($authUser['role'], ['admin', 'superadmin'], true)) {
        redirect('admin/jobs/create.php');
    }
    redirect('user/my_jobs.php');
}

$_SESSION['intended_url'] = 'user/my_jobs.php';
$siteSettings = get_site_settings($pdo);
$pageTitle = 'Bagikan Info Lowongan Kerja';
include __DIR__ . '/includes/header.php';
?>

<section class="uam-hero py-5">
    <div class="uam-hero-soft-glow" aria-hidden="true"></div>
    <div class="container uam-hero-content py-lg-2">
        <div class="hero-eyebrow mb-3">
            <span class="hero-live-dot"></span>
            <span><i class="bi bi-megaphone-fill me-1"></i>Kontributor Info Karir</span>
        </div>
        <h1 class="hero-display-title mb-2">Bagikan Info Lowongan Kerja Anda</h1>
        <div class="hero-accent-bar mb-3"></div>
        <p class="text-secondary mb-0" style="max-width: 46rem; font-size: 1.03rem;">
            Perusahaan, HRD, Alumni, maupun Masyarakat Umum dapat membagikan informasi lowongan kerja resmi melalui <?= e($siteSettings['site_name']) ?> agar menjangkau Mahasiswa dan Alumni UAM.
        </p>
    </div>
</section>

<div class="container py-5">
    <div class="row g-4 mb-5">
        <div class="col-md-4">
            <div class="card h-100 tip-card">
                <div class="card-body p-4">
                    <span class="tip-icon-box mb-3"><i class="bi bi-person-plus-fill"></i></span>
                    <h2 class="h6 fw-bold">1. Daftar / Masuk Akun</h2>
                    <p class="small text-muted mb-0">Buat akun kategori <strong>Masyarakat Umum</strong> atau <strong>Alumni</strong> lalu selesaikan verifikasi singkat.</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100 tip-card">
                <div class="card-body p-4">
                    <span class="tip-icon-box mb-3"><i class="bi bi-file-earmark-plus-fill"></i></span>
                    <h2 class="h6 fw-bold">2. Isi Detail Lowongan</h2>
                    <p class="small text-muted mb-0">Lengkapi posisi, gaji, skill, benefit, informasi perusahaan, dan unggah poster/link Drive melalui Dasbor Bagikan Loker.</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100 tip-card">
                <div class="card-body p-4">
                    <span class="tip-icon-box mb-3"><i class="bi bi-patch-check-fill"></i></span>
                    <h2 class="h6 fw-bold">3. Ditinjau &amp; Ditayangkan</h2>
                    <p class="small text-muted mb-0">Admin Portal Karir UAM akan meninjau keaslian informasi agar bebas lowongan palsu sebelum tayang ke publik.</p>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4 bg-white">
        <div class="card-body p-4 p-md-5 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
            <div>
                <h2 class="h5 fw-bold mb-1">Siap Berbagi Info Lowongan?</h2>
                <p class="small text-muted mb-0">Masuk ke akun Anda untuk membuka Dasbor Bagikan Loker, atau daftar akun baru sekarang.</p>
            </div>
            <div class="d-flex flex-wrap gap-2 flex-shrink-0">
                <a href="<?= e(base_url('login.php')) ?>" class="btn btn-uam px-4">
                    <i class="bi bi-box-arrow-in-right me-1"></i> Masuk &amp; Bagikan Loker
                </a>
                <a href="<?= e(base_url('register.php')) ?>" class="btn btn-outline-primary px-4">
                    Daftar Akun
                </a>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
