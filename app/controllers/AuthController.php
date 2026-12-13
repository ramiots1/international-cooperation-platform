<?php
require_once ROOT . '/core/Controller.php';
require_once ROOT . '/core/Helpers.php';
require_once ROOT . '/core/Mailer.php';
require_once ROOT . '/app/models/User.php';
require_once ROOT . '/app/models/Role.php';
require_once ROOT . '/app/models/Institution.php';
require_once ROOT . '/app/views/auth/LoginView.php';
require_once ROOT . '/app/views/auth/RegisterView.php';
require_once ROOT . '/app/views/auth/VerifyNoticeView.php';

class AuthController extends Controller
{
    public function login()
    {
        if (Auth::check()) {
            $this->redirectToHome();
        }

        // Lazy cleanup of accounts never verified within 24 h (XAMPP has no scheduler).
        $users = new User();
        $users->deleteExpiredUnverified();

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
        // Status is only revealed once the password is right.
        if ((int) $user['is_active'] !== 1) {
            return 'This account has been deactivated. Please contact the administrator.';
        }
        if ($user['email_verified_at'] === null) {
            return 'Your email address is not verified yet. Use the verification link within 24 hours of registration.';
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

    public function register()
    {
        if (Auth::check()) {
            $this->redirectToHome();
        }

        $users = new User();
        $users->deleteExpiredUnverified();

        $institutions = new Institution();
        $errors = array();
        $old = array('full_name' => '', 'email' => '', 'username' => '', 'institution_id' => '');

        if ($this->request->isPost()) {
            foreach ($old as $field => $unused) {
                $old[$field] = trim($this->request->post($field, ''));
            }
            $old['username'] = mb_strtolower($old['username']);
            $old['email'] = mb_strtolower($old['email']);
            $old['full_name'] = preg_replace('/\s+/', ' ', $old['full_name']);
            $password = $this->request->post('password', '');
            $confirm = $this->request->post('password_confirm', '');

            if (!$this->csrfIsValid()) {
                $errors['general'] = 'Your session has expired. Please try again.';
            } else {
                $errors = $this->validateRegistration($old, $password, $confirm, $users, $institutions);
            }

            if (empty($errors)) {
                $errors = $this->createAccount($old, $password, $users);
            }
        }

        $view = new RegisterView();
        $view->render(array(
            'title'        => 'Create an account',
            'errors'       => $errors,
            'old'          => $old,
            'institutions' => $institutions->allActive(),
        ));
    }

    // Returns array(field => message); empty when everything is valid.
    private function validateRegistration(array $old, $password, $confirm, User $users, Institution $institutions)
    {
        $errors = array();

        if (!preg_match('/^[a-z0-9._-]{3,30}$/', $old['username'])) {
            $errors['username'] = 'Use 3 to 30 characters: lowercase letters, digits, dot, underscore or hyphen.';
        } elseif ($users->usernameExists($old['username'])) {
            $errors['username'] = 'This username is already taken.';
        }

        $name = $this->splitFullName($old['full_name']);
        if ($name === null) {
            $errors['full_name'] = 'Please enter your first and last name (80 characters maximum each).';
        }

        if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($old['email']) > 150) {
            $errors['email'] = 'Please enter a valid email address.';
        } elseif ($users->emailExists($old['email'])) {
            $errors['email'] = 'This email address is already registered.';
        }

        if (strlen($password) < 8) {
            $errors['password'] = 'The password must contain at least 8 characters.';
        } elseif ($password !== $confirm) {
            $errors['password_confirm'] = 'The two passwords do not match.';
        }

        if (!ctype_digit($old['institution_id']) || !$institutions->existsActive((int) $old['institution_id'])) {
            $errors['institution_id'] = 'Please select your institution.';
        }

        return $errors;
    }

    // Inserts the unverified account and "sends" the link. Returns errors (empty on success, then redirects).
    private function createAccount(array $old, $password, User $users)
    {
        $roles = new Role();
        // The role is fixed here: the form has no role field, so nobody can register as admin or ministry.
        $holderRole = $roles->findByCode('holder');
        $name = $this->splitFullName($old['full_name']);

        // Only the SHA-256 hash of the token is stored; the clear token only travels in the email.
        $token = bin2hex(random_bytes(32));

        try {
            $users->createUnverified(array(
                'username'                => $old['username'],
                'email'                   => $old['email'],
                'password_hash'           => password_hash($password, PASSWORD_DEFAULT),
                'first_name'              => $name['first'],
                'last_name'               => $name['last'],
                'role_id'                 => $holderRole['id'],
                'institution_id'          => (int) $old['institution_id'],
                'verification_token_hash' => hash('sha256', $token),
            ));
        } catch (PDOException $e) {
            // 23000 = unique constraint: someone took the username/email between our check and the insert.
            if ($e->getCode() === '23000') {
                return array('general' => 'This username or email address is already registered.');
            }
            throw $e;
        }

        $link = baseUrl() . '?page=auth&action=verify&token=' . $token;
        Mailer::send(
            $old['email'],
            'Confirm your ICP account',
            'Hello ' . $name['first'] . ",\n\nTo activate your account, open this link within 24 hours:\n" . $link
        );

        $this->redirect('auth', 'verifyNotice');
    }

    public function verifyNotice()
    {
        $view = new VerifyNoticeView();
        $view->render(array('title' => 'Verify your email'));
    }

    // Link received by email: index.php?page=auth&action=verify&token=...
    public function verify()
    {
        $token = $this->request->get('token', '');
        $users = new User();

        if (preg_match('/^[a-f0-9]{64}$/', $token) && $users->verifyByTokenHash(hash('sha256', $token))) {
            $this->flash('success', 'Your email address is verified. You can now log in.');
        } else {
            $this->flash('error', 'This verification link is invalid or has expired. Please register again.');
        }
        $this->redirect('auth', 'login');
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
