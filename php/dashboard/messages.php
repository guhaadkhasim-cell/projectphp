<?php
/**
 * Messages sent from the contact page.
 * Marking one read or unread is an update. Removing one is a delete.
 * New messages are inserted by the public contact form.
 */
require_once __DIR__ . '/_init.php';
require_role(['Admin', 'Editor']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $formAction = $_POST['form_action'] ?? '';
    $messageId = (int) ($_POST['message_id'] ?? 0);

    if ($formAction === 'delete') {
        $stmt = $conn->prepare('DELETE FROM messages WHERE message_id = ?');
        $stmt->bind_param('i', $messageId);
        $stmt->execute();
        $deleted = $stmt->affected_rows > 0;
        $stmt->close();
        flash($deleted ? 'success' : 'error', $deleted ? 'The message was deleted.' : 'That message no longer exists.');
    } elseif ($formAction === 'read' || $formAction === 'unread') {
        $isRead = $formAction === 'read' ? 1 : 0;
        $stmt = $conn->prepare('UPDATE messages SET is_read = ? WHERE message_id = ?');
        $stmt->bind_param('ii', $isRead, $messageId);
        $stmt->execute();
        $updated = $stmt->affected_rows > 0;
        $stmt->close();
        flash($updated ? 'success' : 'error', $updated ? 'The message was updated.' : 'That message no longer exists.');
    }
    redirect('dashboard/messages.php');
}

$messages = [];
$result = $conn->query(
    'SELECT message_id, sender_name, sender_email, subject, body, is_read, created_at
     FROM messages ORDER BY created_at DESC'
);
while ($row = $result->fetch_assoc()) {
    $messages[] = $row;
}

$page_title = 'Messages';
require __DIR__ . '/layout_top.php';
?>

<?php if ($messages === []): ?>
    <p class="empty">No messages yet. They arrive from the contact page.</p>
<?php else: ?>
    <div class="message-list">
        <?php foreach ($messages as $message): ?>
            <article class="panel message-card<?= (int) $message['is_read'] === 1 ? '' : ' is-unread' ?>">
                <header>
                    <h2><?= e($message['subject']) ?></h2>
                    <span class="badge<?= (int) $message['is_read'] === 1 ? '' : ' badge-ok' ?>">
                        <?= (int) $message['is_read'] === 1 ? 'Read' : 'Unread' ?>
                    </span>
                </header>
                <p class="byline">
                    <?= e($message['sender_name']) ?> ·
                    <a href="mailto:<?= e($message['sender_email']) ?>"><?= e($message['sender_email']) ?></a>
                    · <?= e(format_date($message['created_at'], 'j M Y, g:i A')) ?>
                </p>
                <p><?= nl2br(e($message['body'])) ?></p>
                <div class="row-actions">
                    <form method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="form_action" value="<?= (int) $message['is_read'] === 1 ? 'unread' : 'read' ?>">
                        <input type="hidden" name="message_id" value="<?= (int) $message['message_id'] ?>">
                        <button type="submit"><?= (int) $message['is_read'] === 1 ? 'Mark unread' : 'Mark read' ?></button>
                    </form>
                    <form method="post" onsubmit="return confirm('Delete this message?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="form_action" value="delete">
                        <input type="hidden" name="message_id" value="<?= (int) $message['message_id'] ?>">
                        <button type="submit">Delete</button>
                    </form>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/layout_bottom.php'; ?>
