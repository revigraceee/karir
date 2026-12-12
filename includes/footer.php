<?php
/**
 * Footer Halaman Publik / Pengguna
 */
$siteSettings = $siteSettings ?? get_site_settings($pdo);
?>
</main>
<footer class="uam-footer mt-5 py-5">
    <div class="container">
        <div class="row gy-4">
            <div class="col-lg-5">
                <h5 class="text-white fw-bold mb-2"><?= e($siteSettings['site_name']) ?></h5>
                <p class="small mb-3"><?= e($siteSettings['site_description']) ?></p>
                <div class="small text-white-50">
                    <i class="bi bi-mortarboard me-1 uam-footer-icon"></i> <?= e($siteSettings['site_tagline']) ?>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <h6 class="text-white fw-semibold mb-3">Informasi &amp; Layanan</h6>
                <ul class="list-unstyled small d-grid gap-2">
                    <li><a href="<?= e(base_url('index.php')) ?>">Daftar Lowongan</a></li>
                    <li><a href="<?= e(base_url('tips_hrd.php')) ?>">Tips &amp; Trik Dilirik HRD</a></li>
                    <li><a href="<?= e(base_url('bagikan_loker.php')) ?>">Bagikan Info Loker</a></li>
                    <li><a href="<?= e(base_url('register.php')) ?>">Registrasi Pengguna</a></li>
                    <li><a href="<?= e(base_url('login.php')) ?>">Login Mahasiswa / Alumni / Umum</a></li>
                    <li><a href="<?= e(base_url('admin/login.php')) ?>">Portal Pengelola (Admin)</a></li>
                </ul>
            </div>
            <div class="col-lg-4 col-md-6">
                <h6 class="text-white fw-semibold mb-3">Kontak Resmi UAM</h6>
                <ul class="list-unstyled small d-grid gap-2">
                    <li><i class="bi bi-envelope me-2 uam-footer-icon"></i><?= e($siteSettings['contact_email']) ?></li>
                    <li><i class="bi bi-telephone me-2 uam-footer-icon"></i><?= e($siteSettings['contact_phone']) ?></li>
                    <li><i class="bi bi-geo-alt me-2 uam-footer-icon"></i><?= e($siteSettings['contact_address']) ?></li>
                </ul>
            </div>
        </div>
        <hr class="border-light border-opacity-25 my-4">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center small text-white-50 gap-2">
            <span>&copy; <?= date('Y') ?> <?= e($siteSettings['site_name']) ?> — Universitas Anwar Medika.</span>
            <span>Sistem Auto-Shift Loker Real-Time</span>
        </div>
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(base_url('assets/js/main.js')) ?>?v=<?= @filemtime(__DIR__ . '/../assets/js/main.js') ?: '1' ?>"></script>
</body>
</html>
