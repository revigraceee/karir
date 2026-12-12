<?php
/**
 * Halaman Login Khusus Pengelola (Super Admin & Admin)
 * Website Portal Karir UAM
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

$existingUser = current_user($pdo);
if ($existingUser) {
    if (in_array($existingUser['role'], ['admin', 'superadmin'], true)) {
        redirect('admin/dashboard.php');
    }
    redirect('index.php');
}

$siteSettings = get_site_settings($pdo);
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
            $errors[] = 'Email atau kata sandi pengelola tidak valid.';
        } elseif (!in_array($user['role'], ['admin', 'superadmin'], true)) {
            $errors[] = 'Akses ditolak. Akun pengguna biasa silakan masuk melalui halaman Login Pengguna.';
        } elseif ((int) $user['is_active'] !== 1) {
            $errors[] = 'Akun pengelola Anda telah dinonaktifkan oleh Super Admin.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['is_verified'] = (int) $user['is_verified'];

            $roleLabel = $user['role'] === 'superadmin' ? 'Super Admin' : 'Admin';
            set_flash('success', "Selamat datang, {$user['name']} ({$roleLabel}).");
            redirect('admin/dashboard.php');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Pengelola — <?= e($siteSettings['site_name']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(base_url('assets/css/style.css')) ?>?v=<?= @filemtime(__DIR__ . '/../assets/css/style.css') ?: '1' ?>" rel="stylesheet">
</head>
<body class="uam-admin-login-bg d-flex align-items-center justify-content-center min-vh-100 py-4">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-4">
                <?= render_flash() ?>
                <div class="card border-0 shadow-lg rounded-4">
                    <div class="card-body p-4 p-md-5">
                        <div class="text-center mb-4">
                            <div class="uam-brand-icon mx-auto mb-3" style="width: 52px; height: 52px; font-size: 1.4rem;">
                                <i class="bi bi-shield-lock-fill"></i>
                            </div>
                            <h1 class="h4 fw-bold mb-1">Portal Pengelola</h1>
                            <p class="small text-muted mb-0">Khusus Super Admin &amp; Admin Loker</p>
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

                        <form method="POST" action="<?= e(base_url('admin/login.php')) ?>">
                            <?= csrf_field() ?>
                            <div class="mb-3">
                                <label for="email" class="form-label small fw-semibold">Email Pengelola</label>
                                <input type="email" id="email" name="email" class="form-control" value="<?= e($email) ?>" required autofocus placeholder="admin@uam.ac.id">
                            </div>
                            <div class="mb-4">
                                <label for="password" class="form-label small fw-semibold">Kata Sandi</label>
                                <input type="password" id="password" name="password" class="form-control" required placeholder="••••••••">
                            </div>
                            <div class="d-grid mb-3">
                                <button type="submit" class="btn btn-uam py-2 fw-semibold">
                                    <i class="bi bi-box-arrow-in-right me-1"></i> Masuk ke Panel Admin
                                </button>
                            </div>
                        </form>

                        <div class="text-center small">
                            <a href="<?= e(base_url('index.php')) ?>" class="text-decoration-none text-muted">
                                <i class="bi bi-arrow-left me-1"></i> Kembali ke Portal Publik
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
