<?php
/**
 * Manajemen Profil Pribadi Pengguna
 * Website Portal Karir UAM
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

$user = requireLogin();
$errors = [];

// Ambil data lengkap termasuk verification_token jika masih belum terverifikasi
$fullStmt = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
$fullStmt->execute([$user['id']]);
$profile = $fullStmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $formAction = $_POST['form_action'] ?? '';

    if ($formAction === 'update_profile') {
        $name = trim($_POST['name'] ?? '');
        $nim = trim($_POST['nim'] ?? '');
        $prodi = trim($_POST['prodi'] ?? '');
        $gradYear = trim($_POST['graduation_year'] ?? '');

        if ($name === '') {
            $errors[] = 'Nama lengkap tidak boleh kosong.';
        }

        if (in_array($profile['user_category'], ['mahasiswa', 'alumni'], true)) {
            if ($nim === '') {
                $errors[] = 'NIM wajib diisi.';
            }
            if ($prodi === '') {
                $errors[] = 'Program Studi wajib diisi.';
            }
        }

        $gradYearVal = null;
        if ($profile['user_category'] === 'alumni') {
            $yearInt = (int) $gradYear;
            if ($yearInt < 1990 || $yearInt > (int) date('Y') + 1) {
                $errors[] = 'Tahun lulus tidak valid.';
            } else {
                $gradYearVal = $yearInt;
            }
        }

        if (empty($errors)) {
            $nimVal = in_array($profile['user_category'], ['mahasiswa', 'alumni'], true) ? $nim : null;
            $prodiVal = in_array($profile['user_category'], ['mahasiswa', 'alumni'], true) ? $prodi : null;

            $upd = $pdo->prepare('UPDATE users SET name = ?, nim = ?, prodi = ?, graduation_year = ? WHERE id = ?');
            $upd->execute([$name, $nimVal, $prodiVal, $gradYearVal, $profile['id']]);
            $_SESSION['user_name'] = $name;

            set_flash('success', 'Data profil berhasil diperbarui.');
            redirect('user/profile.php');
        }
    } elseif ($formAction === 'change_password') {
        $currentPass = $_POST['current_password'] ?? '';
        $newPass = $_POST['new_password'] ?? '';
        $confirmPass = $_POST['confirm_password'] ?? '';

        if (!password_verify($currentPass, $profile['password'])) {
            $errors[] = 'Kata sandi saat ini salah.';
        } elseif (strlen($newPass) < 6) {
            $errors[] = 'Kata sandi baru minimal 6 karakter.';
        } elseif ($newPass !== $confirmPass) {
            $errors[] = 'Konfirmasi kata sandi baru tidak cocok.';
        } else {
            $newHash = password_hash($newPass, PASSWORD_DEFAULT);
            $upd = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
            $upd->execute([$newHash, $profile['id']]);

            set_flash('success', 'Kata sandi Anda berhasil diubah.');
            redirect('user/profile.php');
        }
    }
}

$pageTitle = 'Profil Saya';
include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <h1 class="h3 fw-bold mb-4">Profil Saya</h1>
            <?= render_flash() ?>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger small">
                    <ul class="mb-0 ps-3">
                        <?php foreach ($errors as $err): ?>
                            <li><?= e($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <!-- Status Verifikasi -->
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-body p-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                    <div>
                        <div class="small text-muted mb-1">Status Akun &amp; Kategori</div>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                <?= e(user_category_label($profile['user_category'])) ?>
                            </span>
                            <?php if ((int) $profile['is_verified'] === 1): ?>
                                <span class="badge bg-success-subtle text-success border border-success-subtle">
                                    <i class="bi bi-patch-check-fill me-1"></i>Terverifikasi
                                </span>
                            <?php else: ?>
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                                    <i class="bi bi-hourglass-split me-1"></i>Belum Terverifikasi
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if ((int) $profile['is_verified'] === 0): ?>
                        <div class="text-md-end small">
                            <?php if ($profile['user_category'] === 'umum' && !empty($profile['verification_token'])): ?>
                                <a href="<?= e(base_url('verify.php?token=' . urlencode($profile['verification_token']))) ?>" class="btn btn-uam btn-sm">
                                    <i class="bi bi-patch-check me-1"></i> Verifikasi Akun Sekarang
                                </a>
                            <?php else: ?>
                                <span class="text-muted">Menunggu validasi Super Admin untuk data NIM &amp; Program Studi.</span>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="row g-4">
                <!-- Form Data Diri -->
                <div class="col-md-7">
                    <div class="card border-0 shadow-sm rounded-4 h-100">
                        <div class="card-body p-4">
                            <h2 class="h5 fw-bold mb-3">Data Diri</h2>
                            <form method="POST" action="<?= e(base_url('user/profile.php')) ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="form_action" value="update_profile">

                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Email</label>
                                    <input type="email" class="form-control bg-light" value="<?= e($profile['email']) ?>" disabled>
                                </div>

                                <div class="mb-3">
                                    <label for="name" class="form-label small fw-semibold">Nama Lengkap</label>
                                    <input type="text" id="name" name="name" class="form-control" value="<?= e($profile['name']) ?>" required>
                                </div>

                                <?php if (in_array($profile['user_category'], ['mahasiswa', 'alumni'], true)): ?>
                                    <div class="row g-3 mb-3">
                                        <div class="col-sm-6">
                                            <label for="nim" class="form-label small fw-semibold">NIM</label>
                                            <input type="text" id="nim" name="nim" class="form-control" value="<?= e($profile['nim']) ?>" required>
                                        </div>
                                        <div class="col-sm-6">
                                            <label for="prodi" class="form-label small fw-semibold">Program Studi</label>
                                            <input type="text" id="prodi" name="prodi" class="form-control" value="<?= e($profile['prodi']) ?>" required>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <?php if ($profile['user_category'] === 'alumni'): ?>
                                    <div class="mb-3">
                                        <label for="graduation_year" class="form-label small fw-semibold">Tahun Lulus</label>
                                        <input type="number" id="graduation_year" name="graduation_year" class="form-control" min="1990" max="<?= (int) date('Y') + 1 ?>" value="<?= e((string) $profile['graduation_year']) ?>" required>
                                    </div>
                                <?php endif; ?>

                                <button type="submit" class="btn btn-uam">Simpan Perubahan</button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Form Ubah Password -->
                <div class="col-md-5">
                    <div class="card border-0 shadow-sm rounded-4 h-100">
                        <div class="card-body p-4">
                            <h2 class="h5 fw-bold mb-3">Ubah Kata Sandi</h2>
                            <form method="POST" action="<?= e(base_url('user/profile.php')) ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="form_action" value="change_password">

                                <div class="mb-3">
                                    <label for="current_password" class="form-label small fw-semibold">Kata Sandi Saat Ini</label>
                                    <input type="password" id="current_password" name="current_password" class="form-control" required>
                                </div>
                                <div class="mb-3">
                                    <label for="new_password" class="form-label small fw-semibold">Kata Sandi Baru</label>
                                    <input type="password" id="new_password" name="new_password" class="form-control" minlength="6" required>
                                </div>
                                <div class="mb-3">
                                    <label for="confirm_password" class="form-label small fw-semibold">Ulangi Kata Sandi Baru</label>
                                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" minlength="6" required>
                                </div>
                                <button type="submit" class="btn btn-outline-primary w-100">Perbarui Kata Sandi</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
