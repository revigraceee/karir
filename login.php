<?php
/**
 * Halaman Login Pengguna (Mahasiswa, Alumni, Umum)
 * Website Portal Karir UAM
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';

$existingUser = current_user($pdo);
if ($existingUser) {
    if (in_array($existingUser['role'], ['admin', 'superadmin'], true)) {
        redirect('admin/dashboard.php');
    }
    redirect('index.php');
}

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $errors[] = 'Email dan kata sandi wajib diisi.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            $errors[] = 'Email atau kata sandi salah.';
        } elseif (in_array($user['role'], ['admin', 'superadmin'], true)) {
            $errors[] = 'Akun pengelola (Admin / Super Admin) hanya dapat masuk melalui halaman Login Khusus Pengelola.';
        } elseif ((int) $user['is_active'] !== 1) {
            $errors[] = 'Akun Anda telah dinonaktifkan. Silakan hubungi pengelola Portal Karir UAM.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['is_verified'] = (int) $user['is_verified'];

            if ((int) $user['is_verified'] === 0) {
                set_flash('warning', 'Login berhasil. Akun Anda masih berstatus belum terverifikasi — fitur tertentu terbatas sampai verifikasi selesai.');
                redirect('user/profile.php');
            }

            set_flash('success', 'Selamat datang kembali, ' . $user['name'] . '!');
            $intendedUrl = $_SESSION['intended_url'] ?? '';
            unset($_SESSION['intended_url']);
            if ($intendedUrl !== '' && preg_match('#^[a-zA-Z0-9_./?=&-]+$#', $intendedUrl) && !str_starts_with($intendedUrl, '//')) {
                redirect($intendedUrl);
            }
            redirect('index.php');
        }
    }
}

$pageTitle = 'Login Pengguna';
include __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <?= render_flash() ?>
2
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-4 p-md-5">
                    <div class="text-center mb-4">
                        <div class="uam-brand-icon mx-auto mb-3" style="width: 48px; height: 48px; font-size: 1.3rem;">
                            <i class="bi bi-person-badge"></i>
                        </div>
                        <h1 class="h4 fw-bold mb-1">Login Pengguna</h1>
                        <p class="small text-muted mb-0">Mahasiswa UAM, Alumni UAM, & Masyarakat Umum</p>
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

                    <form method="POST" action="<?= e(base_url('login.php')) ?>" novalidate>
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label for="email" class="form-label small fw-semibold">Alamat Email</label>
                            <input type="email" id="email" name="email" class="form-control" value="<?= e($email) ?>" required autofocus placeholder="nama@email.com">
                        </div>
                        <div class="mb-4">
                            <label for="password" class="form-label small fw-semibold">Kata Sandi</label>
                            <input type="password" id="password" name="password" class="form-control" required placeholder="••••••••">
                        </div>
                        <div class="d-grid mb-3">
                            <button type="submit" class="btn btn-uam py-2 fw-semibold">Masuk</button>
                        </div>
                    </form>

                    <div class="text-center small text-muted">
                        Belum punya akun? <a href="<?= e(base_url('register.php')) ?>" class="fw-semibold text-decoration-none">Daftar Sekarang</a>
                        <hr class="my-3">
                        <a href="<?= e(base_url('verify.php')) ?>" class="text-decoration-none me-3">Punya token verifikasi?</a>
                        <a href="<?= e(base_url('admin/login.php')) ?>" class="text-decoration-none text-secondary">Login Pengelola</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
