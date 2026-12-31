<?php
/**
 * Left sidebar. Notices and the next event are read from the database.
 */
global $conn;

$notices = [];
$noticeResult = $conn->query(
    "SELECT notice_id, title, created_at
     FROM notices
     WHERE notice_status = 'Active'
     ORDER BY created_at DESC
     LIMIT 4"
);
while ($row = $noticeResult->fetch_assoc()) {
    $notices[] = $row;
}

$nextEvent = $conn->query(
    "SELECT title, location, event_date
     FROM events
     WHERE event_status = 'Upcoming' AND event_date >= NOW()
     ORDER BY event_date ASC
     LIMIT 1"
)->fetch_assoc();
?>
<aside class="sidebar" aria-label="Sidebar">
    <section class="side-card side-account">
        <?php if (!empty($_SESSION['user_id'])): ?>
            <p class="eyebrow">Signed in</p>
            <h2><?= e($_SESSION['full_name'] ?? '') ?></h2>
            <p><?= e($_SESSION['user_type'] ?? '') ?> account</p>
            <a class="text-link" href="<?= e(url('dashboard/index.php')) ?>">Open the dashboard</a>
        <?php else: ?>
            <p class="eyebrow">Students and staff</p>
            <h2>Join the hub</h2>
            <p>Register to keep a profile, then sign in to the control panel.</p>
            <a class="btn btn-small" href="<?= e(url('register.php')) ?>">Create an account</a>
        <?php endif; ?>
    </section>

    <section class="side-card">
        <p class="eyebrow">Notice board</p>
        <h2>Latest notices</h2>
        <?php if ($notices === []): ?>
            <p>No active notices right now.</p>
        <?php else: ?>
            <ul class="side-list">
                <?php foreach ($notices as $notice): ?>
                    <li>
                        <a href="<?= e(url('events.php#notices')) ?>"><?= e($notice['title']) ?></a>
                        <time datetime="<?= e($notice['created_at']) ?>"><?= e(format_date($notice['created_at'])) ?></time>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="side-card">
        <p class="eyebrow">Coming up</p>
        <h2>Next event</h2>
        <?php if ($nextEvent): ?>
            <p class="event-title"><?= e($nextEvent['title']) ?></p>
            <p><?= e(format_date($nextEvent['event_date'], 'j M Y, g:i A')) ?></p>
            <p><?= e($nextEvent['location']) ?></p>
            <a class="text-link" href="<?= e(url('events.php')) ?>">All events</a>
        <?php else: ?>
            <p>No upcoming events are published.</p>
        <?php endif; ?>
    </section>
</aside>
