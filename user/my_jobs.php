<?php
/**
 * Dasbor Pengguna: Kelola & Bagikan Info Lowongan Kerja
 * Website Portal Karir UAM
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

$user = requireLogin();

// Hapus loker milik user sendiri
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_my_job') {
    require_csrf();
    $jobId = (int) ($_POST['job_id'] ?? 0);

    $check = $pdo->prepare('SELECT id, title, company_logo, thumbnail FROM jobs WHERE id = ? AND created_by = ? LIMIT 1');
    $check->execute([$jobId, $user['id']]);
    $targetJob = $check->fetch();

    if ($targetJob) {
        delete_uploaded_file($targetJob['company_logo']);
        delete_uploaded_file($targetJob['thumbnail']);
        $del = $pdo->prepare('DELETE FROM jobs WHERE id = ? AND created_by = ?');
        $del->execute([$jobId, $user['id']]);
        set_flash('info', 'Lowongan "' . $targetJob['title'] . '" berhasil dihapus.');
    } else {
        set_flash('warning', 'Lowongan tidak ditemukan atau Anda tidak memiliki izin.');
    }

    redirect('user/my_jobs.php');
}

$stmt = $pdo->prepare("
    SELECT
        j.*,
        c.name AS category_name,
        CASE WHEN j.deadline >= CURDATE() THEN 'aktif' ELSE 'berakhir' END AS status_loker
    FROM jobs j
    LEFT JOIN job_categories c ON j.category_id = c.id
    WHERE j.created_by = ?
    ORDER BY j.created_at DESC
");
$stmt->execute([$user['id']]);
$myJobs = $stmt->fetchAll();

$summary = ['total' => count($myJobs), 'approved' => 0, 'pending' => 0, 'rejected' => 0];
foreach ($myJobs as $j) {
    $st = $j['approval_status'] ?? 'approved';
    if (isset($summary[$st])) {
        $summary[$st]++;
    }
}

$pageTitle = 'Dasbor Bagikan Loker';
include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Dasbor Bagikan Info Loker</h1>
            <p class="small text-muted mb-0">Kelola informasi lowongan kerja yang Anda bagikan kepada pencari kerja di Portal Karir UAM.</p>
        </div>
        <?php if ((int) $user['is_verified'] === 1): ?>
            <a href="<?= e(base_url('user/submit_job.php')) ?>" class="btn btn-uam">
                <i class="bi bi-plus-circle me-1"></i> Bagikan Loker Baru
            </a>
        <?php endif; ?>
    </div>

    <?= render_flash() ?>

    <?php if ((int) $user['is_verified'] !== 1): ?>
        <div class="alert alert-warning border-0 shadow-sm rounded-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
            <div class="small">
                <strong class="d-block"><i class="bi bi-exclamation-triangle-fill me-1"></i>Akun Anda Belum Terverifikasi</strong>
                Selesaikan verifikasi akun terlebih dahulu agar dapat mengirimkan dan mempublikasikan info lowongan kerja baru.
            </div>
            <a href="<?= e(base_url('user/profile.php')) ?>" class="btn btn-warning btn-sm fw-semibold flex-shrink-0">
                Verifikasi Akun
            </a>
        </div>
    <?php endif; ?>

    <!-- Ringkasan Statistik Kontribusi User -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <div class="small text-muted mb-1">Total Dibagikan</div>
                    <div class="h3 fw-bold mb-0"><?= $summary['total'] ?></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-4 h-100 border-start border-success border-4">
                <div class="card-body">
                    <div class="small text-muted mb-1">Disetujui &amp; Tayang</div>
                    <div class="h3 fw-bold text-success mb-0"><?= $summary['approved'] ?></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-4 h-100 border-start border-warning border-4">
                <div class="card-body">
                    <div class="small text-muted mb-1">Menunggu Review</div>
                    <div class="h3 fw-bold text-warning-emphasis mb-0"><?= $summary['pending'] ?></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-4 h-100 border-start border-danger border-4">
                <div class="card-body">
                    <div class="small text-muted mb-1">Ditolak</div>
                    <div class="h3 fw-bold text-danger mb-0"><?= $summary['rejected'] ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h2 class="h6 fw-bold mb-0">Daftar Lowongan yang Anda Bagikan</h2>
            <span class="badge bg-light text-dark border"><?= count($myJobs) ?> Loker</span>
        </div>
        <?php if (empty($myJobs)): ?>
            <div class="card-body p-5 text-center">
                <i class="bi bi-megaphone text-muted display-4 mb-3"></i>
                <h3 class="h5 fw-bold">Belum Ada Info Loker Dibagikan</h3>
                <p class="small text-muted mb-3">Bagikan info lowongan kerja resmi dari perusahaan atau relasi Anda agar bermanfaat bagi Mahasiswa dan Alumni UAM.</p>
                <?php if ((int) $user['is_verified'] === 1): ?>
                    <a href="<?= e(base_url('user/submit_job.php')) ?>" class="btn btn-uam btn-sm">
                        <i class="bi bi-plus-circle me-1"></i> Bagikan Loker Pertama
                    </a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small">
                        <tr>
                            <th>Posisi &amp; Perusahaan</th>
                            <th>Tipe &amp; Kategori</th>
                            <th>Deadline</th>
                            <th>Status Review</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="small">
                        <?php foreach ($myJobs as $job): ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold text-dark"><?= e($job['title']) ?></div>
                                    <div class="text-muted"><?= e($job['company_name']) ?> • <?= e($job['location']) ?></div>
                                    <?php if (($job['approval_status'] ?? 'approved') === 'rejected' && !empty($job['rejection_note'])): ?>
                                        <div class="text-danger mt-1" style="font-size: 0.78rem;">
                                            <i class="bi bi-info-circle me-1"></i>Catatan Admin: <?= e($job['rejection_note']) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div><?= e($job['job_type'] ?: 'Full-Time') ?></div>
                                    <div class="text-muted"><?= e($job['category_name'] ?? '-') ?></div>
                                </td>
                                <td>
                                    <div><?= e(format_date_id($job['deadline'])) ?></div>
                                    <?php if ($job['status_loker'] === 'berakhir'): ?>
                                        <span class="badge badge-status-expired">Berakhir</span>
                                    <?php else: ?>
                                        <span class="badge badge-status-active">Aktif</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= approval_status_badge($job['approval_status'] ?? 'approved') ?></td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        <a href="<?= e(base_url('job_detail.php?id=' . (int) $job['id'])) ?>" class="btn btn-outline-secondary btn-sm" title="Lihat Pratinjau">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <a href="<?= e(base_url('user/edit_job.php?id=' . (int) $job['id'])) ?>" class="btn btn-outline-primary btn-sm" title="Edit">
                                            <i class="bi bi-pencil-square"></i>
                                        </a>
                                        <form method="POST" action="<?= e(base_url('user/my_jobs.php')) ?>" class="d-inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete_my_job">
                                            <input type="hidden" name="job_id" value="<?= (int) $job['id'] ?>">
                                            <button type="submit" class="btn btn-outline-danger btn-sm" data-confirm="Yakin ingin menghapus info lowongan ini?" title="Hapus">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
