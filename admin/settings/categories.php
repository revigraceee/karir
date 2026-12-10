<?php
/**
 * Master Data Kategori Pekerjaan (Khusus Super Admin)
 * Website Portal Karir UAM
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';

$adminUser = requireSuperAdmin();
$errors = [];
$editCat = null;

if (isset($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM job_categories WHERE id = ? LIMIT 1');
    $st->execute([(int) $_GET['edit']]);
    $editCat = $st->fetch() ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $name = trim($_POST['name'] ?? '');
        if ($name === '') {
            $errors[] = 'Nama kategori wajib diisi.';
        } else {
            $dup = $pdo->prepare('SELECT id FROM job_categories WHERE name = ? LIMIT 1');
            $dup->execute([$name]);
            if ($dup->fetch()) {
                $errors[] = 'Kategori dengan nama tersebut sudah ada.';
            } else {
                $ins = $pdo->prepare('INSERT INTO job_categories (name) VALUES (?)');
                $ins->execute([$name]);
                set_flash('success', 'Kategori "' . $name . '" berhasil ditambahkan.');
                redirect('admin/settings/categories.php');
            }
        }
    } elseif ($action === 'update') {
        $catId = (int) ($_POST['category_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');

        if ($name === '') {
            $errors[] = 'Nama kategori wajib diisi.';
        } else {
            $dup = $pdo->prepare('SELECT id FROM job_categories WHERE name = ? AND id != ? LIMIT 1');
            $dup->execute([$name, $catId]);
            if ($dup->fetch()) {
                $errors[] = 'Nama kategori tersebut sudah digunakan.';
            } else {
                $upd = $pdo->prepare('UPDATE job_categories SET name = ? WHERE id = ?');
                $upd->execute([$name, $catId]);
                set_flash('success', 'Kategori berhasil diperbarui.');
                redirect('admin/settings/categories.php');
            }
        }
    } elseif ($action === 'delete') {
        $catId = (int) ($_POST['category_id'] ?? 0);
        $del = $pdo->prepare('DELETE FROM job_categories WHERE id = ?');
        $del->execute([$catId]);
        set_flash('info', 'Kategori pekerjaan berhasil dihapus.');
        redirect('admin/settings/categories.php');
    }
}

$categories = $pdo->query('
    SELECT c.*, COUNT(j.id) AS total_jobs
    FROM job_categories c
    LEFT JOIN jobs j ON j.category_id = c.id
    GROUP BY c.id
    ORDER BY c.name ASC
')->fetchAll();

$pageTitle = 'Kategori Pekerjaan';
include __DIR__ . '/../../includes/admin_sidebar.php';
?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4">
                <h2 class="h6 fw-bold mb-3">
                    <?= $editCat ? 'Ubah Nama Kategori' : 'Tambah Kategori Pekerjaan' ?>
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

                <form method="POST" action="<?= e(base_url('admin/settings/categories.php')) ?>">
                    <?= csrf_field() ?>
                    <?php if ($editCat): ?>
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="category_id" value="<?= (int) $editCat['id'] ?>">
                    <?php else: ?>
                        <input type="hidden" name="action" value="create">
                    <?php endif; ?>

                    <div class="mb-3">
                        <label for="name" class="form-label small fw-semibold">Nama Kategori</label>
                        <input type="text" id="name" name="name" class="form-control" value="<?= e($editCat['name'] ?? '') ?>" required placeholder="Contoh: Farmasi Klinis">
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-uam flex-grow-1">
                            <?= $editCat ? 'Simpan Perubahan' : 'Tambah Kategori' ?>
                        </button>
                        <?php if ($editCat): ?>
                            <a href="<?= e(base_url('admin/settings/categories.php')) ?>" class="btn btn-outline-secondary">Batal</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-white py-3">
                <h2 class="h6 fw-bold mb-0">Daftar Kategori Pekerjaan</h2>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small">
                        <tr>
                            <th>Nama Kategori</th>
                            <th>Jumlah Loker</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="small">
                        <?php if (empty($categories)): ?>
                            <tr>
                                <td colspan="3" class="text-center text-muted py-4">Belum ada kategori pekerjaan.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($categories as $cat): ?>
                                <tr>
                                    <td class="fw-semibold"><?= e($cat['name']) ?></td>
                                    <td><span class="badge bg-light text-dark border"><?= (int) $cat['total_jobs'] ?> Loker</span></td>
                                    <td class="text-end">
                                        <div class="d-inline-flex gap-1">
                                            <a href="<?= e(base_url('admin/settings/categories.php?edit=' . (int) $cat['id'])) ?>" class="btn btn-outline-primary btn-sm" title="Edit">
                                                <i class="bi bi-pencil-square"></i>
                                            </a>
                                            <form method="POST" action="<?= e(base_url('admin/settings/categories.php')) ?>">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="category_id" value="<?= (int) $cat['id'] ?>">
                                                <button type="submit" class="btn btn-outline-danger btn-sm" data-confirm="Hapus kategori ini? Loker terkait tidak terhapus namun kategorinya akan menjadi kosong." title="Hapus">
                                                    <i class="bi bi-trash"></i>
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
