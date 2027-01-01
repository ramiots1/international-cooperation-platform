<?php
// Database settings (imposed by the assignment: database TDW, user root, empty password).
// 127.0.0.1 rather than 'localhost': on Windows 'localhost' may first try IPv6 (::1) and wait; every query
// now opens its own connection (core/Database.php), so that wait would be paid on each query.
define('DB_HOST', '127.0.0.1');
// XAMPP's MySQL on this machine listens on 3307 (see c:\xampp\mysql\bin\my.ini). Default is 3306.
define('DB_PORT', 3307);
define('DB_NAME', 'TDW');
define('DB_USER', 'root');
define('DB_PASS', '');

define('APP_NAME', 'ARCO');
define('APP_FULL_NAME', 'Algerian Research & Cooperation Observatory');

// Development: show every error and notice.
error_reporting(E_ALL);
ini_set('display_errors', '1');

date_default_timezone_set('Africa/Algiers');
mb_internal_encoding('UTF-8');
