<?php
/**
 * Public header: top bar, brand, and the include for the horizontal navigation.
 * After the header, the layout opens the left sidebar and the content area.
 */
$siteName = setting('site_name', 'JUST Campus Hub');
$documentTitle = $page_title ?? $siteName;
if ($documentTitle !== $siteName) {
    $documentTitle .= ' · ' . $siteName;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($documentTitle) ?></title>
    <meta name="description" content="<?= e(setting('tagline', 'Campus news, events, and notices')) ?>">
    <link rel="icon" href="<?= e(asset('assets/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700&family=Fraunces:opsz,wght@9..144,520;9..144,650&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
</head>
<body>
<a class="skip-link" href="#content">Skip to content</a>
<div class="page-wrap">
    <div class="topbar">
        <span>Jamhuriya University of Science &amp; Technology</span>
        <span>Faculty of Computer Science &amp; IT</span>
    </div>
    <header class="site-header">
        <a class="brand" href="<?= e(url('index.php')) ?>">
            <span class="brand-mark" aria-hidden="true">J</span>
            <span>
                <strong><?= e($siteName) ?></strong>
                <small><?= e(setting('tagline')) ?></small>
            </span>
        </a>
        <div class="header-account">
            <?php if (!empty($_SESSION['user_id'])): ?>
                <a class="btn btn-small" href="<?= e(url('dashboard/index.php')) ?>">Dashboard</a>
                <a class="btn btn-small btn-ghost" href="<?= e(url('logout.php')) ?>">Log out</a>
            <?php else: ?>
                <a class="btn btn-small btn-ghost" href="<?= e(url('login.php')) ?>">Sign in</a>
                <a class="btn btn-small" href="<?= e(url('register.php')) ?>">Register</a>
            <?php endif; ?>
        </div>
    </header>
    <?php require __DIR__ . '/nav.php'; ?>
    <div class="layout">
        <?php require __DIR__ . '/sidebar.php'; ?>
        <main id="content" class="content">
            <?= render_flash() ?>
