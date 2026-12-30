<?php
require_once ROOT . '/core/Auth.php';
require_once ROOT . '/core/Csrf.php';
require_once ROOT . '/core/Request.php';

// Base class of all controllers. Helpers are protected: they cannot be called from the URL.
abstract class Controller
{
    protected $request;

    public function __construct(?Request $request = null)
    {
        $this->request = $request === null ? new Request() : $request;
    }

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

    // First line of every action that needs an account.
    protected function requireLogin()
    {
        if (!Auth::check()) {
            $this->flash('error', 'Please log in to continue.');
            $this->redirect('auth', 'login');
        }
    }

    // Logged in AND having this role; otherwise 403. Checked on the server, not only by hiding menu links.
    protected function requireRole($role)
    {
        $this->requireLogin();
        if (!Auth::hasRole($role)) {
            $this->deny();
        }
    }

    // Shows the 403 page and stops. Used for wrong role and for someone else's record.
    protected function deny()
    {
        require_once ROOT . '/app/controllers/ErrorController.php';
        $error = new ErrorController();
        $error->forbidden();
        exit;
    }

    // Pages shared by several areas (partners, national table) are drawn in the frame of the user's
    // area: returns the layout class name to give to the view.
    protected function layoutForRole()
    {
        if (Auth::hasRole('admin')) {
            require_once ROOT . '/admin/layouts/AdminLayout.php';
            return 'AdminLayout';
        }
        if (Auth::hasRole('gestionnaire')) {
            require_once ROOT . '/gestionnaire/layouts/GestionnaireLayout.php';
            return 'GestionnaireLayout';
        }
        require_once ROOT . '/app/views/layouts/WorkspaceLayout.php';
        return 'WorkspaceLayout';
    }

    // True when the POST carries a valid CSRF token.
    protected function csrfIsValid()
    {
        return Csrf::check($this->request->post('csrf_token'));
    }
}
