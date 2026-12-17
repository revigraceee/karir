<?php
/**
 * Dasbor Pengguna: Pengajuan Izin Ketat & Kelola Info Lowongan Kerja
 * Website Portal Karir UAM
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

$user = requireLogin();
$shareRequest = get_job_share_request($pdo, (int) $user['id']);
$shareStatus = $shareRequest['status'] ?? null;
$isVerified = (int) ($user['is_verified'] ?? 0) === 1;
$hasShareAccess = $isVerified && $shareStatus === 'approved';

$reqErrors = [];
$reqForm = [
    'institution_name' => $shareRequest['institution_name'] ?? '',
    'applicant_role'   => $shareRequest['applicant_role'] ?? '',
    'contact_phone'    => $shareRequest['contact_phone'] ?? '',
    'official_contact' => $shareRequest['official_contact'] ?? '',
    'proof_url'        => $shareRequest['proof_url'] ?? '',
    'reason'           => ($shareStatus === 'used') ? '' : ($shareRequest['reason'] ?? ''),
    'anti_scam_pledge' => false,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'submit_share_request') {
        if (!$isVerified) {
            set_flash('warning', 'Selesaikan verifikasi akun terlebih dahulu sebelum mengajukan izin bagikan loker.');
            redirect('user/my_jobs.php');
        }

        if ($shareStatus === 'approved') {
            set_flash('info', 'Akun Anda memiliki izin aktif untuk mengirim 1 lowongan kerja.');
            redirect('user/my_jobs.php');
        }

        if ($shareStatus === 'pending') {
            set_flash('info', 'Pengajuan izin Anda sudah dikirim dan sedang menunggu peninjauan Admin.');
            redirect('user/my_jobs.php');
        }

        $reqForm['institution_name'] = trim($_POST['institution_name'] ?? '');
        $reqForm['applicant_role']   = trim($_POST['applicant_role'] ?? '');
        $reqForm['contact_phone']    = trim($_POST['contact_phone'] ?? '');
        $reqForm['official_contact'] = trim($_POST['official_contact'] ?? '');
        $reqForm['proof_url']        = trim($_POST['proof_url'] ?? '');
        $reqForm['reason']           = trim($_POST['reason'] ?? '');
        $reqForm['anti_scam_pledge'] = isset($_POST['anti_scam_pledge']) && $_POST['anti_scam_pledge'] === '1';

        if ($reqForm['institution_name'] === '') {
            $reqErrors[] = 'Nama perusahaan / instansi resmi wajib diisi.';
        } elseif (mb_strlen($reqForm['institution_name']) > 150) {
            $reqErrors[] = 'Nama instansi maksimal 150 karakter.';
        }

        if ($reqForm['applicant_role'] === '') {
            $reqErrors[] = 'Peran / jabatan Anda wajib diisi.';
        } elseif (mb_strlen($reqForm['applicant_role']) > 100) {
            $reqErrors[] = 'Peran / jabatan maksimal 100 karakter.';
        }

        if ($reqForm['contact_phone'] === '') {
            $reqErrors[] = 'Nomor WhatsApp / telepon aktif wajib diisi.';
        } elseif (!preg_match('/^[0-9+\-\s()]{8,25}$/', $reqForm['contact_phone'])) {
            $reqErrors[] = 'Format nomor WhatsApp / telepon tidak valid (8-25 digit).';
        }

        if ($reqForm['official_contact'] === '') {
            $reqErrors[] = 'Email HRD / Website / Kontak Resmi perusahaan wajib diisi untuk verifikasi keaslian.';
        } elseif (mb_strlen($reqForm['official_contact']) > 200) {
            $reqErrors[] = 'Kontak resmi perusahaan maksimal 200 karakter.';
        }

        if ($reqForm['proof_url'] !== '') {
            if (!preg_match('#^https?://#i', $reqForm['proof_url']) || filter_var($reqForm['proof_url'], FILTER_VALIDATE_URL) === false) {
                $reqErrors[] = 'Tautan bukti pendukung harus berupa URL http:// atau https:// yang valid.';
            } elseif (mb_strlen($reqForm['proof_url']) > 500) {
                $reqErrors[] = 'Tautan bukti pendukung maksimal 500 karakter.';
            }
        }

        if ($reqForm['reason'] === '') {
            $reqErrors[] = 'Rincian posisi loker & sumber informasi wajib diisi.';
        }

        if (!$reqForm['anti_scam_pledge']) {
            $reqErrors[] = 'Anda wajib mencentang pernyataan keaslian lowongan (bebas penipuan & bebas pungutan biaya).';
        }

        if (empty($reqErrors)) {
            $proofVal = $reqForm['proof_url'] !== '' ? $reqForm['proof_url'] : null;

            $stmt = $pdo->prepare('
                INSERT INTO job_share_requests (user_id, institution_name, applicant_role, contact_phone, official_contact, proof_url, reason, status, admin_note, reviewed_by, reviewed_at, used_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, "pending", NULL, NULL, NULL, NULL)
                ON DUPLICATE KEY UPDATE
                    institution_name = VALUES(institution_name),
                    applicant_role = VALUES(applicant_role),
                    contact_phone = VALUES(contact_phone),
                    official_contact = VALUES(official_contact),
                    proof_url = VALUES(proof_url),
                    reason = VALUES(reason),
                    status = "pending",
                    admin_note = NULL,
                    reviewed_by = NULL,
                    reviewed_at = NULL,
                    used_at = NULL
            ');
            $stmt->execute([
                (int) $user['id'],
                $reqForm['institution_name'],
                $reqForm['applicant_role'],
                $reqForm['contact_phone'],
                $reqForm['official_contact'],
                $proofVal,
                $reqForm['reason'],
            ]);

            set_flash('success', 'Pengajuan izin bagikan loker berhasil dikirim ke Admin. Setelah disetujui, Anda dapat mengirim 1 info lowongan kerja.');
            redirect('user/my_jobs.php');
        }
    } elseif ($action === 'delete_my_job') {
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
            <p class="small text-muted mb-0">
                Verifikasi ketat anti-penipuan: akun <?= e(user_category_label($user['user_category'] ?? 'umum')) ?> wajib mengajukan izin ke Admin untuk setiap lowongan baru (1 izin = 1 loker).
            </p>
        </div>
        <?php if ($hasShareAccess): ?>
            <a href="<?= e(base_url('user/submit_job.php')) ?>" class="btn btn-uam">
                <i class="bi bi-plus-circle me-1"></i> Bagikan Loker Baru (1 Slot Aktif)
            </a>
        <?php endif; ?>
    </div>

    <?= render_flash() ?>

    <?php if (!$isVerified): ?>
        <div class="alert alert-warning border-0 shadow-sm rounded-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
            <div class="small">
                <strong class="d-block"><i class="bi bi-exclamation-triangle-fill me-1"></i>Akun Anda Belum Terverifikasi</strong>
                Selesaikan verifikasi akun terlebih dahulu, kemudian ajukan izin ke Admin agar form input lowongan kerja dapat dibuka.
            </div>
            <a href="<?= e(base_url('user/profile.php')) ?>" class="btn btn-warning btn-sm fw-semibold flex-shrink-0">
                Verifikasi Akun
            </a>
        </div>
    <?php elseif ($shareStatus === 'approved'): ?>
        <div class="alert alert-success border-0 shadow-sm rounded-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
            <div class="small">
                <strong class="d-block"><i class="bi bi-patch-check-fill me-1"></i>Izin Input 1 Loker Aktif</strong>
                Pengajuan Anda atas nama <strong><?= e($shareRequest['institution_name']) ?></strong> disetujui Admin. Silakan klik <strong>Bagikan Loker Baru</strong>; setelah terkirim, form input otomatis terkunci kembali sampai pengajuan berikutnya.
            </div>
            <span class="badge bg-success-subtle text-success border border-success-subtle flex-shrink-0">Disetujui (1 Slot)</span>
        </div>
    <?php elseif ($shareStatus === 'pending'): ?>
        <div class="card border-0 shadow-sm rounded-4 mb-4 border-start border-warning border-4">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                    <div>
                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle mb-2">
                            <i class="bi bi-hourglass-split me-1"></i>Menunggu Persetujuan Admin
                        </span>
                        <h2 class="h5 fw-bold mb-1">Pengajuan Izin Bagikan Loker Sedang Ditinjau</h2>
                        <p class="small text-muted mb-0">
                            Menu form input loker masih dikunci sampai Admin memverifikasi data instansi dan menyetujui permohonan Anda.
                        </p>
                    </div>
                </div>
                <div class="row g-3 small bg-light rounded-3 p-3 border">
                    <div class="col-md-4">
                        <div class="text-muted">Instansi / Perusahaan</div>
                        <div class="fw-semibold text-dark"><?= e($shareRequest['institution_name']) ?></div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-muted">Peran / Jabatan</div>
                        <div class="fw-semibold text-dark"><?= e($shareRequest['applicant_role']) ?></div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-muted">Kontak WhatsApp</div>
                        <div class="fw-semibold text-dark"><?= e($shareRequest['contact_phone']) ?></div>
                    </div>
                    <div class="col-md-6">
                        <div class="text-muted">Kontak Resmi Perusahaan (Email HRD / Web)</div>
                        <div class="fw-semibold text-dark"><?= e($shareRequest['official_contact'] ?: '-') ?></div>
                    </div>
                    <div class="col-md-6">
                        <div class="text-muted">Tautan Bukti Pendukung</div>
                        <div class="fw-semibold text-dark">
                            <?php if (!empty($shareRequest['proof_url'])): ?>
                                <a href="<?= e($shareRequest['proof_url']) ?>" target="_blank" rel="noopener noreferrer" class="text-decoration-none">
                                    Lihat Bukti <i class="bi bi-box-arrow-up-right ms-1"></i>
                                </a>
                            <?php else: ?>
                                <span class="text-muted">Tidak dilampirkan</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="text-muted">Rincian Loker &amp; Sumber Informasi</div>
                        <div class="text-dark"><?= e($shareRequest['reason']) ?></div>
                    </div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <?php if ($shareStatus === 'rejected'): ?>
            <div class="alert alert-danger border-0 shadow-sm rounded-4 mb-4 small">
                <strong class="d-block mb-1"><i class="bi bi-x-circle-fill me-1"></i>Pengajuan Izin Ditolak / Dicabut</strong>
                <?php if (!empty($shareRequest['admin_note'])): ?>
                    <span>Catatan Admin: <?= e($shareRequest['admin_note']) ?></span>
                <?php endif; ?>
                <div class="mt-1">Silakan lengkapi bukti keaslian instansi di bawah ini untuk mengajukan ulang ke Admin.</div>
            </div>
        <?php elseif ($shareStatus === 'used'): ?>
            <div class="alert alert-info border-0 shadow-sm rounded-4 mb-4 small">
                <strong class="d-block mb-1"><i class="bi bi-shield-check me-1"></i>Kuota Izin 1x Loker Sebelumnya Telah Digunakan</strong>
                Untuk menjaga Portal Karir UAM bebas loker penipuan, form input loker otomatis dikunci kembali setelah mengirim 1 lowongan. Ajukan izin baru di bawah ini jika ingin membagikan lowongan lainnya.
            </div>
        <?php endif; ?>

        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-body p-4 p-md-5">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                    <div>
                        <span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle mb-2">
                            <i class="bi bi-lock-fill me-1"></i>Form Input Loker Terkunci (1 Izin = 1 Loker)
                        </span>
                        <h2 class="h5 fw-bold mb-1">
                            <?= $shareStatus === 'used' ? 'Ajukan Izin Bagikan Loker Baru ke Admin' : 'Ajukan Izin Bagikan Loker ke Admin' ?>
                        </h2>
                        <p class="small text-muted mb-0">
                            Admin akan memverifikasi keaslian perusahaan, kontak resmi HRD, dan bukti pendukung guna memastikan lowongan bukan penipuan.
                        </p>
                    </div>
                </div>

                <?php if (!empty($reqErrors)): ?>
                    <div class="alert alert-danger small">
                        <ul class="mb-0 ps-3">
                            <?php foreach ($reqErrors as $err): ?>
                                <li><?= e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="POST" action="<?= e(base_url('user/my_jobs.php')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="submit_share_request">

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="institution_name" class="form-label small fw-semibold">
                                Nama Perusahaan / Instansi Resmi <span class="text-danger">*</span>
                            </label>
                            <input type="text" id="institution_name" name="institution_name" class="form-control"
                                   value="<?= e($reqForm['institution_name']) ?>"
                                   placeholder="Contoh: PT Medika Nusantara / RS Anwar Medika" required maxlength="150">
                        </div>

                        <div class="col-md-6">
                            <label for="applicant_role" class="form-label small fw-semibold">
                                Peran / Jabatan Anda <span class="text-danger">*</span>
                            </label>
                            <input type="text" id="applicant_role" name="applicant_role" class="form-control"
                                   value="<?= e($reqForm['applicant_role']) ?>"
                                   placeholder="Contoh: HRD / Alumni / Karyawan / Staf Rekrutmen" required maxlength="100">
                        </div>

                        <div class="col-md-6">
                            <label for="contact_phone" class="form-label small fw-semibold">
                                Nomor WhatsApp / Telepon Aktif <span class="text-danger">*</span>
                            </label>
                            <input type="text" id="contact_phone" name="contact_phone" class="form-control"
                                   value="<?= e($reqForm['contact_phone']) ?>"
                                   placeholder="Contoh: 081234567890" required maxlength="30">
                        </div>

                        <div class="col-md-6">
                            <label for="official_contact" class="form-label small fw-semibold">
                                Email HRD / Website / Akun Resmi Perusahaan <span class="text-danger">*</span>
                            </label>
                            <input type="text" id="official_contact" name="official_contact" class="form-control"
                                   value="<?= e($reqForm['official_contact']) ?>"
                                   placeholder="Contoh: hrd@perusahaan.co.id atau https://perusahaan.co.id/karir" required maxlength="200">
                        </div>

                        <div class="col-12">
                            <label for="proof_url" class="form-label small fw-semibold">
                                Link Bukti Pendukung / Surat Tugas / Pengumuman Resmi (Google Drive / Website)
                            </label>
                            <input type="url" id="proof_url" name="proof_url" class="form-control"
                                   value="<?= e($reqForm['proof_url']) ?>"
                                   placeholder="https://drive.google.com/... atau tautan pengumuman resmi perusahaan" maxlength="500">
                            <div class="form-text">Sangat dianjurkan melampirkan link surat tugas, ID karyawan, atau pengumuman resmi agar Admin lebih cepat menyetujui.</div>
                        </div>

                        <div class="col-12">
                            <label for="reason" class="form-label small fw-semibold">
                                Posisi Loker yang Akan Dibagikan &amp; Keterangan Sumber <span class="text-danger">*</span>
                            </label>
                            <textarea id="reason" name="reason" rows="3" class="form-control" required
                                      placeholder="Sebutkan nama posisi yang akan diposting, lokasi penempatan, dan dari mana Anda memperoleh info lowongan resmi ini..."><?= e($reqForm['reason']) ?></textarea>
                        </div>

                        <div class="col-12">
                            <div class="p-3 bg-light rounded-3 border">
                                <div class="form-check mb-0">
                                    <input class="form-check-input" type="checkbox" id="anti_scam_pledge" name="anti_scam_pledge" value="1"
                                           <?= $reqForm['anti_scam_pledge'] ? 'checked' : '' ?> required>
                                    <label class="form-check-label small fw-semibold text-dark" for="anti_scam_pledge">
                                        Saya menyatakan lowongan yang akan dibagikan bersumber dari instansi resmi, bukan penipuan, dan tidak memungut biaya apa pun dari pelamar (termasuk biaya akomodasi/travel).
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4">
                        <button type="submit" class="btn btn-uam px-4">
                            <i class="bi bi-send-check me-1"></i>
                            <?= $shareStatus === 'rejected' ? 'Ajukan Ulang ke Admin' : 'Ajukan Izin ke Admin' ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($hasShareAccess || !empty($myJobs)): ?>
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
                    <?php if ($hasShareAccess): ?>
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
                                <?php $canEditJob = ($job['approval_status'] ?? 'approved') !== 'approved' && $shareStatus !== 'rejected'; ?>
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
                                            <?php if ($canEditJob): ?>
                                                <a href="<?= e(base_url('user/edit_job.php?id=' . (int) $job['id'])) ?>" class="btn btn-outline-primary btn-sm" title="Edit sebelum tayang">
                                                    <i class="bi bi-pencil-square"></i>
                                                </a>
                                            <?php endif; ?>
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
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
