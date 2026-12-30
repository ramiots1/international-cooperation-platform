<?php
// Who is logged in. Only a few fields are kept in the session; the rest is read from the database when needed.
class Auth
{
    public static function login(array $user)
    {
        // New session id after login: prevents session fixation.
        session_regenerate_id(true);
        $_SESSION['user'] = array(
            'id'             => (int) $user['id'],
            'username'       => $user['username'],
            'name'           => $user['first_name'] . ' ' . $user['last_name'],
            'role'           => $user['role_code'],
            'institution_id' => $user['institution_id'] === null ? null : (int) $user['institution_id'],
        );
    }

    public static function logout()
    {
        unset($_SESSION['user']);
        session_regenerate_id(true);
    }

    public static function check()
    {
        return isset($_SESSION['user']);
    }

    public static function user()
    {
        return self::check() ? $_SESSION['user'] : null;
    }

    public static function id()
    {
        return self::check() ? $_SESSION['user']['id'] : null;
    }

    public static function hasRole($role)
    {
        return self::check() && $_SESSION['user']['role'] === $role;
    }

    // Where each role lands after login: array(page, action).
    public static function homeFor($role)
    {
        $homes = array(
            'porteur'      => array('project', 'index'),
            'institution'  => array('institution', 'index'),
            'gestionnaire' => array('gestionnaire', 'dashboard'),
            'admin'        => array('admin', 'dashboard'),
        );
        return isset($homes[$role]) ? $homes[$role] : array('home', 'index');
    }
}
