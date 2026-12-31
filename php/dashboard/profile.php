<?php
/**
 * The signed-in user updates their own row.
 * Role and status stay under the administrator user form.
 */
require_once __DIR__ . '/_init.php';

$userId = (int) $_SESSION['user_id'];
$user = find_user_by_id($userId);
if ($user === null) {
    logout_user();
    redirect('login.php');
}

$errors = [];
$old = [
    'first_name' => $user['first_name'],
    'last_name' => $user['last_name'],
    'sex' => $user['sex'],
    'username' => $user['username'],
    'phone' => $user['phone'],
    'email' => $user['email'],
    'user_type' => $user['user_type'],
    'user_status' => $user['user_status'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    foreach (['first_name', 'last_name', 'username', 'phone', 'email'] as $key) {
        $old[$key] = trim($_POST[$key] ?? '');
    }
    $old['sex'] = $_POST['sex'] ?? '';
    $errors = validate_user(array_merge($old, [
        'password' => $_POST['password'] ?? '',
        'password_confirm' => $_POST['password_confirm'] ?? '',
    ]), false, $userId);

    $newPassword = $_POST['password'] ?? '';
    $currentPassword = $_POST['current_password'] ?? '';
    if ($newPassword !== '' && !password_verify($currentPassword, $user['password'])) {
        $errors['current_password'] = 'The current password is incorrect.';
    }

    $upload = ['ok' => true, 'path' => '', 'error' => ''];
    if ($errors === []) {
        $upload = store_upload($_FILES['profile_picture'] ?? [], 'profiles');
        if (!$upload['ok']) {
            $errors['profile_picture'] = $upload['error'];
        }
    }

    if ($errors === []) {
        $picture = $upload['path'] !== '' ? $upload['path'] : $user['profile_picture'];
        if ($newPassword !== '') {
            $hash = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $conn->prepare(
                'UPDATE users
                 SET first_name = ?, last_name = ?, sex = ?, username = ?, password = ?, phone = ?, email = ?, profile_picture = ?
                 WHERE user_id = ?'
            );
            $stmt->bind_param(
                'ssssssssi',
                $old['first_name'],
                $old['last_name'],
                $old['sex'],
                $old['username'],
                $hash,
                $old['phone'],
                $old['email'],
                $picture,
                $userId
            );
        } else {
            $stmt = $conn->prepare(
                'UPDATE users
                 SET first_name = ?, last_name = ?, sex = ?, username = ?, phone = ?, email = ?, profile_picture = ?
                 WHERE user_id = ?'
            );
            $stmt->bind_param(
                'sssssssi',
                $old['first_name'],
                $old['last_name'],
                $old['sex'],
                $old['username'],
                $old['phone'],
                $old['email'],
                $picture,
                $userId
            );
        }
        try {
            $stmt->execute();
            $stmt->close();
        } catch (mysqli_sql_exception $exception) {
            $stmt->close();
            if ($upload['path'] !== '') {
                remove_upload($upload['path']);
            }
            if ((int) $exception->getCode() === 1062) {
                $errors['form'] = 'That username or email is already in use.';
            } else {
                throw $exception;
            }
        }
    }

    if ($errors === []) {
        if ($upload['path'] !== '') {
            remove_upload($user['profile_picture']);
        }
        $_SESSION['full_name'] = $old['first_name'] . ' ' . $old['last_name'];
        $_SESSION['username'] = $old['username'];
        $_SESSION['profile_picture'] = $picture;
        set_tracking_cookies($old['username'], $user['user_type']);
        flash('success', 'Your profile was updated.');
        redirect('dashboard/profile.php');
    }
}

$page_title = 'My profile';
require __DIR__ . '/layout_top.php';
?>

<section class="panel">
    <p>User ID <?= (int) $user['user_id'] ?> · <?= e($user['user_type']) ?> · <?= e($user['user_status']) ?></p>
    <?php if (!empty($errors['form'])): ?>
        <div class="alert alert-error" role="alert"><?= e($errors['form']) ?></div>
    <?php elseif ($errors !== []): ?>
        <div class="alert alert-error">Please fix the highlighted fields.</div>
    <?php endif; ?>
    <form method="post" enctype="multipart/form-data" data-validate novalidate>
        <?= csrf_field() ?>
        <div class="form-grid">
            <div class="field">
                <label for="first_name">First name</label>
                <input id="first_name" name="first_name" maxlength="60" data-rule="required" value="<?= e($old['first_name']) ?>">
                <?= field_error($errors, 'first_name') ?>
            </div>
            <div class="field">
                <label for="last_name">Last name</label>
                <input id="last_name" name="last_name" maxlength="60" data-rule="required" value="<?= e($old['last_name']) ?>">
                <?= field_error($errors, 'last_name') ?>
            </div>
            <fieldset class="field" data-sex>
                <legend>Sex</legend>
                <label class="check"><input type="radio" name="sex" value="Male" <?= $old['sex'] === 'Male' ? 'checked' : '' ?>> Male</label>
                <label class="check"><input type="radio" name="sex" value="Female" <?= $old['sex'] === 'Female' ? 'checked' : '' ?>> Female</label>
                <?= field_error($errors, 'sex') ?>
            </fieldset>
            <div class="field">
                <label for="username">Username</label>
                <input id="username" name="username" maxlength="30" data-rule="required|username" value="<?= e($old['username']) ?>">
                <?= field_error($errors, 'username') ?>
            </div>
            <div class="field">
                <label for="phone">Phone</label>
                <input id="phone" name="phone" maxlength="20" data-rule="required|phone" value="<?= e($old['phone']) ?>">
                <?= field_error($errors, 'phone') ?>
            </div>
            <div class="field">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" maxlength="120" data-rule="required|email" value="<?= e($old['email']) ?>">
                <?= field_error($errors, 'email') ?>
            </div>
            <div class="field">
                <label for="profile_picture">Profile picture</label>
                <img class="avatar avatar-lg" src="<?= e(media_url($user['profile_picture'])) ?>" alt="">
                <input id="profile_picture" name="profile_picture" type="file" accept="image/jpeg,image/png,image/gif,image/webp" data-preview="avatar-preview">
                <img id="avatar-preview" class="avatar avatar-lg preview-hidden" alt="">
                <?= field_error($errors, 'profile_picture') ?>
            </div>
            <div class="field">
                <label for="current_password">Current password</label>
                <input id="current_password" name="current_password" type="password" autocomplete="current-password">
                <p class="hint">Required only when you choose a new password.</p>
                <?= field_error($errors, 'current_password') ?>
            </div>
            <div class="field">
                <label for="password">New password</label>
                <input id="password" name="password" type="password" autocomplete="new-password" data-rule="password" data-optional-password>
                <?= field_error($errors, 'password') ?>
            </div>
            <div class="field">
                <label for="password_confirm">Confirm new password</label>
                <input id="password_confirm" name="password_confirm" type="password" autocomplete="new-password" data-rule="match:#password">
                <?= field_error($errors, 'password_confirm') ?>
            </div>
        </div>
        <div class="form-actions">
            <button class="btn" type="submit">Update profile</button>
            <button class="btn btn-ghost" type="reset">Reset</button>
        </div>
    </form>
</section>

<?php require __DIR__ . '/layout_bottom.php'; ?>
