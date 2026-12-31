<?php
/**
 * Login page.
 * Username, password, remember me, sign up, forgot password, and submit.
 * A successful login starts the session and sets tracking cookies.
 */
require_once __DIR__ . '/includes/bootstrap.php';

if (!empty($_SESSION['user_id'])) {
    redirect('dashboard/index.php');
}

if (isset($_GET['expired']) && empty($_SESSION['flash'])) {
    flash('error', 'Your session expired after 5 minutes of inactivity. Please sign in again.');
}

$errors = [];
$username = trim($_POST['username'] ?? ($_COOKIE['just_remember'] ?? ''));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $password = $_POST['password'] ?? '';
    if ($username === '' || $password === '') {
        $errors['form'] = 'Enter both your username and your password.';
    } else {
        $user = find_user_by_username($username);
        if ($user === null || !password_verify($password, $user['password'])) {
            $errors['form'] = 'Username or password is incorrect.';
        } elseif ($user['user_status'] !== 'Active') {
            $errors['form'] = 'This account is not active. Ask an administrator to activate it.';
        } else {
            if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
                $updatedHash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare('UPDATE users SET password = ? WHERE user_id = ?');
                $userId = (int) $user['user_id'];
                $stmt->bind_param('si', $updatedHash, $userId);
                $stmt->execute();
                $stmt->close();
            }
            login_user($user, isset($_POST['remember']));
            redirect('dashboard/index.php');
        }
    }
}

$page_title = 'Sign in';
$current_nav = '';
require __DIR__ . '/includes/header.php';
?>

<section class="form-card narrow">
    <p class="eyebrow">Control panel</p>
    <h1>Sign in</h1>
    <p>The session stays open for 5 minutes of activity, then asks you to sign in again.</p>
    <?php if (!empty($errors['form'])): ?>
        <div class="alert alert-error" role="alert"><?= e($errors['form']) ?></div>
    <?php endif; ?>
    <form method="post" action="<?= e(url('login.php')) ?>" data-validate novalidate>
        <?= csrf_field() ?>
        <div class="field">
            <label for="username">Username</label>
            <input id="username" name="username" autocomplete="username" maxlength="30" data-rule="required" value="<?= e($username) ?>">
        </div>
        <div class="field">
            <label for="password">Password</label>
            <input id="password" name="password" type="password" autocomplete="current-password" data-rule="required">
        </div>
        <label class="check">
            <input type="checkbox" name="remember" value="1" <?= (($_SERVER['REQUEST_METHOD'] === 'POST') ? isset($_POST['remember']) : isset($_COOKIE['just_remember'])) ? 'checked' : '' ?>>
            Remember me
        </label>
        <div class="form-actions">
            <button class="btn" type="submit">Sign in</button>
        </div>
    </form>
    <p class="form-links">
        <a href="<?= e(url('register.php')) ?>">Sign up</a>
        <a href="<?= e(url('forgot-password.php')) ?>">Forgot password</a>
    </p>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
