<?php
// Small wrapper around $_GET and $_POST so controllers never touch the superglobals.
class Request
{
    // Returns a string, or $default when the key is missing or is an array (?page[]=x).
    public function get($key, $default = null)
    {
        return $this->read($_GET, $key, $default);
    }

    public function post($key, $default = null)
    {
        return $this->read($_POST, $key, $default);
    }

    public function isPost()
    {
        return $_SERVER['REQUEST_METHOD'] === 'POST';
    }

    // jQuery adds this header to every $.ajax / $.post call.
    public function isAjax()
    {
        return isset($_SERVER['HTTP_X_REQUESTED_WITH'])
            && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }

    private function read($source, $key, $default)
    {
        if (!isset($source[$key]) || !is_string($source[$key])) {
            return $default;
        }
        return $source[$key];
    }
}
