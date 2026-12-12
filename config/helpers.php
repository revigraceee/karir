<?php
/**
 * Fungsi Bantu Umum (Helpers)
 * CSRF, Escaping, Base URL, Flash Message, Format Tanggal, Upload File, Site Settings
 */

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/**
 * Menghasilkan URL dasar aplikasi secara dinamis (mendukung subfolder seperti /karir maupun root domain).
 */
function base_url(string $path = ''): string
{
    static $basePath = null;

    if ($basePath === null) {
        $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
        $appRoot = realpath(__DIR__ . '/..');

        if ($docRoot && $appRoot) {
            $docRootNorm = str_replace('\\', '/', rtrim($docRoot, '\\/'));
            $appRootNorm = str_replace('\\', '/', rtrim($appRoot, '\\/'));

            if (stripos($appRootNorm, $docRootNorm) === 0) {
                $relative = substr($appRootNorm, strlen($docRootNorm));
                $basePath = '/' . trim($relative, '/');
                if ($basePath === '/') {
                    $basePath = '';
                }
            } else {
                $basePath = '';
            }
        } else {
            $basePath = '';
        }
    }

    $cleanPath = ltrim($path, '/');
    if ($cleanPath === '') {
        return $basePath === '' ? '/' : $basePath . '/';
    }

    return ($basePath === '' ? '' : $basePath) . '/' . $cleanPath;
}

/**
 * Escaping HTML untuk mencegah XSS.
 */
function e(?string $text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

/**
 * Mengambil atau membuat CSRF token di session.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Menghasilkan input hidden CSRF token untuk form POST.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Memvalidasi CSRF token dari request POST.
 */
function verify_csrf_token(?string $token): bool
{
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Menghentikan request jika CSRF token tidak valid.
 */
function require_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($token)) {
        http_response_code(403);
        set_flash('danger', 'Sesi formulir tidak valid atau telah kedaluwarsa. Silakan coba lagi.');
        $referer = $_SERVER['HTTP_REFERER'] ?? base_url();
        header('Location: ' . $referer);
        exit;
    }
}

/**
 * Menyimpan flash message ke session.
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash_message'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Mengambil dan menghapus flash message dari session.
 */
function get_flash(): ?array
{
    if (!isset($_SESSION['flash_message'])) {
        return null;
    }
    $flash = $_SESSION['flash_message'];
    unset($_SESSION['flash_message']);
    return $flash;
}

/**
 * Merender flash message sebagai Bootstrap alert.
 */
function render_flash(): string
{
    $flash = get_flash();
    if (!$flash) {
        return '';
    }

    $allowedTypes = ['success', 'danger', 'warning', 'info', 'primary', 'secondary'];
    $type = in_array($flash['type'], $allowedTypes, true) ? $flash['type'] : 'info';

    return '<div class="alert alert-' . e($type) . ' alert-dismissible fade show shadow-sm" role="alert">'
        . e($flash['message'])
        . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>'
        . '</div>';
}

/**
 * Melakukan redirect ke path relatif terhadap root aplikasi.
 */
function redirect(string $path): void
{
    if (preg_match('#^https?://#i', $path)) {
        header('Location: ' . $path);
    } else {
        header('Location: ' . base_url($path));
    }
    exit;
}

/**
 * Memformat tanggal YYYY-MM-DD ke format Indonesia singkat (mis. 10 Des 2026).
 */
function format_date_id(?string $dateStr): string
{
    if (empty($dateStr)) {
        return '-';
    }

    $timestamp = strtotime($dateStr);
    if ($timestamp === false) {
        return $dateStr;
    }

    $months = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];

    $day = date('d', $timestamp);
    $month = $months[(int) date('n', $timestamp)] ?? date('M', $timestamp);
    $year = date('Y', $timestamp);

    return "{$day} {$month} {$year}";
}

/**
 * Mengambil pengaturan website dari tabel site_settings dengan nilai default.
 */
function get_site_settings(PDO $pdo): array
{
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }

    $defaults = [
        'site_name'         => 'Portal Karir UAM',
        'site_tagline'      => 'Universitas Anwar Medika Career Center',
        'site_description'  => 'Platform resmi pusat informasi lowongan kerja bagi Mahasiswa, Alumni UAM, dan Masyarakat Umum.',
        'site_logo'         => '',
        'hero_title'        => 'Temukan Peluang Karir Terbaik Bersama UAM',
        'hero_subtitle'     => 'Akses lowongan kerja terkurasi untuk Mahasiswa, Alumni Universitas Anwar Medika, dan Masyarakat Umum.',
        'hero_banner'       => '',
        'announcement_text' => '',
        'contact_email'     => 'karir@uam.ac.id',
        'contact_phone'     => '(031) 8972052',
        'contact_address'   => 'Sidoarjo, Jawa Timur',
    ];

    try {
        $stmt = $pdo->query('SELECT setting_key, setting_value FROM site_settings');
        foreach ($stmt->fetchAll() as $row) {
            $defaults[$row['setting_key']] = (string) ($row['setting_value'] ?? '');
        }
    } catch (Throwable $e) {
        // Gunakan nilai default jika tabel belum tersedia
    }

    $cached = $defaults;
    return $cached;
}

/**
 * Mengunggah gambar dengan validasi ekstensi, tipe MIME, dan batas ukuran maks. 2MB.
 *
 * @return array{success: bool, path: ?string, error: ?string}
 */
function upload_image(array $file, string $subDir = 'logos'): array
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['success' => true, 'path' => null, 'error' => null];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'path' => null, 'error' => 'Terjadi kesalahan saat mengunggah file.'];
    }

    $maxBytes = 2 * 1024 * 1024; // 2 MB
    if (($file['size'] ?? 0) > $maxBytes) {
        return ['success' => false, 'path' => null, 'error' => 'Ukuran file maksimal adalah 2 MB.'];
    }

    $originalName = $file['name'] ?? '';
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];

    if (!in_array($ext, $allowedExtensions, true)) {
        return ['success' => false, 'path' => null, 'error' => 'Format file harus .jpg, .jpeg, .png, atau .webp.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($allowedMimes[$mime])) {
        return ['success' => false, 'path' => null, 'error' => 'Tipe MIME file gambar tidak valid.'];
    }

    $safeSubDir = preg_replace('/[^a-zA-Z0-9_-]/', '', $subDir) ?: 'misc';
    $targetDir = __DIR__ . '/../assets/uploads/' . $safeSubDir;

    if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true)) {
        return ['success' => false, 'path' => null, 'error' => 'Gagal membuat direktori penyimpanan gambar.'];
    }

    $newFileName = bin2hex(random_bytes(16)) . '.' . $allowedMimes[$mime];
    $destination = $targetDir . '/' . $newFileName;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return ['success' => false, 'path' => null, 'error' => 'Gagal menyimpan file yang diunggah.'];
    }

    return [
        'success' => true,
        'path'    => 'assets/uploads/' . $safeSubDir . '/' . $newFileName,
        'error'   => null,
    ];
}

/**
 * Menghapus file upload lama dengan aman (hanya di dalam folder assets/uploads).
 */
function delete_uploaded_file(?string $relativePath): void
{
    if (empty($relativePath) || preg_match('#^https?://#i', $relativePath)) {
        return;
    }

    $uploadsRoot = realpath(__DIR__ . '/../assets/uploads');
    $fullPath = realpath(__DIR__ . '/../' . ltrim($relativePath, '/'));

    if ($uploadsRoot && $fullPath && strpos($fullPath, $uploadsRoot) === 0 && is_file($fullPath)) {
        @unlink($fullPath);
    }
}

/**
 * Mengekstrak File ID dari berbagai format tautan Google Drive.
 */
function extract_gdrive_file_id(string $url): ?string
{
    $patterns = [
        '#https?://drive\.google\.com/file/d/([a-zA-Z0-9_-]+)#i',
        '#https?://drive\.google\.com/open\?[^\#]*\bid=([a-zA-Z0-9_-]+)#i',
        '#https?://drive\.google\.com/uc\?[^\#]*\bid=([a-zA-Z0-9_-]+)#i',
        '#https?://drive\.google\.com/thumbnail\?[^\#]*\bid=([a-zA-Z0-9_-]+)#i',
        '#https?://lh3\.googleusercontent\.com/d/([a-zA-Z0-9_-]+)#i',
    ];

    foreach ($patterns as $pattern) {
        if (preg_match($pattern, $url, $matches)) {
            return $matches[1];
        }
    }

    return null;
}

/**
 * Mengubah path lokal atau tautan Google Drive / URL eksternal menjadi src gambar yang siap dirender.
 */
function media_url(?string $value): string
{
    $value = trim((string) $value);
    if ($value === '') {
        return '';
    }

    if (preg_match('#^https?://#i', $value)) {
        $driveId = extract_gdrive_file_id($value);
        if ($driveId !== null) {
            return 'https://drive.google.com/thumbnail?id=' . urlencode($driveId) . '&sz=w1200';
        }
        return $value;
    }

    return base_url($value);
}

/**
 * Memvalidasi URL gambar / Google Drive agar aman dan berformat http/https.
 */
function is_valid_media_url(string $url): bool
{
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        return false;
    }

    $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
    if (!in_array($scheme, ['http', 'https'], true)) {
        return false;
    }

    // Jika domain drive.google.com, pastikan ID file bisa dikenali
    $host = strtolower((string) parse_url($url, PHP_URL_HOST));
    if (str_contains($host, 'drive.google.com') && extract_gdrive_file_id($url) === null) {
        return false;
    }

    return true;
}

/**
 * Memproses input thumbnail loker dari upload file maupun link Google Drive / URL.
 *
 * @return array{success: bool, path: ?string, has_new: bool, error: ?string}
 */
function process_thumbnail_input(string $sourceMode, array $fileInput, string $urlInput): array
{
    $urlInput = trim($urlInput);
    $hasUploadedFile = isset($fileInput['error']) && $fileInput['error'] !== UPLOAD_ERR_NO_FILE;

    if ($sourceMode === 'url') {
        if ($urlInput === '') {
            return ['success' => true, 'path' => null, 'has_new' => false, 'error' => null];
        }
        if (!is_valid_media_url($urlInput)) {
            return [
                'success' => false,
                'path'    => null,
                'has_new' => false,
                'error'   => 'Link thumbnail tidak valid. Gunakan URL http/https atau link file Google Drive yang valid (mis. https://drive.google.com/file/d/.../view).',
            ];
        }
        if (strlen($urlInput) > 500) {
            return ['success' => false, 'path' => null, 'has_new' => false, 'error' => 'Panjang URL thumbnail maksimal 500 karakter.'];
        }
        return ['success' => true, 'path' => $urlInput, 'has_new' => true, 'error' => null];
    }

    if ($hasUploadedFile) {
        $uploadRes = upload_image($fileInput, 'thumbnails');
        if (!$uploadRes['success']) {
            return ['success' => false, 'path' => null, 'has_new' => false, 'error' => 'Thumbnail: ' . $uploadRes['error']];
        }
        return ['success' => true, 'path' => $uploadRes['path'], 'has_new' => true, 'error' => null];
    }

    return ['success' => true, 'path' => null, 'has_new' => false, 'error' => null];
}

/**
 * Menambahkan kategori pekerjaan baru (atau mengambil ID yang sudah ada jika namanya sama).
 *
 * @return array{success: bool, id: ?int, name: ?string, error: ?string}
 */
function upsert_job_category(PDO $pdo, string $name): array
{
    $name = trim($name);
    if ($name === '') {
        return ['success' => false, 'id' => null, 'name' => null, 'error' => 'Nama kategori baru wajib diisi.'];
    }
    if (mb_strlen($name) > 100) {
        return ['success' => false, 'id' => null, 'name' => null, 'error' => 'Nama kategori maksimal 100 karakter.'];
    }

    $existing = $pdo->prepare('SELECT id, name FROM job_categories WHERE LOWER(name) = LOWER(?) LIMIT 1');
    $existing->execute([$name]);
    if ($row = $existing->fetch()) {
        return ['success' => true, 'id' => (int) $row['id'], 'name' => $row['name'], 'error' => null];
    }

    $ins = $pdo->prepare('INSERT INTO job_categories (name) VALUES (?)');
    $ins->execute([$name]);

    return ['success' => true, 'id' => (int) $pdo->lastInsertId(), 'name' => $name, 'error' => null];
}

/**
 * Mengubah nama kategori pekerjaan yang sudah ada.
 *
 * @return array{success: bool, id: ?int, name: ?string, error: ?string}
 */
function rename_job_category(PDO $pdo, int $catId, string $newName): array
{
    $newName = trim($newName);
    if ($catId <= 0) {
        return ['success' => false, 'id' => null, 'name' => null, 'error' => 'Pilih kategori yang ingin diubah terlebih dahulu.'];
    }
    if ($newName === '') {
        return ['success' => false, 'id' => null, 'name' => null, 'error' => 'Nama kategori baru tidak boleh kosong.'];
    }
    if (mb_strlen($newName) > 100) {
        return ['success' => false, 'id' => null, 'name' => null, 'error' => 'Nama kategori maksimal 100 karakter.'];
    }

    $target = $pdo->prepare('SELECT id FROM job_categories WHERE id = ? LIMIT 1');
    $target->execute([$catId]);
    if (!$target->fetch()) {
        return ['success' => false, 'id' => null, 'name' => null, 'error' => 'Kategori tidak ditemukan.'];
    }

    $dup = $pdo->prepare('SELECT id FROM job_categories WHERE LOWER(name) = LOWER(?) AND id != ? LIMIT 1');
    $dup->execute([$newName, $catId]);
    if ($dup->fetch()) {
        return ['success' => false, 'id' => null, 'name' => null, 'error' => 'Nama kategori tersebut sudah digunakan.'];
    }

    $upd = $pdo->prepare('UPDATE job_categories SET name = ? WHERE id = ?');
    $upd->execute([$newName, $catId]);

    return ['success' => true, 'id' => $catId, 'name' => $newName, 'error' => null];
}

/**
 * Memproses pilihan kategori dari form tambah/edit loker (mendukung tambah kategori baru atau edit inline).
 */
function resolve_job_category_from_post(PDO $pdo, array $post, array &$errors): ?int
{
    $rawCategory = trim($post['category_id'] ?? '');
    $newCategory = trim($post['new_category'] ?? '');
    $editCategoryName = trim($post['edit_category_name'] ?? '');

    if ($rawCategory === '__new__' || $newCategory !== '') {
        $res = upsert_job_category($pdo, $newCategory);
        if (!$res['success']) {
            $errors[] = $res['error'];
            return null;
        }
        return $res['id'];
    }

    if ($rawCategory !== '' && ctype_digit($rawCategory)) {
        $catId = (int) $rawCategory;
        if ($editCategoryName !== '') {
            $res = rename_job_category($pdo, $catId, $editCategoryName);
            if (!$res['success']) {
                $errors[] = $res['error'];
                return $catId;
            }
        }
        return $catId;
    }

    return null;
}

/**
 * Mengambil dan memvalidasi field tambahan lowongan (tipe pekerjaan, gaji, skill, benefit, profil perusahaan).
 *
 * @return array{job_type: string, salary_range: ?string, skills: ?string, benefits: ?string, company_info: ?string}
 */
function extract_job_extra_fields(array $post, array &$errors): array
{
    $allowedTypes = ['Full-Time', 'Part-Time', 'Magang / Part-Time', 'Magang', 'Kontrak', 'Freelance'];
    $jobType = trim($post['job_type'] ?? 'Full-Time');
    if (!in_array($jobType, $allowedTypes, true)) {
        $errors[] = 'Tipe pekerjaan tidak valid.';
    }

    $salaryRange = trim($post['salary_range'] ?? '');
    if (mb_strlen($salaryRange) > 120) {
        $errors[] = 'Kisaran gaji maksimal 120 karakter.';
    }

    $skills = trim($post['skills'] ?? '');
    $benefits = trim($post['benefits'] ?? '');
    $companyInfo = trim($post['company_info'] ?? '');

    return [
        'job_type'     => $jobType,
        'salary_range' => $salaryRange !== '' ? $salaryRange : null,
        'skills'       => $skills !== '' ? $skills : null,
        'benefits'     => $benefits !== '' ? $benefits : null,
        'company_info' => $companyInfo !== '' ? $companyInfo : null,
    ];
}

/**
 * Label bahasa Indonesia untuk target pelamar loker.
 */
function target_audience_label(string $audience): string
{
    return match ($audience) {
        'mahasiswa' => 'Mahasiswa UAM',
        'alumni'    => 'Alumni UAM',
        'umum'      => 'Masyarakat Umum',
        default     => 'Semua Pelamar',
    };
}

/**
 * Label bahasa Indonesia untuk kategori pengguna.
 */
function user_category_label(?string $category): string
{
    return match ($category) {
        'mahasiswa' => 'Mahasiswa UAM',
        'alumni'    => 'Alumni UAM',
        'umum'      => 'Masyarakat Umum',
        default     => '-',
    };
}

/**
 * Badge HTML status persetujuan loker kontribusi pengguna luar.
 */
function approval_status_badge(string $status): string
{
    return match ($status) {
        'pending'  => '<span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle"><i class="bi bi-hourglass-split me-1"></i>Menunggu Review</span>',
        'rejected' => '<span class="badge bg-danger-subtle text-danger border border-danger-subtle"><i class="bi bi-x-circle me-1"></i>Ditolak</span>',
        default    => '<span class="badge bg-success-subtle text-success border border-success-subtle"><i class="bi bi-check-circle-fill me-1"></i>Disetujui &amp; Tayang</span>',
    };
}

/**
 * Memvalidasi & menyiapkan payload form tambah/edit lowongan kerja beserta upload logo & thumbnail.
 *
 * @return array{errors: string[], data: array<string, mixed>, form: array<string, string>}
 */
function prepare_job_submission(array $post, array $files, ?array $existingJob = null): array
{
    $errors = [];
    $oldThumb = (string) ($existingJob['thumbnail'] ?? '');
    $wasThumbUrl = $oldThumb !== '' && preg_match('#^https?://#i', $oldThumb);

    $form = [
        'title'           => trim($post['title'] ?? ''),
        'company_name'    => trim($post['company_name'] ?? ''),
        'location'        => trim($post['location'] ?? ''),
        'job_type'        => trim($post['job_type'] ?? 'Full-Time'),
        'salary_range'    => trim($post['salary_range'] ?? ''),
        'category_id'     => trim($post['category_id'] ?? ''),
        'target_audience' => trim($post['target_audience'] ?? 'semua'),
        'description'     => trim($post['description'] ?? ''),
        'requirements'    => trim($post['requirements'] ?? ''),
        'skills'          => trim($post['skills'] ?? ''),
        'benefits'        => trim($post['benefits'] ?? ''),
        'company_info'    => trim($post['company_info'] ?? ''),
        'apply_url'       => trim($post['apply_url'] ?? ''),
        'deadline'        => trim($post['deadline'] ?? ''),
        'thumbnail_source'=> ($post['thumbnail_source'] ?? 'upload') === 'url' ? 'url' : 'upload',
        'thumbnail_url'   => trim($post['thumbnail_url'] ?? ''),
    ];

    if ($form['title'] === '') {
        $errors[] = 'Judul posisi wajib diisi.';
    }
    if ($form['company_name'] === '') {
        $errors[] = 'Nama perusahaan / instansi wajib diisi.';
    }
    if ($form['location'] === '') {
        $errors[] = 'Lokasi wajib diisi.';
    }
    if (!in_array($form['target_audience'], ['semua', 'umum', 'alumni', 'mahasiswa'], true)) {
        $errors[] = 'Target pelamar tidak valid.';
    }
    if ($form['description'] === '') {
        $errors[] = 'Deskripsi pekerjaan wajib diisi.';
    }
    if ($form['requirements'] === '') {
        $errors[] = 'Kualifikasi dan persyaratan wajib diisi.';
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $form['deadline'])) {
        $errors[] = 'Format tanggal tenggat waktu tidak valid.';
    }

    $extraFields = extract_job_extra_fields($post, $errors);

    $logoPath = $existingJob['company_logo'] ?? null;
    if (empty($errors) && isset($files['company_logo']) && $files['company_logo']['error'] !== UPLOAD_ERR_NO_FILE) {
        $uploadResult = upload_image($files['company_logo'], 'logos');
        if (!$uploadResult['success']) {
            $errors[] = $uploadResult['error'];
        } else {
            if ($existingJob) {
                delete_uploaded_file($existingJob['company_logo']);
            }
            $logoPath = $uploadResult['path'];
        }
    } elseif (empty($errors) && $existingJob && isset($post['remove_logo'])) {
        delete_uploaded_file($existingJob['company_logo']);
        $logoPath = null;
    }

    $thumbnailPath = $existingJob['thumbnail'] ?? null;
    if (empty($errors)) {
        if ($existingJob && isset($post['remove_thumbnail'])) {
            delete_uploaded_file($existingJob['thumbnail']);
            $thumbnailPath = null;
        } else {
            $thumbRes = process_thumbnail_input(
                $form['thumbnail_source'],
                $files['thumbnail_file'] ?? [],
                $form['thumbnail_url']
            );
            if (!$thumbRes['success']) {
                $errors[] = $thumbRes['error'];
            } elseif ($thumbRes['has_new']) {
                if ($existingJob && $thumbRes['path'] !== $existingJob['thumbnail']) {
                    delete_uploaded_file($existingJob['thumbnail']);
                }
                $thumbnailPath = $thumbRes['path'];
            } elseif ($existingJob && $form['thumbnail_source'] === 'url' && $form['thumbnail_url'] === '' && $wasThumbUrl) {
                $thumbnailPath = null;
            }
        }
    }

    return [
        'errors' => $errors,
        'form'   => $form,
        'data'   => [
            'category_id'     => ($form['category_id'] !== '' && ctype_digit($form['category_id'])) ? (int) $form['category_id'] : null,
            'title'           => $form['title'],
            'company_name'    => $form['company_name'],
            'company_logo'    => $logoPath,
            'thumbnail'       => $thumbnailPath,
            'location'        => $form['location'],
            'job_type'        => $extraFields['job_type'],
            'salary_range'    => $extraFields['salary_range'],
            'target_audience' => $form['target_audience'],
            'description'     => $form['description'],
            'requirements'    => $form['requirements'],
            'skills'          => $extraFields['skills'],
            'benefits'        => $extraFields['benefits'],
            'company_info'    => $extraFields['company_info'],
            'apply_url'       => $form['apply_url'] !== '' ? $form['apply_url'] : null,
            'deadline'        => $form['deadline'],
        ],
    ];
}
