<?php
/**
 * News categories: insert, update, and delete.
 * A category that still has stories cannot be deleted.
 */
require_once __DIR__ . '/_init.php';
require_role(['Admin', 'Editor']);

$errors = [];
$old = ['category_name' => '', 'description' => ''];
$view = $_GET['action'] ?? 'list';
$editingId = (int) ($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $formAction = $_POST['form_action'] ?? '';
    $editingId = (int) ($_POST['category_id'] ?? 0);

    if ($formAction === 'delete') {
        $countStmt = $conn->prepare('SELECT COUNT(*) AS total FROM posts WHERE category_id = ?');
        $countStmt->bind_param('i', $editingId);
        $countStmt->execute();
        $total = (int) $countStmt->get_result()->fetch_assoc()['total'];
        $countStmt->close();
        if ($total > 0) {
            flash('error', 'Move or delete the stories in this category first.');
        } else {
            $stmt = $conn->prepare('DELETE FROM categories WHERE category_id = ?');
            $stmt->bind_param('i', $editingId);
            $stmt->execute();
            $deleted = $stmt->affected_rows > 0;
            $stmt->close();
            flash($deleted ? 'success' : 'error', $deleted ? 'The category was deleted.' : 'That category no longer exists.');
        }
        redirect('dashboard/categories.php');
    }

    $old = [
        'category_name' => trim($_POST['category_name'] ?? ''),
        'description' => trim($_POST['description'] ?? ''),
    ];
    if ($old['category_name'] === '' || strlen($old['category_name']) > 80) {
        $errors['category_name'] = 'Enter a name of 80 characters or fewer.';
    }
    if (strlen($old['description']) > 255) {
        $errors['description'] = 'Keep the description under 255 characters.';
    }
    if ($errors === []) {
        $except = $formAction === 'update' ? $editingId : 0;
        $check = $conn->prepare('SELECT category_id FROM categories WHERE category_name = ? AND category_id <> ? LIMIT 1');
        $check->bind_param('si', $old['category_name'], $except);
        $check->execute();
        if ($check->get_result()->fetch_assoc()) {
            $errors['category_name'] = 'That category already exists.';
        }
        $check->close();
    }

    if ($errors === []) {
        if ($formAction === 'create') {
            $stmt = $conn->prepare('INSERT INTO categories (category_name, description) VALUES (?, ?)');
            $stmt->bind_param('ss', $old['category_name'], $old['description']);
        } else {
            $stmt = $conn->prepare('UPDATE categories SET category_name = ?, description = ? WHERE category_id = ?');
            $stmt->bind_param('ssi', $old['category_name'], $old['description'], $editingId);
        }
        $stmt->execute();
        $changed = $formAction === 'create' || $stmt->affected_rows >= 0;
        $stmt->close();
        if ($formAction === 'update' && $changed) {
            $still = $conn->prepare('SELECT category_id FROM categories WHERE category_id = ?');
            $still->bind_param('i', $editingId);
            $still->execute();
            $exists = (bool) $still->get_result()->fetch_assoc();
            $still->close();
            if (!$exists) {
                flash('error', 'That category no longer exists.');
                redirect('dashboard/categories.php');
            }
        }
        flash('success', $formAction === 'create' ? 'The category was added.' : 'The category was updated.');
        redirect('dashboard/categories.php');
    }
    $view = $formAction === 'update' ? 'edit' : 'create';
}

if ($view === 'edit' && $errors === [] && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $stmt = $conn->prepare('SELECT * FROM categories WHERE category_id = ?');
    $stmt->bind_param('i', $editingId);
    $stmt->execute();
    $existing = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$existing) {
        flash('error', 'That category no longer exists.');
        redirect('dashboard/categories.php');
    }
    $old = ['category_name' => $existing['category_name'], 'description' => $existing['description']];
}

if ($view === 'create' || $view === 'edit') {
    $page_title = $view === 'edit' ? 'Edit category' : 'Add category';
    require __DIR__ . '/layout_top.php';
    ?>
    <section class="panel">
        <?php if ($errors !== []): ?><div class="alert alert-error">Please fix the highlighted fields.</div><?php endif; ?>
        <form method="post" data-validate novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="form_action" value="<?= $view === 'edit' ? 'update' : 'create' ?>">
            <input type="hidden" name="category_id" value="<?= (int) $editingId ?>">
            <div class="form-grid">
                <div class="field">
                    <label for="category_name">Name</label>
                    <input id="category_name" name="category_name" maxlength="80" data-rule="required" value="<?= e($old['category_name']) ?>">
                    <?= field_error($errors, 'category_name') ?>
                </div>
                <div class="field field-wide">
                    <label for="description">Description</label>
                    <input id="description" name="description" maxlength="255" value="<?= e($old['description']) ?>">
                    <?= field_error($errors, 'description') ?>
                </div>
            </div>
            <div class="form-actions">
                <button class="btn" type="submit"><?= $view === 'edit' ? 'Update' : 'Submit' ?></button>
                <button class="btn btn-ghost" type="reset">Reset</button>
                <a class="btn btn-ghost" href="<?= e(url('dashboard/categories.php')) ?>">Cancel</a>
            </div>
        </form>
    </section>
    <?php
    require __DIR__ . '/layout_bottom.php';
    exit;
}

$categories = [];
$result = $conn->query(
    'SELECT c.category_id, c.category_name, c.description, COUNT(p.post_id) AS stories
     FROM categories c
     LEFT JOIN posts p ON p.category_id = c.category_id
     GROUP BY c.category_id, c.category_name, c.description
     ORDER BY c.category_name'
);
while ($row = $result->fetch_assoc()) {
    $categories[] = $row;
}
$page_title = 'Categories';
require __DIR__ . '/layout_top.php';
?>
<div class="section-head">
    <h2>Categories</h2>
    <a class="btn btn-small" href="<?= e(url('dashboard/categories.php?action=create')) ?>">Add category</a>
</div>
<div class="table-wrap">
    <table class="data">
        <thead><tr><th>Name</th><th>Description</th><th>Stories</th><th></th></tr></thead>
        <tbody>
            <?php if ($categories === []): ?><tr><td colspan="4">No categories yet.</td></tr><?php endif; ?>
            <?php foreach ($categories as $category): ?>
                <tr>
                    <td><?= e($category['category_name']) ?></td>
                    <td><?= e($category['description']) ?></td>
                    <td><?= (int) $category['stories'] ?></td>
                    <td class="row-actions">
                        <a href="<?= e(url('dashboard/categories.php?action=edit&id=' . (int) $category['category_id'])) ?>">Edit</a>
                        <form method="post" onsubmit="return confirm('Delete this category?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="form_action" value="delete">
                            <input type="hidden" name="category_id" value="<?= (int) $category['category_id'] ?>">
                            <button type="submit">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/layout_bottom.php'; ?>
