<?php
/**
 * Dashboard Admin PinkBook Store
 */

require_once __DIR__ . '/../includes/auth_check.php';
require_role('admin');

$pageTitle = 'Dashboard Admin';
$pageTitleHeader = 'Dashboard Admin';
$activeMenu = 'dashboard';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/dashboard_view.php';
require_once __DIR__ . '/../includes/footer.php';

