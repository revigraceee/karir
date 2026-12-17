<?php
/**
 * Persetujuan Pengajuan Izin Bagikan Loker (Admin & Super Admin)
 * Website Portal Karir UAM
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';

$adminUser = requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';
    $requestId = (int) ($_POST['request_id'] ?? 0);

    $chk = $pdo->prepare('
        SELECT r.id, r.user_id, r.status, u.name AS user_name
        FROM job_share_requests r
        INNER JOIN users u ON r.user_id = u.id
        WHERE r.id = ?
        LIMIT 1
    ');
    $chk->execute([$requestId]);
    $targetReq = $chk->fetch();

    if ($targetReq) {
        if ($action === 'approve_request') {
            $upd = $pdo->prepare('
                UPDATE job_share_requests
                SET status = "approved", admin_note = NULL, reviewed_by = ?, reviewed_at = NOW()
                WHERE id = ?
            ');
            $upd->execute([(int) $adminUser['id'], $requestId]);
            set_flash('success', 'Izin bagikan loker untuk "' . $targetReq['user_name'] . '" disetujui. Menu form input loker sekarang terbuka bagi pengguna tersebut.');
        } elseif ($action === 'reject_request') {
            $note = trim($_POST['admin_note'] ?? '');
            if ($note === '') {
                $note = 'Pengajuan izin bagikan loker belum memenuhi ketentuan Portal Karir UAM.';
            }
            $upd = $pdo->prepare('
                UPDATE job_share_requests
                SET status = "rejected", admin_note = ?, reviewed_by = ?, reviewed_at = NOW()
                WHERE id = ?
            ');
            $upd->execute([mb_substr($note, 0, 255), (int) $adminUser['id'], $requestId]);
            set_flash('info', 'Pengajuan izin bagikan loker milik "' . $targetReq['user_name'] . '" ditolak.');
        } elseif ($action === 'revoke_request') {
            $upd = $pdo->prepare('
                UPDATE job_share_requests
                SET status = "rejected", admin_note = ?, reviewed_by = ?, reviewed_at = NOW()
                WHERE id = ?
            ');
            $upd->execute(['Izin bagikan loker dicabut oleh Admin.', (int) $adminUser['id'], $requestId]);
            set_flash('warning', 'Izin bagikan loker untuk "' . $targetReq['user_name'] . '" telah dicabut dan form input dikunci kembali.');
        }
    }

    redirect('admin/jobs/share_requests.php');
}

$search = trim($_GET['q'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');
$catFilter = trim($_GET['category'] ?? '');

$where = [];
$params = [];

if ($search !== '') {
    $where[] = '(u.name LIKE ? OR u.email LIKE ? OR r.institution_name LIKE ? OR r.contact_phone LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like, $like);
}

if (in_array($statusFilter, ['pending', 'approved', 'rejected', 'used'], true)) {
    $where[] = 'r.status = ?';
    $params[] = $statusFilter;
}

if (in_array($catFilter, ['mahasiswa', 'alumni', 'umum'], true)) {
    $where[] = 'u.user_category = ?';
    $params[] = $catFilter;
}

$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$stmt = $pdo->prepare("
    SELECT
        r.*,
        u.name AS user_name,
        u.email AS user_email,
        u.user_category,
        u.nim,
        u.prodi,
        u.is_verified,
        adm.name AS reviewer_name
    FROM job_share_requests r
    INNER JOIN users u ON r.user_id = u.id
    LEFT JOIN users adm ON r.reviewed_by = adm.id
    {$whereSql}
    ORDER BY (r.status = 'pending') DESC, r.updated_at DESC
");
$stmt->execute($params);
$requests = $stmt->fetchAll();

$counts = $pdo->query("
    SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending_count,
        SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) AS approved_count,
        SUM(CASE WHEN status = 'used' THEN 1 ELSE 0 END) AS used_count,
        SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) AS rejected_count
    FROM job_share_requests
")->fetch();

$pageTitle = 'Pengajuan Izin Bagikan Loker';
include __DIR__ . '/../../includes/admin_sidebar.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h2 class="h5 fw-bold mb-1">Pengajuan Izin Bagikan Loker Pengguna</h2>
        <p class="small text-muted mb-0">
            Pengawasan ketat anti-penipuan: 1 persetujuan hanya membuka form input untuk <strong>1 lowongan</strong>. Periksa kontak resmi HRD &amp; bukti sebelum menyetujui.
        </p>
    </div>
    <a href="<?= e(base_url('admin/jobs/index.php?approval=pending')) ?>" class="btn btn-outline-primary btn-sm flex-shrink-0">
        <i class="bi bi-megaphone me-1"></i> Lihat Kiriman Loker User
    </a>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-body">
                <div class="small text-muted mb-1">Total Pengajuan</div>
                <div class="h3 fw-bold mb-0"><?= (int) ($counts['total'] ?? 0) ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm rounded-4 h-100 border-start border-warning border-4">
            <div class="card-body">
                <div class="small text-muted mb-1">Menunggu Persetujuan</div>
                <div class="h3 fw-bold text-warning-emphasis mb-0"><?= (int) ($counts['pending_count'] ?? 0) ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm rounded-4 h-100 border-start border-success border-4">
            <div class="card-body">
                <div class="small text-muted mb-1">Slot Terbuka / Sudah Dipakai</div>
                <div class="h3 fw-bold text-success mb-0">
                    <?= (int) ($counts['approved_count'] ?? 0) ?>
                    <span class="fs-6 fw-normal text-muted">/ <?= (int) ($counts['used_count'] ?? 0) ?> dipakai</span>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm rounded-4 h-100 border-start border-danger border-4">
            <div class="card-body">
                <div class="small text-muted mb-1">Ditolak / Dicabut</div>
                <div class="h3 fw-bold text-danger mb-0"><?= (int) ($counts['rejected_count'] ?? 0) ?></div>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body">
        <form method="GET" action="<?= e(base_url('admin/jobs/share_requests.php')) ?>" class="row g-2 align-items-center">
            <div class="col-md-4">
                <input type="text" name="q" class="form-control" placeholder="Cari nama user, email, instansi, atau No. WA..." value="<?= e($search) ?>">
            </div>
            <div class="col-md-3">
                <select name="category" class="form-select">
                    <option value="">Semua Kategori User</option>
                    <option value="mahasiswa" <?= $catFilter === 'mahasiswa' ? 'selected' : '' ?>>Mahasiswa UAM</option>
                    <option value="alumni" <?= $catFilter === 'alumni' ? 'selected' : '' ?>>Alumni UAM</option>
                    <option value="umum" <?= $catFilter === 'umum' ? 'selected' : '' ?>>Masyarakat Umum</option>
                </select>
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select">
                    <option value="">Semua Status Pengajuan</option>
                    <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Menunggu Persetujuan</option>
                    <option value="approved" <?= $statusFilter === 'approved' ? 'selected' : '' ?>>Disetujui (Slot Aktif)</option>
                    <option value="used" <?= $statusFilter === 'used' ? 'selected' : '' ?>>Sudah Dipakai (1 Loker)</option>
                    <option value="rejected" <?= $statusFilter === 'rejected' ? 'selected' : '' ?>>Ditolak</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-uam w-100">Filter</button>
                <a href="<?= e(base_url('admin/jobs/share_requests.php')) ?>" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light small">
                <tr>
                    <th>Pemohon</th>
                    <th>Instansi &amp; Peran</th>
                    <th>Tujuan Pengajuan</th>
                    <th>Status</th>
                    <th class="text-end" style="width: 190px;">Aksi</th>
                </tr>
            </thead>
            <tbody class="small">
                <?php if (empty($requests)): ?>
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">
                            Belum ada pengajuan izin bagikan loker yang sesuai filter.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($requests as $req): ?>
                        <tr>
                            <td>
                                <div class="fw-semibold text-dark"><?= e($req['user_name']) ?></div>
                                <div class="text-muted"><?= e($req['user_email']) ?></div>
                                <div class="mt-1 d-flex flex-wrap gap-1">
                                    <span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle">
                                        <?= e(user_category_label($req['user_category'] ?? 'umum')) ?>
                                    </span>
                                    <?php if (!empty($req['nim'])): ?>
                                        <span class="badge bg-light text-dark border">NIM: <?= e($req['nim']) ?></span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark"><?= e($req['institution_name']) ?></div>
                                <div class="text-muted"><?= e($req['applicant_role']) ?></div>
                                <div class="text-muted mt-1"><i class="bi bi-whatsapp me-1"></i><?= e($req['contact_phone']) ?></div>
                                <?php if (!empty($req['official_contact'])): ?>
                                    <div class="text-muted mt-1">
                                        <i class="bi bi-envelope-check me-1"></i><?= e($req['official_contact']) ?>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($req['proof_url'])): ?>
                                    <div class="mt-1">
                                        <a href="<?= e($req['proof_url']) ?>" target="_blank" rel="noopener noreferrer" class="text-decoration-none fw-semibold">
                                            <i class="bi bi-file-earmark-check me-1"></i>Lihat Bukti Pendukung
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td style="max-width: 300px;">
                                <div class="text-dark" style="white-space: pre-line;"><?= e($req['reason']) ?></div>
                                <?php if ($req['status'] === 'rejected' && !empty($req['admin_note'])): ?>
                                    <div class="text-danger mt-1" style="font-size: 0.78rem;">
                                        <i class="bi bi-info-circle me-1"></i><?= e($req['admin_note']) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($req['status'] === 'approved'): ?>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">
                                        <i class="bi bi-check-circle-fill me-1"></i>Disetujui (1 Slot)
                                    </span>
                                <?php elseif ($req['status'] === 'used'): ?>
                                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">
                                        <i class="bi bi-lock-fill me-1"></i>Sudah Dipakai
                                    </span>
                                <?php elseif ($req['status'] === 'rejected'): ?>
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle">
                                        <i class="bi bi-x-circle-fill me-1"></i>Ditolak
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                                        <i class="bi bi-hourglass-split me-1"></i>Menunggu
                                    </span>
                                <?php endif; ?>
                                <?php if (!empty($req['reviewer_name'])): ?>
                                    <div class="text-muted mt-1" style="font-size: 0.75rem;">Oleh: <?= e($req['reviewer_name']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="text-end text-nowrap">
                                <div class="d-inline-flex gap-1 flex-wrap justify-content-end">
                                    <?php if ($req['status'] !== 'approved'): ?>
                                        <form method="POST" action="<?= e(base_url('admin/jobs/share_requests.php')) ?>" class="d-inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="approve_request">
                                            <input type="hidden" name="request_id" value="<?= (int) $req['id'] ?>">
                                            <button type="submit" class="btn btn-success btn-sm" title="Setujui Izin Bagikan Loker">
                                                <i class="bi bi-check-lg me-1"></i>Setujui
                                            </button>
                                        </form>
                                    <?php endif; ?>

                                    <?php if ($req['status'] === 'pending'): ?>
                                        <form method="POST" action="<?= e(base_url('admin/jobs/share_requests.php')) ?>" class="d-inline"
                                              onsubmit="var n = prompt('Alasan penolakan (opsional):', ''); if (n === null) return false; this.querySelector('[name=admin_note]').value = n; return true;">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="reject_request">
                                            <input type="hidden" name="request_id" value="<?= (int) $req['id'] ?>">
                                            <input type="hidden" name="admin_note" value="">
                                            <button type="submit" class="btn btn-outline-danger btn-sm" title="Tolak Pengajuan">
                                                <i class="bi bi-x-lg me-1"></i>Tolak
                                            </button>
                                        </form>
                                    <?php elseif ($req['status'] === 'approved'): ?>
                                        <form method="POST" action="<?= e(base_url('admin/jobs/share_requests.php')) ?>" class="d-inline"
                                              onsubmit="return confirm(<?= e(json_encode('Cabut izin bagikan loker milik ' . $req['user_name'] . '?')) ?>);">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="revoke_request">
                                            <input type="hidden" name="request_id" value="<?= (int) $req['id'] ?>">
                                            <button type="submit" class="btn btn-outline-danger btn-sm" title="Cabut Izin">
                                                <i class="bi bi-lock me-1"></i>Cabut Izin
                                            </button>
                                        </form>
                                    <?php endif; ?>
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
