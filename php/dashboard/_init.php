<?php
/**
 * Starts the dashboard and refuses guests.
 * Every control-panel page includes this before it runs any query.
 */
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_login();
