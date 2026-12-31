<?php
/**
 * Loads the connection, helpers, and session for every page.
 * Include this once at the top of a page before any HTML.
 *
 * Called by the public pages (index, news, post, events, page, login,
 * register, logout, forgot-password, reset-password) and by dashboard/_init.php.
 */

require_once __DIR__ . '/config.php';
require_once dirname(__DIR__) . '/connection.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';

boot_session();
