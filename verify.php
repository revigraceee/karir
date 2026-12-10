<?php
/**
 * Halaman Verifikasi Akun (Token / Kode Verifikasi)
 * Website Portal Karir UAM
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';

$token = trim($_GET['token'] ?? $_POST['token'] ?? '');
$statusType = null;
$statusMessage = '';

if ($token !== '') {
    $stmt = $pdo->prepare('SELECT id, name, email, user_category, is_verified, verification_token FROM users WHERE verification_token = ? AND role = "user" LIMIT 1');
    $stmt->execute([$token]);
    $targetUser = $stmt->fetch();

    if (!$targetUser) {
        $statusType = 'danger';
        $statusMessage = 'Token verifikasi tidak valid atau sudah pernah digunakan.';
    } elseif ($targetUser['user_category'] === 'umum') {
        $upd = $pdo->prepare('UPDATE users SET is_verified = 1, verification_token = NULL WHERE id = ?');
        $upd->execute([$targetUser['id']]);
        if (isset($_SESSION['user_id']) && (int) $_SESSION['user_id'] === (int) $targetUser['id']) {
            $_SESSION['is_verified'] = 1;
        }
        $statusType = 'success';
        $statusMessage = 'Akun Masyarakat Umum atas nama ' . $targetUser['name'] . ' berhasil diverifikasi! Anda sekarang dapat mengakses semua fitur portal.';
    } else {
        // Mahasiswa & Alumni: konfirmasi token email, validasi final NIM/Prodi oleh Super Admin
        $upd = $pdo->prepare('UPDATE users SET verification_token = NULL WHERE id = ?');
        $upd->execute([$targetUser['id']]);
        $statusType = 'warning';
        $statusMessage = 'Email untuk akun ' . user_category_label($targetUser['user_category']) . ' (' . $targetUser['name'] . ') telah terkonfirmasi. Mohon tunggu persetujuan Super Admin untuk validasi NIM & Program Studi Anda.';
    }
}

$pageTitle = 'Verifikasi Akun';
include __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-5">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-4 p-md-5">
                    <h1 class="h4 fw-bold mb-2">Verifikasi Akun Pengguna</h1>
                    <p class="small text-muted mb-4">Masukkan token verifikasi yang diberikan saat pendaftaran atau akses tautan verifikasi Anda.</p>

                    <?php if ($statusType !== null): ?>
                        <div class="alert alert-<?= e($statusType) ?> small mb-4">
                            <?= e($statusMessage) ?>
                        </div>
                        <div class="d-grid gap-2">
                            <a href="<?= e(base_url('login.php')) ?>" class="btn btn-uam">Menuju Halaman Login</a>
                            <a href="<?= e(base_url('index.php')) ?>" class="btn btn-outline-secondary btn-sm">Kembali ke Beranda</a>
                        </div>
                    <?php else: ?>
                        <form method="POST" action="<?= e(base_url('verify.php')) ?>">
                            <div class="mb-3">
                                <label for="token" class="form-label small fw-semibold">Token Verifikasi</label>
                                <input type="text" id="token" name="token" class="form-control" required placeholder="Tempel token verifikasi di sini...">
                            </div>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-uam">Verifikasi Sekarang</button>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
