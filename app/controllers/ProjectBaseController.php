<?php
require_once ROOT . '/core/Controller.php';
require_once ROOT . '/app/models/Project.php';
require_once ROOT . '/app/models/ProjectWorkflow.php';
require_once ROOT . '/app/forms/ProjectForm.php';

// What the three project controllers share (ProjectController, ProjectStatusController, ProjectPartnerController).
// Screens used by two roles:
//   - the holder (porteur): only the projects they hold;
//   - the institution: only the projects of its institution (it then acts on behalf of the holder).
// Every action starts with the same guards:
// logged in -> role porteur or institution -> the project is accessible to this account -> status allows it -> CSRF token (POST).
abstract class ProjectBaseController extends Controller
{
    protected $form; // ProjectForm: reads and validates what was posted

    public function __construct(?Request $request = null)
    {
        parent::__construct($request);
        $this->form = new ProjectForm($this->request);
    }

    // Researchers and institution accounts use these screens; any other role gets 403.
    protected function requireWorkspaceRole()
    {
        $this->requireLogin();
        if (!Auth::hasRole('porteur') && !Auth::hasRole('institution')) {
            $this->deny();
        }
    }

    // The project of the URL (?id=), only if this account may work on it. Otherwise 403.
    protected function accessibleProject()
    {
        $this->requireWorkspaceRole();
        $id = $this->request->get('id', '');
        $project = null;
        if (ctype_digit($id)) {
            $projects = new Project();
            $project = $projects->findAccessible((int) $id, Auth::user());
        }
        if ($project === null) {
            $this->deny();
        }
        return $project;
    }

    protected function requirePost($projectId)
    {
        if (!$this->request->isPost()) {
            $this->redirect('project', 'show', array('id' => $projectId));
        }
    }

    // Stops with an error message when the CSRF token is missing or wrong.
    protected function requireCsrf($page, $action, $id = null)
    {
        if (!$this->csrfIsValid()) {
            $this->flash('error', 'Your session has expired. Please try again.');
            $this->redirect($page, $action, $id === null ? array() : array('id' => $id));
        }
    }

    protected function flashOutcome(array $outcome, $successMessage)
    {
        if ($outcome['success']) {
            $this->flash('success', $successMessage);
        } else {
            $this->flash('error', 'Not possible: ' . implode(' ', $outcome['errors']));
        }
    }

    // Where "back" goes: the holder's list or the institution's page.
    protected function homeUrl()
    {
        return Auth::hasRole('institution') ? 'index.php?page=institution' : 'index.php?page=project';
    }
}
