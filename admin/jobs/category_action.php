<?php
/**
 * Endpoint AJAX Tambah & Edit Kategori Pekerjaan dari Form Loker
 * Website Portal Karir UAM
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';

requireAdmin();
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Metode tidak diizinkan.']);
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Token CSRF tidak valid. Muat ulang halaman dan coba lagi.']);
    exit;
}

$action = trim($_POST['action'] ?? '');
$name = trim($_POST['name'] ?? '');

if ($action === 'create') {
    $result = upsert_job_category($pdo, $name);
    echo json_encode($result);
    exit;
}

if ($action === 'update') {
    $catId = (int) ($_POST['id'] ?? 0);
    $result = rename_job_category($pdo, $catId, $name);
    echo json_encode($result);
    exit;
}

http_response_code(400);
echo json_encode(['success' => false, 'error' => 'Aksi tidak dikenali.']);
