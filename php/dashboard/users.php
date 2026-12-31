<?php
/**
 * User administration: insert, update, and delete.
 * The last active administrator cannot be removed or deactivated.
 */
require_once __DIR__ . '/_init.php';
require_role(['Admin']);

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
$view = $_GET['action'] ?? 'list';
$editingId = (int) ($_GET['id'] ?? 0);
$currentPicture = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $formAction = $_POST['form_action'] ?? '';
    $editingId = (int) ($_POST['user_id'] ?? 0);

    if ($formAction === 'delete') {
        $existing = find_user_by_id($editingId);
        if ($existing === null) {
            flash('error', 'That user no longer exists.');
        } elseif ($editingId === (int) $_SESSION['user_id']) {
            flash('error', 'You cannot delete the account you are using.');
        } elseif ($existing['user_type'] === 'Admin' && $existing['user_status'] === 'Active' && count_other_active_admins($editingId) === 0) {
            flash('error', 'Keep at least one active administrator.');
        } else {
            $keeper = (int) $_SESSION['user_id'];
            $conn->begin_transaction();
            try {
                $movePosts = $conn->prepare('UPDATE posts SET author_id = ? WHERE author_id = ?');
                $movePosts->bind_param('ii', $keeper, $editingId);
                $movePosts->execute();
                $movePosts->close();
                $moveNotices = $conn->prepare('UPDATE notices SET author_id = ? WHERE author_id = ?');
                $moveNotices->bind_param('ii', $keeper, $editingId);
                $moveNotices->execute();
                $moveNotices->close();
                $delete = $conn->prepare('DELETE FROM users WHERE user_id = ?');
                $delete->bind_param('i', $editingId);
                $delete->execute();
                $delete->close();
                $conn->commit();
                remove_upload($existing['profile_picture']);
                flash('success', 'The user was deleted. Their stories and notices were kept under your name.');
            } catch (Throwable $exception) {
                $conn->rollback();
                flash('error', 'The user could not be deleted.');
            }
        }
        redirect('dashboard/users.php');
    }

    foreach ($old as $key => $unused) {
        $old[$key] = trim((string) ($_POST[$key] ?? ''));
    }
    $passwordRequired = $formAction === 'create';
    $errors = validate_user(array_merge($old, [
        'password' => $_POST['password'] ?? '',
        'password_confirm' => $_POST['password_confirm'] ?? '',
    ]), $passwordRequired, $editingId);

    $existing = null;
    if ($formAction === 'update') {
        $existing = find_user_by_id($editingId);
        if ($existing === null) {
            flash('error', 'That user no longer exists.');
            redirect('dashboard/users.php');
        }
        $currentPicture = $existing['profile_picture'];
        $removesAdmin = $existing['user_type'] === 'Admin'
            && $existing['user_status'] === 'Active'
            && ($old['user_type'] !== 'Admin' || $old['user_status'] !== 'Active');
        if ($removesAdmin && count_other_active_admins($editingId) === 0) {
            $errors['user_type'] = 'Keep at least one active administrator.';
        }
    }

    $upload = ['ok' => true, 'path' => '', 'error' => ''];
    if ($errors === []) {
        $upload = store_upload($_FILES['profile_picture'] ?? [], 'profiles');
        if (!$upload['ok']) {
            $errors['profile_picture'] = $upload['error'];
        }
    }

    if ($errors === []) {
        $picture = $upload['path'] !== '' ? $upload['path'] : ($currentPicture !== '' ? $currentPicture : 'uploads/profiles/default.svg');
        $password = $_POST['password'] ?? '';
        if ($formAction === 'create') {
            $hash = password_hash($password, PASSWORD_DEFAULT);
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
        } elseif ($password !== '') {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare(
                'UPDATE users
                 SET first_name = ?, last_name = ?, sex = ?, username = ?, password = ?, phone = ?, email = ?,
                     profile_picture = ?, user_type = ?, user_status = ?
                 WHERE user_id = ?'
            );
            $stmt->bind_param(
                'ssssssssssi',
                $old['first_name'],
                $old['last_name'],
                $old['sex'],
                $old['username'],
                $hash,
                $old['phone'],
                $old['email'],
                $picture,
                $old['user_type'],
                $old['user_status'],
                $editingId
            );
        } else {
            $stmt = $conn->prepare(
                'UPDATE users
                 SET first_name = ?, last_name = ?, sex = ?, username = ?, phone = ?, email = ?,
                     profile_picture = ?, user_type = ?, user_status = ?
                 WHERE user_id = ?'
            );
            $stmt->bind_param(
                'sssssssssi',
                $old['first_name'],
                $old['last_name'],
                $old['sex'],
                $old['username'],
                $old['phone'],
                $old['email'],
                $picture,
                $old['user_type'],
                $old['user_status'],
                $editingId
            );
        }

        try {
            $stmt->execute();
            $stmt->close();
            if ($upload['path'] !== '' && $currentPicture !== '') {
                remove_upload($currentPicture);
            }
            if ($editingId === (int) $_SESSION['user_id']) {
                $_SESSION['full_name'] = $old['first_name'] . ' ' . $old['last_name'];
                $_SESSION['username'] = $old['username'];
                $_SESSION['user_type'] = $old['user_type'];
                $_SESSION['profile_picture'] = $picture;
                set_tracking_cookies($old['username'], $old['user_type']);
            }
            flash('success', $formAction === 'create' ? 'The user was added.' : 'The user was updated.');
            redirect('dashboard/users.php');
        } catch (mysqli_sql_exception $exception) {
            if (isset($stmt)) {
                $stmt->close();
            }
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

    $view = $formAction === 'update' ? 'edit' : 'create';
}

if ($view === 'edit' && $errors === [] && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $existing = find_user_by_id($editingId);
    if ($existing === null) {
        flash('error', 'That user no longer exists.');
        redirect('dashboard/users.php');
    }
    foreach ($old as $key => $unused) {
        $old[$key] = $existing[$key];
    }
    $currentPicture = $existing['profile_picture'];
}

if ($view === 'create' || $view === 'edit') {
    $page_title = $view === 'edit' ? 'Edit user' : 'Add user';
    $passwordRequired = $view === 'create';
    $autoId = next_user_id();
    $existingId = $view === 'edit' ? $editingId : 0;
    require __DIR__ . '/layout_top.php';
    ?>
    <section class="panel">
        <?php if (!empty($errors['form'])): ?>
            <div class="alert alert-error" role="alert"><?= e($errors['form']) ?></div>
        <?php elseif ($errors !== []): ?>
            <div class="alert alert-error">Please fix the highlighted fields.</div>
        <?php endif; ?>
        <form method="post" action="<?= e(url('dashboard/users.php')) ?>" enctype="multipart/form-data" data-validate novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="form_action" value="<?= $view === 'edit' ? 'update' : 'create' ?>">
            <?php require dirname(__DIR__) . '/includes/user_fields.php'; ?>
            <div class="form-actions">
                <button class="btn" type="submit"><?= $view === 'edit' ? 'Update' : 'Submit' ?></button>
                <button class="btn btn-ghost" type="reset">Reset</button>
                <a class="btn btn-ghost" href="<?= e(url('dashboard/users.php')) ?>">Cancel</a>
            </div>
        </form>
    </section>
    <?php
    require __DIR__ . '/layout_bottom.php';
    exit;
}

$users = [];
$userResult = $conn->query(
    'SELECT user_id, first_name, last_name, sex, username, phone, email, profile_picture, user_type, user_status
     FROM users ORDER BY user_id ASC'
);
while ($row = $userResult->fetch_assoc()) {
    $users[] = $row;
}

$page_title = 'Users';
require __DIR__ . '/layout_top.php';
?>

<div class="section-head">
    <h2>All users</h2>
    <a class="btn btn-small" href="<?= e(url('dashboard/users.php?action=create')) ?>">Add user</a>
</div>
<div class="table-wrap">
    <table class="data">
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Username</th>
                <th>Phone</th>
                <th>Email</th>
                <th>Type</th>
                <th>Status</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($users as $user): ?>
                <tr>
                    <td><?= (int) $user['user_id'] ?></td>
                    <td>
                        <span class="person">
                            <img class="avatar" src="<?= e(media_url($user['profile_picture'])) ?>" alt="">
                            <?= e($user['first_name'] . ' ' . $user['last_name']) ?>
                        </span>
                    </td>
                    <td><?= e($user['username']) ?></td>
                    <td><?= e($user['phone']) ?></td>
                    <td><?= e($user['email']) ?></td>
                    <td><?= e($user['user_type']) ?></td>
                    <td><span class="badge<?= $user['user_status'] === 'Active' ? ' badge-ok' : ' badge-warn' ?>"><?= e($user['user_status']) ?></span></td>
                    <td class="row-actions">
                        <a href="<?= e(url('dashboard/users.php?action=edit&id=' . (int) $user['user_id'])) ?>">Edit</a>
                        <form method="post" action="<?= e(url('dashboard/users.php')) ?>" onsubmit="return confirm('Delete this user?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="form_action" value="delete">
                            <input type="hidden" name="user_id" value="<?= (int) $user['user_id'] ?>">
                            <button type="submit">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/layout_bottom.php'; ?>
