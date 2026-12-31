<?php
/**
 * Site text used by the home page, header, and footer.
 * Saving inserts a missing key and updates a key that already exists.
 */
require_once __DIR__ . '/_init.php';
require_role(['Admin', 'Editor']);

$definitions = setting_definitions();
$errors = [];
$old = [];
foreach ($definitions as $key => $label) {
    $old[$key] = setting($key);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    foreach ($definitions as $key => $label) {
        $old[$key] = trim($_POST[$key] ?? '');
        if ($old[$key] === '') {
            $errors[$key] = 'Enter the ' . strtolower($label) . '.';
        }
    }
    if ($errors === []) {
        $stmt = $conn->prepare(
            'INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
        );
        foreach ($old as $key => $value) {
            $stmt->bind_param('ss', $key, $value);
            $stmt->execute();
        }
        $stmt->close();
        flash('success', 'The site text was saved. Reload the public site to see it.');
        redirect('dashboard/settings.php');
    }
}

$page_title = 'Site text';
$longFields = ['welcome_text' => true, 'footer_text' => true];
require __DIR__ . '/layout_top.php';
?>

<section class="panel">
    <p>These values are what visitors read on the home page, the header, and the footer.</p>
    <?php if ($errors !== []): ?><div class="alert alert-error">Please fill in every field.</div><?php endif; ?>
    <form method="post" data-validate novalidate>
        <?= csrf_field() ?>
        <div class="form-grid">
            <?php foreach ($definitions as $key => $label): ?>
                <div class="field<?= isset($longFields[$key]) ? ' field-wide' : '' ?>">
                    <label for="<?= e($key) ?>"><?= e($label) ?></label>
                    <?php if (isset($longFields[$key])): ?>
                        <textarea id="<?= e($key) ?>" name="<?= e($key) ?>" rows="4" data-rule="required"><?= e($old[$key]) ?></textarea>
                    <?php else: ?>
                        <input id="<?= e($key) ?>" name="<?= e($key) ?>" data-rule="required" value="<?= e($old[$key]) ?>">
                    <?php endif; ?>
                    <?= field_error($errors, $key) ?>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="form-actions">
            <button class="btn" type="submit">Save text</button>
            <button class="btn btn-ghost" type="reset">Reset</button>
        </div>
    </form>
</section>

<?php require __DIR__ . '/layout_bottom.php'; ?>
