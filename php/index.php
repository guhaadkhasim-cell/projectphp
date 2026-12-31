<?php
/**
 * Home page for public visitors.
 * Header, horizontal navigation, left sidebar, content, and footer
 * are assembled from the include files. The words on the page come from MySQL.
 */
require_once __DIR__ . '/includes/bootstrap.php';

$page_title = setting('site_name', 'JUST Campus Hub');
$current_nav = 'home';

$postCount = (int) $conn->query("SELECT COUNT(*) AS total FROM posts WHERE post_status = 'Published'")->fetch_assoc()['total'];
$eventCount = (int) $conn->query("SELECT COUNT(*) AS total FROM events WHERE event_status = 'Upcoming'")->fetch_assoc()['total'];
$noticeCount = (int) $conn->query("SELECT COUNT(*) AS total FROM notices WHERE notice_status = 'Active'")->fetch_assoc()['total'];

$posts = [];
$postResult = $conn->query(
    "SELECT p.post_id, p.title, p.summary, p.image, p.created_at, c.category_name,
            u.first_name, u.last_name
     FROM posts p
     INNER JOIN categories c ON c.category_id = p.category_id
     INNER JOIN users u ON u.user_id = p.author_id
     WHERE p.post_status = 'Published'
     ORDER BY p.created_at DESC
     LIMIT 4"
);
while ($row = $postResult->fetch_assoc()) {
    $posts[] = $row;
}

require __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <p class="eyebrow">Campus desk</p>
    <h1><?= e(setting('welcome_title')) ?></h1>
    <p class="lede"><?= e(setting('welcome_text')) ?></p>
    <div class="hero-actions">
        <a class="btn" href="<?= e(url('news.php')) ?>">Read the news</a>
        <a class="btn btn-gold" href="<?= e(url('events.php')) ?>">See events</a>
    </div>
</section>

<section class="stat-row" aria-label="Site totals">
    <article><strong><?= $postCount ?></strong><span>Published stories</span></article>
    <article><strong><?= $eventCount ?></strong><span>Upcoming events</span></article>
    <article><strong><?= $noticeCount ?></strong><span>Active notices</span></article>
</section>

<section class="section-head">
    <h2>Latest news</h2>
    <a class="text-link" href="<?= e(url('news.php')) ?>">All stories</a>
</section>

<?php if ($posts === []): ?>
    <p class="empty">No stories have been published yet.</p>
<?php else: ?>
    <div class="post-list">
        <?php foreach ($posts as $post): ?>
            <article class="post-card">
                <?php if ($post['image'] !== ''): ?>
                    <img src="<?= e(media_url($post['image'])) ?>" alt="">
                <?php else: ?>
                    <div class="thumb-fallback" aria-hidden="true"><?= e(strtoupper(substr($post['category_name'], 0, 1))) ?></div>
                <?php endif; ?>
                <div>
                    <p class="eyebrow"><?= e($post['category_name']) ?> · <?= e(format_date($post['created_at'])) ?></p>
                    <h3><a href="<?= e(url('post.php?id=' . (int) $post['post_id'])) ?>"><?= e($post['title']) ?></a></h3>
                    <p><?= e($post['summary']) ?></p>
                    <p class="byline"><?= e($post['first_name'] . ' ' . $post['last_name']) ?></p>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
