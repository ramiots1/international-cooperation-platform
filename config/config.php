<?php
// Database settings (imposed by the assignment: database TDW, user root, empty password).
define('DB_HOST', 'localhost');
define('DB_NAME', 'TDW');
define('DB_USER', 'root');
define('DB_PASS', '');

define('APP_NAME', 'Suivi de la coopération universitaire');

// 'log' = verification emails are written to storage/mail.log instead of being sent.
define('MAIL_MODE', 'log');

// Development: show every error and notice.
error_reporting(E_ALL);
ini_set('display_errors', '1');

date_default_timezone_set('Africa/Algiers');
mb_internal_encoding('UTF-8');
