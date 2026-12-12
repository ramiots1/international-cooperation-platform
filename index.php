<?php
// Front controller: the only entry point of the application.
define('ROOT', __DIR__);

require_once ROOT . '/config/config.php';
session_start();

require_once ROOT . '/core/Router.php';
require_once ROOT . '/core/Request.php';

Router::dispatch(new Request());
