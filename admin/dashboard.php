<?php
/**
 * Dashboard Pengelola (Super Admin & Admin)
 * Website Portal Karir UAM
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

$adminUser = requireAdmin();
$isSuperAdmin = $adminUser['role'] === 'superadmin';

$jobStats = $pdo->query("
    SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN approval_status = 'approved' AND deadline >= CURDATE() THEN 1 ELSE 0 END) AS active_count,
        SUM(CASE WHEN approval_status = 'approved' AND deadline < CURDATE() THEN 1 ELSE 0 END) AS expired_count,
        SUM(CASE WHEN approval_status = 'pending' THEN 1 ELSE 0 END) AS pending_approval_count
    FROM jobs
")->fetch();

$userStats = $pdo->query("
    SELECT
        COUNT(*) AS total_users,
        SUM(CASE WHEN is_verified = 0 THEN 1 ELSE 0 END) AS pending_users
    FROM users
    WHERE role = 'user'
")->fetch();

$recentJobs = $pdo->query("
    SELECT
        j.*,
        c.name AS category_name,
        CASE WHEN j.deadline >= CURDATE() THEN 'aktif' ELSE 'berakhir' END AS status_loker,
        DATEDIFF(j.deadline, CURDATE()) AS sisa_hari
    FROM jobs j
    LEFT JOIN job_categories c ON j.category_id = c.id
    ORDER BY (j.deadline < CURDATE()) ASC, j.created_at DESC
    LIMIT 6
")->fetchAll();

$pageTitle = 'Dashboard Pengelola';
include __DIR__ . '/../includes/admin_sidebar.php';
?>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body">
                <div class="text-muted small mb-1">Total Lowongan</div>
                <div class="h3 fw-bold mb-0"><?= (int) ($jobStats['total'] ?? 0) ?></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 h-100 border-start border-success border-4">
            <div class="card-body">
                <div class="text-muted small mb-1">Loker Aktif</div>
                <div class="h3 fw-bold text-success mb-0"><?= (int) ($jobStats['active_count'] ?? 0) ?></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 h-100 border-start border-danger border-4">
            <div class="card-body">
                <div class="text-muted small mb-1">Loker Berakhir (Auto-Shift)</div>
                <div class="h3 fw-bold text-danger mb-0"><?= (int) ($jobStats['expired_count'] ?? 0) ?></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 h-100 border-start border-warning border-4">
            <div class="card-body">
                <div class="text-muted small mb-1">Pengguna Menunggu Verifikasi</div>
                <div class="h3 fw-bold text-warning-emphasis mb-0"><?= (int) ($userStats['pending_users'] ?? 0) ?></div>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h2 class="h6 fw-bold mb-0">Ringkasan Lowongan Kerja (Urutan Auto-Shift)</h2>
        <div class="d-flex gap-2">
            <a href="<?= e(base_url('admin/jobs/create.php')) ?>" class="btn btn-uam btn-sm">
                <i class="bi bi-plus-lg me-1"></i> Tambah Loker
            </a>
            <a href="<?= e(base_url('admin/jobs/index.php')) ?>" class="btn btn-outline-secondary btn-sm">
                Lihat Semua
            </a>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light small">
                <tr>
                    <th>Posisi &amp; Perusahaan</th>
                    <th>Kategori</th>
                    <th>Target</th>
                    <th>Tenggat</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody class="small">
                <?php if (empty($recentJobs)): ?>
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">Belum ada data lowongan kerja.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($recentJobs as $job): ?>
                        <?php $isExpired = $job['status_loker'] === 'berakhir'; ?>
                        <tr class="<?= $isExpired ? 'table-light text-muted' : '' ?>">
                            <td>
                                <div class="fw-semibold"><?= e($job['title']) ?></div>
                                <div class="text-muted"><?= e($job['company_name']) ?></div>
                            </td>
                            <td><?= e($job['category_name'] ?? '-') ?></td>
                            <td><?= e(target_audience_label($job['target_audience'])) ?></td>
                            <td><?= e(format_date_id($job['deadline'])) ?></td>
                            <td>
                                <?php if ($isExpired): ?>
                                    <span class="badge badge-status-expired">Berakhir</span>
                                <?php else: ?>
                                    <span class="badge badge-status-active">Aktif (<?= (int) $job['sisa_hari'] ?> hr)</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ((int) ($jobStats['pending_approval_count'] ?? 0) > 0): ?>
    <div class="alert alert-warning border-0 shadow-sm rounded-4 mt-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="small">
            <i class="bi bi-megaphone me-2"></i>
            Terdapat <strong><?= (int) $jobStats['pending_approval_count'] ?></strong> kiriman info loker dari pengguna luar yang menunggu persetujuan.
        </div>
        <a href="<?= e(base_url('admin/jobs/index.php?approval=pending')) ?>" class="btn btn-warning btn-sm fw-semibold">
            Tinjau Kiriman Loker
        </a>
    </div>
<?php endif; ?>

<?php if ($isSuperAdmin && (int) ($userStats['pending_users'] ?? 0) > 0): ?>
    <div class="alert alert-warning border-0 shadow-sm rounded-4 mt-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="small">
            <i class="bi bi-person-exclamation me-2"></i>
            Terdapat <strong><?= (int) $userStats['pending_users'] ?></strong> akun pengguna yang belum terverifikasi.
        </div>
        <a href="<?= e(base_url('admin/users/index.php?verified=0')) ?>" class="btn btn-warning btn-sm fw-semibold">
            Tinjau Verifikasi User
        </a>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>
