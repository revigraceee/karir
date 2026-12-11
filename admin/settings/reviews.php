<?php
/**
 * Filter & Moderasi Review / Komentar Pengguna (Khusus Super Admin)
 * Website Portal Karir UAM
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';

$adminUser = requireSuperAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $reviewId = (int) ($_POST['review_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    $check = $pdo->prepare('SELECT id FROM reviews WHERE id = ? LIMIT 1');
    $check->execute([$reviewId]);
    if (!$check->fetch()) {
        set_flash('warning', 'Data review tidak ditemukan.');
        redirect('admin/settings/reviews.php');
    }

    if ($action === 'archive') {
        $upd = $pdo->prepare('UPDATE reviews SET is_archived = 1 WHERE id = ?');
        $upd->execute([$reviewId]);
        set_flash('info', 'Komentar berhasil diarsipkan dan disembunyikan dari halaman publik.');
    } elseif ($action === 'restore') {
        $upd = $pdo->prepare('UPDATE reviews SET is_archived = 0 WHERE id = ?');
        $upd->execute([$reviewId]);
        set_flash('success', 'Komentar berhasil dipulihkan dan ditampilkan kembali.');
    } elseif ($action === 'delete') {
        $del = $pdo->prepare('DELETE FROM reviews WHERE id = ?');
        $del->execute([$reviewId]);
        set_flash('info', 'Komentar berhasil dihapus permanen.');
    }

    redirect('admin/settings/reviews.php');
}

$search = trim($_GET['q'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');
$ratingFilter = trim($_GET['rating'] ?? '');

$where = [];
$params = [];

if ($search !== '') {
    $where[] = '(u.name LIKE ? OR u.email LIKE ? OR r.comment LIKE ? OR r.job_position LIKE ? OR r.company_name LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like, $like, $like);
}

if ($statusFilter === 'published') {
    $where[] = 'r.is_archived = 0';
} elseif ($statusFilter === 'archived') {
    $where[] = 'r.is_archived = 1';
}

if (in_array($ratingFilter, ['1', '2', '3', '4', '5'], true)) {
    $where[] = 'r.rating = ?';
    $params[] = (int) $ratingFilter;
}

$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$stmt = $pdo->prepare("
    SELECT r.*, u.name AS user_name, u.email AS user_email, u.user_category
    FROM reviews r
    INNER JOIN users u ON r.user_id = u.id
    {$whereSql}
    ORDER BY r.is_archived ASC, r.created_at DESC
");
$stmt->execute($params);
$reviews = $stmt->fetchAll();

$counts = $pdo->query('
    SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN is_archived = 0 THEN 1 ELSE 0 END) AS active_count,
        SUM(CASE WHEN is_archived = 1 THEN 1 ELSE 0 END) AS archived_count
    FROM reviews
')->fetch();

$pageTitle = 'Moderasi Review & Komentar';
include __DIR__ . '/../../includes/admin_sidebar.php';
?>

<div class="row g-3 mb-4">
    <div class="col-sm-4">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body">
                <div class="text-muted small mb-1">Total Review</div>
                <div class="h4 fw-bold mb-0"><?= (int) ($counts['total'] ?? 0) ?></div>
            </div>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="card border-0 shadow-sm rounded-4 border-start border-success border-4">
            <div class="card-body">
                <div class="text-muted small mb-1">Ditampilkan di Publik</div>
                <div class="h4 fw-bold text-success mb-0"><?= (int) ($counts['active_count'] ?? 0) ?></div>
            </div>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="card border-0 shadow-sm rounded-4 border-start border-secondary border-4">
            <div class="card-body">
                <div class="text-muted small mb-1">Diarsipkan</div>
                <div class="h4 fw-bold text-secondary mb-0"><?= (int) ($counts['archived_count'] ?? 0) ?></div>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body">
        <form method="GET" action="<?= e(base_url('admin/settings/reviews.php')) ?>" class="row g-2 align-items-center">
            <div class="col-md-5">
                <input type="text" name="q" class="form-control" placeholder="Cari isi komentar, nama pengguna, posisi, atau perusahaan..." value="<?= e($search) ?>">
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select">
                    <option value="">Semua Status</option>
                    <option value="published" <?= $statusFilter === 'published' ? 'selected' : '' ?>>Ditampilkan (Aktif)</option>
                    <option value="archived" <?= $statusFilter === 'archived' ? 'selected' : '' ?>>Diarsipkan</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="rating" class="form-select">
                    <option value="">Semua Rating</option>
                    <?php for ($r = 5; $r >= 1; $r--): ?>
                        <option value="<?= $r ?>" <?= $ratingFilter === (string) $r ? 'selected' : '' ?>><?= $r ?> Bintang</option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-uam flex-grow-1">Filter</button>
                <a href="<?= e(base_url('admin/settings/reviews.php')) ?>" class="btn btn-outline-secondary" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h2 class="h6 fw-bold mb-0">Daftar Review &amp; Komentar Pengguna</h2>
        <span class="badge bg-light text-dark border"><?= count($reviews) ?> Komentar</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light small">
                <tr>
                    <th>Pengguna</th>
                    <th>Rating &amp; Posisi</th>
                    <th>Isi Komentar</th>
                    <th>Status</th>
                    <th>Tanggal</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody class="small">
                <?php if (empty($reviews)): ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">Tidak ada review atau komentar yang sesuai filter.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($reviews as $rev): ?>
                        <?php $isArchived = (int) $rev['is_archived'] === 1; ?>
                        <tr class="<?= $isArchived ? 'table-light text-muted' : '' ?>">
                            <td>
                                <div class="fw-semibold"><?= e($rev['user_name']) ?></div>
                                <div class="text-muted"><?= e($rev['user_email']) ?></div>
                                <span class="badge bg-light text-dark border mt-1"><?= e(user_category_label($rev['user_category'])) ?></span>
                            </td>
                            <td>
                                <div class="text-warning mb-1">
                                    <?php for ($s = 1; $s <= 5; $s++): ?>
                                        <i class="bi <?= $s <= (int) $rev['rating'] ? 'bi-star-fill' : 'bi-star text-muted' ?>"></i>
                                    <?php endfor; ?>
                                </div>
                                <?php if (!empty($rev['job_position']) || !empty($rev['company_name'])): ?>
                                    <div class="fw-medium text-dark">
                                        <?= e($rev['job_position'] ?? '-') ?>
                                    </div>
                                    <div class="text-muted"><?= e($rev['company_name'] ?? '') ?></div>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td style="max-width: 340px;">
                                <div style="white-space: pre-line;"><?= e($rev['comment']) ?></div>
                            </td>
                            <td>
                                <?php if ($isArchived): ?>
                                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">
                                        <i class="bi bi-archive me-1"></i>Diarsipkan
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">
                                        <i class="bi bi-eye me-1"></i>Ditampilkan
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td><?= e(format_date_id($rev['created_at'])) ?></td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <?php if (!$isArchived): ?>
                                        <form method="POST" action="<?= e(base_url('admin/settings/reviews.php')) ?>">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="review_id" value="<?= (int) $rev['id'] ?>">
                                            <input type="hidden" name="action" value="archive">
                                            <button type="submit" class="btn btn-outline-warning btn-sm" data-confirm="Arsipkan komentar ini agar tidak tampil di halaman publik?" title="Arsipkan">
                                                <i class="bi bi-archive"></i> Arsipkan
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <form method="POST" action="<?= e(base_url('admin/settings/reviews.php')) ?>">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="review_id" value="<?= (int) $rev['id'] ?>">
                                            <input type="hidden" name="action" value="restore">
                                            <button type="submit" class="btn btn-outline-success btn-sm" title="Pulihkan ke publik">
                                                <i class="bi bi-arrow-counterclockwise"></i> Pulihkan
                                            </button>
                                        </form>
                                    <?php endif; ?>

                                    <form method="POST" action="<?= e(base_url('admin/settings/reviews.php')) ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="review_id" value="<?= (int) $rev['id'] ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <button type="submit" class="btn btn-outline-danger btn-sm" data-confirm="Hapus komentar ini secara permanen?" title="Hapus Permanen">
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

<?php include __DIR__ . '/../../includes/admin_footer.php'; ?>
