<?php
// Simple CSRF protection: one random token per session, put in every POST form.
class Csrf
{
    public static function token()
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    // Hidden input to place inside every <form method="post">.
    public static function field()
    {
        return '<input type="hidden" name="csrf_token" value="' . self::token() . '">';
    }

    // $sent comes from $_POST['csrf_token'] (forms) or from the Ajax data.
    public static function check($sent)
    {
        if (!is_string($sent) || empty($_SESSION['csrf_token'])) {
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], $sent);
    }
}
