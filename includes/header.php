<?php
/**
 * Header HTML Umum Aplikasi PinkBook Store
 */
$pageTitle = isset($pageTitle) ? $pageTitle . ' - ' . APP_NAME : APP_NAME . ' - ' . APP_TAGLINE;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(base_url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body>
<?php if (empty($isStandalonePage)): ?>
<div class="app-shell">
    <?php require __DIR__ . '/sidebar.php'; ?>
    <div id="sidebarBackdrop" class="sidebar-backdrop"></div>
    <div class="app-main">
        <?php require __DIR__ . '/navbar.php'; ?>
        <main class="p-3 p-md-4 flex-grow-1">
            <?php
            $inlineFlash = get_flash();
            if ($inlineFlash) {
                $_SESSION['_render_swal_flash'] = $inlineFlash;
                $alertMap = [
                    'success' => 'alert-success',
                    'error'   => 'alert-danger',
                    'warning' => 'alert-warning',
                    'info'    => 'alert-info',
                ];
                $alertClass = $alertMap[$inlineFlash['type']] ?? 'alert-info';
                ?>
                <div class="alert <?= e($alertClass) ?> alert-dismissible fade show rounded-4 shadow-sm no-print" role="alert">
                    <strong><?= e($inlineFlash['title']) ?>:</strong> <?= e($inlineFlash['message']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php } ?>
<?php endif; ?>

