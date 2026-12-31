<?php
/**
 * Dashboard frame: side navigation, session countdown, and the page heading.
 * $page_title must be set by the page that includes this file.
 */
$siteName = setting('site_name', 'JUST Campus Hub');
$dashTitle = $page_title ?? 'Dashboard';
$dashCurrent = basename($_SERVER['SCRIPT_NAME'] ?? '');
$remaining = session_remaining();
$link = static function (string $file, string $label) use ($dashCurrent): void {
    $class = $dashCurrent === $file ? ' class="is-active"' : '';
    echo '<a' . $class . ' href="' . e(url('dashboard/' . $file)) . '">' . e($label) . '</a>';
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($dashTitle) ?> · <?= e($siteName) ?></title>
    <link rel="icon" href="<?= e(asset('assets/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700&family=Fraunces:opsz,wght@9..144,520;9..144,650&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
</head>
<body class="dash-body">
<div class="dash-shell">
    <aside class="dash-nav">
        <a class="brand brand-light" href="<?= e(url('index.php')) ?>">
            <span class="brand-mark" aria-hidden="true">J</span>
            <span><strong><?= e($siteName) ?></strong><small>Control panel</small></span>
        </a>
        <div class="dash-identity">
            <img class="avatar" src="<?= e(media_url((string) ($_SESSION['profile_picture'] ?? ''))) ?>" alt="">
            <div>
                <strong><?= e($_SESSION['full_name'] ?? '') ?></strong>
                <span><?= e($_SESSION['user_type'] ?? '') ?></span>
            </div>
        </div>
        <nav aria-label="Dashboard">
            <?php $link('index.php', 'Overview'); ?>
            <?php if (is_admin()) { $link('users.php', 'Users'); } ?>
            <?php if (can_manage()): ?>
                <?php $link('posts.php', 'News'); ?>
                <?php $link('events.php', 'Events'); ?>
                <?php $link('notices.php', 'Notices'); ?>
                <?php $link('categories.php', 'Categories'); ?>
                <?php $link('pages.php', 'Pages'); ?>
                <?php $link('messages.php', 'Messages'); ?>
                <?php $link('settings.php', 'Site text'); ?>
            <?php endif; ?>
            <?php $link('profile.php', 'My profile'); ?>
            <a href="<?= e(url('logout.php')) ?>">Log out</a>
        </nav>
    </aside>
    <div class="dash-main">
        <header class="dash-top">
            <div>
                <p class="eyebrow">Dashboard</p>
                <h1><?= e($dashTitle) ?></h1>
            </div>
            <p class="session-timer" id="session-timer" data-remaining="<?= (int) $remaining ?>" data-login="<?= e(url('login.php?expired=1')) ?>">
                Session <span>5:00</span>
            </p>
        </header>
        <div class="dash-content">
            <?= render_flash() ?>
