<?php
/**
 * About and Contact, plus any extra page created in the dashboard.
 * The contact page also inserts a row into messages.
 */
require_once __DIR__ . '/includes/bootstrap.php';

$slug = trim($_GET['slug'] ?? '');
if (!preg_match('/^[a-z0-9-]{1,60}$/', $slug)) {
    $slug = '';
}

$page = null;
if ($slug !== '') {
    $stmt = $conn->prepare('SELECT page_id, slug, title, content FROM pages WHERE slug = ? LIMIT 1');
    $stmt->bind_param('s', $slug);
    $stmt->execute();
    $page = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

if (!$page) {
    http_response_code(404);
    $page_title = 'Page not found';
    $current_nav = '';
    require __DIR__ . '/includes/header.php';
    echo '<header class="page-intro"><h1>Page not found</h1><p>That page is not in the database.</p></header>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$errors = [];
$old = ['sender_name' => '', 'sender_email' => '', 'subject' => '', 'body' => ''];
if ($page['slug'] === 'contact' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $old = [
        'sender_name' => trim($_POST['sender_name'] ?? ''),
        'sender_email' => trim($_POST['sender_email'] ?? ''),
        'subject' => trim($_POST['subject'] ?? ''),
        'body' => trim($_POST['body'] ?? ''),
    ];
    if ($old['sender_name'] === '' || strlen($old['sender_name']) > 120) {
        $errors['sender_name'] = 'Enter your name.';
    }
    if (!filter_var($old['sender_email'], FILTER_VALIDATE_EMAIL)) {
        $errors['sender_email'] = 'Enter a valid email address.';
    }
    if ($old['subject'] === '' || strlen($old['subject']) > 180) {
        $errors['subject'] = 'Enter a subject of 180 characters or fewer.';
    }
    if ($old['body'] === '' || strlen($old['body']) > 4000) {
        $errors['body'] = 'Write a message of 4000 characters or fewer.';
    }
    if ($errors === []) {
        $stmt = $conn->prepare(
            'INSERT INTO messages (sender_name, sender_email, subject, body) VALUES (?, ?, ?, ?)'
        );
        $stmt->bind_param('ssss', $old['sender_name'], $old['sender_email'], $old['subject'], $old['body']);
        $stmt->execute();
        $stmt->close();
        flash('success', 'Your message was sent to the campus desk.');
        redirect('page.php?slug=contact');
    }
}

$page_title = $page['title'];
$current_nav = $page['slug'] === 'about' || $page['slug'] === 'contact' ? $page['slug'] : '';
require __DIR__ . '/includes/header.php';
?>

<article class="story">
    <p class="eyebrow">Campus page</p>
    <h1><?= e($page['title']) ?></h1>
    <div class="prose"><?= nl2br(e($page['content'])) ?></div>
</article>

<?php if ($page['slug'] === 'contact'): ?>
    <section class="form-card">
        <h2>Send a message</h2>
        <p><?= e(setting('address')) ?> · <?= e(setting('contact_email')) ?> · <?= e(setting('contact_phone')) ?></p>
        <?php if ($errors !== []): ?>
            <div class="alert alert-error">Please fix the highlighted fields.</div>
        <?php endif; ?>
        <form method="post" action="<?= e(url('page.php?slug=contact')) ?>" data-validate novalidate>
            <?= csrf_field() ?>
            <div class="form-grid">
                <div class="field">
                    <label for="sender_name">Name</label>
                    <input id="sender_name" name="sender_name" maxlength="120" data-rule="required" value="<?= e($old['sender_name']) ?>">
                    <?= field_error($errors, 'sender_name') ?>
                </div>
                <div class="field">
                    <label for="sender_email">Email</label>
                    <input id="sender_email" name="sender_email" type="email" maxlength="120" data-rule="required|email" value="<?= e($old['sender_email']) ?>">
                    <?= field_error($errors, 'sender_email') ?>
                </div>
                <div class="field field-wide">
                    <label for="subject">Subject</label>
                    <input id="subject" name="subject" maxlength="180" data-rule="required" value="<?= e($old['subject']) ?>">
                    <?= field_error($errors, 'subject') ?>
                </div>
                <div class="field field-wide">
                    <label for="body">Message</label>
                    <textarea id="body" name="body" rows="6" data-rule="required"><?= e($old['body']) ?></textarea>
                    <?= field_error($errors, 'body') ?>
                </div>
            </div>
            <div class="form-actions">
                <button class="btn" type="submit">Send</button>
                <button class="btn btn-ghost" type="reset">Reset</button>
            </div>
        </form>
    </section>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
