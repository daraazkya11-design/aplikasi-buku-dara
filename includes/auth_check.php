<?php
/**
 * Middleware Autentikasi & Otorisasi Berbasis Role
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/helpers.php';

/**
 * Memastikan pengguna sudah login dan memiliki status aktif.
 */
function require_login()
{
    if (empty($_SESSION['user']) || empty($_SESSION['user']['id_user'])) {
        set_flash('warning', 'Akses Ditolak', 'Silakan login terlebih dahulu untuk mengakses halaman ini.');
        redirect('auth/login.php');
    }
}

/**
 * Memastikan pengguna memiliki salah satu role yang diizinkan.
 *
 * @param string|array $allowedRoles
 */
function require_role($allowedRoles)
{
    require_login();

    $roles = is_array($allowedRoles) ? $allowedRoles : [$allowedRoles];
    $userRole = $_SESSION['user']['role'] ?? '';

    if (!in_array($userRole, $roles, true)) {
        set_flash('error', 'Akses Terbatas', 'Anda tidak memiliki izin untuk mengakses halaman tersebut.');
        if ($userRole === 'admin') {
            redirect('admin/dashboard.php');
        } elseif ($userRole === 'kasir') {
            redirect('kasir/dashboard.php');
        } else {
            redirect('auth/login.php');
        }
    }
}

/**
 * Mengambil data pengguna yang sedang login dari session.
 */
function current_user()
{
    return $_SESSION['user'] ?? null;
}

