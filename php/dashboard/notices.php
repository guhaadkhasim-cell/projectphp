<?php
/**
 * Notice board: insert, update, and delete.
 * Hidden notices stay out of the public sidebar.
 */
require_once __DIR__ . '/_init.php';
require_role(['Admin', 'Editor']);

$errors = [];
$old = ['title' => '', 'body' => '', 'notice_status' => 'Active'];
$view = $_GET['action'] ?? 'list';
$editingId = (int) ($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $formAction = $_POST['form_action'] ?? '';
    $editingId = (int) ($_POST['notice_id'] ?? 0);

    if ($formAction === 'delete') {
        $stmt = $conn->prepare('DELETE FROM notices WHERE notice_id = ?');
        $stmt->bind_param('i', $editingId);
        $stmt->execute();
        $deleted = $stmt->affected_rows > 0;
        $stmt->close();
        flash($deleted ? 'success' : 'error', $deleted ? 'The notice was deleted.' : 'That notice no longer exists.');
        redirect('dashboard/notices.php');
    }

    $old = [
        'title' => trim($_POST['title'] ?? ''),
        'body' => trim($_POST['body'] ?? ''),
        'notice_status' => $_POST['notice_status'] ?? '',
    ];
    if ($old['title'] === '' || strlen($old['title']) > 180) {
        $errors['title'] = 'Enter a title of 180 characters or fewer.';
    }
    if ($old['body'] === '' || strlen($old['body']) > 5000) {
        $errors['body'] = 'Write the notice, up to 5,000 characters.';
    }
    if (!in_array($old['notice_status'], ['Active', 'Hidden'], true)) {
        $errors['notice_status'] = 'Choose a status.';
    }

    if ($formAction === 'update') {
        $check = $conn->prepare('SELECT notice_id FROM notices WHERE notice_id = ?');
        $check->bind_param('i', $editingId);
        $check->execute();
        $exists = (bool) $check->get_result()->fetch_assoc();
        $check->close();
        if (!$exists) {
            flash('error', 'That notice no longer exists.');
            redirect('dashboard/notices.php');
        }
    }

    if ($errors === []) {
        if ($formAction === 'create') {
            $authorId = (int) $_SESSION['user_id'];
            $stmt = $conn->prepare(
                'INSERT INTO notices (title, body, author_id, notice_status) VALUES (?, ?, ?, ?)'
            );
            $stmt->bind_param('ssis', $old['title'], $old['body'], $authorId, $old['notice_status']);
        } else {
            $stmt = $conn->prepare(
                'UPDATE notices SET title = ?, body = ?, notice_status = ? WHERE notice_id = ?'
            );
            $stmt->bind_param('sssi', $old['title'], $old['body'], $old['notice_status'], $editingId);
        }
        $stmt->execute();
        $stmt->close();
        flash('success', $formAction === 'create' ? 'The notice was added.' : 'The notice was updated.');
        redirect('dashboard/notices.php');
    }
    $view = $formAction === 'update' ? 'edit' : 'create';
}

if ($view === 'edit' && $errors === [] && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $stmt = $conn->prepare('SELECT * FROM notices WHERE notice_id = ?');
    $stmt->bind_param('i', $editingId);
    $stmt->execute();
    $existing = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$existing) {
        flash('error', 'That notice no longer exists.');
        redirect('dashboard/notices.php');
    }
    $old = [
        'title' => $existing['title'],
        'body' => $existing['body'],
        'notice_status' => $existing['notice_status'],
    ];
}

if ($view === 'create' || $view === 'edit') {
    $page_title = $view === 'edit' ? 'Edit notice' : 'Add notice';
    require __DIR__ . '/layout_top.php';
    ?>
    <section class="panel">
        <?php if ($errors !== []): ?><div class="alert alert-error">Please fix the highlighted fields.</div><?php endif; ?>
        <form method="post" action="<?= e(url('dashboard/notices.php')) ?>" data-validate novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="form_action" value="<?= $view === 'edit' ? 'update' : 'create' ?>">
            <input type="hidden" name="notice_id" value="<?= (int) $editingId ?>">
            <div class="form-grid">
                <div class="field field-wide">
                    <label for="title">Title</label>
                    <input id="title" name="title" maxlength="180" data-rule="required" value="<?= e($old['title']) ?>">
                    <?= field_error($errors, 'title') ?>
                </div>
                <div class="field">
                    <label for="notice_status">Status</label>
                    <select id="notice_status" name="notice_status">
                        <?php foreach (['Active', 'Hidden'] as $status): ?>
                            <option <?= $old['notice_status'] === $status ? 'selected' : '' ?>><?= e($status) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field field-wide">
                    <label for="body">Notice</label>
                    <textarea id="body" name="body" rows="6" data-rule="required"><?= e($old['body']) ?></textarea>
                    <?= field_error($errors, 'body') ?>
                </div>
            </div>
            <div class="form-actions">
                <button class="btn" type="submit"><?= $view === 'edit' ? 'Update' : 'Submit' ?></button>
                <button class="btn btn-ghost" type="reset">Reset</button>
                <a class="btn btn-ghost" href="<?= e(url('dashboard/notices.php')) ?>">Cancel</a>
            </div>
        </form>
    </section>
    <?php
    require __DIR__ . '/layout_bottom.php';
    exit;
}

$notices = [];
$result = $conn->query(
    "SELECT n.notice_id, n.title, n.notice_status, n.created_at, u.first_name, u.last_name
     FROM notices n INNER JOIN users u ON u.user_id = n.author_id
     ORDER BY n.created_at DESC"
);
while ($row = $result->fetch_assoc()) {
    $notices[] = $row;
}
$page_title = 'Notices';
require __DIR__ . '/layout_top.php';
?>
<div class="section-head">
    <h2>Notice board</h2>
    <a class="btn btn-small" href="<?= e(url('dashboard/notices.php?action=create')) ?>">Add notice</a>
</div>
<div class="table-wrap">
    <table class="data">
        <thead><tr><th>Title</th><th>Author</th><th>Status</th><th>Date</th><th></th></tr></thead>
        <tbody>
            <?php if ($notices === []): ?><tr><td colspan="5">No notices yet.</td></tr><?php endif; ?>
            <?php foreach ($notices as $notice): ?>
                <tr>
                    <td><?= e($notice['title']) ?></td>
                    <td><?= e($notice['first_name'] . ' ' . $notice['last_name']) ?></td>
                    <td><span class="badge"><?= e($notice['notice_status']) ?></span></td>
                    <td><?= e(format_date($notice['created_at'])) ?></td>
                    <td class="row-actions">
                        <a href="<?= e(url('dashboard/notices.php?action=edit&id=' . (int) $notice['notice_id'])) ?>">Edit</a>
                        <form method="post" onsubmit="return confirm('Delete this notice?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="form_action" value="delete">
                            <input type="hidden" name="notice_id" value="<?= (int) $notice['notice_id'] ?>">
                            <button type="submit">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/layout_bottom.php'; ?>
