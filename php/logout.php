<?php
/**
 * Logout page.
 * Destroys the session cookie and the just_user / just_role tracking cookies,
 * then returns the visitor to the login page.
 */
require_once __DIR__ . '/includes/bootstrap.php';

logout_user();
redirect('login.php');
