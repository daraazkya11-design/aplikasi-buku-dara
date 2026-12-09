<?php
/**
 * Dashboard Kasir PinkBook Store
 */

require_once __DIR__ . '/../includes/auth_check.php';
require_role('kasir');

$pageTitle = 'Dashboard Kasir';
$pageTitleHeader = 'Dashboard Kasir';
$activeMenu = 'dashboard';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/dashboard_view.php';
require_once __DIR__ . '/../includes/footer.php';

