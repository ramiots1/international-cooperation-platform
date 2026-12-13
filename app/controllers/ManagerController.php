<?php
require_once ROOT . '/core/Controller.php';
require_once ROOT . '/app/views/manager/ManagerHomeView.php';

// Temporary controller: only proves the role check; the real content comes in a later phase.
class ManagerController extends Controller
{
    public function index()
    {
        $this->requireRole('manager');
        $view = new ManagerHomeView();
        $view->render(array('title' => 'My institution', 'userName' => Auth::user()['name']));
    }
}
