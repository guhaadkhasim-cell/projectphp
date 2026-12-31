<?php
/**
 * News stories: insert, update, and delete.
 */
require_once __DIR__ . '/_init.php';
require_role(['Admin', 'Editor']);

$errors = [];
$old = [
    'title' => '',
    'summary' => '',
    'body' => '',
    'category_id' => '',
    'post_status' => 'Published',
];
$view = $_GET['action'] ?? 'list';
$editingId = (int) ($_GET['id'] ?? 0);
$currentImage = '';

$categories = [];
$categoryResult = $conn->query('SELECT category_id, category_name FROM categories ORDER BY category_name');
while ($row = $categoryResult->fetch_assoc()) {
    $categories[] = $row;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $formAction = $_POST['form_action'] ?? '';
    $editingId = (int) ($_POST['post_id'] ?? 0);

    if ($formAction === 'delete') {
        $stmt = $conn->prepare('SELECT image FROM posts WHERE post_id = ?');
        $stmt->bind_param('i', $editingId);
        $stmt->execute();
        $existing = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($existing) {
            $delete = $conn->prepare('DELETE FROM posts WHERE post_id = ?');
            $delete->bind_param('i', $editingId);
            $delete->execute();
            $delete->close();
            remove_upload($existing['image']);
            flash('success', 'The story was deleted.');
        } else {
            flash('error', 'That story no longer exists.');
        }
        redirect('dashboard/posts.php');
    }

    $old = [
        'title' => trim($_POST['title'] ?? ''),
        'summary' => trim($_POST['summary'] ?? ''),
        'body' => trim($_POST['body'] ?? ''),
        'category_id' => (string) (int) ($_POST['category_id'] ?? 0),
        'post_status' => $_POST['post_status'] ?? '',
    ];
    if ($old['title'] === '' || strlen($old['title']) > 180) {
        $errors['title'] = 'Enter a title of 180 characters or fewer.';
    }
    if ($old['summary'] === '' || strlen($old['summary']) > 300) {
        $errors['summary'] = 'Enter a summary of 300 characters or fewer.';
    }
    if ($old['body'] === '' || strlen($old['body']) > 20000) {
        $errors['body'] = 'Write the story, up to 20,000 characters.';
    }
    if (!in_array($old['post_status'], ['Published', 'Draft'], true)) {
        $errors['post_status'] = 'Choose Published or Draft.';
    }

    $categoryId = (int) $old['category_id'];
    $categoryOk = false;
    foreach ($categories as $category) {
        if ((int) $category['category_id'] === $categoryId) {
            $categoryOk = true;
        }
    }
    if (!$categoryOk) {
        $errors['category_id'] = 'Choose a category.';
    }

    if ($formAction === 'update') {
        $stmt = $conn->prepare('SELECT image FROM posts WHERE post_id = ?');
        $stmt->bind_param('i', $editingId);
        $stmt->execute();
        $existing = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$existing) {
            flash('error', 'That story no longer exists.');
            redirect('dashboard/posts.php');
        }
        $currentImage = $existing['image'];
    }

    $upload = ['ok' => true, 'path' => '', 'error' => ''];
    if ($errors === []) {
        $upload = store_upload($_FILES['image'] ?? [], 'posts');
        if (!$upload['ok']) {
            $errors['image'] = $upload['error'];
        }
    }

    if ($errors === []) {
        $image = $upload['path'] !== '' ? $upload['path'] : $currentImage;
        if ($formAction === 'create') {
            $authorId = (int) $_SESSION['user_id'];
            $stmt = $conn->prepare(
                'INSERT INTO posts (title, summary, body, category_id, author_id, image, post_status)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->bind_param('sssisss', $old['title'], $old['summary'], $old['body'], $categoryId, $authorId, $image, $old['post_status']);
        } else {
            $stmt = $conn->prepare(
                'UPDATE posts
                 SET title = ?, summary = ?, body = ?, category_id = ?, image = ?, post_status = ?
                 WHERE post_id = ?'
            );
            $stmt->bind_param('sssissi', $old['title'], $old['summary'], $old['body'], $categoryId, $image, $old['post_status'], $editingId);
        }
        $stmt->execute();
        $stmt->close();
        if ($upload['path'] !== '' && $currentImage !== '') {
            remove_upload($currentImage);
        }
        flash('success', $formAction === 'create' ? 'The story was added.' : 'The story was updated.');
        redirect('dashboard/posts.php');
    }

    $view = $formAction === 'update' ? 'edit' : 'create';
}

if ($view === 'edit' && $errors === [] && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $stmt = $conn->prepare('SELECT * FROM posts WHERE post_id = ?');
    $stmt->bind_param('i', $editingId);
    $stmt->execute();
    $existing = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$existing) {
        flash('error', 'That story no longer exists.');
        redirect('dashboard/posts.php');
    }
    $old = [
        'title' => $existing['title'],
        'summary' => $existing['summary'],
        'body' => $existing['body'],
        'category_id' => (string) $existing['category_id'],
        'post_status' => $existing['post_status'],
    ];
    $currentImage = $existing['image'];
}

if ($view === 'create' || $view === 'edit') {
    $page_title = $view === 'edit' ? 'Edit story' : 'Add story';
    require __DIR__ . '/layout_top.php';
    ?>
    <section class="panel">
        <?php if ($categories === []): ?>
            <div class="alert alert-error">Add a category before you add a story.</div>
        <?php endif; ?>
        <?php if ($errors !== []): ?>
            <div class="alert alert-error">Please fix the highlighted fields.</div>
        <?php endif; ?>
        <form method="post" action="<?= e(url('dashboard/posts.php')) ?>" enctype="multipart/form-data" data-validate novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="form_action" value="<?= $view === 'edit' ? 'update' : 'create' ?>">
            <input type="hidden" name="post_id" value="<?= (int) $editingId ?>">
            <div class="form-grid">
                <div class="field field-wide">
                    <label for="title">Title</label>
                    <input id="title" name="title" maxlength="180" data-rule="required" value="<?= e($old['title']) ?>">
                    <?= field_error($errors, 'title') ?>
                </div>
                <div class="field field-wide">
                    <label for="summary">Summary</label>
                    <textarea id="summary" name="summary" rows="3" maxlength="300" data-rule="required"><?= e($old['summary']) ?></textarea>
                    <?= field_error($errors, 'summary') ?>
                </div>
                <div class="field field-wide">
                    <label for="body">Story</label>
                    <textarea id="body" name="body" rows="10" data-rule="required"><?= e($old['body']) ?></textarea>
                    <?= field_error($errors, 'body') ?>
                </div>
                <div class="field">
                    <label for="category_id">Category</label>
                    <select id="category_id" name="category_id" data-rule="required">
                        <option value="">Choose</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= (int) $category['category_id'] ?>" <?= (string) $category['category_id'] === (string) $old['category_id'] ? 'selected' : '' ?>>
                                <?= e($category['category_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?= field_error($errors, 'category_id') ?>
                </div>
                <div class="field">
                    <label for="post_status">Status</label>
                    <select id="post_status" name="post_status">
                        <?php foreach (['Published', 'Draft'] as $status): ?>
                            <option value="<?= e($status) ?>" <?= $old['post_status'] === $status ? 'selected' : '' ?>><?= e($status) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= field_error($errors, 'post_status') ?>
                </div>
                <div class="field field-wide">
                    <label for="image">Image</label>
                    <?php if ($currentImage !== ''): ?>
                        <img class="story-thumb" src="<?= e(media_url($currentImage)) ?>" alt="">
                    <?php endif; ?>
                    <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/gif,image/webp">
                    <?= field_error($errors, 'image') ?>
                </div>
            </div>
            <div class="form-actions">
                <button class="btn" type="submit" <?= $categories === [] ? 'disabled' : '' ?>><?= $view === 'edit' ? 'Update' : 'Submit' ?></button>
                <button class="btn btn-ghost" type="reset">Reset</button>
                <a class="btn btn-ghost" href="<?= e(url('dashboard/posts.php')) ?>">Cancel</a>
            </div>
        </form>
    </section>
    <?php
    require __DIR__ . '/layout_bottom.php';
    exit;
}

$posts = [];
$postResult = $conn->query(
    "SELECT p.post_id, p.title, p.post_status, p.created_at, c.category_name
     FROM posts p
     INNER JOIN categories c ON c.category_id = p.category_id
     ORDER BY p.created_at DESC"
);
while ($row = $postResult->fetch_assoc()) {
    $posts[] = $row;
}

$page_title = 'News';
require __DIR__ . '/layout_top.php';
?>

<div class="section-head">
    <h2>All stories</h2>
    <a class="btn btn-small" href="<?= e(url('dashboard/posts.php?action=create')) ?>">Add story</a>
</div>
<div class="table-wrap">
    <table class="data">
        <thead>
            <tr><th>Title</th><th>Category</th><th>Status</th><th>Date</th><th></th></tr>
        </thead>
        <tbody>
            <?php if ($posts === []): ?>
                <tr><td colspan="5">No stories yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($posts as $post): ?>
                <tr>
                    <td><?= e($post['title']) ?></td>
                    <td><?= e($post['category_name']) ?></td>
                    <td><span class="badge"><?= e($post['post_status']) ?></span></td>
                    <td><?= e(format_date($post['created_at'])) ?></td>
                    <td class="row-actions">
                        <a href="<?= e(url('post.php?id=' . (int) $post['post_id'])) ?>">View</a>
                        <a href="<?= e(url('dashboard/posts.php?action=edit&id=' . (int) $post['post_id'])) ?>">Edit</a>
                        <form method="post" action="<?= e(url('dashboard/posts.php')) ?>" onsubmit="return confirm('Delete this story?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="form_action" value="delete">
                            <input type="hidden" name="post_id" value="<?= (int) $post['post_id'] ?>">
                            <button type="submit">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/layout_bottom.php'; ?>
