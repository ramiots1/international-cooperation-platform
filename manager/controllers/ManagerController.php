<?php
require_once ROOT . '/core/Controller.php';
require_once ROOT . '/app/models/Project.php';
require_once ROOT . '/app/models/Institution.php';
require_once ROOT . '/app/models/User.php';
require_once ROOT . '/app/models/AuditLog.php';
require_once ROOT . '/manager/views/ManagerHomeView.php';

// Institution manager. SCOPE RULE: the institution always comes from the session (the manager's own account),
// never from the URL or the form, so a manager can neither read nor change another institution.
class ManagerController extends Controller
{
    private static $modes = array('none', 'before_submission', 'after_declaration');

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

        $view = new ManagerHomeView();
        $view->render(array(
            'title'       => 'My institution',
            'institution' => $institution,
            'pending'     => $users->findPendingByInstitution($institution['id']),
            'projects'    => $list,
            'counts'      => $counts,
            'modes'       => self::$modes,
        ));
    }

    // POST: change the validation mode of the manager's own institution.
    public function saveValidation()
    {
        $institution = $this->ownInstitution();

        if (!$this->request->isPost() || !$this->csrfIsValid()) {
            $this->flash('error', 'Your session has expired. Please try again.');
            $this->redirect('manager', 'index');
        }
        $mode = $this->request->post('validation_mode', '');
        if (!in_array($mode, self::$modes, true)) {
            $this->flash('error', 'Please choose a valid validation mode.');
            $this->redirect('manager', 'index');
        }

        // Only the mode is read from the form. The institution id is the one stored in the session.
        $institutions = new Institution();
        $institutions->update($institution['id'], array('validation_mode' => $mode));

        $audit = new AuditLog();
        $audit->record(Auth::id(), 'update_institution', 'institutions', $institution['id'],
            array('validation_mode' => $institution['validation_mode']), array('validation_mode' => $mode));

        $this->flash('success', 'Validation mode updated.');
        $this->redirect('manager', 'index');
    }

    // POST: approve or reject a registration of the manager's own institution.
    // URL: index.php?page=manager&action=decideRegistration&id=<user id>, field "decision" = approve | reject.
    public function decideRegistration()
    {
        $institution = $this->ownInstitution();

        if (!$this->request->isPost() || !$this->csrfIsValid()) {
            $this->flash('error', 'Your session has expired. Please try again.');
            $this->redirect('manager', 'index');
        }
        $decisions = array('approve' => 'approved', 'reject' => 'rejected');
        $decision = $this->request->post('decision', '');
        $userId = $this->request->get('id', '');
        if (!isset($decisions[$decision]) || !ctype_digit($userId)) {
            $this->flash('error', 'Invalid request.');
            $this->redirect('manager', 'index');
        }

        // The institution id comes from the session: the UPDATE changes nothing if the account
        // belongs to another institution or was already decided.
        $users = new User();
        if (!$users->decideRegistration((int) $userId, $decisions[$decision], Auth::id(), $institution['id'])) {
            $this->flash('error', 'This registration does not exist or has already been decided.');
            $this->redirect('manager', 'index');
        }

        $audit = new AuditLog();
        $audit->record(Auth::id(), $decision . '_registration', 'users', (int) $userId,
            array('approval_status' => 'pending'), array('approval_status' => $decisions[$decision]));

        $this->flash('success', $decision === 'approve'
            ? 'Registration approved. The researcher can now log in.'
            : 'Registration rejected.');
        $this->redirect('manager', 'index');
    }

    // Role check + the manager's own institution, read with the id kept in the session.
    private function ownInstitution()
    {
        $this->requireRole('manager');
        $institutionId = Auth::user()['institution_id'];
        $institutions = new Institution();
        $institution = $institutionId === null ? null : $institutions->find($institutionId);
        if ($institution === null) {
            $this->deny();
        }
        return $institution;
    }
}
