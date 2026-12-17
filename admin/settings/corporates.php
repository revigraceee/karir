<?php
/**
 * Manajemen Jaringan Corporate & Logo (Khusus Super Admin)
 * Website Portal Karir UAM
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';

$adminUser = requireSuperAdmin();
$errors = [];

/**
 * Validasi dan proses input logo corporate (upload file atau URL/Google Drive).
 *
 * @return array{ok:bool, path:?string, uploaded_new:bool, error:?string}
 */
function resolve_corporate_logo(string $source, ?array $file, string $url, ?string $currentPath, bool $removeLogo): array
{
    if ($removeLogo) {
        return ['ok' => true, 'path' => null, 'uploaded_new' => false, 'error' => null];
    }

    if ($source === 'url') {
        $trimmedUrl = trim($url);
        if ($trimmedUrl === '') {
            return ['ok' => true, 'path' => $currentPath, 'uploaded_new' => false, 'error' => null];
        }
        if (!is_valid_media_url($trimmedUrl)) {
            return ['ok' => false, 'path' => $currentPath, 'uploaded_new' => false, 'error' => 'Link logo tidak valid. Gunakan URL http(s) atau tautan Google Drive yang valid.'];
        }
        return ['ok' => true, 'path' => $trimmedUrl, 'uploaded_new' => false, 'error' => null];
    }

    if ($file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $upload = upload_image($file, 'corporates');
        if (!$upload['success']) {
            return ['ok' => false, 'path' => $currentPath, 'uploaded_new' => false, 'error' => 'Logo: ' . $upload['error']];
        }
        return ['ok' => true, 'path' => $upload['path'], 'uploaded_new' => true, 'error' => null];
    }

    return ['ok' => true, 'path' => $currentPath, 'uploaded_new' => false, 'error' => null];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create' || $action === 'update') {
        $id          = (int)($_POST['id'] ?? 0);
        $name        = trim($_POST['name'] ?? '');
        $sector      = trim($_POST['sector'] ?? '');
        $searchQuery = trim($_POST['search_query'] ?? '');
        $sortOrder   = (int)($_POST['sort_order'] ?? 0);
        $isActive    = isset($_POST['is_active']) ? 1 : 0;
        $logoSource  = ($_POST['logo_source'] ?? 'upload') === 'url' ? 'url' : 'upload';
        $logoUrl     = trim($_POST['logo_url'] ?? '');
        $removeLogo  = isset($_POST['remove_logo']) && $_POST['remove_logo'] === '1';

        $existing = null;
        if ($action === 'update') {
            $findStmt = $pdo->prepare("SELECT * FROM corporate_partners WHERE id = ? LIMIT 1");
            $findStmt->execute([$id]);
            $existing = $findStmt->fetch();
            if (!$existing) {
                set_flash('danger', 'Data corporate tidak ditemukan.');
                redirect('admin/settings/corporates.php');
            }
        }

        if ($name === '') {
            $errors[] = 'Nama corporate wajib diisi.';
        } elseif (mb_strlen($name) > 150) {
            $errors[] = 'Nama corporate maksimal 150 karakter.';
        }

        if (mb_strlen($sector) > 120) {
            $errors[] = 'Keterangan sektor/lokasi maksimal 120 karakter.';
        }
        if (mb_strlen($searchQuery) > 150) {
            $errors[] = 'Kata kunci pencarian maksimal 150 karakter.';
        }

        $logoResult = [
            'ok'           => true,
            'path'         => $existing['logo_path'] ?? null,
            'uploaded_new' => false,
            'error'        => null,
        ];

        if (empty($errors)) {
            $logoResult = resolve_corporate_logo(
                $logoSource,
                $_FILES['logo_file'] ?? null,
                $logoUrl,
                $existing['logo_path'] ?? null,
                $action === 'update' && $removeLogo
            );
            if (!$logoResult['ok']) {
                $errors[] = $logoResult['error'];
            }
        }

        if (empty($errors)) {
            $newLogoPath = $logoResult['path'];
            $sectorVal   = $sector !== '' ? $sector : null;
            $queryVal    = $searchQuery !== '' ? $searchQuery : null;

            try {
                if ($action === 'create') {
                    $stmt = $pdo->prepare("
                        INSERT INTO corporate_partners (name, sector, logo_path, search_query, sort_order, is_active)
                        VALUES (?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([$name, $sectorVal, $newLogoPath, $queryVal, $sortOrder, $isActive]);
                    set_flash('success', 'Corporate baru berhasil ditambahkan.');
                } else {
                    $stmt = $pdo->prepare("
                        UPDATE corporate_partners
                        SET name = ?, sector = ?, logo_path = ?, search_query = ?, sort_order = ?, is_active = ?
                        WHERE id = ?
                    ");
                    $stmt->execute([$name, $sectorVal, $newLogoPath, $queryVal, $sortOrder, $isActive, $id]);

                    $oldLogoPath = $existing['logo_path'] ?? null;
                    if ($oldLogoPath && $oldLogoPath !== $newLogoPath) {
                        delete_uploaded_file($oldLogoPath);
                    }
                    set_flash('success', 'Data corporate berhasil diperbarui.');
                }
                redirect('admin/settings/corporates.php');
            } catch (Throwable $e) {
                if ($logoResult['uploaded_new'] && $newLogoPath) {
                    delete_uploaded_file($newLogoPath);
                }
                $errors[] = 'Gagal menyimpan data corporate ke database.';
            }
        }
    } elseif ($action === 'toggle_active') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("SELECT id, name, is_active FROM corporate_partners WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        if ($row) {
            $nextState = (int)$row['is_active'] === 1 ? 0 : 1;
            $pdo->prepare("UPDATE corporate_partners SET is_active = ? WHERE id = ?")->execute([$nextState, $id]);
            $label = $nextState === 1 ? 'ditampilkan di beranda' : 'disembunyikan dari beranda';
            set_flash('success', 'Corporate "' . $row['name'] . '" berhasil ' . $label . '.');
        }
        redirect('admin/settings/corporates.php');
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("SELECT id, name, logo_path FROM corporate_partners WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        if ($row) {
            $pdo->prepare("DELETE FROM corporate_partners WHERE id = ?")->execute([$id]);
            delete_uploaded_file($row['logo_path']);
            set_flash('success', 'Corporate "' . $row['name'] . '" berhasil dihapus.');
        }
        redirect('admin/settings/corporates.php');
    }
}

$corporates = $pdo->query("
    SELECT *
    FROM corporate_partners
    ORDER BY sort_order ASC, id ASC
")->fetchAll();

$maxSortOrder = 0;
foreach ($corporates as $corpItem) {
    if ((int)$corpItem['sort_order'] > $maxSortOrder) {
        $maxSortOrder = (int)$corpItem['sort_order'];
    }
}

$editCorp = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    foreach ($corporates as $corpItem) {
        if ((int)$corpItem['id'] === $editId) {
            $editCorp = $corpItem;
            break;
        }
    }
}

// Pertahankan input saat validasi form gagal
$isPostForm = $_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['action'] ?? '', ['create', 'update'], true);
if ($isPostForm) {
    $formAction  = ($_POST['action'] ?? 'create') === 'update' ? 'update' : 'create';
    $formId      = (int)($_POST['id'] ?? 0);
    $formName    = trim($_POST['name'] ?? '');
    $formSector  = trim($_POST['sector'] ?? '');
    $formQuery   = trim($_POST['search_query'] ?? '');
    $formOrder   = (int)($_POST['sort_order'] ?? ($maxSortOrder + 1));
    $formActive  = isset($_POST['is_active']) ? 1 : 0;
    $formSource  = ($_POST['logo_source'] ?? 'upload') === 'url' ? 'url' : 'upload';
    $formUrl     = trim($_POST['logo_url'] ?? '');
    $formCurrent = $editCorp['logo_path'] ?? '';
    if ($formAction === 'update' && $formId > 0 && !$editCorp) {
        foreach ($corporates as $corpItem) {
            if ((int)$corpItem['id'] === $formId) {
                $editCorp = $corpItem;
                $formCurrent = $corpItem['logo_path'] ?? '';
                break;
            }
        }
    }
} else {
    $formAction  = $editCorp ? 'update' : 'create';
    $formId      = (int)($editCorp['id'] ?? 0);
    $formName    = $editCorp['name'] ?? '';
    $formSector  = $editCorp['sector'] ?? '';
    $formQuery   = $editCorp['search_query'] ?? '';
    $formOrder   = $editCorp ? (int)$editCorp['sort_order'] : ($maxSortOrder + 1);
    $formActive  = $editCorp ? (int)$editCorp['is_active'] : 1;
    $formCurrent = $editCorp['logo_path'] ?? '';
    $isExternal  = $formCurrent !== '' && preg_match('#^https?://#i', $formCurrent);
    $formSource  = $isExternal ? 'url' : 'upload';
    $formUrl     = $isExternal ? $formCurrent : '';
}

$activeCount = count(array_filter($corporates, static fn(array $c): bool => (int)$c['is_active'] === 1));

$pageTitle = 'Kelola Jaringan Corporate';
include __DIR__ . '/../../includes/admin_sidebar.php';
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <p class="small text-muted mb-0">
        Kelola daftar unit &amp; mitra corporate Anwar Medika Grup beserta logonya yang tampil pada bagian <strong>Jaringan Corporate</strong> di beranda.
    </p>
    <a href="<?= e(base_url('index.php#anwar-medika-corporate')) ?>" target="_blank" class="btn btn-sm btn-outline-uam">
        <i class="bi bi-box-arrow-up-right me-1"></i>Lihat di Beranda
    </a>
</div>

<?php if ($errors): ?>
    <div class="alert alert-danger">
        <ul class="mb-0 ps-3">
            <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h2 class="h6 fw-bold mb-3">
                    <?= $formAction === 'update' ? 'Edit Corporate' : 'Tambah Corporate Baru' ?>
                </h2>

                <form method="POST" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="<?= e($formAction) ?>">
                    <?php if ($formAction === 'update'): ?>
                        <input type="hidden" name="id" value="<?= $formId ?>">
                    <?php endif; ?>

                    <div class="mb-3">
                        <label for="corp_name" class="form-label small fw-semibold">Nama Corporate <span class="text-danger">*</span></label>
                        <input type="text" id="corp_name" name="name" class="form-control"
                               value="<?= e($formName) ?>" placeholder="Contoh: Rumah Sakit Anwar Medika" required maxlength="150">
                    </div>

                    <div class="mb-3">
                        <label for="corp_sector" class="form-label small fw-semibold">Sektor / Lokasi</label>
                        <input type="text" id="corp_sector" name="sector" class="form-control"
                               value="<?= e($formSector) ?>" placeholder="Contoh: Rumah Sakit • Sidoarjo" maxlength="120">
                    </div>

                    <div class="mb-3">
                        <label for="corp_query" class="form-label small fw-semibold">Kata Kunci Pencarian Loker</label>
                        <input type="text" id="corp_query" name="search_query" class="form-control"
                               value="<?= e($formQuery) ?>" placeholder="Contoh: Anwar Medika" maxlength="150">
                        <div class="form-text">Digunakan untuk memfilter loker saat kartu corporate diklik. Kosongkan jika sama dengan nama corporate.</div>
                    </div>

                    <div class="row g-2 mb-3 align-items-center">
                        <div class="col-6">
                            <label for="corp_order" class="form-label small fw-semibold">Urutan Tampil</label>
                            <input type="number" id="corp_order" name="sort_order" class="form-control"
                                   value="<?= $formOrder ?>" min="0" max="9999">
                        </div>
                        <div class="col-6 pt-4">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="corp_active" name="is_active" value="1"
                                       <?= $formActive === 1 ? 'checked' : '' ?>>
                                <label class="form-check-label small fw-semibold" for="corp_active">
                                    Tampilkan di Beranda
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3 border-top pt-3">
                        <label class="form-label small fw-semibold d-block">Logo Corporate</label>

                        <?php if ($formAction === 'update' && $formCurrent !== ''): ?>
                            <div class="d-flex align-items-center gap-3 p-2 bg-light rounded border mb-2">
                                <img src="<?= e(media_url($formCurrent)) ?>" alt="Logo saat ini"
                                     class="rounded bg-white border p-1" style="width: 56px; height: 42px; object-fit: contain;">
                                <div class="small flex-grow-1">
                                    <div class="fw-semibold text-truncate" style="max-width: 170px;">Logo terpasang</div>
                                    <div class="form-check mt-1 mb-0">
                                        <input class="form-check-input" type="checkbox" id="remove_logo" name="remove_logo" value="1">
                                        <label class="form-check-label text-danger small" for="remove_logo">Hapus logo ini</label>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="btn-group btn-group-sm w-100 mb-2" role="group" aria-label="Sumber logo corporate">
                            <input type="radio" class="btn-check" name="logo_source" id="logo_src_upload" value="upload"
                                   <?= $formSource === 'upload' ? 'checked' : '' ?>>
                            <label class="btn btn-outline-primary" for="logo_src_upload">
                                <i class="bi bi-upload me-1"></i>Upload File
                            </label>

                            <input type="radio" class="btn-check" name="logo_source" id="logo_src_url" value="url"
                                   <?= $formSource === 'url' ? 'checked' : '' ?>>
                            <label class="btn btn-outline-primary" for="logo_src_url">
                                <i class="bi bi-link-45deg me-1"></i>Link / Google Drive
                            </label>
                        </div>

                        <div id="corp-logo-upload-box" class="<?= $formSource === 'url' ? 'd-none' : '' ?>">
                            <input type="file" name="logo_file" class="form-control form-control-sm"
                                   accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                            <div class="form-text">Format JPG, PNG, WEBP maksimal 2 MB.</div>
                        </div>

                        <div id="corp-logo-url-box" class="<?= $formSource === 'url' ? '' : 'd-none' ?>">
                            <input type="url" name="logo_url" class="form-control form-control-sm"
                                   value="<?= e($formUrl) ?>" placeholder="https://... atau link Google Drive">
                            <div class="form-text">Pastikan file Google Drive bersifat publik ("Anyone with the link").</div>
                        </div>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-uam">
                            <i class="bi bi-check-lg me-1"></i><?= $formAction === 'update' ? 'Simpan Perubahan' : 'Tambah Corporate' ?>
                        </button>
                        <?php if ($formAction === 'update'): ?>
                            <a href="<?= e(base_url('admin/settings/corporates.php')) ?>" class="btn btn-outline-secondary btn-sm">Batal Edit</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                    <h2 class="h6 fw-bold mb-0">Daftar Jaringan Corporate (<?= count($corporates) ?>)</h2>
                    <span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle">
                        <?= $activeCount ?> Aktif di Beranda
                    </span>
                </div>

                <?php if (empty($corporates)): ?>
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-building fs-1 d-block mb-2 opacity-50"></i>
                        <p class="mb-0">Belum ada data corporate yang ditambahkan.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 60px;">Urut</th>
                                    <th style="width: 82px;">Logo</th>
                                    <th>Nama Corporate &amp; Sektor</th>
                                    <th>Kata Kunci Cari</th>
                                    <th>Status</th>
                                    <th class="text-end" style="width: 170px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($corporates as $corp): ?>
                                    <?php $isCorpActive = (int)$corp['is_active'] === 1; ?>
                                    <tr class="<?= $isCorpActive ? '' : 'table-light text-muted' ?>">
                                        <td class="small fw-semibold text-muted">#<?= (int)$corp['sort_order'] ?></td>
                                        <td>
                                            <div class="border rounded bg-white d-flex align-items-center justify-content-center p-1"
                                                 style="width: 64px; height: 42px;">
                                                <?php if (!empty($corp['logo_path'])): ?>
                                                    <img src="<?= e(media_url($corp['logo_path'])) ?>"
                                                         alt="Logo <?= e($corp['name']) ?>"
                                                         style="max-width: 100%; max-height: 100%; object-fit: contain;">
                                                <?php else: ?>
                                                    <span class="fw-bold text-primary small">
                                                        <?= e(strtoupper(mb_substr($corp['name'], 0, 2))) ?>
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="fw-semibold text-dark small"><?= e($corp['name']) ?></div>
                                            <?php if (!empty($corp['sector'])): ?>
                                                <div class="text-muted" style="font-size: 0.78rem;"><?= e($corp['sector']) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <code class="small text-primary-emphasis bg-primary-subtle px-2 py-1 rounded">
                                                <?= e($corp['search_query'] ?: $corp['name']) ?>
                                            </code>
                                        </td>
                                        <td>
                                            <?php if ($isCorpActive): ?>
                                                <span class="badge bg-success-subtle text-success border border-success-subtle">Aktif</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">Disembunyikan</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end text-nowrap">
                                            <a href="<?= e(base_url('admin/settings/corporates.php?edit=' . (int)$corp['id'])) ?>"
                                               class="btn btn-sm btn-outline-uam" title="Edit corporate">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <form method="POST" class="d-inline">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="toggle_active">
                                                <input type="hidden" name="id" value="<?= (int)$corp['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-secondary"
                                                        title="<?= $isCorpActive ? 'Sembunyikan dari beranda' : 'Tampilkan di beranda' ?>">
                                                    <i class="bi <?= $isCorpActive ? 'bi-eye-slash' : 'bi-eye' ?>"></i>
                                                </button>
                                            </form>
                                            <form method="POST" class="d-inline"
                                                  onsubmit="return confirm(<?= e(json_encode('Hapus corporate ' . $corp['name'] . '?')) ?>);">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?= (int)$corp['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus corporate">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var uploadBox = document.getElementById('corp-logo-upload-box');
    var urlBox = document.getElementById('corp-logo-url-box');
    document.querySelectorAll('input[name="logo_source"]').forEach(function (radio) {
        radio.addEventListener('change', function () {
            if (this.value === 'url') {
                uploadBox.classList.add('d-none');
                urlBox.classList.remove('d-none');
            } else {
                urlBox.classList.add('d-none');
                uploadBox.classList.remove('d-none');
            }
        });
    });
});
</script>

<?php include __DIR__ . '/../../includes/admin_footer.php'; ?>
