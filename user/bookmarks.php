<?php
/**
 * Daftar Lowongan Kerja Tersimpan (Bookmark)
 * Website Portal Karir UAM
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

$user = requireVerifiedUser();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'remove_bookmark') {
    require_csrf();
    $jobId = (int) ($_POST['job_id'] ?? 0);

    $del = $pdo->prepare('DELETE FROM bookmarks WHERE user_id = ? AND job_id = ?');
    $del->execute([$user['id'], $jobId]);

    set_flash('info', 'Lowongan dihapus dari daftar simpanan Anda.');
    redirect('user/bookmarks.php');
}

$stmt = $pdo->prepare("
    SELECT
        j.*,
        c.name AS category_name,
        b.created_at AS bookmarked_at,
        CASE
            WHEN j.deadline >= CURDATE() THEN 'aktif'
            ELSE 'berakhir'
        END AS status_loker,
        DATEDIFF(j.deadline, CURDATE()) AS sisa_hari
    FROM bookmarks b
    INNER JOIN jobs j ON b.job_id = j.id
    LEFT JOIN job_categories c ON j.category_id = c.id
    WHERE b.user_id = ? AND j.approval_status = 'approved'
    ORDER BY
        (j.deadline < CURDATE()) ASC,
        b.created_at DESC
");
$stmt->execute([$user['id']]);
$bookmarks = $stmt->fetchAll();

$pageTitle = 'Loker Tersimpan';
include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Loker Tersimpan</h1>
            <p class="small text-muted mb-0">Daftar lowongan kerja favorit yang Anda simpan.</p>
        </div>
        <a href="<?= e(base_url('index.php')) ?>" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-search me-1"></i> Cari Loker Lain
        </a>
    </div>

    <?= render_flash() ?>

    <?php if (empty($bookmarks)): ?>
        <div class="card border-0 shadow-sm rounded-4 p-5 text-center">
            <i class="bi bi-bookmark text-muted display-4 mb-3"></i>
            <h5 class="fw-bold">Belum Ada Loker Tersimpan</h5>
            <p class="text-muted small mb-3">Simpan lowongan yang menarik agar mudah diakses kembali kapan saja.</p>
            <div>
                <a href="<?= e(base_url('index.php')) ?>" class="btn btn-uam btn-sm">Jelajahi Lowongan</a>
            </div>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($bookmarks as $job): ?>
                <?php
                $isExpired = $job['status_loker'] === 'berakhir';
                $sisaHari = (int) $job['sisa_hari'];
                ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100 job-card <?= $isExpired ? 'job-expired' : '' ?>">
                        <?php if (!empty($job['thumbnail'])): ?>
                            <img src="<?= e(media_url($job['thumbnail'])) ?>"
                                 class="job-card-thumb"
                                 alt="Thumbnail <?= e($job['title']) ?>"
                                 loading="lazy"
                                 onerror="this.style.display='none'">
                        <?php endif; ?>
                        <div class="card-body d-flex flex-column p-4">
                            <div class="d-flex align-items-center gap-3 mb-3">
                                <div class="company-logo-box">
                                    <?php if (!empty($job['company_logo'])): ?>
                                        <img src="<?= e(base_url($job['company_logo'])) ?>" alt="<?= e($job['company_name']) ?>">
                                    <?php else: ?>
                                        <span class="company-logo-fallback"><?= e(mb_strtoupper(mb_substr($job['company_name'], 0, 1))) ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="min-w-0 flex-grow-1">
                                    <div class="small text-muted text-truncate"><?= e($job['company_name']) ?></div>
                                    <h2 class="h6 fw-bold mb-0 job-card-title" title="<?= e($job['title']) ?>"><?= e($job['title']) ?></h2>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap gap-2 mb-3">
                                <?php if ($isExpired): ?>
                                    <span class="badge rounded-pill badge-status-expired">Ditutup / Berakhir</span>
                                <?php else: ?>
                                    <span class="badge rounded-pill badge-status-active">
                                        <?= $sisaHari === 0 ? 'Aktif • Hari Terakhir' : "Aktif • Sisa {$sisaHari} hari" ?>
                                    </span>
                                <?php endif; ?>
                                <span class="badge rounded-pill badge-audience"><?= e(target_audience_label($job['target_audience'])) ?></span>
                            </div>

                            <div class="small text-secondary mb-3">
                                <div><i class="bi bi-geo-alt me-1"></i> <?= e($job['location']) ?></div>
                                <div><i class="bi bi-calendar-event me-1"></i> Tenggat: <?= e(format_date_id($job['deadline'])) ?></div>
                            </div>

                            <div class="mt-auto d-flex gap-2">
                                <a href="<?= e(base_url('job_detail.php?id=' . (int) $job['id'])) ?>" class="btn btn-uam btn-sm flex-grow-1">
                                    Lihat Detail
                                </a>
                                <form method="POST" action="<?= e(base_url('user/bookmarks.php')) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="remove_bookmark">
                                    <input type="hidden" name="job_id" value="<?= (int) $job['id'] ?>">
                                    <button type="submit" class="btn btn-outline-danger btn-sm" data-confirm="Hapus loker ini dari simpanan?" title="Hapus Simpanan">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
