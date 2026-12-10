<?php
/**
 * Pengaturan Website & Konten Halaman Utama (Khusus Super Admin)
 * Website Portal Karir UAM
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';

$adminUser = requireSuperAdmin();
$settings = get_site_settings($pdo);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $fields = [
        'site_name'         => trim($_POST['site_name'] ?? ''),
        'site_tagline'      => trim($_POST['site_tagline'] ?? ''),
        'site_description'  => trim($_POST['site_description'] ?? ''),
        'hero_title'        => trim($_POST['hero_title'] ?? ''),
        'hero_subtitle'     => trim($_POST['hero_subtitle'] ?? ''),
        'announcement_text' => trim($_POST['announcement_text'] ?? ''),
        'contact_email'     => trim($_POST['contact_email'] ?? ''),
        'contact_phone'     => trim($_POST['contact_phone'] ?? ''),
        'contact_address'   => trim($_POST['contact_address'] ?? ''),
    ];

    if ($fields['site_name'] === '') {
        $errors[] = 'Nama portal wajib diisi.';
    }
    if ($fields['hero_title'] === '') {
        $errors[] = 'Judul hero halaman utama wajib diisi.';
    }

    // Upload Logo Portal
    $logoPath = $settings['site_logo'];
    if (empty($errors) && isset($_FILES['site_logo']) && $_FILES['site_logo']['error'] !== UPLOAD_ERR_NO_FILE) {
        $res = upload_image($_FILES['site_logo'], 'banners');
        if (!$res['success']) {
            $errors[] = 'Logo: ' . $res['error'];
        } else {
            delete_uploaded_file($settings['site_logo']);
            $logoPath = $res['path'];
        }
    } elseif (empty($errors) && isset($_POST['remove_site_logo'])) {
        delete_uploaded_file($settings['site_logo']);
        $logoPath = '';
    }

    // Upload Banner Hero
    $bannerPath = $settings['hero_banner'];
    if (empty($errors) && isset($_FILES['hero_banner']) && $_FILES['hero_banner']['error'] !== UPLOAD_ERR_NO_FILE) {
        $res = upload_image($_FILES['hero_banner'], 'banners');
        if (!$res['success']) {
            $errors[] = 'Banner: ' . $res['error'];
        } else {
            delete_uploaded_file($settings['hero_banner']);
            $bannerPath = $res['path'];
        }
    } elseif (empty($errors) && isset($_POST['remove_hero_banner'])) {
        delete_uploaded_file($settings['hero_banner']);
        $bannerPath = '';
    }

    if (empty($errors)) {
        $fields['site_logo'] = $logoPath;
        $fields['hero_banner'] = $bannerPath;

        $upsert = $pdo->prepare('
            INSERT INTO site_settings (setting_key, setting_value)
            VALUES (?, ?)
            ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)
        ');

        foreach ($fields as $key => $value) {
            $upsert->execute([$key, $value]);
        }

        set_flash('success', 'Pengaturan website berhasil disimpan.');
        redirect('admin/settings/index.php');
    }

    $settings = array_merge($settings, $fields);
}

$pageTitle = 'Pengaturan Website';
include __DIR__ . '/../../includes/admin_sidebar.php';
?>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-4">
        <h2 class="h5 fw-bold mb-1">Identitas Situs &amp; Konten Halaman Utama</h2>
        <p class="small text-muted mb-4">Perubahan di halaman ini langsung diterapkan ke seluruh portal publik.</p>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger small">
                <ul class="mb-0 ps-3">
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" action="<?= e(base_url('admin/settings/index.php')) ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>

            <h3 class="h6 fw-bold text-primary mb-3">1. Identitas Portal</h3>
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label for="site_name" class="form-label small fw-semibold">Nama Portal <span class="text-danger">*</span></label>
                    <input type="text" id="site_name" name="site_name" class="form-control" value="<?= e($settings['site_name']) ?>" required>
                </div>
                <div class="col-md-6">
                    <label for="site_tagline" class="form-label small fw-semibold">Tagline</label>
                    <input type="text" id="site_tagline" name="site_tagline" class="form-control" value="<?= e($settings['site_tagline']) ?>">
                </div>
                <div class="col-md-8">
                    <label for="site_description" class="form-label small fw-semibold">Deskripsi Singkat</label>
                    <textarea id="site_description" name="site_description" rows="2" class="form-control"><?= e($settings['site_description']) ?></textarea>
                </div>
                <div class="col-md-4">
                    <label for="site_logo" class="form-label small fw-semibold">Logo Portal</label>
                    <input type="file" id="site_logo" name="site_logo" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                    <?php if (!empty($settings['site_logo'])): ?>
                        <div class="mt-2 d-flex align-items-center gap-2">
                            <img src="<?= e(base_url($settings['site_logo'])) ?>" alt="Logo Portal" style="height: 32px;" class="rounded border">
                            <div class="form-check small mb-0">
                                <input class="form-check-input" type="checkbox" id="remove_site_logo" name="remove_site_logo">
                                <label class="form-check-label text-danger" for="remove_site_logo">Hapus logo</label>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <h3 class="h6 fw-bold text-primary mb-3">2. Hero Section &amp; Pengumuman</h3>
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label for="hero_title" class="form-label small fw-semibold">Judul Hero <span class="text-danger">*</span></label>
                    <input type="text" id="hero_title" name="hero_title" class="form-control" value="<?= e($settings['hero_title']) ?>" required>
                </div>
                <div class="col-md-6">
                    <label for="hero_banner" class="form-label small fw-semibold">Gambar Banner Hero (Opsional)</label>
                    <input type="file" id="hero_banner" name="hero_banner" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                    <?php if (!empty($settings['hero_banner'])): ?>
                        <div class="mt-2 d-flex align-items-center gap-2">
                            <img src="<?= e(base_url($settings['hero_banner'])) ?>" alt="Banner" style="height: 36px;" class="rounded border">
                            <div class="form-check small mb-0">
                                <input class="form-check-input" type="checkbox" id="remove_hero_banner" name="remove_hero_banner">
                                <label class="form-check-label text-danger" for="remove_hero_banner">Hapus banner</label>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="col-12">
                    <label for="hero_subtitle" class="form-label small fw-semibold">Subjudul Hero</label>
                    <textarea id="hero_subtitle" name="hero_subtitle" rows="2" class="form-control"><?= e($settings['hero_subtitle']) ?></textarea>
                </div>
                <div class="col-12">
                    <label for="announcement_text" class="form-label small fw-semibold">Teks Pengumuman Penting (Kosongkan untuk menyembunyikan)</label>
                    <textarea id="announcement_text" name="announcement_text" rows="2" class="form-control"><?= e($settings['announcement_text']) ?></textarea>
                </div>
            </div>

            <h3 class="h6 fw-bold text-primary mb-3">3. Informasi Kontak Resmi UAM</h3>
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <label for="contact_email" class="form-label small fw-semibold">Email Resmi</label>
                    <input type="email" id="contact_email" name="contact_email" class="form-control" value="<?= e($settings['contact_email']) ?>">
                </div>
                <div class="col-md-4">
                    <label for="contact_phone" class="form-label small fw-semibold">Nomor Telepon</label>
                    <input type="text" id="contact_phone" name="contact_phone" class="form-control" value="<?= e($settings['contact_phone']) ?>">
                </div>
                <div class="col-md-4">
                    <label for="contact_address" class="form-label small fw-semibold">Alamat Kampus</label>
                    <input type="text" id="contact_address" name="contact_address" class="form-control" value="<?= e($settings['contact_address']) ?>">
                </div>
            </div>

            <button type="submit" class="btn btn-uam px-4">Simpan Pengaturan</button>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../../includes/admin_footer.php'; ?>
