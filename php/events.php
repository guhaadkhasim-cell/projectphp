<?php
/**
 * Public events and the full notice board, both read from the database.
 */
require_once __DIR__ . '/includes/bootstrap.php';

$page_title = 'Events';
$current_nav = 'events';

$events = [];
$eventResult = $conn->query(
    "SELECT title, location, event_date, description, event_status
     FROM events
     WHERE event_status = 'Upcoming'
     ORDER BY event_date ASC"
);
while ($row = $eventResult->fetch_assoc()) {
    $events[] = $row;
}

$notices = [];
$noticeResult = $conn->query(
    "SELECT n.title, n.body, n.created_at, u.first_name, u.last_name
     FROM notices n
     INNER JOIN users u ON u.user_id = n.author_id
     WHERE n.notice_status = 'Active'
     ORDER BY n.created_at DESC"
);
while ($row = $noticeResult->fetch_assoc()) {
    $notices[] = $row;
}

require __DIR__ . '/includes/header.php';
?>

<header class="page-intro">
    <p class="eyebrow">Calendar</p>
    <h1>Events</h1>
    <p>What is happening on campus. Cancelled events are hidden here and stay in the dashboard.</p>
</header>

<?php if ($events === []): ?>
    <p class="empty">No upcoming events.</p>
<?php else: ?>
    <div class="event-list">
        <?php foreach ($events as $event): ?>
            <article class="event-card">
                <time datetime="<?= e($event['event_date']) ?>">
                    <strong><?= e(format_date($event['event_date'], 'j M')) ?></strong>
                    <span><?= e(format_date($event['event_date'], 'g:i A')) ?></span>
                </time>
                <div>
                    <h2><?= e($event['title']) ?></h2>
                    <p class="byline"><?= e($event['location']) ?></p>
                    <p><?= nl2br(e($event['description'])) ?></p>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<section id="notices" class="notice-board">
    <header class="section-head">
        <h2>Notice board</h2>
    </header>
    <?php if ($notices === []): ?>
        <p class="empty">The notice board is clear.</p>
    <?php else: ?>
        <?php foreach ($notices as $notice): ?>
            <article class="notice-card">
                <h3><?= e($notice['title']) ?></h3>
                <p class="byline"><?= e(format_date($notice['created_at'])) ?> · <?= e($notice['first_name'] . ' ' . $notice['last_name']) ?></p>
                <p><?= nl2br(e($notice['body'])) ?></p>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
