<?php
/**
 * Hapus Lowongan Kerja (POST + CSRF)
 * Website Portal Karir UAM
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';

requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/jobs/index.php');
}

require_csrf();

$jobId = (int) ($_POST['id'] ?? 0);
$stmt = $pdo->prepare('SELECT id, title, company_logo, thumbnail FROM jobs WHERE id = ? LIMIT 1');
$stmt->execute([$jobId]);
$job = $stmt->fetch();

if (!$job) {
    set_flash('warning', 'Lowongan tidak ditemukan.');
    redirect('admin/jobs/index.php');
}

delete_uploaded_file($job['company_logo']);
delete_uploaded_file($job['thumbnail']);

$delStmt = $pdo->prepare('DELETE FROM jobs WHERE id = ?');
$delStmt->execute([$jobId]);

set_flash('success', 'Lowongan "' . $job['title'] . '" berhasil dihapus.');
redirect('admin/jobs/index.php');
