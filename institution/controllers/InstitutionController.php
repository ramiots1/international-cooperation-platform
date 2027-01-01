<?php
require_once ROOT . '/core/Controller.php';
require_once ROOT . '/app/models/Project.php';
require_once ROOT . '/app/models/ProjectSupportNeed.php';
require_once ROOT . '/app/models/Institution.php';
require_once ROOT . '/app/models/User.php';
require_once ROOT . '/app/models/AuditLog.php';
require_once ROOT . '/institution/views/InstitutionHomeView.php';

// Institution account (a university). SCOPE RULE: the institution always comes from the session
// (the logged-in account's own institution), never from the URL or the form, so an institution
// can neither read nor change another institution.
// The project screens themselves (create, edit, update the status on behalf of the holder) are in
// ProjectController (and its status and partner controllers), shared with the researchers; this controller holds the institution's own lists.
class InstitutionController extends Controller
{
    public function index()
    {
        $institution = $this->ownInstitution();
        $projects = new Project();
        $list = $projects->findByInstitution($institution['id']);

        $counts = array();
        foreach ($list as $project) {
            $counts[$project['status']] = isset($counts[$project['status']]) ? $counts[$project['status']] + 1 : 1;
        }

        $users = new User();
        $needs = new ProjectSupportNeed();

        $view = new InstitutionHomeView();
        $view->render(array(
            'title'          => 'My institution',
            'institution'    => $institution,
            'pending'        => $users->findPendingPorteurs($institution['id']),
            'unacknowledged' => $projects->findUnacknowledged($institution['id']),
            'needs'          => $needs->findOpenByInstitution($institution['id']),
            'stalled'        => $projects->findStalled($institution['id']),
            'awaitingResult' => $projects->findAwaitingResult($institution['id']),
            'projects'       => $list,
            'counts'         => $counts,
        ));
    }

    // POST: the institution has seen a project that a researcher declared in its name.
    public function acknowledge()
    {
        $institution = $this->ownInstitution();
        $projectId = $this->checkedPostId();

        $projects = new Project();
        if ($projects->acknowledge($projectId, $institution['id'])) {
            $this->flash('success', 'Project acknowledged.');
        } else {
            $this->flash('error', 'This project is not in your list or was already acknowledged.');
        }
        $this->redirect('institution', 'index');
    }

    // POST: a support request has been dealt with (outside the platform).
    public function handleNeed()
    {
        $institution = $this->ownInstitution();
        $needId = $this->checkedPostId();

        $needs = new ProjectSupportNeed();
        if ($needs->markHandled($needId, Auth::id(), $institution['id'])) {
            $this->flash('success', 'Support request marked as handled.');
        } else {
            $this->flash('error', 'This request is not in your list or was already handled.');
        }
        $this->redirect('institution', 'index');
    }

    // POST + valid CSRF token + numeric ?id=, otherwise back to the institution page.
    private function checkedPostId()
    {
        $id = $this->request->get('id', '');
        if (!$this->request->isPost() || !$this->csrfIsValid()) {
            $this->flash('error', 'Your session has expired. Please try again.');
            $this->redirect('institution', 'index');
        }
        if (!ctype_digit($id)) {
            $this->flash('error', 'Invalid request.');
            $this->redirect('institution', 'index');
        }
        return (int) $id;
    }

    // POST: does this institution approve new researcher accounts (1) or are they active at once (0)?
    public function saveSettings()
    {
        $institution = $this->ownInstitution();

        if (!$this->request->isPost() || !$this->csrfIsValid()) {
            $this->flash('error', 'Your session has expired. Please try again.');
            $this->redirect('institution', 'index');
        }
        $value = $this->request->post('requires_account_validation', '');
        if ($value !== '0' && $value !== '1') {
            $this->flash('error', 'Please choose an option.');
            $this->redirect('institution', 'index');
        }

        // Only the setting is read from the form. The institution id is the one stored in the session.
        $institutions = new Institution();
        $institutions->update($institution['id'], array('requires_account_validation' => (int) $value));

        $audit = new AuditLog();
        $audit->record(Auth::id(), 'update_institution', 'institutions', $institution['id'],
            array('requires_account_validation' => (int) $institution['requires_account_validation']),
            array('requires_account_validation' => (int) $value));

        $this->flash('success', 'Setting saved.');
        $this->redirect('institution', 'index');
    }

    // POST: approve or reject a researcher registration of the institution's own researchers.
    // URL: index.php?page=institution&action=decideRegistration&id=<user id>, field "decision" = approve | reject.
    public function decideRegistration()
    {
        $institution = $this->ownInstitution();

        if (!$this->request->isPost() || !$this->csrfIsValid()) {
            $this->flash('error', 'Your session has expired. Please try again.');
            $this->redirect('institution', 'index');
        }
        $decisions = array('approve' => 'active', 'reject' => 'rejected');
        $decision = $this->request->post('decision', '');
        $userId = $this->request->get('id', '');
        if (!isset($decisions[$decision]) || !ctype_digit($userId)) {
            $this->flash('error', 'Invalid request.');
            $this->redirect('institution', 'index');
        }

        // The institution id comes from the session: the UPDATE changes nothing if the account
        // belongs to another institution, is not a researcher, or was already decided.
        $users = new User();
        if (!$users->decideRegistration((int) $userId, $decisions[$decision], Auth::id(), $institution['id'])) {
            $this->flash('error', 'This registration does not exist or has already been decided.');
            $this->redirect('institution', 'index');
        }

        $audit = new AuditLog();
        $audit->record(Auth::id(), $decision . '_registration', 'users', (int) $userId,
            array('account_status' => 'pending'), array('account_status' => $decisions[$decision]));

        $this->flash('success', $decision === 'approve'
            ? 'Registration approved. The researcher can now log in.'
            : 'Registration rejected.');
        $this->redirect('institution', 'index');
    }

    // Role check + the account's own institution, read with the id kept in the session.
    private function ownInstitution()
    {
        $this->requireRole('institution');
        $institutionId = Auth::user()['institution_id'];
        $institutions = new Institution();
        $institution = $institutionId === null ? null : $institutions->find($institutionId);
        if ($institution === null) {
            $this->deny();
        }
        return $institution;
    }
}
