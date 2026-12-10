<?php
/**
 * Manajemen & Verifikasi Pengguna (Khusus Super Admin)
 * Website Portal Karir UAM
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';

$adminUser = requireSuperAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $targetId = (int) ($_POST['user_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    $check = $pdo->prepare('SELECT id, name, is_active FROM users WHERE id = ? AND role = "user" LIMIT 1');
    $check->execute([$targetId]);
    $targetUser = $check->fetch();

    if (!$targetUser) {
        set_flash('warning', 'Pengguna tidak ditemukan.');
        redirect('admin/users/index.php');
    }

    if ($action === 'approve') {
        $upd = $pdo->prepare('UPDATE users SET is_verified = 1, verification_token = NULL WHERE id = ?');
        $upd->execute([$targetId]);
        set_flash('success', 'Akun ' . $targetUser['name'] . ' berhasil diverifikasi.');
    } elseif ($action === 'reject') {
        $upd = $pdo->prepare('UPDATE users SET is_verified = 0 WHERE id = ?');
        $upd->execute([$targetId]);
        set_flash('info', 'Status verifikasi akun ' . $targetUser['name'] . ' dibatalkan.');
    } elseif ($action === 'toggle_active') {
        $newStatus = (int) $targetUser['is_active'] === 1 ? 0 : 1;
        $upd = $pdo->prepare('UPDATE users SET is_active = ? WHERE id = ?');
        $upd->execute([$newStatus, $targetId]);
        set_flash('info', 'Akun ' . $targetUser['name'] . ($newStatus === 1 ? ' diaktifkan kembali.' : ' dinonaktifkan.'));
    }

    redirect('admin/users/index.php');
}

$search = trim($_GET['q'] ?? '');
$catFilter = trim($_GET['category'] ?? '');
$verFilter = $_GET['verified'] ?? '';

$where = ['role = "user"'];
$params = [];

if ($search !== '') {
    $where[] = '(name LIKE ? OR email LIKE ? OR nim LIKE ? OR prodi LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like, $like);
}

if (in_array($catFilter, ['mahasiswa', 'alumni', 'umum'], true)) {
    $where[] = 'user_category = ?';
    $params[] = $catFilter;
}

if ($verFilter === '0' || $verFilter === '1') {
    $where[] = 'is_verified = ?';
    $params[] = (int) $verFilter;
}

$sql = 'SELECT * FROM users WHERE ' . implode(' AND ', $where) . ' ORDER BY is_verified ASC, created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

$pageTitle = 'Verifikasi & Manajemen User';
include __DIR__ . '/../../includes/admin_sidebar.php';
?>

<div class="mb-4">
    <h2 class="h5 fw-bold mb-1">Kelola &amp; Verifikasi Pengguna</h2>
    <p class="small text-muted mb-0">Validasi akun Mahasiswa, Alumni, dan Masyarakat Umum serta kelola status keaktifan akun.</p>
</div>

<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body">
        <form method="GET" action="<?= e(base_url('admin/users/index.php')) ?>" class="row g-2 align-items-center">
            <div class="col-md-4">
                <input type="text" name="q" class="form-control" placeholder="Cari nama, email, NIM, atau prodi..." value="<?= e($search) ?>">
            </div>
            <div class="col-md-3">
                <select name="category" class="form-select">
                    <option value="">Semua Kategori</option>
                    <option value="mahasiswa" <?= $catFilter === 'mahasiswa' ? 'selected' : '' ?>>Mahasiswa UAM</option>
                    <option value="alumni" <?= $catFilter === 'alumni' ? 'selected' : '' ?>>Alumni UAM</option>
                    <option value="umum" <?= $catFilter === 'umum' ? 'selected' : '' ?>>Masyarakat Umum</option>
                </select>
            </div>
            <div class="col-md-3">
                <select name="verified" class="form-select">
                    <option value="">Semua Status Verifikasi</option>
                    <option value="0" <?= $verFilter === '0' ? 'selected' : '' ?>>Belum Terverifikasi</option>
                    <option value="1" <?= $verFilter === '1' ? 'selected' : '' ?>>Terverifikasi</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-uam flex-grow-1">Filter</button>
                <a href="<?= e(base_url('admin/users/index.php')) ?>" class="btn btn-outline-secondary" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light small">
                <tr>
                    <th>Pengguna</th>
                    <th>Kategori</th>
                    <th>NIM / Prodi / Lulus</th>
                    <th>Verifikasi</th>
                    <th>Status Akun</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody class="small">
                <?php if (empty($users)): ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">Tidak ada pengguna ditemukan.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= e($u['name']) ?></div>
                                <div class="text-muted"><?= e($u['email']) ?></div>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border"><?= e(user_category_label($u['user_category'])) ?></span>
                            </td>
                            <td>
                                <?php if (in_array($u['user_category'], ['mahasiswa', 'alumni'], true)): ?>
                                    <div>NIM: <strong><?= e($u['nim'] ?? '-') ?></strong></div>
                                    <div class="text-muted">
                                        <?= e($u['prodi'] ?? '-') ?>
                                        <?= $u['graduation_year'] ? ' • Lulus ' . e((string) $u['graduation_year']) : '' ?>
                                    </div>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ((int) $u['is_verified'] === 1): ?>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">Terverifikasi</span>
                                <?php else: ?>
                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Pending</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ((int) $u['is_active'] === 1): ?>
                                    <span class="badge bg-primary-subtle text-primary">Aktif</span>
                                <?php else: ?>
                                    <span class="badge bg-danger-subtle text-danger">Nonaktif</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <?php if ((int) $u['is_verified'] === 0): ?>
                                        <form method="POST" action="<?= e(base_url('admin/users/index.php')) ?>">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                                            <input type="hidden" name="action" value="approve">
                                            <button type="submit" class="btn btn-success btn-sm" title="Setujui Verifikasi">
                                                <i class="bi bi-check-lg"></i> Approve
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <form method="POST" action="<?= e(base_url('admin/users/index.php')) ?>">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                                            <input type="hidden" name="action" value="reject">
                                            <button type="submit" class="btn btn-outline-warning btn-sm" data-confirm="Batalkan status verifikasi akun ini?" title="Cabut Verifikasi">
                                                <i class="bi bi-x-circle"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>

                                    <form method="POST" action="<?= e(base_url('admin/users/index.php')) ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                                        <input type="hidden" name="action" value="toggle_active">
                                        <button type="submit"
                                                class="btn btn-sm <?= (int) $u['is_active'] === 1 ? 'btn-outline-danger' : 'btn-outline-primary' ?>"
                                                data-confirm="<?= (int) $u['is_active'] === 1 ? 'Nonaktifkan akun pengguna ini?' : 'Aktifkan kembali akun pengguna ini?' ?>"
                                                title="<?= (int) $u['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?>">
                                            <i class="bi <?= (int) $u['is_active'] === 1 ? 'bi-person-slash' : 'bi-person-check' ?>"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../../includes/admin_footer.php'; ?>
