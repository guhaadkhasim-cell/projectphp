<?php
/**
 * Connection page.
 * Every other page includes this file (through includes/bootstrap.php)
 * and then uses the $conn MySQLi connection.
 *
 * XAMPP default is user "root" with an empty password.
 * Change the three constants below if your MySQL account is different.
 */

require_once __DIR__ . '/includes/config.php';

if (!defined('DB_HOST')) {
    define('DB_HOST', 'localhost');
    define('DB_USER', 'root');
    define('DB_PASS', '');
    define('DB_NAME', 'just_campus_hub');
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    $conn->set_charset('utf8mb4');
    $usersTable = $conn->query("SHOW TABLES LIKE 'users'");
    if ($usersTable->num_rows === 0) {
        throw new mysqli_sql_exception('Unknown database tables. Import database/just_campus_hub.sql.');
    }
} catch (mysqli_sql_exception $exception) {
    $reason = 'MySQL is not running, or it could not be reached on localhost.';
    $detail = $exception->getMessage();
    if (str_contains($detail, 'Unknown database') || str_contains($detail, 'Import database')) {
        $reason = 'The database just_campus_hub has not been imported yet.';
    } elseif (str_contains($detail, 'Access denied')) {
        $reason = 'MySQL rejected the username or password in connection.php.';
    }

    http_response_code(500);
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Database setup needed</title>
        <style>
            body { margin: 0; font-family: Georgia, serif; background: #e6eee8; color: #1c2b24; }
            main { max-width: 640px; margin: 8vh auto; background: #fbf8f2; padding: 32px; border-radius: 18px; }
            h1 { font-size: 1.8rem; margin-top: 0; }
            code, pre { font-family: Consolas, monospace; background: #10261f; color: #f3e6c4; }
            code { padding: 2px 6px; border-radius: 6px; }
            pre { padding: 14px; border-radius: 12px; overflow: auto; }
            ol { line-height: 1.6; }
        </style>
    </head>
    <body>
        <main>
            <h1>The campus hub needs its database</h1>
            <p><?= htmlspecialchars($reason, ENT_QUOTES, 'UTF-8') ?></p>
            <ol>
                <li>Start Apache and MySQL from the XAMPP control panel.</li>
                <li>Open phpMyAdmin and import <code>database/just_campus_hub.sql</code>.</li>
                <li>If your MySQL password is not empty, set it in <code>connection.php</code>.</li>
                <li>Reload this page.</li>
            </ol>
            <pre>mysql -u root -p &lt; database/just_campus_hub.sql</pre>
        </main>
    </body>
    </html>
    <?php
    exit;
}
