<?php
/**
 * Dashboard home. Counts and the latest rows are selected from MySQL.
 * The tracking card shows the session and the cookies set at login.
 */
require_once __DIR__ . '/_init.php';

$page_title = 'Overview';

$counts = [
    'Users' => (int) $conn->query('SELECT COUNT(*) AS total FROM users')->fetch_assoc()['total'],
    'Stories' => (int) $conn->query('SELECT COUNT(*) AS total FROM posts')->fetch_assoc()['total'],
    'Events' => (int) $conn->query('SELECT COUNT(*) AS total FROM events')->fetch_assoc()['total'],
    'Notices' => (int) $conn->query('SELECT COUNT(*) AS total FROM notices')->fetch_assoc()['total'],
    'Messages' => (int) $conn->query('SELECT COUNT(*) AS total FROM messages WHERE is_read = 0')->fetch_assoc()['total'],
];

$recentPosts = [];
$postResult = $conn->query(
    "SELECT title, post_status, created_at FROM posts ORDER BY created_at DESC LIMIT 5"
);
while ($row = $postResult->fetch_assoc()) {
    $recentPosts[] = $row;
}

require __DIR__ . '/layout_top.php';
?>

<section class="stat-row">
    <?php foreach ($counts as $label => $total): ?>
        <article>
            <strong><?= $total ?></strong>
            <span><?= e($label === 'Messages' ? 'Unread messages' : $label) ?></span>
        </article>
    <?php endforeach; ?>
</section>

<div class="split">
    <section class="panel">
        <h2>Recent stories</h2>
        <?php if ($recentPosts === []): ?>
            <p class="empty">No stories yet.</p>
        <?php else: ?>
            <ul class="plain-list">
                <?php foreach ($recentPosts as $post): ?>
                    <li>
                        <span><?= e($post['title']) ?></span>
                        <span class="badge"><?= e($post['post_status']) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="panel">
        <h2>This sign-in</h2>
        <dl class="facts">
            <div><dt>Name</dt><dd><?= e($_SESSION['full_name'] ?? '') ?></dd></div>
            <div><dt>Username</dt><dd><?= e($_SESSION['username'] ?? '') ?></dd></div>
            <div><dt>Role</dt><dd><?= e($_SESSION['user_type'] ?? '') ?></dd></div>
            <div><dt>Signed in</dt><dd><?= e(date('g:i A', (int) ($_SESSION['login_time'] ?? time()))) ?></dd></div>
            <div><dt>Cookie just_user</dt><dd><?= e($_COOKIE['just_user'] ?? 'not set') ?></dd></div>
            <div><dt>Cookie just_role</dt><dd><?= e($_COOKIE['just_role'] ?? 'not set') ?></dd></div>
        </dl>
        <p class="hint">The session ends after 5 minutes without a page load. Logging out clears the session and those two cookies.</p>
    </section>
</div>

<?php require __DIR__ . '/layout_bottom.php'; ?>
