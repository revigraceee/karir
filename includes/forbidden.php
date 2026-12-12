<?php
/**
 * Halaman Error 403 Forbidden
 */
require_once __DIR__ . '/../config/helpers.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 Forbidden — Portal Karir UAM</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(base_url('assets/css/style.css')) ?>?v=<?= @filemtime(__DIR__ . '/../assets/css/style.css') ?: '1' ?>" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center justify-content-center min-vh-100">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card border-0 shadow-sm text-center p-4 p-md-5 rounded-4">
                    <div class="text-danger mb-3">
                        <i class="bi bi-shield-exclamation display-3"></i>
                    </div>
                    <h1 class="h3 fw-bold mb-2">403 Forbidden</h1>
                    <p class="text-muted mb-4">
                        Maaf, akun Anda tidak memiliki izin untuk mengakses halaman ini. Fitur ini hanya tersedia bagi <strong>Super Admin</strong>.
                    </p>
                    <div class="d-flex justify-content-center gap-2">
                        <a href="<?= e(base_url('admin/dashboard.php')) ?>" class="btn btn-uam">
                            <i class="bi bi-arrow-left me-1"></i> Kembali ke Dashboard
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
