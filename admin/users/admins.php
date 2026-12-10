<?php
/**
 * Kelola Akun Admin (Khusus Super Admin)
 * Website Portal Karir UAM
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';

$adminUser = requireSuperAdmin();
$errors = [];

$editAdmin = null;
if (isset($_GET['edit'])) {
    $editId = (int) $_GET['edit'];
    $st = $pdo->prepare('SELECT id, name, email, is_active FROM users WHERE id = ? AND role = "admin" LIMIT 1');
    $st->execute([$editId]);
    $editAdmin = $st->fetch() ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create_admin') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($name === '') {
            $errors[] = 'Nama admin wajib diisi.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Format email tidak valid.';
        }
        if (strlen($password) < 6) {
            $errors[] = 'Password minimal 6 karakter.';
        }

        if (empty($errors)) {
            $dup = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $dup->execute([$email]);
            if ($dup->fetch()) {
                $errors[] = 'Email sudah digunakan oleh akun lain.';
            }
        }

        if (empty($errors)) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $ins = $pdo->prepare('INSERT INTO users (name, email, password, role, is_verified, is_active) VALUES (?, ?, ?, "admin", 1, 1)');
            $ins->execute([$name, $email, $hash]);
            set_flash('success', 'Akun Admin baru "' . $name . '" berhasil ditambahkan.');
            redirect('admin/users/admins.php');
        }
    } elseif ($action === 'update_admin') {
        $targetId = (int) ($_POST['admin_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        $check = $pdo->prepare('SELECT id FROM users WHERE id = ? AND role = "admin" LIMIT 1');
        $check->execute([$targetId]);
        if (!$check->fetch()) {
            $errors[] = 'Akun Admin tidak ditemukan.';
        }
        if ($name === '') {
            $errors[] = 'Nama admin wajib diisi.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Format email tidak valid.';
        }
        if ($password !== '' && strlen($password) < 6) {
            $errors[] = 'Password baru minimal 6 karakter.';
        }

        if (empty($errors)) {
            $dup = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1');
            $dup->execute([$email, $targetId]);
            if ($dup->fetch()) {
                $errors[] = 'Email sudah digunakan oleh akun lain.';
            }
        }

        if (empty($errors)) {
            if ($password !== '') {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $upd = $pdo->prepare('UPDATE users SET name = ?, email = ?, password = ? WHERE id = ? AND role = "admin"');
                $upd->execute([$name, $email, $hash, $targetId]);
            } else {
                $upd = $pdo->prepare('UPDATE users SET name = ?, email = ? WHERE id = ? AND role = "admin"');
                $upd->execute([$name, $email, $targetId]);
            }
            set_flash('success', 'Data akun Admin berhasil diperbarui.');
            redirect('admin/users/admins.php');
        }
    } elseif ($action === 'toggle_active') {
        $targetId = (int) ($_POST['admin_id'] ?? 0);
        $st = $pdo->prepare('SELECT id, name, is_active FROM users WHERE id = ? AND role = "admin" LIMIT 1');
        $st->execute([$targetId]);
        $target = $st->fetch();

        if ($target) {
            $newActive = (int) $target['is_active'] === 1 ? 0 : 1;
            $upd = $pdo->prepare('UPDATE users SET is_active = ? WHERE id = ?');
            $upd->execute([$newActive, $targetId]);
            set_flash('info', 'Akun Admin ' . $target['name'] . ($newActive === 1 ? ' diaktifkan.' : ' dinonaktifkan.'));
        }
        redirect('admin/users/admins.php');
    }
}

$admins = $pdo->query('SELECT id, name, email, is_active, created_at FROM users WHERE role = "admin" ORDER BY created_at DESC')->fetchAll();

$pageTitle = 'Kelola Akun Admin';
include __DIR__ . '/../../includes/admin_sidebar.php';
?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4">
                <h2 class="h6 fw-bold mb-3">
                    <?= $editAdmin ? 'Edit Akun Admin' : 'Tambah Admin Baru' ?>
                </h2>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger small">
                        <ul class="mb-0 ps-3">
                            <?php foreach ($errors as $err): ?>
                                <li><?= e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="POST" action="<?= e(base_url('admin/users/admins.php')) ?>">
                    <?= csrf_field() ?>
                    <?php if ($editAdmin): ?>
                        <input type="hidden" name="action" value="update_admin">
                        <input type="hidden" name="admin_id" value="<?= (int) $editAdmin['id'] ?>">
                    <?php else: ?>
                        <input type="hidden" name="action" value="create_admin">
                    <?php endif; ?>

                    <div class="mb-3">
                        <label for="name" class="form-label small fw-semibold">Nama Lengkap</label>
                        <input type="text" id="name" name="name" class="form-control" value="<?= e($editAdmin['name'] ?? '') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label small fw-semibold">Email Login</label>
                        <input type="email" id="email" name="email" class="form-control" value="<?= e($editAdmin['email'] ?? '') ?>" required>
                    </div>
                    <div class="mb-4">
                        <label for="password" class="form-label small fw-semibold">
                            <?= $editAdmin ? 'Password Baru (Kosongkan jika tetap)' : 'Password' ?>
                        </label>
                        <input type="password" id="password" name="password" class="form-control" <?= $editAdmin ? '' : 'required' ?> minlength="6">
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-uam flex-grow-1">
                            <?= $editAdmin ? 'Simpan Perubahan' : 'Buat Akun Admin' ?>
                        </button>
                        <?php if ($editAdmin): ?>
                            <a href="<?= e(base_url('admin/users/admins.php')) ?>" class="btn btn-outline-secondary">Batal</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-white py-3">
                <h2 class="h6 fw-bold mb-0">Daftar Akun Admin Loker</h2>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small">
                        <tr>
                            <th>Nama</th>
                            <th>Email</th>
                            <th>Status</th>
                            <th>Dibuat</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="small">
                        <?php if (empty($admins)): ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">Belum ada akun Admin.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($admins as $adm): ?>
                                <tr>
                                    <td class="fw-semibold"><?= e($adm['name']) ?></td>
                                    <td><?= e($adm['email']) ?></td>
                                    <td>
                                        <?php if ((int) $adm['is_active'] === 1): ?>
                                            <span class="badge bg-success-subtle text-success">Aktif</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger-subtle text-danger">Nonaktif</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= e(format_date_id($adm['created_at'])) ?></td>
                                    <td class="text-end">
                                        <div class="d-inline-flex gap-1">
                                            <a href="<?= e(base_url('admin/users/admins.php?edit=' . (int) $adm['id'])) ?>" class="btn btn-outline-primary btn-sm" title="Edit">
                                                <i class="bi bi-pencil-square"></i>
                                            </a>
                                            <form method="POST" action="<?= e(base_url('admin/users/admins.php')) ?>">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="toggle_active">
                                                <input type="hidden" name="admin_id" value="<?= (int) $adm['id'] ?>">
                                                <button type="submit"
                                                        class="btn btn-sm <?= (int) $adm['is_active'] === 1 ? 'btn-outline-danger' : 'btn-outline-success' ?>"
                                                        data-confirm="<?= (int) $adm['is_active'] === 1 ? 'Nonaktifkan akun Admin ini?' : 'Aktifkan kembali akun Admin ini?' ?>">
                                                    <?= (int) $adm['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?>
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
    </div>
</div>

<?php include __DIR__ . '/../../includes/admin_footer.php'; ?>
