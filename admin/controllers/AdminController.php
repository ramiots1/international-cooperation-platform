<?php
require_once ROOT . '/core/Controller.php';
require_once ROOT . '/app/models/Project.php';
require_once ROOT . '/admin/models/AdminStats.php';
require_once ROOT . '/admin/forms/ReferenceForm.php';
require_once ROOT . '/admin/views/AdminDashboardView.php';

// Administration module: the dashboard and the real deletion of an archived project.
// The reference-data screens are in ReferenceController, the accounts in AdminUserController (same page=admin URLs, see Router).
// Every action checks the role first. Rows and accounts are normally deactivated.
// The ONLY real deletions of the application are for the administrator alone:
//   ReferenceController::deleteRow()  -> a reference row that nothing uses (the foreign keys refuse otherwise);
//   AdminUserController::deleteUser() -> an account that nothing uses (never one's own account);
//   deleteProject() (here)            -> an archived project, reference typed again, snapshot in the audit log.
// Each one writes the deleted row to the audit log.
class AdminController extends Controller
{
    // ?page=admin without an action goes to the dashboard
    public function index()
    {
        $this->redirect('admin', 'dashboard');
    }

    public function dashboard()
    {
        $this->requireRole('admin');
        $stats = new AdminStats();
        $referenceForm = new ReferenceForm($this->request);

        $view = new AdminDashboardView();
        $view->render(array(
            'title'    => 'Administration dashboard',
            'userName' => Auth::user()['name'],
            'stats'    => $stats->overview(),
            'entities' => $referenceForm->entityLabels(),
        ));
    }

    // ------------------------------------------------------------------ real deletion of a project

    // POST index.php?page=admin&action=deleteProject&id=<project id>, field confirm_reference.
    // Project::deleteArchived() refuses a project that is not archived or a reference that does not match.
    public function deleteProject()
    {
        $this->requireRole('admin');
        $id = $this->request->get('id', '');
        if (!ctype_digit($id)) {
            $this->redirect('consult', 'index');
        }
        if (!$this->request->isPost() || !$this->csrfIsValid()) {
            $this->flash('error', 'Your session has expired. Please try again.');
            $this->redirect('consult', 'show', array('id' => $id));
        }

        $projects = new Project();
        $outcome = $projects->deleteArchived((int) $id, $this->request->post('confirm_reference', ''), Auth::id());
        if (!$outcome['success']) {
            $this->flash('error', $outcome['error']);
            $this->redirect('consult', 'show', array('id' => $id));
        }
        $message = 'The project was permanently deleted. A copy of its data is kept in the audit log.';
        if (!empty($outcome['files_left'])) {
            $message .= ' Some files could not be removed from uploads/: ' . implode(', ', $outcome['files_left']) . '.';
        }
        $this->flash('success', $message);
        $this->redirect('consult', 'index', array('archived' => '1'));
    }
}
