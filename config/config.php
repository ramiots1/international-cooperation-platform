<?php
// Database settings (imposed by the assignment: database TDW, user root, empty password).
define('DB_HOST', 'localhost');
// XAMPP's MySQL on this machine listens on 3307 (see c:\xampp\mysql\bin\my.ini). Default is 3306.
define('DB_PORT', 3307);
define('DB_NAME', 'TDW');
define('DB_USER', 'root');
define('DB_PASS', '');

define('APP_NAME', 'ICP');

// 'log' = verification emails are written to storage/mail.log instead of being sent.
define('MAIL_MODE', 'log');

// Development: show every error and notice.
error_reporting(E_ALL);
ini_set('display_errors', '1');

date_default_timezone_set('Africa/Algiers');
mb_internal_encoding('UTF-8');
