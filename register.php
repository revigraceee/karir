<?php
/**
 * Halaman Registrasi Pengguna (Umum, Alumni, Mahasiswa)
 * Website Portal Karir UAM
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';

if (current_user($pdo)) {
    redirect('index.php');
}

$errors = [];
$form = [
    'name'            => '',
    'email'           => '',
    'user_category'   => 'mahasiswa',
    'nim'             => '',
    'prodi'           => '',
    'graduation_year' => '',
];
$registeredInfo = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $form['name'] = trim($_POST['name'] ?? '');
    $form['email'] = trim($_POST['email'] ?? '');
    $form['user_category'] = trim($_POST['user_category'] ?? '');
    $form['nim'] = trim($_POST['nim'] ?? '');
    $form['prodi'] = trim($_POST['prodi'] ?? '');
    $form['graduation_year'] = trim($_POST['graduation_year'] ?? '');
    $password = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';

    if ($form['name'] === '') {
        $errors[] = 'Nama lengkap wajib diisi.';
    }
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Format email tidak valid.';
    }
    if (!in_array($form['user_category'], ['umum', 'alumni', 'mahasiswa'], true)) {
        $errors[] = 'Kategori pengguna harus dipilih.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Kata sandi minimal 6 karakter.';
    }
    if ($password !== $passwordConfirm) {
        $errors[] = 'Konfirmasi kata sandi tidak cocok.';
    }

    if (in_array($form['user_category'], ['mahasiswa', 'alumni'], true)) {
        if ($form['nim'] === '') {
            $errors[] = 'NIM wajib diisi untuk Mahasiswa dan Alumni UAM.';
        }
        if ($form['prodi'] === '') {
            $errors[] = 'Program Studi wajib diisi untuk Mahasiswa dan Alumni UAM.';
        }
    }

    $gradYearVal = null;
    if ($form['user_category'] === 'alumni') {
        $yearInt = (int) $form['graduation_year'];
        if ($yearInt < 1990 || $yearInt > (int) date('Y') + 1) {
            $errors[] = 'Tahun lulus tidak valid.';
        } else {
            $gradYearVal = $yearInt;
        }
    }

    if (empty($errors)) {
        $checkStmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $checkStmt->execute([$form['email']]);
        if ($checkStmt->fetch()) {
            $errors[] = 'Alamat email ini sudah terdaftar.';
        }
    }

    if (empty($errors)) {
        $token = bin2hex(random_bytes(32));
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        $nimVal = in_array($form['user_category'], ['mahasiswa', 'alumni'], true) ? $form['nim'] : null;
        $prodiVal = in_array($form['user_category'], ['mahasiswa', 'alumni'], true) ? $form['prodi'] : null;

        $insStmt = $pdo->prepare('
            INSERT INTO users (name, email, password, role, user_category, nim, prodi, graduation_year, is_verified, verification_token, is_active)
            VALUES (?, ?, ?, "user", ?, ?, ?, ?, 0, ?, 1)
        ');
        $insStmt->execute([
            $form['name'],
            $form['email'],
            $hashedPassword,
            $form['user_category'],
            $nimVal,
            $prodiVal,
            $gradYearVal,
            $token,
        ]);

        $registeredInfo = [
            'name'     => $form['name'],
            'email'    => $form['email'],
            'category' => $form['user_category'],
            'token'    => $token,
        ];
    }
}

$pageTitle = 'Registrasi Akun';
include __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <?php if ($registeredInfo): ?>
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-body p-4 p-md-5 text-center">
                        <div class="text-success mb-3">
                            <i class="bi bi-envelope-check-fill display-4"></i>
                        </div>
                        <h1 class="h4 fw-bold mb-2">Registrasi Berhasil!</h1>
                        <p class="text-muted small mb-4">
                            Akun atas nama <strong><?= e($registeredInfo['name']) ?></strong> (<?= e(user_category_label($registeredInfo['category'])) ?>) telah dibuat dengan status <strong>Belum Terverifikasi</strong>.
                        </p>

                        <?php if ($registeredInfo['category'] === 'umum'): ?>
                            <div class="alert alert-info text-start small mb-4">
                                <strong>Langkah Verifikasi Email (Simulasi Lokal):</strong><br>
                                Klik tautan berikut untuk mengaktifkan akun kategori Umum secara langsung:
                                <div class="mt-2">
                                    <a href="<?= e(base_url('verify.php?token=' . urlencode($registeredInfo['token']))) ?>" class="btn btn-sm btn-uam">
                                        <i class="bi bi-patch-check me-1"></i> Verifikasi Akun Sekarang
                                    </a>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-warning text-start small mb-4">
                                <strong>Langkah Verifikasi Mahasiswa / Alumni:</strong><br>
                                1. Konfirmasi email Anda melalui tautan di bawah.<br>
                                2. Super Admin akan memvalidasi NIM &amp; Program Studi Anda melalui menu Manajemen User agar status akun menjadi terverifikasi penuh.
                                <div class="mt-2">
                                    <a href="<?= e(base_url('verify.php?token=' . urlencode($registeredInfo['token']))) ?>" class="btn btn-sm btn-outline-dark">
                                        Konfirmasi Token Email
                                    </a>
                                </div>
                            </div>
                        <?php endif; ?>

                        <a href="<?= e(base_url('login.php')) ?>" class="btn btn-outline-secondary btn-sm">Lanjut ke Halaman Login</a>
                    </div>
                </div>
            <?php else: ?>
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-body p-4 p-md-5">
                        <div class="mb-4">
                            <h1 class="h4 fw-bold mb-1">Buat Akun Portal Karir UAM</h1>
                            <p class="small text-muted mb-0">Pilih kategori sesuai status Anda untuk proses verifikasi akun.</p>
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

                        <form method="POST" action="<?= e(base_url('register.php')) ?>" novalidate>
                            <?= csrf_field() ?>

                            <div class="mb-3">
                                <label for="user_category" class="form-label small fw-semibold">Kategori Pengguna <span class="text-danger">*</span></label>
                                <select id="user_category" name="user_category" class="form-select" required>
                                    <option value="mahasiswa" <?= $form['user_category'] === 'mahasiswa' ? 'selected' : '' ?>>Mahasiswa UAM</option>
                                    <option value="alumni" <?= $form['user_category'] === 'alumni' ? 'selected' : '' ?>>Alumni UAM</option>
                                    <option value="umum" <?= $form['user_category'] === 'umum' ? 'selected' : '' ?>>Masyarakat Umum</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="name" class="form-label small fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                                <input type="text" id="name" name="name" class="form-control" value="<?= e($form['name']) ?>" required placeholder="Contoh: Ahmad Fauzi">
                            </div>

                            <div class="mb-3">
                                <label for="email" class="form-label small fw-semibold">Alamat Email <span class="text-danger">*</span></label>
                                <input type="email" id="email" name="email" class="form-control" value="<?= e($form['email']) ?>" required placeholder="nama@email.com">
                            </div>

                            <div id="academic-fields">
                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label for="nim" class="form-label small fw-semibold">NIM <span class="text-danger">*</span></label>
                                        <input type="text" id="nim" name="nim" class="form-control" value="<?= e($form['nim']) ?>" placeholder="Nomor Induk Mahasiswa">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="prodi" class="form-label small fw-semibold">Program Studi <span class="text-danger">*</span></label>
                                        <input type="text" id="prodi" name="prodi" class="form-control" value="<?= e($form['prodi']) ?>" placeholder="Contoh: S1 Farmasi">
                                    </div>
                                </div>
                            </div>

                            <div id="graduation-year-field" class="mb-3 d-none">
                                <label for="graduation_year" class="form-label small fw-semibold">Tahun Lulus <span class="text-danger">*</span></label>
                                <input type="number" id="graduation_year" name="graduation_year" class="form-control" min="1990" max="<?= (int) date('Y') + 1 ?>" value="<?= e($form['graduation_year']) ?>" placeholder="Contoh: 2024">
                            </div>

                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <label for="password" class="form-label small fw-semibold">Kata Sandi <span class="text-danger">*</span></label>
                                    <input type="password" id="password" name="password" class="form-control" required minlength="6" placeholder="Min. 6 karakter">
                                </div>
                                <div class="col-md-6">
                                    <label for="password_confirm" class="form-label small fw-semibold">Ulangi Kata Sandi <span class="text-danger">*</span></label>
                                    <input type="password" id="password_confirm" name="password_confirm" class="form-control" required minlength="6" placeholder="Ketik ulang password">
                                </div>
                            </div>

                            <div class="d-grid mb-3">
                                <button type="submit" class="btn btn-uam py-2 fw-semibold">Daftar Akun</button>
                            </div>
                        </form>

                        <div class="text-center small text-muted">
                            Sudah memiliki akun? <a href="<?= e(base_url('login.php')) ?>" class="fw-semibold text-decoration-none">Masuk di sini</a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
