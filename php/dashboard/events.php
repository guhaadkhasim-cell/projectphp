<?php
/**
 * Events: insert, update, and delete.
 */
require_once __DIR__ . '/_init.php';
require_role(['Admin', 'Editor']);

$errors = [];
$old = ['title' => '', 'location' => '', 'event_date' => '', 'description' => '', 'event_status' => 'Upcoming'];
$view = $_GET['action'] ?? 'list';
$editingId = (int) ($_GET['id'] ?? 0);

$normalizeDate = static function (string $value): ?string {
    $value = str_replace('T', ' ', trim($value));
    if (strlen($value) === 16) {
        $value .= ':00';
    }
    $timestamp = strtotime($value);
    if ($timestamp === false) {
        return null;
    }
    return date('Y-m-d H:i:s', $timestamp);
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $formAction = $_POST['form_action'] ?? '';
    $editingId = (int) ($_POST['event_id'] ?? 0);

    if ($formAction === 'delete') {
        $stmt = $conn->prepare('DELETE FROM events WHERE event_id = ?');
        $stmt->bind_param('i', $editingId);
        $stmt->execute();
        $deleted = $stmt->affected_rows > 0;
        $stmt->close();
        flash($deleted ? 'success' : 'error', $deleted ? 'The event was deleted.' : 'That event no longer exists.');
        redirect('dashboard/events.php');
    }

    $storedDate = $normalizeDate($_POST['event_date'] ?? '');
    $old = [
        'title' => trim($_POST['title'] ?? ''),
        'location' => trim($_POST['location'] ?? ''),
        'event_date' => trim($_POST['event_date'] ?? ''),
        'description' => trim($_POST['description'] ?? ''),
        'event_status' => $_POST['event_status'] ?? '',
    ];
    if ($old['title'] === '' || strlen($old['title']) > 180) {
        $errors['title'] = 'Enter a title of 180 characters or fewer.';
    }
    if ($old['location'] === '' || strlen($old['location']) > 150) {
        $errors['location'] = 'Enter a location of 150 characters or fewer.';
    }
    if ($storedDate === null) {
        $errors['event_date'] = 'Choose a valid date and time.';
    }
    if ($old['description'] === '' || strlen($old['description']) > 5000) {
        $errors['description'] = 'Describe the event, up to 5,000 characters.';
    }
    if (!in_array($old['event_status'], ['Upcoming', 'Cancelled'], true)) {
        $errors['event_status'] = 'Choose a status.';
    }

    if ($formAction === 'update') {
        $check = $conn->prepare('SELECT event_id FROM events WHERE event_id = ?');
        $check->bind_param('i', $editingId);
        $check->execute();
        $exists = (bool) $check->get_result()->fetch_assoc();
        $check->close();
        if (!$exists) {
            flash('error', 'That event no longer exists.');
            redirect('dashboard/events.php');
        }
    }

    if ($errors === []) {
        if ($formAction === 'create') {
            $stmt = $conn->prepare(
                'INSERT INTO events (title, location, event_date, description, event_status) VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->bind_param('sssss', $old['title'], $old['location'], $storedDate, $old['description'], $old['event_status']);
        } else {
            $stmt = $conn->prepare(
                'UPDATE events SET title = ?, location = ?, event_date = ?, description = ?, event_status = ? WHERE event_id = ?'
            );
            $stmt->bind_param('sssssi', $old['title'], $old['location'], $storedDate, $old['description'], $old['event_status'], $editingId);
        }
        $stmt->execute();
        $stmt->close();
        flash('success', $formAction === 'create' ? 'The event was added.' : 'The event was updated.');
        redirect('dashboard/events.php');
    }
    $view = $formAction === 'update' ? 'edit' : 'create';
}

if ($view === 'edit' && $errors === [] && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $stmt = $conn->prepare('SELECT * FROM events WHERE event_id = ?');
    $stmt->bind_param('i', $editingId);
    $stmt->execute();
    $existing = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$existing) {
        flash('error', 'That event no longer exists.');
        redirect('dashboard/events.php');
    }
    $old = [
        'title' => $existing['title'],
        'location' => $existing['location'],
        'event_date' => date('Y-m-d\TH:i', strtotime($existing['event_date'])),
        'description' => $existing['description'],
        'event_status' => $existing['event_status'],
    ];
}

if ($view === 'create' || $view === 'edit') {
    $page_title = $view === 'edit' ? 'Edit event' : 'Add event';
    require __DIR__ . '/layout_top.php';
    ?>
    <section class="panel">
        <?php if ($errors !== []): ?><div class="alert alert-error">Please fix the highlighted fields.</div><?php endif; ?>
        <form method="post" action="<?= e(url('dashboard/events.php')) ?>" data-validate novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="form_action" value="<?= $view === 'edit' ? 'update' : 'create' ?>">
            <input type="hidden" name="event_id" value="<?= (int) $editingId ?>">
            <div class="form-grid">
                <div class="field field-wide">
                    <label for="title">Title</label>
                    <input id="title" name="title" maxlength="180" data-rule="required" value="<?= e($old['title']) ?>">
                    <?= field_error($errors, 'title') ?>
                </div>
                <div class="field">
                    <label for="location">Location</label>
                    <input id="location" name="location" maxlength="150" data-rule="required" value="<?= e($old['location']) ?>">
                    <?= field_error($errors, 'location') ?>
                </div>
                <div class="field">
                    <label for="event_date">Date and time</label>
                    <input id="event_date" name="event_date" type="datetime-local" data-rule="required" value="<?= e($old['event_date']) ?>">
                    <?= field_error($errors, 'event_date') ?>
                </div>
                <div class="field">
                    <label for="event_status">Status</label>
                    <select id="event_status" name="event_status">
                        <?php foreach (['Upcoming', 'Cancelled'] as $status): ?>
                            <option <?= $old['event_status'] === $status ? 'selected' : '' ?>><?= e($status) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field field-wide">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" rows="6" data-rule="required"><?= e($old['description']) ?></textarea>
                    <?= field_error($errors, 'description') ?>
                </div>
            </div>
            <div class="form-actions">
                <button class="btn" type="submit"><?= $view === 'edit' ? 'Update' : 'Submit' ?></button>
                <button class="btn btn-ghost" type="reset">Reset</button>
                <a class="btn btn-ghost" href="<?= e(url('dashboard/events.php')) ?>">Cancel</a>
            </div>
        </form>
    </section>
    <?php
    require __DIR__ . '/layout_bottom.php';
    exit;
}

$events = [];
$eventResult = $conn->query('SELECT event_id, title, location, event_date, event_status FROM events ORDER BY event_date ASC');
while ($row = $eventResult->fetch_assoc()) {
    $events[] = $row;
}
$page_title = 'Events';
require __DIR__ . '/layout_top.php';
?>
<div class="section-head">
    <h2>All events</h2>
    <a class="btn btn-small" href="<?= e(url('dashboard/events.php?action=create')) ?>">Add event</a>
</div>
<div class="table-wrap">
    <table class="data">
        <thead><tr><th>Title</th><th>When</th><th>Location</th><th>Status</th><th></th></tr></thead>
        <tbody>
            <?php if ($events === []): ?><tr><td colspan="5">No events yet.</td></tr><?php endif; ?>
            <?php foreach ($events as $event): ?>
                <tr>
                    <td><?= e($event['title']) ?></td>
                    <td><?= e(format_date($event['event_date'], 'j M Y, g:i A')) ?></td>
                    <td><?= e($event['location']) ?></td>
                    <td><span class="badge"><?= e($event['event_status']) ?></span></td>
                    <td class="row-actions">
                        <a href="<?= e(url('dashboard/events.php?action=edit&id=' . (int) $event['event_id'])) ?>">Edit</a>
                        <form method="post" onsubmit="return confirm('Delete this event?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="form_action" value="delete">
                            <input type="hidden" name="event_id" value="<?= (int) $event['event_id'] ?>">
                            <button type="submit">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/layout_bottom.php'; ?>
