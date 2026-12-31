<?php
/**
 * Forgot password.
 * Creates a one-hour token. Without a mail server, the reset link is shown
 * on this page so the flow can be marked and tested locally.
 */
require_once __DIR__ . '/includes/bootstrap.php';

if (!empty($_SESSION['user_id'])) {
    redirect('dashboard/index.php');
}

$errors = [];
$email = trim($_POST['email'] ?? '');
$resetLink = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Enter the email on your account.';
    } else {
        $stmt = $conn->prepare('SELECT user_id, email FROM users WHERE email = ? LIMIT 1');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($user) {
            $token = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $token);
            $userId = (int) $user['user_id'];
            $clear = $conn->prepare('DELETE FROM password_resets WHERE user_id = ?');
            $clear->bind_param('i', $userId);
            $clear->execute();
            $clear->close();

            $expires = date('Y-m-d H:i:s', time() + 3600);
            $insert = $conn->prepare(
                'INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, ?)'
            );
            $insert->bind_param('iss', $userId, $tokenHash, $expires);
            $insert->execute();
            $insert->close();

            $resetLink = url('reset-password.php?token=' . $token);
            $subject = setting('site_name') . ' password reset';
            $body = "Open this link to choose a new password:\n" . $resetLink . "\n\nThe link expires in one hour.";
            @mail($user['email'], $subject, $body);
        }
        flash('success', 'If that email is registered, a reset link is ready below. It expires in one hour.');
    }
}

$page_title = 'Forgot password';
$current_nav = '';
require __DIR__ . '/includes/header.php';
?>

<section class="form-card narrow">
    <p class="eyebrow">Account help</p>
    <h1>Forgot password</h1>
    <p>Enter the email on your account. This copy of the site shows the reset link here, because a classroom PC usually has no mail server.</p>
    <?php if (!empty($errors['email'])): ?>
        <div class="alert alert-error" role="alert"><?= e($errors['email']) ?></div>
    <?php endif; ?>
    <?php if ($resetLink !== ''): ?>
        <div class="alert alert-success">
            Reset link: <a href="<?= e($resetLink) ?>"><?= e($resetLink) ?></a>
        </div>
    <?php endif; ?>
    <form method="post" action="<?= e(url('forgot-password.php')) ?>" data-validate novalidate>
        <?= csrf_field() ?>
        <div class="field">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" maxlength="120" data-rule="required|email" value="<?= e($email) ?>">
        </div>
        <div class="form-actions">
            <button class="btn" type="submit">Create reset link</button>
        </div>
    </form>
    <p class="form-links"><a href="<?= e(url('login.php')) ?>">Back to sign in</a></p>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
