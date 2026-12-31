<?php
/**
 * Sets a new password when the reset token is unused and unexpired.
 */
require_once __DIR__ . '/includes/bootstrap.php';

if (!empty($_SESSION['user_id'])) {
    redirect('dashboard/index.php');
}

$token = trim($_POST['token'] ?? ($_GET['token'] ?? ''));
$tokenHash = hash('sha256', $token);
$reset = null;
if (preg_match('/^[a-f0-9]{64}$/', $token)) {
    $stmt = $conn->prepare(
        'SELECT reset_id, user_id FROM password_resets
         WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW()
         LIMIT 1'
    );
    $stmt->bind_param('s', $tokenHash);
    $stmt->execute();
    $reset = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['password_confirm'] ?? '';
    if ($reset === null) {
        $errors['form'] = 'This reset link is invalid or has expired.';
    }
    if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        $errors['password'] = 'Use at least 8 characters, with a letter and a number.';
    }
    if ($confirm !== $password) {
        $errors['password_confirm'] = 'Passwords do not match.';
    }
    if ($errors === [] && $reset !== null) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $userId = (int) $reset['user_id'];
        $resetId = (int) $reset['reset_id'];
        $conn->begin_transaction();
        try {
            $update = $conn->prepare('UPDATE users SET password = ? WHERE user_id = ?');
            $update->bind_param('si', $hash, $userId);
            $update->execute();
            $update->close();
            $mark = $conn->prepare('UPDATE password_resets SET used_at = NOW() WHERE reset_id = ?');
            $mark->bind_param('i', $resetId);
            $mark->execute();
            $mark->close();
            $conn->commit();
        } catch (Throwable $exception) {
            $conn->rollback();
            throw $exception;
        }
        flash('success', 'Password updated. Sign in with the new one.');
        redirect('login.php');
    }
}

$page_title = 'Choose a new password';
$current_nav = '';
require __DIR__ . '/includes/header.php';
?>

<section class="form-card narrow">
    <p class="eyebrow">Account help</p>
    <h1>Choose a new password</h1>
    <?php if ($reset === null): ?>
        <div class="alert alert-error">This reset link is invalid or has expired. Request a new one.</div>
        <p class="form-links"><a href="<?= e(url('forgot-password.php')) ?>">Forgot password</a></p>
    <?php else: ?>
        <?php if (!empty($errors['form'])): ?>
            <div class="alert alert-error" role="alert"><?= e($errors['form']) ?></div>
        <?php endif; ?>
        <form method="post" action="<?= e(url('reset-password.php')) ?>" data-validate novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="token" value="<?= e($token) ?>">
            <div class="field">
                <label for="password">New password</label>
                <input id="password" name="password" type="password" autocomplete="new-password" data-rule="required|password">
                <?= field_error($errors, 'password') ?>
            </div>
            <div class="field">
                <label for="password_confirm">Confirm password</label>
                <input id="password_confirm" name="password_confirm" type="password" autocomplete="new-password" data-rule="match:#password">
                <?= field_error($errors, 'password_confirm') ?>
            </div>
            <div class="form-actions">
                <button class="btn" type="submit">Update password</button>
            </div>
        </form>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
