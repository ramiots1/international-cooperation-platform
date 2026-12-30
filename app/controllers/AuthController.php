<?php
require_once ROOT . '/core/Controller.php';
require_once ROOT . '/core/Helpers.php';
require_once ROOT . '/app/models/User.php';
require_once ROOT . '/app/models/Role.php';
require_once ROOT . '/app/models/Institution.php';
require_once ROOT . '/app/models/Region.php';
require_once ROOT . '/app/models/BlockedEmailDomain.php';
require_once ROOT . '/app/models/AuditLog.php';
require_once ROOT . '/app/views/auth/LoginView.php';
require_once ROOT . '/app/views/auth/RegisterView.php';
require_once ROOT . '/app/views/auth/RegisterInstitutionView.php';
require_once ROOT . '/app/views/auth/PendingApprovalView.php';

class AuthController extends Controller
{
    private static $institutionTypes = array('university' => 'University', 'school' => 'Higher school', 'research_centre' => 'Research centre');

    public function login()
    {
        if (Auth::check()) {
            $this->redirectToHome();
        }

        $users = new User();
        $error = '';
        $login = '';

        if ($this->request->isPost()) {
            $login = mb_strtolower(trim($this->request->post('login', '')));
            $password = $this->request->post('password', '');

            if (!$this->csrfIsValid()) {
                $error = 'Your session has expired. Please try again.';
            } elseif ($login === '' || $password === '') {
                $error = 'Please enter your username or email and your password.';
            } else {
                $error = $this->checkCredentials($users, $login, $password);
            }
        }

        $view = new LoginView();
        $view->render(array('title' => 'Login', 'error' => $error, 'login' => $login));
    }

    // Returns an error message, or logs the user in and redirects.
    private function checkCredentials(User $users, $login, $password)
    {
        $user = $users->findByLogin($login);

        // Same message for "unknown user" and "wrong password": do not reveal which usernames exist.
        if ($user === null || !password_verify($password, $user['password_hash'])) {
            return 'Incorrect username/email or password.';
        }
        // The account state is only revealed once the password is right.
        $isInstitution = $user['role_code'] === 'institution';
        if ($user['account_status'] === 'pending') {
            return $isInstitution
                ? 'Your institution is waiting for verification by the ministry.'
                : 'Your registration is waiting for approval by your institution.';
        }
        if ($user['account_status'] === 'rejected') {
            return $isInstitution
                ? 'The registration of your institution was not accepted by the ministry.'
                : 'Your registration was not approved by your institution.';
        }
        if ($user['account_status'] !== 'active') {
            return 'This account has been deactivated. Please contact the administrator.';
        }

        Auth::login($user);
        $this->redirectToHome();
    }

    public function logout()
    {
        // POST + CSRF token: a link on another site cannot log the user out.
        if ($this->request->isPost() && $this->csrfIsValid()) {
            Auth::logout();
            $this->flash('success', 'You have been logged out.');
        }
        $this->redirect('home');
    }

    // ------------------------------------------------------------------ researcher (porteur) registration

    public function register()
    {
        if (Auth::check()) {
            $this->redirectToHome();
        }

        $institutions = new Institution();
        $errors = array();
        $old = $this->readAccountFields(array('institution_id' => ''));

        if ($this->request->isPost()) {
            if (!$this->csrfIsValid()) {
                $errors['general'] = 'Your session has expired. Please try again.';
            } else {
                $errors = $this->validateAccountFields($old);
                $institution = ctype_digit($old['institution_id'])
                    ? $institutions->findVerifiedActive((int) $old['institution_id']) : null;
                if ($institution === null) {
                    $errors['institution_id'] = 'Please select your institution.';
                }
            }

            if (empty($errors)) {
                $errors = $this->createPorteur($old, $institution);
            }
        }

        $view = new RegisterView();
        $view->render(array(
            'title'        => 'Create an account',
            'errors'       => $errors,
            'old'          => $old,
            'institutions' => $institutions->allVerifiedActive(),
        ));
    }

    // Inserts the porteur. Pending when the institution validates new accounts, active otherwise.
    // Returns errors (empty on success, then redirects).
    private function createPorteur(array $old, array $institution)
    {
        $roles = new Role();
        // The role is fixed here: the form has no role field, so nobody can register as admin or gestionnaire.
        $porteurRole = $roles->findByCode('porteur');
        $status = (int) $institution['requires_account_validation'] === 1 ? 'pending' : 'active';

        try {
            $users = new User();
            $users->createAccount($this->accountData($old, $porteurRole['id'], (int) $institution['id']), $status);
        } catch (PDOException $e) {
            // 23000 = unique constraint: someone took the username/email between our check and the insert.
            if ($e->getCode() === '23000') {
                return array('general' => 'This username or email address is already registered.');
            }
            throw $e;
        }

        if ($status === 'active') {
            $this->flash('success', 'Your account is active. You can log in now.');
            $this->redirect('auth', 'login');
        }
        $this->redirect('auth', 'pending');
    }

    // ------------------------------------------------------------------ institution self-registration

    public function registerInstitution()
    {
        if (Auth::check()) {
            $this->redirectToHome();
        }

        $regions = new Region();
        $errors = array();
        $old = $this->readAccountFields(array(
            'institution_name' => '', 'acronym' => '', 'type' => 'university', 'wilaya' => '', 'region_id' => '',
        ));
        $old['institution_name'] = preg_replace('/\s+/', ' ', $old['institution_name']);
        $old['acronym'] = mb_strtoupper($old['acronym']);

        if ($this->request->isPost()) {
            if (!$this->csrfIsValid()) {
                $errors['general'] = 'Your session has expired. Please try again.';
            } else {
                $errors = array_merge($this->validateInstitutionFields($old, $regions), $this->validateAccountFields($old));
            }

            if (empty($errors)) {
                $errors = $this->createInstitution($old);
            }
        }

        $view = new RegisterInstitutionView();
        $view->render(array(
            'title'   => 'Register an institution',
            'errors'  => $errors,
            'old'     => $old,
            'types'   => self::$institutionTypes,
            'regions' => $regions->activeOrCurrent(),
        ));
    }

    private function validateInstitutionFields(array $old, Region $regions)
    {
        $errors = array();
        $institutions = new Institution();

        if ($old['institution_name'] === '' || mb_strlen($old['institution_name']) > 190) {
            $errors['institution_name'] = 'Please enter the name of the institution (190 characters maximum).';
        }
        if (!preg_match('/^[A-Z0-9-]{2,20}$/', $old['acronym'])) {
            $errors['acronym'] = 'Use 2 to 20 letters, digits or hyphens.';
        } elseif ($institutions->acronymExists($old['acronym'])) {
            $errors['acronym'] = 'This acronym is already registered.';
        }
        if (!isset(self::$institutionTypes[$old['type']])) {
            $errors['type'] = 'Please choose a type.';
        }
        if (mb_strlen($old['wilaya']) > 60) {
            $errors['wilaya'] = '60 characters maximum.';
        }
        $region = ctype_digit($old['region_id']) ? $regions->find((int) $old['region_id']) : null;
        if ($region === null || (int) $region['is_active'] !== 1) {
            $errors['region_id'] = 'Please choose a region.';
        }
        return $errors;
    }

    // Institution + contact account in one transaction (both pending until the gestionnaire verifies).
    private function createInstitution(array $old)
    {
        $roles = new Role();
        $institutionRole = $roles->findByCode('institution');
        $institutions = new Institution();

        try {
            $institutionId = $institutions->registerWithContact(
                array(
                    'name'      => $old['institution_name'],
                    'acronym'   => $old['acronym'],
                    'type'      => $old['type'],
                    'wilaya'    => $old['wilaya'] === '' ? null : $old['wilaya'],
                    'region_id' => (int) $old['region_id'],
                ),
                $this->accountData($old, $institutionRole['id'], null)
            );
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                return array('general' => 'This acronym, username or email address is already registered.');
            }
            throw $e;
        }

        $this->redirect('auth', 'pending', array('for' => 'institution'));
    }

    // Shown after a registration that needs a decision (institution approval or ministry verification).
    public function pending()
    {
        $view = new PendingApprovalView();
        $view->render(array(
            'title'          => 'Registration received',
            'forInstitution' => $this->request->get('for', '') === 'institution',
        ));
    }

    // ------------------------------------------------------------------ helpers shared by both registrations

    // Reads the account fields of the form (+ the extra fields of each form), trimmed and normalised.
    private function readAccountFields(array $extra)
    {
        $old = array_merge(array('full_name' => '', 'email' => '', 'username' => ''), $extra);
        if ($this->request->isPost()) {
            foreach ($old as $field => $unused) {
                $old[$field] = trim($this->request->post($field, ''));
            }
        }
        $old['username'] = mb_strtolower($old['username']);
        $old['email'] = mb_strtolower($old['email']);
        $old['full_name'] = preg_replace('/\s+/', ' ', $old['full_name']);
        return $old;
    }

    // Username, name, institutional email and password. Returns array(field => message).
    private function validateAccountFields(array $old)
    {
        $errors = array();
        $users = new User();
        $blocked = new BlockedEmailDomain();
        $password = $this->request->post('password', '');
        $confirm = $this->request->post('password_confirm', '');

        if (!preg_match('/^[a-z0-9._-]{3,30}$/', $old['username'])) {
            $errors['username'] = 'Use 3 to 30 characters: lowercase letters, digits, dot, underscore or hyphen.';
        } elseif ($users->usernameExists($old['username'])) {
            $errors['username'] = 'This username is already taken.';
        }

        if ($this->splitFullName($old['full_name']) === null) {
            $errors['full_name'] = 'Please enter your first and last name (80 characters maximum each).';
        }

        if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($old['email']) > 150) {
            $errors['email'] = 'Please enter a valid email address.';
        } elseif ($blocked->isBlocked($old['email'])) {
            // Professor's rule: only institutional emails (no gmail, yahoo, outlook...).
            $errors['email'] = 'Please use your institutional email address. Public email providers are not accepted.';
        } elseif ($users->emailExists($old['email'])) {
            $errors['email'] = 'This email address is already registered.';
        }

        if (strlen($password) < 8) {
            $errors['password'] = 'The password must contain at least 8 characters.';
        } elseif ($password !== $confirm) {
            $errors['password_confirm'] = 'The two passwords do not match.';
        }

        return $errors;
    }

    // Row for User::createAccount(). The password is hashed here and never stored in clear.
    private function accountData(array $old, $roleId, $institutionId)
    {
        $name = $this->splitFullName($old['full_name']);
        return array(
            'username'       => $old['username'],
            'email'          => $old['email'],
            'password_hash'  => password_hash($this->request->post('password', ''), PASSWORD_DEFAULT),
            'first_name'     => $name['first'],
            'last_name'      => $name['last'],
            'role_id'        => $roleId,
            'institution_id' => $institutionId,
        );
    }

    // 'Mary Ann Smith' -> first = 'Mary Ann', last = 'Smith'. Returns null when there is no last name.
    private function splitFullName($fullName)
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

    private function redirectToHome()
    {
        $home = Auth::homeFor(Auth::user()['role']);
        $this->redirect($home[0], $home[1]);
    }
}
