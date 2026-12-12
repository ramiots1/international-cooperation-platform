<?php
// Base class of all controllers. Helpers are protected: they cannot be called from the URL.
// (requireLogin() / requireRole() will be added in Phase 3 together with Auth.)
abstract class Controller
{
    // Redirect to index.php?page=..&action=.. and stop.
    protected function redirect($page, $action = 'index', $params = array())
    {
        $params = array_merge(array('page' => $page, 'action' => $action), $params);
        header('Location: index.php?' . http_build_query($params));
        exit;
    }

    // Answer an Ajax request: {"success": bool, "message": string, "data": ..., "errors": {...}}
    protected function json($success, $message = '', $data = null, $errors = array())
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array(
            'success' => (bool) $success,
            'message' => $message,
            'data'    => $data,
            'errors'  => $errors,
        ));
        exit;
    }

    // One-shot message shown on the next page ('success' or 'error').
    protected function flash($type, $message)
    {
        $_SESSION['flash'] = array('type' => $type, 'message' => $message);
    }
}
