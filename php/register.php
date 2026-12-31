<?php
/**
 * Public registration.
 * The user ID is the next AUTO_INCREMENT value and is not typed by hand.
 */
require_once __DIR__ . '/includes/bootstrap.php';

if (!empty($_SESSION['user_id'])) {
    redirect('dashboard/index.php');
}

$errors = [];
$old = [
    'first_name' => '',
    'last_name' => '',
    'sex' => '',
    'username' => '',
    'phone' => '',
    'email' => '',
    'user_type' => 'Member',
    'user_status' => 'Active',
];
$autoId = next_user_id();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    foreach ($old as $key => $unused) {
        $old[$key] = is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : ($_POST[$key] ?? '');
    }
    $errors = validate_user(array_merge($old, [
        'password' => $_POST['password'] ?? '',
        'password_confirm' => $_POST['password_confirm'] ?? '',
    ]), true);

    $upload = ['ok' => true, 'path' => '', 'error' => ''];
    if ($errors === []) {
        $upload = store_upload($_FILES['profile_picture'] ?? [], 'profiles');
        if (!$upload['ok']) {
            $errors['profile_picture'] = $upload['error'];
        }
    }

    if ($errors === []) {
        $hash = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $picture = $upload['path'] !== '' ? $upload['path'] : 'uploads/profiles/default.svg';
        $stmt = $conn->prepare(
            'INSERT INTO users
                (first_name, last_name, sex, username, password, phone, email, profile_picture, user_type, user_status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->bind_param(
            'ssssssssss',
            $old['first_name'],
            $old['last_name'],
            $old['sex'],
            $old['username'],
            $hash,
            $old['phone'],
            $old['email'],
            $picture,
            $old['user_type'],
            $old['user_status']
        );
        try {
            $stmt->execute();
            $stmt->close();
            if ($old['user_status'] === 'Active') {
                flash('success', 'Account created. You can sign in now.');
            } else {
                flash('success', 'Account created. It is not active, so sign-in waits until an administrator activates it.');
            }
            redirect('login.php');
        } catch (mysqli_sql_exception $exception) {
            $stmt->close();
            remove_upload($picture);
            if ((int) $exception->getCode() === 1062) {
                $errors['form'] = 'That username or email was just registered. Try another.';
            } else {
                throw $exception;
            }
        }
    }
}

$page_title = 'Register';
$current_nav = '';
$passwordRequired = true;
require __DIR__ . '/includes/header.php';
?>

<section class="form-card">
    <p class="eyebrow">New account</p>
    <h1>Register</h1>
    <p>All of these fields are checked on the server before the account is saved.</p>
    <?php if (!empty($errors['form'])): ?>
        <div class="alert alert-error" role="alert"><?= e($errors['form']) ?></div>
    <?php elseif ($errors !== []): ?>
        <div class="alert alert-error">Please fix the highlighted fields.</div>
    <?php endif; ?>
    <form method="post" action="<?= e(url('register.php')) ?>" enctype="multipart/form-data" data-validate novalidate>
        <?= csrf_field() ?>
        <?php require __DIR__ . '/includes/user_fields.php'; ?>
        <div class="form-actions">
            <button class="btn" type="submit">Submit</button>
            <button class="btn btn-ghost" type="reset">Reset</button>
        </div>
    </form>
    <p class="form-links"><a href="<?= e(url('login.php')) ?>">Already registered? Sign in</a></p>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
