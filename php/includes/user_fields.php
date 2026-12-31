<?php
/**
 * Shared registration fields.
 * Used by register.php and the dashboard user form.
 *
 * Expected variables: $old (array), $errors (array), $passwordRequired (bool).
 * Optional: $autoId (int), $existingId (int), $currentPicture (string).
 */
$old = $old ?? [];
$errors = $errors ?? [];
$passwordRequired = $passwordRequired ?? true;
$value = static function (string $key, string $default = '') use ($old): string {
    return e((string) ($old[$key] ?? $default));
};
?>
<div class="form-grid">
    <?php if (!empty($existingId)): ?>
        <div class="field">
            <label for="user_id">User ID</label>
            <input id="user_id" name="user_id" value="<?= (int) $existingId ?>" readonly>
        </div>
    <?php elseif (isset($autoId)): ?>
        <div class="field">
            <label for="user_id">User ID</label>
            <input id="user_id" value="<?= (int) $autoId ?>" readonly>
            <p class="hint">Given automatically when the account is saved.</p>
        </div>
    <?php endif; ?>

    <div class="field">
        <label for="first_name">First name</label>
        <input id="first_name" name="first_name" maxlength="60" autocomplete="given-name" data-rule="required" value="<?= $value('first_name') ?>">
        <?= field_error($errors, 'first_name') ?>
    </div>
    <div class="field">
        <label for="last_name">Last name</label>
        <input id="last_name" name="last_name" maxlength="60" autocomplete="family-name" data-rule="required" value="<?= $value('last_name') ?>">
        <?= field_error($errors, 'last_name') ?>
    </div>

    <fieldset class="field" data-sex>
        <legend>Sex</legend>
        <label class="check"><input type="radio" name="sex" value="Male" <?= ($old['sex'] ?? '') === 'Male' ? 'checked' : '' ?>> Male</label>
        <label class="check"><input type="radio" name="sex" value="Female" <?= ($old['sex'] ?? '') === 'Female' ? 'checked' : '' ?>> Female</label>
        <?= field_error($errors, 'sex') ?>
    </fieldset>

    <div class="field">
        <label for="username">Username</label>
        <input id="username" name="username" maxlength="30" autocomplete="username" data-rule="required|username" value="<?= $value('username') ?>">
        <?= field_error($errors, 'username') ?>
    </div>
    <div class="field">
        <label for="password">Password</label>
        <input id="password" name="password" type="password" autocomplete="new-password" data-rule="<?= $passwordRequired ? 'required|password' : 'password' ?>" <?= $passwordRequired ? '' : 'data-optional-password' ?>>
        <p class="hint"><?= $passwordRequired ? 'At least 8 characters, with a letter and a number.' : 'Leave blank to keep the current password.' ?></p>
        <?= field_error($errors, 'password') ?>
    </div>
    <div class="field">
        <label for="password_confirm">Confirm password</label>
        <input id="password_confirm" name="password_confirm" type="password" autocomplete="new-password" data-rule="match:#password">
        <?= field_error($errors, 'password_confirm') ?>
    </div>
    <div class="field">
        <label for="phone">Phone</label>
        <input id="phone" name="phone" type="tel" maxlength="20" autocomplete="tel" data-rule="required|phone" value="<?= $value('phone') ?>">
        <?= field_error($errors, 'phone') ?>
    </div>
    <div class="field">
        <label for="email">Email</label>
        <input id="email" name="email" type="email" maxlength="120" autocomplete="email" data-rule="required|email" value="<?= $value('email') ?>">
        <?= field_error($errors, 'email') ?>
    </div>
    <div class="field">
        <label for="profile_picture">Profile picture</label>
        <?php if (!empty($currentPicture)): ?>
            <img class="avatar avatar-lg" src="<?= e(media_url($currentPicture)) ?>" alt="">
        <?php endif; ?>
        <input id="profile_picture" name="profile_picture" type="file" accept="image/jpeg,image/png,image/gif,image/webp" data-preview="avatar-preview">
        <img id="avatar-preview" class="avatar avatar-lg preview-hidden" alt="">
        <?= field_error($errors, 'profile_picture') ?>
    </div>
    <div class="field">
        <label for="user_type">User type</label>
        <select id="user_type" name="user_type" data-rule="required">
            <?php foreach (['Admin', 'Editor', 'Member'] as $type): ?>
                <option value="<?= e($type) ?>" <?= ($old['user_type'] ?? 'Member') === $type ? 'selected' : '' ?>><?= e($type) ?></option>
            <?php endforeach; ?>
        </select>
        <?= field_error($errors, 'user_type') ?>
    </div>
    <div class="field">
        <label for="user_status">User status</label>
        <select id="user_status" name="user_status" data-rule="required">
            <?php foreach (['Active', 'Not Active'] as $status): ?>
                <option value="<?= e($status) ?>" <?= ($old['user_status'] ?? 'Active') === $status ? 'selected' : '' ?>><?= e($status) ?></option>
            <?php endforeach; ?>
        </select>
        <?= field_error($errors, 'user_status') ?>
    </div>
</div>
