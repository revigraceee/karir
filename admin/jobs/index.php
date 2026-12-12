<?php
/**
 * Manajemen Lowongan Kerja (Admin & Super Admin)
 * Website Portal Karir UAM
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';

$adminUser = requireAdmin();

// Proses persetujuan / penolakan kiriman loker dari user luar
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';
    $targetId = (int) ($_POST['job_id'] ?? 0);

    $chk = $pdo->prepare('SELECT id, title FROM jobs WHERE id = ? LIMIT 1');
    $chk->execute([$targetId]);
    $targetJob = $chk->fetch();

    if ($targetJob) {
        if ($action === 'approve_job') {
            $upd = $pdo->prepare('UPDATE jobs SET approval_status = "approved", rejection_note = NULL WHERE id = ?');
            $upd->execute([$targetId]);
            set_flash('success', 'Lowongan "' . $targetJob['title'] . '" telah disetujui dan ditayangkan ke publik.');
        } elseif ($action === 'reject_job') {
            $note = trim($_POST['rejection_note'] ?? '');
            if ($note === '') {
                $note = 'Informasi belum memenuhi standar verifikasi Portal Karir UAM.';
            }
            $upd = $pdo->prepare('UPDATE jobs SET approval_status = "rejected", rejection_note = ? WHERE id = ?');
            $upd->execute([mb_substr($note, 0, 255), $targetId]);
            set_flash('info', 'Lowongan "' . $targetJob['title'] . '" ditolak.');
        }
    }
    redirect('admin/jobs/index.php');
}

$search = trim($_GET['q'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');
$approvalFilter = trim($_GET['approval'] ?? '');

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

if (in_array($approvalFilter, ['pending', 'approved', 'rejected'], true)) {
    $where[] = 'j.approval_status = ?';
    $params[] = $approvalFilter;
}

$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$stmt = $pdo->prepare("
    SELECT
        j.*,
        c.name AS category_name,
        u.name AS creator_name,
        u.role AS creator_role,
        CASE WHEN j.deadline >= CURDATE() THEN 'aktif' ELSE 'berakhir' END AS status_loker,
        DATEDIFF(j.deadline, CURDATE()) AS sisa_hari
    FROM jobs j
    LEFT JOIN job_categories c ON j.category_id = c.id
    LEFT JOIN users u ON j.created_by = u.id
    {$whereSql}
    ORDER BY (j.approval_status = 'pending') DESC, (j.deadline < CURDATE()) ASC, j.created_at DESC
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
            <div class="col-md-4">
                <input type="text" name="q" class="form-control" placeholder="Cari posisi, perusahaan, atau lokasi..." value="<?= e($search) ?>">
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select">
                    <option value="">Semua Status Tenggat</option>
                    <option value="aktif" <?= $statusFilter === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                    <option value="berakhir" <?= $statusFilter === 'berakhir' ? 'selected' : '' ?>>Berakhir</option>
                </select>
            </div>
            <div class="col-md-3">
                <select name="approval" class="form-select">
                    <option value="">Semua Persetujuan</option>
                    <option value="pending" <?= $approvalFilter === 'pending' ? 'selected' : '' ?>>Menunggu Review</option>
                    <option value="approved" <?= $approvalFilter === 'approved' ? 'selected' : '' ?>>Disetujui</option>
                    <option value="rejected" <?= $approvalFilter === 'rejected' ? 'selected' : '' ?>>Ditolak</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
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
                                        <?php if (($job['creator_role'] ?? '') === 'user'): ?>
                                            <div class="mt-1">
                                                <span class="badge bg-light text-dark border">Kontribusi: <?= e($job['creator_name'] ?? 'User') ?></span>
                                                <?= approval_status_badge($job['approval_status'] ?? 'approved') ?>
                                            </div>
                                        <?php endif; ?>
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
                                <div class="d-inline-flex gap-1 flex-wrap justify-content-end">
                                    <?php if (($job['approval_status'] ?? 'approved') === 'pending' || ($job['approval_status'] ?? 'approved') === 'rejected'): ?>
                                        <form method="POST" action="<?= e(base_url('admin/jobs/index.php')) ?>" class="d-inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="approve_job">
                                            <input type="hidden" name="job_id" value="<?= (int) $job['id'] ?>">
                                            <button type="submit" class="btn btn-success btn-sm" title="Setujui & Tayangkan">
                                                <i class="bi bi-check-lg"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if (($job['approval_status'] ?? 'approved') === 'pending'): ?>
                                        <form method="POST" action="<?= e(base_url('admin/jobs/index.php')) ?>" class="d-inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="reject_job">
                                            <input type="hidden" name="job_id" value="<?= (int) $job['id'] ?>">
                                            <button type="submit" class="btn btn-outline-warning btn-sm" data-confirm="Tolak pengajuan lowongan ini?" title="Tolak">
                                                <i class="bi bi-x-lg"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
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
