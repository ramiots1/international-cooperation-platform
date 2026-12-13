<?php
require_once ROOT . '/core/Controller.php';
require_once ROOT . '/app/models/Project.php';
require_once ROOT . '/app/models/ProjectType.php';
require_once ROOT . '/app/models/Programme.php';
require_once ROOT . '/app/models/Call.php';
require_once ROOT . '/app/models/SupportNeedType.php';
require_once ROOT . '/app/models/ProjectSupportNeed.php';
require_once ROOT . '/app/models/ProjectStatusHistory.php';
require_once ROOT . '/app/models/ProjectPartner.php';
require_once ROOT . '/app/models/Institution.php';
require_once ROOT . '/app/views/projects/MyProjectsView.php';
require_once ROOT . '/app/views/projects/ProjectShowView.php';
require_once ROOT . '/app/views/projects/IntentionFormView.php';
require_once ROOT . '/app/views/projects/ProjectFormView.php';
require_once ROOT . '/app/views/projects/DirectDeclarationView.php';

// Holder workspace. Every action starts with the same guards:
// logged in -> role holder -> the project belongs to this holder -> status allows it -> CSRF token (POST).
class ProjectController extends Controller
{
    // Fields read from the forms.
    private static $intentionFields = array('title', 'project_type_id', 'summary', 'programme_id');
    private static $projectFields   = array('title', 'project_type_id', 'scope', 'programme_id', 'call_id',
                                            'summary', 'estimated_budget', 'currency');
    private static $directFields    = array('title', 'project_type_id', 'scope', 'programme_id', 'call_id',
                                            'summary', 'estimated_budget', 'currency', 'submission_date',
                                            'external_reference');

    // ------------------------------------------------------------------ list and detail

    public function index()
    {
        $this->requireRole('holder');
        $projects = new Project();

        $view = new MyProjectsView();
        $view->render(array(
            'title'    => 'My projects',
            'projects' => $projects->findByHolder(Auth::id()),
            'counts'   => $projects->countByStatus(Auth::id()),
        ));
    }

    public function show()
    {
        $project = $this->ownedProject();
        $projects = new Project();
        $history = new ProjectStatusHistory();
        $needs = new ProjectSupportNeed();
        $partners = new ProjectPartner();
        $programmes = new Programme();

        $view = new ProjectShowView();
        $view->render(array(
            'title'      => $project['reference'] . ' - ' . $project['title'],
            'project'    => $project,
            'history'    => $history->findByProject($project['id']),
            'needs'      => $needs->findByProject($project['id']),
            'partners'   => $partners->findByProject($project['id']),
            'readiness'  => $this->readiness($projects, $project),
            'programmes' => $programmes->activeOrCurrent(),
        ));
    }

    // ------------------------------------------------------------------ create

    public function createIntention()
    {
        $this->requireRole('holder');
        $options = $this->formOptions(null);
        $raw = $this->emptyInput(self::$intentionFields);
        $selectedNeeds = array();
        $errors = array();

        if ($this->request->isPost()) {
            $this->requireCsrf('project', 'index');
            $raw = $this->readFields(self::$intentionFields);
            $selectedNeeds = $this->readNeeds($options['needTypes']);
            $context = $this->newRecordContext();
            $result = $this->prepare($raw, 'intention', $context, $options);
            $errors = $result['errors'];

            if (empty($errors)) {
                $data = array_merge($result['data'], $context, array(
                    'status'            => 'intention',
                    'validation_status' => 'not_required',
                    'created_by'        => Auth::id(),
                ));
                $projects = new Project();
                $id = $projects->createProject($data, null, $selectedNeeds);
                $this->flash('success', 'Intention saved.');
                $this->redirect('project', 'show', array('id' => $id));
            }
        }

        $view = new IntentionFormView();
        $view->render($this->intentionViewData('New intention', 'createIntention', $raw, $errors, $options, $selectedNeeds, null));
    }

    public function createDraft()
    {
        $this->requireRole('holder');
        $options = $this->formOptions(null);
        $raw = $this->emptyInput(self::$projectFields);
        $raw['currency'] = 'DZD';
        $errors = array();

        if ($this->request->isPost()) {
            $this->requireCsrf('project', 'index');
            $raw = $this->readFields(self::$projectFields);
            $context = $this->newRecordContext();
            $result = $this->prepare($raw, 'draft', $context, $options);
            $errors = $result['errors'];

            if (empty($errors)) {
                $data = array_merge($result['data'], $context, array(
                    'status'            => 'draft',
                    'validation_status' => 'not_required',
                    'created_by'        => Auth::id(),
                ));
                $projects = new Project();
                $id = $projects->createProject($data);
                $this->flash('success', 'Draft saved. You can complete it later.');
                $this->redirect('project', 'show', array('id' => $id));
            }
        }

        $view = new ProjectFormView();
        $view->render($this->projectViewData('New project', 'createDraft', 'draft', $raw, $errors, $options, array()));
    }

    // Direct declaration: a project already submitted outside the platform. Locked right after creation.
    public function declareDirect()
    {
        $this->requireRole('holder');
        $options = $this->formOptions(null);
        $raw = $this->emptyInput(self::$directFields);
        $raw['currency'] = 'DZD';
        $errors = array();

        if ($this->request->isPost()) {
            $this->requireCsrf('project', 'index');
            $raw = $this->readFields(self::$directFields);
            $context = $this->newRecordContext();
            $result = $this->prepare($raw, 'submitted', $context, $options);
            $errors = $result['errors'];

            if (empty($errors)) {
                // Institution validation: pending until the manager confirms (screens come in a later phase).
                $institutions = new Institution();
                $institution = $institutions->find($context['institution_id']);
                $validation = $institution['validation_mode'] === 'none' ? 'not_required' : 'pending';

                $data = array_merge($result['data'], $context, array(
                    'status'            => 'submitted',
                    'validation_status' => $validation,
                    'created_by'        => Auth::id(),
                ));
                $projects = new Project();
                $id = $projects->createProject($data, 'Direct declaration');
                $this->flash('success', 'Project declared as submitted. It is now locked.');
                $this->redirect('project', 'show', array('id' => $id));
            }
        }

        $view = new DirectDeclarationView();
        $view->render($this->projectViewData('Declare an already submitted project', 'declareDirect', 'submitted', $raw, $errors, $options, array()));
    }

    // ------------------------------------------------------------------ edit

    public function edit()
    {
        $project = $this->ownedProject();

        // BR2, enforced on the server: a locked project cannot be edited, whatever the browser sends.
        if (!Project::isEditable($project['status'])) {
            $this->flash('error', 'This project is locked and can no longer be edited.');
            $this->redirect('project', 'show', array('id' => $project['id']));
        }

        if ($project['status'] === 'intention') {
            $this->editIntention($project);
        } else {
            $this->editProject($project);
        }
    }

    private function editIntention(array $project)
    {
        $options = $this->formOptions($project);
        $needs = new ProjectSupportNeed();
        $selectedNeeds = array();
        foreach ($needs->findByProject($project['id']) as $need) {
            $selectedNeeds[$need['support_need_type_id']] = (string) $need['comment'];
        }
        $raw = $this->inputFromProject($project, self::$intentionFields);
        $errors = array();

        if ($this->request->isPost()) {
            $this->requireCsrf('project', 'show', $project['id']);
            $raw = $this->readFields(self::$intentionFields);
            $selectedNeeds = $this->readNeeds($options['needTypes']);
            $result = $this->prepare($raw, 'intention', $project, $options);
            $errors = $result['errors'];

            if (empty($errors)) {
                $projects = new Project();
                $projects->updateEditable($project['id'], $result['data'], $selectedNeeds);
                $this->flash('success', 'Intention updated.');
                $this->redirect('project', 'show', array('id' => $project['id']));
            }
        }

        $view = new IntentionFormView();
        $view->render($this->intentionViewData('Edit the intention', 'edit', $raw, $errors, $options, $selectedNeeds, $project));
    }

    private function editProject(array $project)
    {
        $options = $this->formOptions($project);
        $raw = $this->inputFromProject($project, self::$projectFields);
        $errors = array();

        if ($this->request->isPost()) {
            $this->requireCsrf('project', 'show', $project['id']);
            $raw = $this->readFields(self::$projectFields);
            // The record must keep every field its CURRENT status requires (e.g. a preparation keeps its call).
            $result = $this->prepare($raw, $project['status'], $project, $options);
            $errors = $result['errors'];

            if (empty($errors)) {
                $projects = new Project();
                $projects->updateEditable($project['id'], $result['data']);
                $this->flash('success', 'Project saved.');
                $this->redirect('project', 'show', array('id' => $project['id']));
            }
        }

        $readiness = $this->readiness(new Project(), $project);
        $view = new ProjectFormView();
        $view->render($this->projectViewData('Edit the project', 'edit', $project['status'], $raw, $errors, $options, $readiness, $project));
    }

    // ------------------------------------------------------------------ status changes

    // intention -> draft: same row, new status, one new history row.
    public function convert()
    {
        $project = $this->ownedProject();
        $this->requirePost($project['id']);
        $this->requireCsrf('project', 'show', $project['id']);

        $options = $this->formOptions($project);
        $raw = $this->readFields(array('scope', 'programme_id'));
        $result = $this->prepare($raw, 'draft', $project, $options);

        if (!empty($result['errors'])) {
            $this->flash('error', implode(' ', $result['errors']));
            $this->redirect('project', 'show', array('id' => $project['id']));
        }

        $projects = new Project();
        $outcome = $projects->changeStatus($project['id'], 'draft', Auth::id(), false, null, $result['data']);
        $this->flashOutcome($outcome, 'The intention is now a draft.');
        $this->redirect('project', 'show', array('id' => $project['id']));
    }

    // draft -> preparation, only when nothing is missing.
    public function toPreparation()
    {
        $project = $this->ownedProject();
        $this->requirePost($project['id']);
        $this->requireCsrf('project', 'show', $project['id']);

        $projects = new Project();
        $outcome = $projects->changeStatus($project['id'], 'preparation', Auth::id());
        $this->flashOutcome($outcome, 'The project is now in preparation.');
        $this->redirect('project', 'show', array('id' => $project['id']));
    }

    private function flashOutcome(array $outcome, $successMessage)
    {
        if ($outcome['success']) {
            $this->flash('success', $successMessage);
        } else {
            $this->flash('error', 'Not possible: ' . implode(', ', $outcome['errors']) . '.');
        }
    }

    // ------------------------------------------------------------------ guards

    // The project of the URL (?id=), only if it belongs to the logged-in holder. Otherwise 403.
    private function ownedProject()
    {
        $this->requireRole('holder');
        $id = $this->request->get('id', '');
        $project = null;
        if (ctype_digit($id)) {
            $projects = new Project();
            $project = $projects->findOwned((int) $id, Auth::id());
        }
        if ($project === null) {
            $this->deny();
        }
        return $project;
    }

    private function requirePost($projectId)
    {
        if (!$this->request->isPost()) {
            $this->redirect('project', 'show', array('id' => $projectId));
        }
    }

    // Stops with an error message when the CSRF token is missing or wrong.
    private function requireCsrf($page, $action, $id = null)
    {
        if (!$this->csrfIsValid()) {
            $this->flash('error', 'Your session has expired. Please try again.');
            $this->redirect($page, $action, $id === null ? array() : array('id' => $id));
        }
    }

    // Institution and holder always come from the session, never from the form.
    private function newRecordContext()
    {
        $user = Auth::user();
        if ($user['institution_id'] === null) {
            $this->flash('error', 'Your account is not linked to any institution.');
            $this->redirect('project', 'index');
        }
        return array('institution_id' => $user['institution_id'], 'holder_id' => $user['id']);
    }

    // ------------------------------------------------------------------ reading and validating input

    private function readFields(array $fields)
    {
        $raw = array();
        foreach ($fields as $field) {
            $raw[$field] = trim($this->request->post($field, ''));
        }
        return $raw;
    }

    private function emptyInput(array $fields)
    {
        return array_fill_keys($fields, '');
    }

    private function inputFromProject(array $project, array $fields)
    {
        $raw = array();
        foreach ($fields as $field) {
            $raw[$field] = $project[$field] === null ? '' : (string) $project[$field];
        }
        if (isset($raw['currency']) && $raw['currency'] === '') {
            $raw['currency'] = 'DZD';
        }
        return $raw;
    }

    // Ticked support needs: array(typeId => comment).
    private function readNeeds(array $needTypes)
    {
        $ticked = $this->request->postArray('need');
        $comments = $this->request->postArray('need_comment');
        $needs = array();
        foreach ($needTypes as $type) {
            $id = (string) $type['id'];
            if (isset($ticked[$id])) {
                $comment = isset($comments[$id]) ? mb_substr(trim($comments[$id]), 0, 255) : '';
                $needs[(int) $id] = $comment;
            }
        }
        return $needs;
    }

    // Dropdown content. Inactive rows are hidden, except the ones the edited project already uses.
    private function formOptions($project)
    {
        $types = new ProjectType();
        $programmes = new Programme();
        $calls = new Call();
        $needTypes = new SupportNeedType();
        return array(
            'types'      => $types->activeOrCurrent($project ? $project['project_type_id'] : null),
            'programmes' => $programmes->activeOrCurrent($project ? $project['programme_id'] : null),
            'calls'      => $calls->activeOrCurrent($project ? $project['call_id'] : null),
            'needTypes'  => $needTypes->allActive(),
        );
    }

    // Cleans the raw input and validates it. Returns array('data' => values to store, 'errors' => field => message).
    // $context = institution_id / holder_id (new record) or the stored project (edit).
    private function prepare(array $raw, $status, array $context, array $options)
    {
        $errors = array();
        $data = array();
        foreach ($raw as $field => $value) {
            $data[$field] = ($value === '') ? null : $value;
        }

        if (isset($data['title']) && mb_strlen($data['title']) > 255) {
            $errors['title'] = 'The title must not exceed 255 characters.';
        }

        // The budget rule always comes from the database type, never from the browser.
        $rule = 'optional';
        if (array_key_exists('project_type_id', $data) && $data['project_type_id'] !== null) {
            $type = $this->findRow($options['types'], $data['project_type_id']);
            if ($type === null) {
                $errors['project_type_id'] = 'Invalid project type.';
            } else {
                $data['project_type_id'] = (int) $type['id'];
                $rule = $type['budget_rule'];
            }
        } elseif (isset($context['project_type_id'])) {
            $rule = $this->ruleOfType($options['types'], $context['project_type_id']);
        }

        if (isset($data['scope']) && !in_array($data['scope'], array('national', 'international'), true)) {
            $errors['scope'] = 'Invalid scope.';
        }

        if (isset($data['programme_id'])) {
            $programme = $this->findRow($options['programmes'], $data['programme_id']);
            if ($programme === null) {
                $errors['programme_id'] = 'Invalid programme.';
            } else {
                $data['programme_id'] = (int) $programme['id'];
            }
        }

        if (isset($data['call_id'])) {
            $call = $this->findRow($options['calls'], $data['call_id']);
            if ($call === null) {
                $errors['call_id'] = 'Invalid call.';
            } else {
                $data['call_id'] = (int) $call['id'];
                if (!isset($data['programme_id'])) {
                    $data['programme_id'] = (int) $call['programme_id']; // the call decides the programme
                } elseif ($data['programme_id'] !== (int) $call['programme_id']) {
                    $errors['call_id'] = 'This call does not belong to the selected programme.';
                }
            }
        }

        $this->prepareBudget($data, $rule, $errors);

        if (isset($data['submission_date'])) {
            if (!$this->isValidDate($data['submission_date'])) {
                $errors['submission_date'] = 'Invalid date (use YYYY-MM-DD).';
            } elseif ($data['submission_date'] > date('Y-m-d')) {
                $errors['submission_date'] = 'The submission date cannot be in the future.';
            }
        }
        if (isset($data['external_reference']) && mb_strlen($data['external_reference']) > 120) {
            $errors['external_reference'] = '120 characters maximum.';
        }

        // Gate: the fields this status requires (one rule, in Project::missingFieldsFor()).
        $projects = new Project();
        $candidate = array_merge($context, $data, array('budget_rule' => $rule));
        foreach ($projects->missingFieldsFor($candidate, $status) as $field => $label) {
            if (!isset($errors[$field])) {
                $errors[$field] = $label . ' is required.';
            }
        }

        return array('data' => $data, 'errors' => $errors);
    }

    // Budget rule: none -> always NULL; otherwise a positive estimate with a currency.
    private function prepareBudget(array &$data, $rule, array &$errors)
    {
        if (!array_key_exists('estimated_budget', $data)) {
            return;
        }
        if ($rule === 'none') {
            $data['estimated_budget'] = null;
            $data['currency'] = null;
            return;
        }
        if ($data['estimated_budget'] === null) {
            $data['currency'] = null;
            return;
        }

        $number = str_replace(array(' ', ','), array('', '.'), $data['estimated_budget']);
        if (!is_numeric($number) || (float) $number < 0 || (float) $number >= 10000000000) {
            $errors['estimated_budget'] = 'Invalid amount (enter a positive number).';
            return;
        }
        $data['estimated_budget'] = number_format((float) $number, 2, '.', '');
        if (!in_array($data['currency'], array('DZD', 'EUR'), true)) {
            $errors['currency'] = 'Invalid currency.';
        }
    }

    private function isValidDate($text)
    {
        $date = DateTime::createFromFormat('Y-m-d', $text);
        return $date !== false && $date->format('Y-m-d') === $text;
    }

    // Finds a row of an option list by id (the list is already limited to allowed rows).
    private function findRow(array $rows, $id)
    {
        foreach ($rows as $row) {
            if ((string) $row['id'] === (string) $id) {
                return $row;
            }
        }
        return null;
    }

    private function ruleOfType(array $types, $typeId)
    {
        $type = $this->findRow($types, $typeId);
        return $type === null ? 'optional' : $type['budget_rule'];
    }

    // What is still missing for the next stage (empty list = ready).
    private function readiness(Project $projects, array $project)
    {
        $next = Project::nextStage($project['status']);
        if ($next === null) {
            return array('next' => null, 'missing' => array());
        }
        $missing = $projects->missingFieldsFor($project, $next);
        // The submission date is entered when declaring, so it is not a "missing" item before that.
        unset($missing['submission_date']);
        return array('next' => $next, 'missing' => $missing);
    }

    // ------------------------------------------------------------------ view data

    private function intentionViewData($title, $action, array $raw, array $errors, array $options, array $selectedNeeds, $project)
    {
        $user = Auth::user();
        $institutions = new Institution();
        $institution = $institutions->find($user['institution_id']);
        return array(
            'title'         => $title,
            'formUrl'       => 'index.php?page=project&action=' . $action . ($project ? '&id=' . $project['id'] : ''),
            'input'         => $raw,
            'errors'        => $errors,
            'types'         => $options['types'],
            'programmes'    => $options['programmes'],
            'needTypes'     => $options['needTypes'],
            'selectedNeeds' => $selectedNeeds,
            'institution'   => $institution['name'],
            'cancelUrl'     => $project ? 'index.php?page=project&action=show&id=' . $project['id'] : 'index.php?page=project',
        );
    }

    private function projectViewData($title, $action, $status, array $raw, array $errors, array $options, array $readiness, $project = null)
    {
        $user = Auth::user();
        $institutions = new Institution();
        $institution = $institutions->find($user['institution_id']);
        return array(
            'title'       => $title,
            'formUrl'     => 'index.php?page=project&action=' . $action . ($project ? '&id=' . $project['id'] : ''),
            'status'      => $status,
            'input'       => $raw,
            'errors'      => $errors,
            'types'       => $options['types'],
            'programmes'  => $options['programmes'],
            'calls'       => $options['calls'],
            'institution' => $institution['name'],
            'readiness'   => $readiness,
            'cancelUrl'   => $project ? 'index.php?page=project&action=show&id=' . $project['id'] : 'index.php?page=project',
        );
    }
}
