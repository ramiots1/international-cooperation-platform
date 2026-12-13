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

    // For fields sent as name[key]=value (checkbox lists). Only string values are kept.
    public function postArray($key)
    {
        if (!isset($_POST[$key]) || !is_array($_POST[$key])) {
            return array();
        }
        return array_filter($_POST[$key], 'is_string');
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
        // Malformed UTF-8 (not sent by a browser) would make MySQL fail: treat it as missing.
        if (!isset($source[$key]) || !is_string($source[$key]) || !mb_check_encoding($source[$key], 'UTF-8')) {
            return $default;
        }
        return $source[$key];
    }
}
