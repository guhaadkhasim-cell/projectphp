<?php
/**
 * Editable public pages such as About and Contact.
 * About and Contact can be updated, and they cannot be deleted.
 */
require_once __DIR__ . '/_init.php';
require_role(['Admin', 'Editor']);

$protected = ['about', 'contact'];
$errors = [];
$old = ['title' => '', 'content' => ''];
$view = $_GET['action'] ?? 'list';
$editingId = (int) ($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $formAction = $_POST['form_action'] ?? '';
    $editingId = (int) ($_POST['page_id'] ?? 0);

    if ($formAction === 'delete') {
        $stmt = $conn->prepare('SELECT slug FROM pages WHERE page_id = ?');
        $stmt->bind_param('i', $editingId);
        $stmt->execute();
        $existing = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$existing) {
            flash('error', 'That page no longer exists.');
        } elseif (in_array($existing['slug'], $protected, true)) {
            flash('error', 'About and Contact stay on the site. Edit them instead of deleting them.');
        } else {
            $delete = $conn->prepare('DELETE FROM pages WHERE page_id = ?');
            $delete->bind_param('i', $editingId);
            $delete->execute();
            $delete->close();
            flash('success', 'The page was deleted.');
        }
        redirect('dashboard/pages.php');
    }

    $old = [
        'title' => trim($_POST['title'] ?? ''),
        'content' => trim($_POST['content'] ?? ''),
    ];
    if ($old['title'] === '' || strlen($old['title']) > 150) {
        $errors['title'] = 'Enter a title of 150 characters or fewer.';
    }
    if ($old['content'] === '' || strlen($old['content']) > 20000) {
        $errors['content'] = 'Write the page, up to 20,000 characters.';
    }

    if ($errors === []) {
        if ($formAction === 'create') {
            $base = slugify($old['title']);
            $slug = $base;
            $number = 2;
            while (true) {
                $check = $conn->prepare('SELECT page_id FROM pages WHERE slug = ? LIMIT 1');
                $check->bind_param('s', $slug);
                $check->execute();
                $taken = (bool) $check->get_result()->fetch_assoc();
                $check->close();
                if (!$taken) {
                    break;
                }
                $slug = substr($base, 0, 50) . '-' . $number;
                $number++;
            }
            $stmt = $conn->prepare('INSERT INTO pages (slug, title, content) VALUES (?, ?, ?)');
            $stmt->bind_param('sss', $slug, $old['title'], $old['content']);
            $stmt->execute();
            $stmt->close();
            flash('success', 'The page was added.');
        } else {
            $check = $conn->prepare('SELECT page_id FROM pages WHERE page_id = ?');
            $check->bind_param('i', $editingId);
            $check->execute();
            $exists = (bool) $check->get_result()->fetch_assoc();
            $check->close();
            if (!$exists) {
                flash('error', 'That page no longer exists.');
                redirect('dashboard/pages.php');
            }
            $stmt = $conn->prepare('UPDATE pages SET title = ?, content = ? WHERE page_id = ?');
            $stmt->bind_param('ssi', $old['title'], $old['content'], $editingId);
            $stmt->execute();
            $stmt->close();
            flash('success', 'The page was updated.');
        }
        redirect('dashboard/pages.php');
    }
    $view = $formAction === 'update' ? 'edit' : 'create';
}

if ($view === 'edit' && $errors === [] && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $stmt = $conn->prepare('SELECT * FROM pages WHERE page_id = ?');
    $stmt->bind_param('i', $editingId);
    $stmt->execute();
    $existing = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$existing) {
        flash('error', 'That page no longer exists.');
        redirect('dashboard/pages.php');
    }
    $old = ['title' => $existing['title'], 'content' => $existing['content']];
}

if ($view === 'create' || $view === 'edit') {
    $page_title = $view === 'edit' ? 'Edit page' : 'Add page';
    require __DIR__ . '/layout_top.php';
    ?>
    <section class="panel">
        <?php if ($errors !== []): ?><div class="alert alert-error">Please fix the highlighted fields.</div><?php endif; ?>
        <form method="post" data-validate novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="form_action" value="<?= $view === 'edit' ? 'update' : 'create' ?>">
            <input type="hidden" name="page_id" value="<?= (int) $editingId ?>">
            <div class="form-grid">
                <div class="field field-wide">
                    <label for="title">Title</label>
                    <input id="title" name="title" maxlength="150" data-rule="required" value="<?= e($old['title']) ?>">
                    <?= field_error($errors, 'title') ?>
                </div>
                <div class="field field-wide">
                    <label for="content">Content</label>
                    <textarea id="content" name="content" rows="12" data-rule="required"><?= e($old['content']) ?></textarea>
                    <?= field_error($errors, 'content') ?>
                </div>
            </div>
            <div class="form-actions">
                <button class="btn" type="submit"><?= $view === 'edit' ? 'Update' : 'Submit' ?></button>
                <button class="btn btn-ghost" type="reset">Reset</button>
                <a class="btn btn-ghost" href="<?= e(url('dashboard/pages.php')) ?>">Cancel</a>
            </div>
        </form>
    </section>
    <?php
    require __DIR__ . '/layout_bottom.php';
    exit;
}

$pages = [];
$result = $conn->query('SELECT page_id, slug, title, updated_at FROM pages ORDER BY title');
while ($row = $result->fetch_assoc()) {
    $pages[] = $row;
}
$page_title = 'Pages';
require __DIR__ . '/layout_top.php';
?>
<div class="section-head">
    <h2>Public pages</h2>
    <a class="btn btn-small" href="<?= e(url('dashboard/pages.php?action=create')) ?>">Add page</a>
</div>
<div class="table-wrap">
    <table class="data">
        <thead><tr><th>Title</th><th>Address</th><th>Updated</th><th></th></tr></thead>
        <tbody>
            <?php foreach ($pages as $item): ?>
                <tr>
                    <td><?= e($item['title']) ?></td>
                    <td><?= e($item['slug']) ?></td>
                    <td><?= e(format_date($item['updated_at'])) ?></td>
                    <td class="row-actions">
                        <a href="<?= e(url('page.php?slug=' . rawurlencode($item['slug']))) ?>">View</a>
                        <a href="<?= e(url('dashboard/pages.php?action=edit&id=' . (int) $item['page_id'])) ?>">Edit</a>
                        <?php if (!in_array($item['slug'], $protected, true)): ?>
                            <form method="post" onsubmit="return confirm('Delete this page?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="form_action" value="delete">
                                <input type="hidden" name="page_id" value="<?= (int) $item['page_id'] ?>">
                                <button type="submit">Delete</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/layout_bottom.php'; ?>
