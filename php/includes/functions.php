<?php
/**
 * Shared helpers: escaping, flash messages, CSRF, validation, and uploads.
 * Pages keep their own SQL so each insert, update, and delete stays easy to find.
 */

require_once __DIR__ . '/config.php';

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    if (empty($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function render_flash(): string
{
    $flash = get_flash();
    if ($flash === null) {
        return '';
    }
    $type = ($flash['type'] ?? '') === 'error' ? 'error' : 'success';
    return '<div class="alert alert-' . $type . '" role="status">' . e($flash['message'] ?? '') . '</div>';
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function require_csrf(): void
{
    $sent = $_POST['csrf_token'] ?? '';
    $known = $_SESSION['csrf_token'] ?? '';
    if (!is_string($sent) || !is_string($known) || $known === '' || !hash_equals($known, $sent)) {
        flash('error', 'That form expired. Please try again.');
        $script = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
        $folder = str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/dashboard/') ? 'dashboard/' : '';
        redirect($folder . $script);
    }
}

function setting(string $key, string $default = ''): string
{
    static $settings = null;
    global $conn;

    if ($settings === null) {
        $settings = [];
        $result = $conn->query('SELECT setting_key, setting_value FROM settings');
        while ($row = $result->fetch_assoc()) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
    }

    return $settings[$key] ?? $default;
}

function setting_definitions(): array
{
    return [
        'site_name' => 'Site name',
        'tagline' => 'Tagline',
        'welcome_title' => 'Home heading',
        'welcome_text' => 'Home introduction',
        'footer_text' => 'Footer text',
        'contact_email' => 'Contact email',
        'contact_phone' => 'Contact phone',
        'address' => 'Address',
    ];
}

function next_user_id(): int
{
    global $conn;
    $table = 'users';
    $stmt = $conn->prepare(
        'SELECT AUTO_INCREMENT AS next_id
         FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
    );
    $stmt->bind_param('s', $table);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!empty($row['next_id'])) {
        return (int) $row['next_id'];
    }

    $fallback = $conn->query('SELECT IFNULL(MAX(user_id), 0) + 1 AS next_id FROM users');
    $row = $fallback->fetch_assoc();
    return (int) ($row['next_id'] ?? 1);
}

function username_taken(string $username, int $exceptId = 0): bool
{
    global $conn;
    $stmt = $conn->prepare('SELECT user_id FROM users WHERE username = ? AND user_id <> ? LIMIT 1');
    $stmt->bind_param('si', $username, $exceptId);
    $stmt->execute();
    $taken = (bool) $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $taken;
}

function email_taken(string $email, int $exceptId = 0): bool
{
    global $conn;
    $stmt = $conn->prepare('SELECT user_id FROM users WHERE email = ? AND user_id <> ? LIMIT 1');
    $stmt->bind_param('si', $email, $exceptId);
    $stmt->execute();
    $taken = (bool) $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $taken;
}

function count_other_active_admins(int $exceptId): int
{
    global $conn;
    $stmt = $conn->prepare(
        "SELECT COUNT(*) AS total FROM users
         WHERE user_type = 'Admin' AND user_status = 'Active' AND user_id <> ?"
    );
    $stmt->bind_param('i', $exceptId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return (int) ($row['total'] ?? 0);
}

/**
 * Validates the registration and dashboard user forms.
 * Returns a list of field => message. An empty list means the form is valid.
 */
function validate_user(array $input, bool $passwordRequired, int $exceptId = 0): array
{
    $errors = [];
    $first = trim($input['first_name'] ?? '');
    $last = trim($input['last_name'] ?? '');
    $sex = $input['sex'] ?? '';
    $username = trim($input['username'] ?? '');
    $password = $input['password'] ?? '';
    $confirm = $input['password_confirm'] ?? '';
    $phone = trim($input['phone'] ?? '');
    $email = trim($input['email'] ?? '');
    $type = $input['user_type'] ?? '';
    $status = $input['user_status'] ?? '';

    if ($first === '' || strlen($first) > 60) {
        $errors['first_name'] = 'Enter a first name of 60 characters or fewer.';
    }
    if ($last === '' || strlen($last) > 60) {
        $errors['last_name'] = 'Enter a last name of 60 characters or fewer.';
    }
    if (!in_array($sex, ['Male', 'Female'], true)) {
        $errors['sex'] = 'Select a sex.';
    }
    if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $username)) {
        $errors['username'] = 'Use 3 to 30 letters, numbers, or underscores.';
    } elseif (username_taken($username, $exceptId)) {
        $errors['username'] = 'That username is already taken.';
    }

    if ($passwordRequired || $password !== '') {
        if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
            $errors['password'] = 'Use at least 8 characters, with a letter and a number.';
        }
        if ($confirm !== $password) {
            $errors['password_confirm'] = 'Passwords do not match.';
        }
    }

    if (!preg_match('/^\+?[0-9][0-9\s\-]{6,18}$/', $phone)) {
        $errors['phone'] = 'Enter a valid phone number.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 120) {
        $errors['email'] = 'Enter a valid email address.';
    } elseif (email_taken($email, $exceptId)) {
        $errors['email'] = 'That email is already registered.';
    }
    if (!in_array($type, ['Admin', 'Editor', 'Member'], true)) {
        $errors['user_type'] = 'Select a user type.';
    }
    if (!in_array($status, ['Active', 'Not Active'], true)) {
        $errors['user_status'] = 'Select a user status.';
    }

    return $errors;
}

function field_error(array $errors, string $name): string
{
    if (empty($errors[$name])) {
        return '';
    }
    return '<p class="field-error" role="alert">' . e($errors[$name]) . '</p>';
}

function store_upload(array $file, string $folder): array
{
    $empty = ['ok' => true, 'path' => '', 'error' => ''];
    $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($error === UPLOAD_ERR_NO_FILE || ($file['name'] ?? '') === '') {
        return $empty;
    }
    if ($error !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'path' => '', 'error' => 'The upload did not finish. Please try again.'];
    }
    if (($file['size'] ?? 0) > MAX_UPLOAD_BYTES) {
        return ['ok' => false, 'path' => '', 'error' => 'Images must be 2 MB or smaller.'];
    }

    $info = @getimagesize($file['tmp_name']);
    $types = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG => 'png',
        IMAGETYPE_GIF => 'gif',
        IMAGETYPE_WEBP => 'webp',
    ];
    if ($info === false || !isset($types[$info[2]])) {
        return ['ok' => false, 'path' => '', 'error' => 'Use a JPG, PNG, GIF, or WEBP image.'];
    }

    if (!in_array($folder, ['profiles', 'posts'], true)) {
        return ['ok' => false, 'path' => '', 'error' => 'Unknown upload folder.'];
    }

    $directory = project_root() . '/uploads/' . $folder;
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        return ['ok' => false, 'path' => '', 'error' => 'The upload folder is missing.'];
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $types[$info[2]];
    $destination = $directory . '/' . $filename;
    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return ['ok' => false, 'path' => '', 'error' => 'The image could not be saved.'];
    }

    return ['ok' => true, 'path' => 'uploads/' . $folder . '/' . $filename, 'error' => ''];
}

function remove_upload(string $relative): void
{
    if ($relative === '' || str_contains($relative, 'default.svg')) {
        return;
    }
    $relative = str_replace('\\', '/', $relative);
    if (!str_starts_with($relative, 'uploads/')) {
        return;
    }

    $uploadsRoot = realpath(project_root() . '/uploads');
    $full = realpath(project_root() . '/' . $relative);
    if ($uploadsRoot === false || $full === false || !is_file($full)) {
        return;
    }

    $uploadsRoot = rtrim(str_replace('\\', '/', $uploadsRoot), '/') . '/';
    $full = str_replace('\\', '/', $full);
    if (str_starts_with($full, $uploadsRoot)) {
        unlink($full);
    }
}

function media_url(string $path): string
{
    if ($path === '') {
        return asset('uploads/profiles/default.svg');
    }
    return asset($path);
}

function format_date(string $value, string $format = 'j M Y'): string
{
    $timestamp = strtotime($value);
    if ($timestamp === false) {
        return '';
    }
    return date($format, $timestamp);
}

function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    $text = trim($text, '-');
    return $text !== '' ? substr($text, 0, 60) : 'page';
}

function find_user_by_username(string $username): ?array
{
    global $conn;
    $stmt = $conn->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $user ?: null;
}

function find_user_by_id(int $userId): ?array
{
    global $conn;
    $stmt = $conn->prepare('SELECT * FROM users WHERE user_id = ? LIMIT 1');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $user ?: null;
}

function is_admin(): bool
{
    return ($_SESSION['user_type'] ?? '') === 'Admin';
}

function can_manage(): bool
{
    return in_array($_SESSION['user_type'] ?? '', ['Admin', 'Editor'], true);
}
