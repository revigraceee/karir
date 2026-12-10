<?php
/**
 * Middleware Autentikasi & Role-Based Access Control (RBAC)
 * Website Portal Karir UAM
 */

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/helpers.php';

/**
 * Mengambil data user yang sedang login dari database agar status aktif & verifikasi selalu akurat.
 */
function current_user(?PDO $pdo = null): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }

    if ($pdo === null) {
        global $pdo;
    }

    static $cachedUser = false;
    if ($cachedUser !== false) {
        return $cachedUser;
    }

    $stmt = $pdo->prepare('SELECT id, name, email, role, user_category, nim, prodi, graduation_year, is_verified, is_active FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user || (int) $user['is_active'] !== 1) {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        $cachedUser = null;
        return null;
    }

    $_SESSION['user_role'] = $user['role'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['is_verified'] = (int) $user['is_verified'];

    $cachedUser = $user;
    return $user;
}

/**
 * Memeriksa apakah pengguna sudah login.
 */
function is_logged_in(): bool
{
    return current_user() !== null;
}

/**
 * Memastikan pengguna biasa sudah login (untuk area user/).
 */
function requireLogin(): array
{
    $user = current_user();
    if (!$user) {
        set_flash('warning', 'Silakan login terlebih dahulu untuk mengakses halaman ini.');
        redirect('login.php');
    }

    if (in_array($user['role'], ['admin', 'superadmin'], true)) {
        redirect('admin/dashboard.php');
    }

    return $user;
}

/**
 * Memastikan pengguna biasa telah terverifikasi sebelum memakai fitur penuh (mis. bookmark).
 */
function requireVerifiedUser(): array
{
    $user = requireLogin();
    if ((int) $user['is_verified'] !== 1) {
        set_flash('warning', 'Akun Anda belum terverifikasi. Selesaikan verifikasi akun terlebih dahulu untuk menggunakan fitur ini.');
        redirect('user/profile.php');
    }
    return $user;
}

/**
 * Memastikan yang mengakses area admin adalah role 'admin' atau 'superadmin'.
 */
function requireAdmin(): array
{
    $user = current_user();
    if (!$user || !in_array($user['role'], ['admin', 'superadmin'], true)) {
        set_flash('warning', 'Silakan login melalui portal pengelola untuk mengakses halaman admin.');
        redirect('admin/login.php');
    }

    return $user;
}

/**
 * Memastikan hanya 'superadmin' yang dapat mengakses halaman manajemen user & website.
 */
function requireSuperAdmin(): array
{
    $user = requireAdmin();

    if ($user['role'] !== 'superadmin') {
        http_response_code(403);
        $pageTitle = '403 Forbidden - Akses Ditolak';
        include __DIR__ . '/../includes/forbidden.php';
        exit;
    }

    return $user;
}
