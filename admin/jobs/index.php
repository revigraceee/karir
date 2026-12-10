<?php
/**
 * Manajemen Lowongan Kerja (Admin & Super Admin)
 * Website Portal Karir UAM
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';

$adminUser = requireAdmin();

$search = trim($_GET['q'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');

$where = [];
$params = [];

if ($search !== '') {
    $where[] = '(j.title LIKE ? OR j.company_name LIKE ? OR j.location LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($statusFilter === 'aktif') {
    $where[] = 'j.deadline >= CURDATE()';
} elseif ($statusFilter === 'berakhir') {
    $where[] = 'j.deadline < CURDATE()';
}

$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$stmt = $pdo->prepare("
    SELECT
        j.*,
        c.name AS category_name,
        u.name AS creator_name,
        CASE WHEN j.deadline >= CURDATE() THEN 'aktif' ELSE 'berakhir' END AS status_loker,
        DATEDIFF(j.deadline, CURDATE()) AS sisa_hari
    FROM jobs j
    LEFT JOIN job_categories c ON j.category_id = c.id
    LEFT JOIN users u ON j.created_by = u.id
    {$whereSql}
    ORDER BY (j.deadline < CURDATE()) ASC, j.created_at DESC
");
$stmt->execute($params);
$jobs = $stmt->fetchAll();

$pageTitle = 'Manajemen Loker';
include __DIR__ . '/../../includes/admin_sidebar.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h2 class="h5 fw-bold mb-1">Daftar Lowongan Kerja</h2>
        <p class="small text-muted mb-0">Loker yang melewati tenggat waktu otomatis turun ke posisi bawah.</p>
    </div>
    <a href="<?= e(base_url('admin/jobs/create.php')) ?>" class="btn btn-uam">
        <i class="bi bi-plus-circle me-1"></i> Tambah Lowongan Baru
    </a>
</div>

<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body">
        <form method="GET" action="<?= e(base_url('admin/jobs/index.php')) ?>" class="row g-2 align-items-center">
            <div class="col-md-6">
                <input type="text" name="q" class="form-control" placeholder="Cari posisi, perusahaan, atau lokasi..." value="<?= e($search) ?>">
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select">
                    <option value="">Semua Status</option>
                    <option value="aktif" <?= $statusFilter === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                    <option value="berakhir" <?= $statusFilter === 'berakhir' ? 'selected' : '' ?>>Berakhir</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-uam flex-grow-1">Filter</button>
                <a href="<?= e(base_url('admin/jobs/index.php')) ?>" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light small">
                <tr>
                    <th>Lowongan</th>
                    <th>Kategori</th>
                    <th>Target</th>
                    <th>Tenggat</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody class="small">
                <?php if (empty($jobs)): ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">Tidak ada data lowongan kerja.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($jobs as $job): ?>
                        <?php $isExpired = $job['status_loker'] === 'berakhir'; ?>
                        <tr class="<?= $isExpired ? 'table-light text-muted' : '' ?>">
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="company-logo-box" style="width: 40px; height: 40px;">
                                        <?php if (!empty($job['company_logo'])): ?>
                                            <img src="<?= e(base_url($job['company_logo'])) ?>" alt="<?= e($job['company_name']) ?>">
                                        <?php else: ?>
                                            <span class="company-logo-fallback fs-6"><?= e(mb_strtoupper(mb_substr($job['company_name'], 0, 1))) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div>
                                        <div class="fw-semibold text-dark">
                                            <?= e($job['title']) ?>
                                            <?php if (!empty($job['thumbnail'])): ?>
                                                <i class="bi bi-image text-primary ms-1" title="Memiliki Thumbnail"></i>
                                            <?php endif; ?>
                                        </div>
                                        <div class="text-muted"><?= e($job['company_name']) ?> • <?= e($job['location']) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td><?= e($job['category_name'] ?? '-') ?></td>
                            <td><span class="badge badge-audience"><?= e(target_audience_label($job['target_audience'])) ?></span></td>
                            <td><?= e(format_date_id($job['deadline'])) ?></td>
                            <td>
                                <?php if ($isExpired): ?>
                                    <span class="badge badge-status-expired">Berakhir</span>
                                <?php else: ?>
                                    <span class="badge badge-status-active">
                                        <?= (int) $job['sisa_hari'] === 0 ? 'Hari Terakhir' : 'Aktif (' . (int) $job['sisa_hari'] . ' hr)' ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <a href="<?= e(base_url('job_detail.php?id=' . (int) $job['id'])) ?>" class="btn btn-outline-secondary btn-sm" target="_blank" title="Lihat Publik">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="<?= e(base_url('admin/jobs/edit.php?id=' . (int) $job['id'])) ?>" class="btn btn-outline-primary btn-sm" title="Edit">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>
                                    <form method="POST" action="<?= e(base_url('admin/jobs/delete.php')) ?>" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= (int) $job['id'] ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm" data-confirm="Yakin ingin menghapus lowongan ini secara permanen?" title="Hapus">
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
