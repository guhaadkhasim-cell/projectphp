<?php
/**
 * News list. Optional search and category filters use prepared statements.
 */
require_once __DIR__ . '/includes/bootstrap.php';

$page_title = 'News';
$current_nav = 'news';
$search = trim($_GET['q'] ?? '');
$categoryId = (int) ($_GET['category'] ?? 0);
if (strlen($search) > 80) {
    $search = substr($search, 0, 80);
}

$categories = [];
$categoryResult = $conn->query('SELECT category_id, category_name FROM categories ORDER BY category_name');
while ($row = $categoryResult->fetch_assoc()) {
    $categories[] = $row;
}

$sql = "SELECT p.post_id, p.title, p.summary, p.image, p.created_at, c.category_name,
               u.first_name, u.last_name
        FROM posts p
        INNER JOIN categories c ON c.category_id = p.category_id
        INNER JOIN users u ON u.user_id = p.author_id
        WHERE p.post_status = 'Published'";
$like = '%' . $search . '%';
if ($search !== '') {
    $sql .= ' AND (p.title LIKE ? OR p.summary LIKE ? OR p.body LIKE ?)';
}
if ($categoryId > 0) {
    $sql .= ' AND p.category_id = ?';
}
$sql .= ' ORDER BY p.created_at DESC';

$stmt = $conn->prepare($sql);
if ($search !== '' && $categoryId > 0) {
    $stmt->bind_param('sssi', $like, $like, $like, $categoryId);
} elseif ($search !== '') {
    $stmt->bind_param('sss', $like, $like, $like);
} elseif ($categoryId > 0) {
    $stmt->bind_param('i', $categoryId);
}
$stmt->execute();
$posts = [];
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $posts[] = $row;
}
$stmt->close();

require __DIR__ . '/includes/header.php';
?>

<header class="page-intro">
    <p class="eyebrow">From the newsroom</p>
    <h1>News</h1>
    <p>Stories published by the campus desk. Editors add and retire them from the dashboard.</p>
</header>

<div class="chips" aria-label="Categories">
    <a class="chip<?= $categoryId === 0 ? ' is-active' : '' ?>" href="<?= e(url('news.php' . ($search !== '' ? '?q=' . rawurlencode($search) : ''))) ?>">All</a>
    <?php foreach ($categories as $category): ?>
        <?php
        $query = ['category' => (int) $category['category_id']];
        if ($search !== '') {
            $query['q'] = $search;
        }
        ?>
        <a class="chip<?= $categoryId === (int) $category['category_id'] ? ' is-active' : '' ?>" href="<?= e(url('news.php?' . http_build_query($query))) ?>">
            <?= e($category['category_name']) ?>
        </a>
    <?php endforeach; ?>
</div>

<?php if ($search !== ''): ?>
    <p class="hint">Results for “<?= e($search) ?>”.</p>
<?php endif; ?>

<?php if ($posts === []): ?>
    <p class="empty">Nothing matched this filter.</p>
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
                    <h2><a href="<?= e(url('post.php?id=' . (int) $post['post_id'])) ?>"><?= e($post['title']) ?></a></h2>
                    <p><?= e($post['summary']) ?></p>
                    <p class="byline"><?= e($post['first_name'] . ' ' . $post['last_name']) ?></p>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
