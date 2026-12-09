<?php
/**
 * Konfigurasi Database & Pengaturan Dasar Aplikasi PinkBook Store
 * Menggunakan PDO dengan Prepared Statement untuk keamanan SQL Injection.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Asia/Jakarta');

define('APP_NAME', 'PinkBook Store');
define('APP_TAGLINE', 'Temukan Buku Favoritmu di Sini');

define('DB_HOST', 'localhost');
define('DB_NAME', 'db_pinkbook');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

/**
 * Menghasilkan URL dasar aplikasi secara otomatis,
 * sehingga tetap berjalan baik di htdocs/pinkbook/ maupun root server.
 */
function base_url($path = '')
{
    static $baseUrl = null;

    if ($baseUrl === null) {
        $projectRoot = str_replace('\\', '/', realpath(__DIR__ . '/..'));
        $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'])) : '';

        $basePath = '';
        if ($docRoot !== '' && strpos($projectRoot, $docRoot) === 0) {
            $basePath = substr($projectRoot, strlen($docRoot));
        }

        $basePath = '/' . trim($basePath, '/');
        if ($basePath === '/') {
            $basePath = '';
        }

        // Encode spasi jika nama folder mengandung spasi
        $segments = array_map('rawurlencode', array_filter(explode('/', $basePath), 'strlen'));
        $encodedPath = empty($segments) ? '' : '/' . implode('/', $segments);

        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443);
        $scheme = $isHttps ? 'https' : 'http';
        $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';

        $baseUrl = $scheme . '://' . $host . $encodedPath;
    }

    $cleanPath = ltrim($path, '/');
    return $cleanPath === '' ? $baseUrl : $baseUrl . '/' . $cleanPath;
}

/**
 * Mendapatkan koneksi PDO ke database db_pinkbook.
 */
function getDB()
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    }

    return $pdo;
}

// Inisialisasi variabel global $pdo agar mudah diakses
try {
    $pdo = getDB();
    $dbConnectionError = null;
} catch (PDOException $e) {
    $pdo = null;
    $dbConnectionError = $e->getMessage();
}

