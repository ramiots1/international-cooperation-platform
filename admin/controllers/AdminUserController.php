<?php
require_once ROOT . '/core/Controller.php';
require_once ROOT . '/app/models/Institution.php';
require_once ROOT . '/app/models/User.php';
require_once ROOT . '/app/models/BlockedEmailDomain.php';
require_once ROOT . '/app/models/Role.php';
require_once ROOT . '/app/models/AuditLog.php';
require_once ROOT . '/admin/views/UsersView.php';
require_once ROOT . '/admin/views/UserFormView.php';

// Accounts, for the administrator: the list, creating an institution or gestionnaire account,
// activating / deactivating, deciding a pending registration, and the real deletion of an unused account.
// URLs: index.php?page=admin&action=users | createUser | toggleUser | deleteUser | decideRegistration (see Router).
class AdminUserController extends Controller
{
    public function users()
    {
        $this->requireRole('admin');
        $users = new User();

        $view = new UsersView();
        $view->render(array(
            'title'     => 'Users',
            'userName'  => Auth::user()['name'],
            'users'     => $users->listWithDetails(),
            'currentId' => Auth::id(),
        ));
    }

    // Create an institution or gestionnaire account (porteurs and institutions can also register themselves;
    // admins are seeded). Accounts created here are active at once.
    public function createUser()
    {
        $this->requireRole('admin');
        $institutions = new Institution();
        $old = array('full_name' => '', 'email' => '', 'username' => '', 'role' => 'institution', 'institution_id' => '');
        $errors = array();

        if ($this->request->isPost()) {
            foreach ($old as $field => $unused) {
                $old[$field] = trim($this->request->post($field, ''));
            }
            $old['username'] = mb_strtolower($old['username']);
            $old['email'] = mb_strtolower($old['email']);
            $old['full_name'] = preg_replace('/\s+/', ' ', $old['full_name']);
            $password = $this->request->post('password', '');

            if (!$this->csrfIsValid()) {
                $errors['general'] = 'Your session has expired. Please try again.';
            } else {
                $errors = $this->validateNewUser($old, $password, $institutions);
            }
            if (empty($errors)) {
                $this->insertUser($old, $password);
                $this->flash('success', 'Account created.');
                $this->redirect('admin', 'users');
            }
        }

        $view = new UserFormView();
        $view->render(array(
            'title'        => 'Create an account',
            'old'          => $old,
            'errors'       => $errors,
            'institutions' => $institutions->allVerifiedActive(),
        ));
    }

    // POST: enable / disable an account (active <-> disabled). An administrator cannot lock themselves out.
    public function toggleUser()
    {
        $this->requireRole('admin');
        if (!$this->request->isPost() || !$this->csrfIsValid()) {
            $this->flash('error', 'Your session has expired. Please try again.');
            $this->redirect('admin', 'users');
        }

        $id = $this->request->get('id', '');
        $users = new User();
        $user = ctype_digit($id) ? $users->find((int) $id) : null;
        if ($user === null) {
            $this->flash('error', 'This account does not exist.');
            $this->redirect('admin', 'users');
        }
        if ((int) $user['id'] === Auth::id()) {
            $this->flash('error', 'You cannot deactivate your own account.');
            $this->redirect('admin', 'users');
        }

        // Pending and rejected registrations are decided by the institution (or decideRegistration below).
        if ($user['account_status'] !== 'active' && $user['account_status'] !== 'disabled') {
            $this->flash('error', 'This account is not active yet: decide its registration first.');
            $this->redirect('admin', 'users');
        }

        $newStatus = $user['account_status'] === 'active' ? 'disabled' : 'active';
        $users->setEnabled($user['id'], $newStatus === 'active');
        $audit = new AuditLog();
        $audit->record(Auth::id(), 'toggle_user', 'users', $user['id'], array('account_status' => $user['account_status']), array('account_status' => $newStatus));

        $this->flash('success', $newStatus === 'active' ? 'Account activated.' : 'Account deactivated.');
        $this->redirect('admin', 'users');
    }

    // POST: real deletion of an account that nothing uses (no project, history row, document, audit row...).
    // The foreign keys refuse the DELETE otherwise; such an account can only be deactivated.
    public function deleteUser()
    {
        $this->requireRole('admin');
        if (!$this->request->isPost() || !$this->csrfIsValid()) {
            $this->flash('error', 'Your session has expired. Please try again.');
            $this->redirect('admin', 'users');
        }
        $id = $this->request->get('id', '');
        $users = new User();
        $user = ctype_digit($id) ? $users->find((int) $id) : null;
        if ($user === null) {
            $this->flash('error', 'This account does not exist.');
            $this->redirect('admin', 'users');
        }
        if ((int) $user['id'] === (int) Auth::id()) {
            $this->flash('error', 'You cannot delete your own account.');
            $this->redirect('admin', 'users');
        }
        if (!$users->deleteIfUnused($user['id'])) {
            $this->flash('error', 'This account is used by other data (projects, history, audit log...). Deactivate it instead.');
            $this->redirect('admin', 'users');
        }
        unset($user['password_hash']); // the audit log never stores a password hash
        $audit = new AuditLog();
        $audit->record(Auth::id(), 'delete_user', 'users', $user['id'], $user, null);
        $this->flash('success', 'Account ' . $user['username'] . ' deleted.');
        $this->redirect('admin', 'users');
    }

    // POST: approve / reject a pending researcher registration of ANY institution. Normally the institution
    // decides; this is the fallback for institutions that have no account yet.
    public function decideRegistration()
    {
        $this->requireRole('admin');
        if (!$this->request->isPost() || !$this->csrfIsValid()) {
            $this->flash('error', 'Your session has expired. Please try again.');
            $this->redirect('admin', 'users');
        }
        $decisions = array('approve' => 'active', 'reject' => 'rejected');
        $decision = $this->request->post('decision', '');
        $userId = $this->request->get('id', '');
        if (!isset($decisions[$decision]) || !ctype_digit($userId)) {
            $this->flash('error', 'Invalid request.');
            $this->redirect('admin', 'users');
        }

        $users = new User();
        if (!$users->decideRegistration((int) $userId, $decisions[$decision], Auth::id())) {
            $this->flash('error', 'This registration does not exist or has already been decided.');
            $this->redirect('admin', 'users');
        }

        $audit = new AuditLog();
        $audit->record(Auth::id(), $decision . '_registration', 'users', (int) $userId,
            array('account_status' => 'pending'), array('account_status' => $decisions[$decision]));

        $this->flash('success', $decision === 'approve' ? 'Registration approved.' : 'Registration rejected.');
        $this->redirect('admin', 'users');
    }

    // ------------------------------------------------------------------ helpers

    private function validateNewUser(array $old, $password, Institution $institutions)
    {
        $errors = array();
        $users = new User();
        $blocked = new BlockedEmailDomain();

        $name = $this->splitName($old['full_name']);
        if ($name === null) {
            $errors['full_name'] = 'Please enter a first and a last name.';
        }
        if (!preg_match('/^[a-z0-9._-]{3,30}$/', $old['username'])) {
            $errors['username'] = 'Use 3 to 30 characters: lowercase letters, digits, dot, underscore or hyphen.';
        } elseif ($users->usernameExists($old['username'])) {
            $errors['username'] = 'This username is already taken.';
        }
        if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($old['email']) > 150) {
            $errors['email'] = 'Please enter a valid email address.';
        } elseif ($blocked->isBlocked($old['email'])) {
            $errors['email'] = 'Please use an institutional email address. Public email providers are not accepted.';
        } elseif ($users->emailExists($old['email'])) {
            $errors['email'] = 'This email address is already registered.';
        }
        if (strlen($password) < 8) {
            $errors['password'] = 'The password must contain at least 8 characters.';
        }

        // Only these two roles can be created here: an administrator cannot create another administrator by form.
        if (!in_array($old['role'], array('institution', 'gestionnaire'), true)) {
            $errors['role'] = 'Please choose a role.';
        }
        if ($old['role'] === 'institution'
            && (!ctype_digit($old['institution_id']) || $institutions->findVerifiedActive((int) $old['institution_id']) === null)) {
            $errors['institution_id'] = 'An institution account must belong to a verified institution.';
        }
        return $errors;
    }

    private function insertUser(array $old, $password)
    {
        $roles = new Role();
        $role = $roles->findByCode($old['role']);
        $name = $this->splitName($old['full_name']);
        $institutionId = $old['role'] === 'institution' ? (int) $old['institution_id'] : null;

        $users = new User();
        $id = $users->createAccount(array(
            'username'       => $old['username'],
            'email'          => $old['email'],
            'password_hash'  => password_hash($password, PASSWORD_DEFAULT),
            'first_name'     => $name['first'],
            'last_name'      => $name['last'],
            'role_id'        => $role['id'],
            'institution_id' => $institutionId,
        ), 'active', Auth::id());

        // The password is never written to the audit log.
        $audit = new AuditLog();
        $audit->record(Auth::id(), 'create_user', 'users', $id, null,
            array('username' => $old['username'], 'role' => $old['role'], 'institution_id' => $institutionId));
    }

    // 'Mary Ann Smith' -> first 'Mary Ann', last 'Smith'. Null when there is no last name.
    private function splitName($fullName)
    {
        $position = mb_strrpos($fullName, ' ');
        if ($position === false) {
            return null;
        }
        $first = mb_substr($fullName, 0, $position);
        $last = mb_substr($fullName, $position + 1);
        if ($first === '' || $last === '' || mb_strlen($first) > 80 || mb_strlen($last) > 80) {
            return null;
        }
        return array('first' => $first, 'last' => $last);
    }
}
