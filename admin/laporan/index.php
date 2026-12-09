<?php
/**
 * Laporan Penjualan (Admin)
 */

require_once __DIR__ . '/../../includes/auth_check.php';
require_role('admin');

$pageTitle = 'Laporan Penjualan';
$pageTitleHeader = 'Laporan Penjualan';
$activeMenu = 'laporan';

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/laporan_view.php';
require_once __DIR__ . '/../../includes/footer.php';

