<?php
require_once ROOT . '/core/Controller.php';
require_once ROOT . '/ministry/views/MinistryHomeView.php';

// Temporary controller: only proves the role check; the real content comes in a later phase.
class MinistryController extends Controller
{
    // ?page=... without an action goes to the dashboard
    public function index()
    {
        $this->redirect('ministry', 'dashboard');
    }

    public function dashboard()
    {
        $this->requireRole('ministry');
        $view = new MinistryHomeView();
        $view->render(array('title' => 'Ministry dashboard', 'userName' => Auth::user()['name']));
    }
}
