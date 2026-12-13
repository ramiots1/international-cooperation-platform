<?php
require_once ROOT . '/core/Controller.php';
require_once ROOT . '/admin/views/AdminDashboardView.php';

// Temporary controller: only proves the role check; the real content comes in a later phase.
class AdminController extends Controller
{
    // ?page=... without an action goes to the dashboard
    public function index()
    {
        $this->redirect('admin', 'dashboard');
    }

    public function dashboard()
    {
        $this->requireRole('admin');
        $view = new AdminDashboardView();
        $view->render(array('title' => 'Administration dashboard', 'userName' => Auth::user()['name']));
    }
}
