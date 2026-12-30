<?php
require_once ROOT . '/core/Controller.php';
require_once ROOT . '/core/Helpers.php';
require_once ROOT . '/app/models/Region.php';
require_once ROOT . '/app/models/Institution.php';
require_once ROOT . '/app/models/ProjectType.php';
require_once ROOT . '/app/models/Programme.php';
require_once ROOT . '/app/models/Call.php';
require_once ROOT . '/app/models/Country.php';
require_once ROOT . '/app/models/FailureReason.php';
require_once ROOT . '/app/models/SupportNeedType.php';
require_once ROOT . '/app/models/User.php';
require_once ROOT . '/app/models/BlockedEmailDomain.php';
require_once ROOT . '/app/models/Role.php';
require_once ROOT . '/app/models/AuditLog.php';
require_once ROOT . '/app/models/Project.php';
require_once ROOT . '/admin/models/AdminStats.php';
require_once ROOT . '/admin/views/AdminDashboardView.php';
require_once ROOT . '/admin/views/ReferenceView.php';
require_once ROOT . '/admin/views/UsersView.php';
require_once ROOT . '/admin/views/UserFormView.php';

// Administration module. Every action checks the role first (requireRole for pages,
// requireAdminAjax for the JSON endpoints). Reference rows and accounts are normally deactivated.
// The ONLY real deletions of the application are here, for the administrator alone:
//   deleteRow()     -> a reference row that nothing uses (the foreign keys refuse otherwise);
//   deleteUser()    -> an account that nothing uses (never one's own account);
//   deleteProject() -> an archived project, reference typed again, snapshot in the audit log.
// Each one writes the deleted row to the audit log.
class AdminController extends Controller
{
    // THE whitelist of manageable reference data: one entry per screen.
    // Field types: text, number, date, select. 'ref' = options read from another entity.
    private static $entities = array(
        'regions' => array(
            'label' => 'Regions', 'model' => 'Region',
            'fields' => array(
                'name' => array('label' => 'Name', 'type' => 'text', 'required' => true, 'max' => 60, 'unique' => true),
            ),
        ),
        'institutions' => array(
            'label' => 'Institutions', 'model' => 'Institution',
            'fields' => array(
                'name'      => array('label' => 'Name', 'type' => 'text', 'required' => true, 'max' => 190),
                'acronym'   => array('label' => 'Acronym', 'type' => 'text', 'required' => true, 'max' => 20, 'unique' => true, 'case' => 'upper'),
                'type'      => array('label' => 'Type', 'type' => 'select', 'required' => true,
                                     'options' => array('university' => 'University', 'school' => 'School', 'research_centre' => 'Research centre')),
                'wilaya'    => array('label' => 'Wilaya', 'type' => 'text', 'max' => 60),
                'region_id' => array('label' => 'Region', 'type' => 'select', 'required' => true, 'ref' => array('regions', 'name')),
                'requires_account_validation' => array('label' => 'New researcher accounts', 'type' => 'select', 'required' => true,
                                     'options' => array('1' => 'Approved by the institution', '0' => 'Active at once')),
            ),
        ),
        'project_types' => array(
            'label' => 'Project types', 'model' => 'ProjectType',
            'fields' => array(
                'code'        => array('label' => 'Code', 'type' => 'text', 'required' => true, 'max' => 20, 'unique' => true, 'case' => 'lower'),
                'name'        => array('label' => 'Name', 'type' => 'text', 'required' => true, 'max' => 80),
                'budget_rule' => array('label' => 'Budget rule', 'type' => 'select', 'required' => true,
                                       'options' => array('none' => 'None (hidden)', 'optional' => 'Optional', 'required' => 'Required to declare a submission')),
            ),
        ),
        'programmes' => array(
            'label' => 'Programmes', 'model' => 'Programme',
            'fields' => array(
                'acronym' => array('label' => 'Acronym', 'type' => 'text', 'required' => true, 'max' => 40, 'unique' => true),
                'name'    => array('label' => 'Name', 'type' => 'text', 'required' => true, 'max' => 190),
                'funder'  => array('label' => 'Funder', 'type' => 'text', 'max' => 150),
                'scope'   => array('label' => 'Scope', 'type' => 'select', 'required' => true,
                                   'options' => array('national' => 'National', 'international' => 'International')),
                'website' => array('label' => 'Website', 'type' => 'text', 'max' => 255, 'url' => true),
            ),
        ),
        'calls' => array(
            'label' => 'Calls', 'model' => 'Call',
            'fields' => array(
                'programme_id' => array('label' => 'Programme', 'type' => 'select', 'required' => true, 'ref' => array('programmes', 'acronym')),
                'title'        => array('label' => 'Title', 'type' => 'text', 'required' => true, 'max' => 190),
                'year'         => array('label' => 'Year', 'type' => 'number', 'required' => true, 'int' => true, 'min' => 2000, 'max' => 2100),
                'open_date'    => array('label' => 'Opens', 'type' => 'date'),
                'close_date'   => array('label' => 'Closes', 'type' => 'date'),
                'result_date'  => array('label' => 'Results', 'type' => 'date'),
            ),
        ),
        'countries' => array(
            'label' => 'Countries', 'model' => 'Country',
            'fields' => array(
                'iso2'      => array('label' => 'ISO code', 'type' => 'text', 'required' => true, 'max' => 2, 'unique' => true, 'case' => 'upper',
                                     'pattern' => '/^[A-Z]{2}$/', 'patternMessage' => 'Use exactly two letters (for example DZ).'),
                'name_en'   => array('label' => 'Name (English)', 'type' => 'text', 'required' => true, 'max' => 100),
                'name_fr'   => array('label' => 'Name (French)', 'type' => 'text', 'required' => true, 'max' => 100),
                'continent' => array('label' => 'Continent', 'type' => 'select', 'required' => true,
                                     'options' => array('Africa' => 'Africa', 'Europe' => 'Europe', 'Asia' => 'Asia',
                                                        'North America' => 'North America', 'South America' => 'South America', 'Oceania' => 'Oceania')),
                'lat'       => array('label' => 'Latitude', 'type' => 'number', 'min' => -90, 'max' => 90),
                'lng'       => array('label' => 'Longitude', 'type' => 'number', 'min' => -180, 'max' => 180),
            ),
        ),
        'failure_reasons' => array(
            'label' => 'Failure reasons', 'model' => 'FailureReason',
            'fields' => array(
                'code'     => array('label' => 'Code', 'type' => 'text', 'required' => true, 'max' => 20, 'unique' => true, 'case' => 'upper'),
                'label'    => array('label' => 'Label', 'type' => 'text', 'required' => true, 'max' => 150),
                'category' => array('label' => 'Category', 'type' => 'select', 'required' => true,
                                    'options' => array('eligibility' => 'Eligibility', 'partners' => 'Partners', 'deadline' => 'Deadline',
                                                       'budget' => 'Budget', 'scientific_quality' => 'Scientific quality',
                                                       'evaluation_criteria' => 'Evaluation criteria', 'other' => 'Other')),
            ),
        ),
        'support_need_types' => array(
            'label' => 'Support needs', 'model' => 'SupportNeedType',
            'fields' => array(
                'code'  => array('label' => 'Code', 'type' => 'text', 'required' => true, 'max' => 30, 'unique' => true, 'case' => 'upper'),
                'label' => array('label' => 'Label', 'type' => 'text', 'required' => true, 'max' => 120),
            ),
        ),
        // Public email providers refused at registration (only institutional emails are accepted).
        'blocked_email_domains' => array(
            'label' => 'Blocked email domains', 'model' => 'BlockedEmailDomain',
            'fields' => array(
                'domain' => array('label' => 'Domain', 'type' => 'text', 'required' => true, 'max' => 100, 'unique' => true, 'case' => 'lower',
                                  'pattern' => '/^[a-z0-9-]+(\\.[a-z0-9-]+)+$/', 'patternMessage' => 'Write a domain such as gmail.com (without @).'),
            ),
        ),
    );

    // ------------------------------------------------------------------ pages

    // ?page=admin without an action goes to the dashboard
    public function index()
    {
        $this->redirect('admin', 'dashboard');
    }

    public function dashboard()
    {
        $this->requireRole('admin');
        $stats = new AdminStats();

        $view = new AdminDashboardView();
        $view->render(array(
            'title'    => 'Administration dashboard',
            'userName' => Auth::user()['name'],
            'stats'    => $stats->overview(),
            'entities' => $this->entityLabels(),
        ));
    }

    // Shell of a reference-data screen: the table and the form are built by admin.js through Ajax.
    public function reference()
    {
        $this->requireRole('admin');
        $entity = $this->request->get('entity', 'regions');
        if (!isset(self::$entities[$entity])) {
            $this->redirect('admin', 'reference', array('entity' => 'regions'));
        }

        $view = new ReferenceView();
        $view->render(array(
            'title'    => self::$entities[$entity]['label'],
            'entity'   => $entity,
            'entities' => $this->entityLabels(),
            'csrf'     => Csrf::token(),
        ));
    }

    // ------------------------------------------------------------------ Ajax endpoints (JSON)

    // GET: the form description and all rows of one entity.
    public function list()
    {
        $this->requireAdminAjax();
        $entity = $this->entityFromRequest($this->request->get('entity', ''));
        $definition = self::$entities[$entity];
        $model = $this->modelFor($entity);

        $fields = array();
        foreach ($definition['fields'] as $name => $field) {
            $fields[] = array(
                'name'     => $name,
                'label'    => $field['label'],
                'type'     => $field['type'],
                'required' => !empty($field['required']),
                'max'      => isset($field['max']) ? $field['max'] : null,
                'options'  => $this->optionsFor($field),
            );
        }

        $rows = array();
        foreach ($model->all() as $row) {
            $values = array();
            $display = array();
            foreach ($definition['fields'] as $name => $field) {
                $values[$name] = $row[$name];
                $display[$name] = $this->displayValue($field, $row[$name]);
            }
            $rows[] = array('id' => (int) $row['id'], 'is_active' => (int) $row['is_active'], 'values' => $values, 'display' => $display);
        }

        $this->json(true, '', array('entity' => $entity, 'label' => $definition['label'], 'fields' => $fields, 'rows' => $rows));
    }

    // POST: create (no id) or update (id) one row. Server-side validation; errors come back per field.
    public function save()
    {
        $this->requireAdminAjax(true);
        $entity = $this->entityFromRequest($this->request->post('entity', ''));
        $definition = self::$entities[$entity];
        $model = $this->modelFor($entity);

        $id = $this->request->post('id', '');
        $existing = null;
        if ($id !== '') {
            $existing = ctype_digit($id) ? $model->find((int) $id) : null;
            if ($existing === null) {
                $this->json(false, 'This record does not exist.');
            }
        }

        $result = $this->validateRow($definition, $model, $existing === null ? 0 : (int) $existing['id']);
        if (!empty($result['errors'])) {
            $this->json(false, 'Please correct the highlighted fields.', null, $result['errors']);
        }

        $audit = new AuditLog();
        try {
            if ($existing === null) {
                if ($entity === 'institutions') {
                    // An institution created by the administrator is trusted: verified at once.
                    // (Self-registered institutions are verified by the gestionnaire instead.)
                    $result['data']['verification_status'] = 'verified';
                    $result['data']['verified_by'] = Auth::id();
                    $result['data']['verified_at'] = date('Y-m-d H:i:s');
                }
                $newId = $model->insert($result['data']);
                $audit->record(Auth::id(), 'create_reference', $entity, $newId, null, $result['data']);
                $message = 'Record created.';
            } else {
                $model->update($existing['id'], $result['data']);
                $audit->record(Auth::id(), 'update_reference', $entity, $existing['id'], $this->pick($existing, $result['data']), $result['data']);
                $message = 'Record updated.';
            }
        } catch (PDOException $e) {
            // 23000 = a unique constraint we could not pre-check (e.g. same call title in the same programme)
            if ($e->getCode() === '23000') {
                $this->json(false, 'This record already exists (duplicate value).');
            }
            throw $e;
        }
        $this->json(true, $message);
    }

    // POST: deactivate or reactivate a row. Rows are never deleted because projects may use them.
    public function toggleActive()
    {
        $this->requireAdminAjax(true);
        $entity = $this->entityFromRequest($this->request->post('entity', ''));
        $model = $this->modelFor($entity);

        $id = $this->request->post('id', '');
        $row = ctype_digit($id) ? $model->find((int) $id) : null;
        if ($row === null) {
            $this->json(false, 'This record does not exist.');
        }

        $newValue = (int) $row['is_active'] === 1 ? 0 : 1;
        $model->update($row['id'], array('is_active' => $newValue));

        $audit = new AuditLog();
        $audit->record(Auth::id(), 'toggle_reference', $entity, $row['id'], array('is_active' => (int) $row['is_active']), array('is_active' => $newValue));
        $this->json(true, $newValue === 1 ? 'Record reactivated.' : 'Record deactivated.');
    }

    // POST (Ajax): real deletion of a reference row, only when nothing uses it.
    public function deleteRow()
    {
        $this->requireAdminAjax(true);
        $entity = $this->entityFromRequest($this->request->post('entity', ''));
        $model = $this->modelFor($entity);

        $id = $this->request->post('id', '');
        $row = ctype_digit($id) ? $model->find((int) $id) : null;
        if ($row === null) {
            $this->json(false, 'This record does not exist.');
        }
        if (!$model->deleteIfUnused($row['id'])) {
            $this->json(false, 'This record is used by other data, so it cannot be deleted. Deactivate it instead.');
        }
        $audit = new AuditLog();
        $audit->record(Auth::id(), 'delete_reference', $entity, $row['id'], $row, null);
        $this->json(true, 'Record deleted.');
    }

    // ------------------------------------------------------------------ users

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

    // JSON endpoints answer in JSON (not with an HTML page) when the caller is not an administrator.
    private function requireAdminAjax($postOnly = false)
    {
        if (!Auth::hasRole('admin')) {
            http_response_code(403);
            $this->json(false, 'Access denied.');
        }
        if ($postOnly) {
            if (!$this->request->isPost()) {
                http_response_code(405);
                $this->json(false, 'This action requires a POST request.');
            }
            if (!$this->csrfIsValid()) {
                http_response_code(403);
                $this->json(false, 'Your session has expired. Please reload the page.');
            }
        }
    }

    private function entityFromRequest($name)
    {
        if (!isset(self::$entities[$name])) {
            $this->json(false, 'Unknown data set.');
        }
        return $name;
    }

    private function modelFor($entity)
    {
        $class = self::$entities[$entity]['model'];
        return new $class();
    }

    private function entityLabels()
    {
        $labels = array();
        foreach (self::$entities as $key => $definition) {
            $labels[$key] = $definition['label'];
        }
        return $labels;
    }

    // Options of a select field: array(array(value, label, active)).
    private function optionsFor(array $field)
    {
        $options = array();
        if (isset($field['options'])) {
            foreach ($field['options'] as $value => $label) {
                $options[] = array('value' => (string) $value, 'label' => $label, 'active' => true);
            }
        } elseif (isset($field['ref'])) {
            $model = $this->modelFor($field['ref'][0]);
            foreach ($model->all() as $row) {
                $options[] = array('value' => (string) $row['id'], 'label' => $row[$field['ref'][1]], 'active' => (int) $row['is_active'] === 1);
            }
        }
        return $options;
    }

    private function displayValue(array $field, $value)
    {
        if ($value === null) {
            return '';
        }
        if ($field['type'] === 'select') {
            foreach ($this->optionsFor($field) as $option) {
                if ($option['value'] === (string) $value) {
                    return $option['label'];
                }
            }
        }
        return (string) $value;
    }

    // Validates the POST against the whitelist definition. Returns array('data' => ..., 'errors' => field => message).
    private function validateRow(array $definition, Model $model, $currentId)
    {
        $errors = array();
        $data = array();

        foreach ($definition['fields'] as $name => $field) {
            $value = trim($this->request->post($name, ''));

            if ($value === '') {
                if (!empty($field['required'])) {
                    $errors[$name] = $field['label'] . ' is required.';
                }
                $data[$name] = null;
                continue;
            }

            if (isset($field['case'])) {
                $value = $field['case'] === 'upper' ? mb_strtoupper($value) : mb_strtolower($value);
            }
            $message = $this->checkValue($field, $value);
            if ($message !== null) {
                $errors[$name] = $message;
                continue;
            }
            if (!empty($field['unique']) && $model->existsWhere($name, $value, $currentId)) {
                $errors[$name] = $field['label'] . ' "' . $value . '" already exists.';
                continue;
            }
            $data[$name] = $value;
        }

        // Cross-field rule for calls
        if (isset($data['open_date'], $data['close_date']) && $data['close_date'] < $data['open_date']) {
            $errors['close_date'] = 'The closing date cannot be before the opening date.';
        }
        return array('data' => $data, 'errors' => $errors);
    }

    // Returns an error message, or null when the value is valid for this field type.
    private function checkValue(array $field, $value)
    {
        if (isset($field['max']) && $field['type'] === 'text' && mb_strlen($value) > $field['max']) {
            return $field['label'] . ' must not exceed ' . $field['max'] . ' characters.';
        }
        if (isset($field['pattern']) && !preg_match($field['pattern'], $value)) {
            return $field['patternMessage'];
        }
        if (!empty($field['url']) && !preg_match('#^https?://#i', $value)) {
            return $field['label'] . ' must start with http:// or https://.';
        }

        if ($field['type'] === 'number') {
            if (!is_numeric($value)) {
                return $field['label'] . ' must be a number.';
            }
            if (!empty($field['int']) && (string) (int) $value !== $value) {
                return $field['label'] . ' must be a whole number.';
            }
            if ((isset($field['min']) && $value < $field['min']) || (isset($field['max']) && $value > $field['max'])) {
                return $field['label'] . ' must be between ' . $field['min'] . ' and ' . $field['max'] . '.';
            }
        }
        if ($field['type'] === 'date') {
            $date = DateTime::createFromFormat('Y-m-d', $value);
            if ($date === false || $date->format('Y-m-d') !== $value) {
                return $field['label'] . ' is not a valid date.';
            }
        }
        if ($field['type'] === 'select') {
            $allowed = array();
            foreach ($this->optionsFor($field) as $option) {
                $allowed[] = $option['value'];
            }
            if (!in_array($value, $allowed, true)) {
                return 'Please choose a valid ' . strtolower($field['label']) . '.';
            }
        }
        return null;
    }

    // Old values of the changed fields, for the audit log.
    private function pick(array $row, array $newData)
    {
        return array_intersect_key($row, $newData);
    }

    // ------------------------------------------------------------------ user helpers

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
