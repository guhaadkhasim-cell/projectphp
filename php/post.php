<?php
/**
 * One published story. Drafts stay hidden unless an editor is signed in.
 */
require_once __DIR__ . '/includes/bootstrap.php';

$id = (int) ($_GET['id'] ?? 0);
$sql = "SELECT p.*, c.category_name, u.first_name, u.last_name
        FROM posts p
        INNER JOIN categories c ON c.category_id = p.category_id
        INNER JOIN users u ON u.user_id = p.author_id
        WHERE p.post_id = ?";
if (!can_manage()) {
    $sql .= " AND p.post_status = 'Published'";
}

$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $id);
$stmt->execute();
$post = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$post) {
    http_response_code(404);
    $page_title = 'Story not found';
    $current_nav = 'news';
    require __DIR__ . '/includes/header.php';
    echo '<header class="page-intro"><h1>That story is not available</h1><p>It may be a draft, or the link is out of date.</p></header>';
    echo '<p><a class="text-link" href="' . e(url('news.php')) . '">Back to the news</a></p>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$page_title = $post['title'];
$current_nav = 'news';
require __DIR__ . '/includes/header.php';
?>

<article class="story">
    <p class="eyebrow"><?= e($post['category_name']) ?> · <?= e(format_date($post['created_at'])) ?></p>
    <h1><?= e($post['title']) ?></h1>
    <p class="byline"><?= e($post['first_name'] . ' ' . $post['last_name']) ?></p>
    <?php if ($post['post_status'] !== 'Published'): ?>
        <p class="badge badge-warn">Draft preview</p>
    <?php endif; ?>
    <?php if ($post['image'] !== ''): ?>
        <img class="story-image" src="<?= e(media_url($post['image'])) ?>" alt="">
    <?php endif; ?>
    <p class="lede"><?= e($post['summary']) ?></p>
    <div class="prose"><?= nl2br(e($post['body'])) ?></div>
</article>
<p><a class="text-link" href="<?= e(url('news.php')) ?>">Back to the news</a></p>

<?php require __DIR__ . '/includes/footer.php'; ?>
