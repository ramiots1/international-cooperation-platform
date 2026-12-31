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
require_once ROOT . '/app/models/ProjectFailure.php';
require_once ROOT . '/app/models/ProjectEvaluation.php';
require_once ROOT . '/app/models/FailureReason.php';
require_once ROOT . '/app/models/Partner.php';
require_once ROOT . '/app/models/Country.php';
require_once ROOT . '/app/models/ProjectDocument.php';
require_once ROOT . '/app/models/Institution.php';
require_once ROOT . '/app/models/User.php';
require_once ROOT . '/app/views/projects/MyProjectsView.php';
require_once ROOT . '/app/views/projects/ProjectShowView.php';
require_once ROOT . '/app/views/projects/IntentionFormView.php';
require_once ROOT . '/app/views/projects/ProjectFormView.php';
require_once ROOT . '/app/views/projects/DirectDeclarationView.php';

// Project screens, shared by two roles:
//   - the holder (porteur): only the projects they hold;
//   - the institution: only the projects of its institution (it then acts on behalf of the holder).
// Every action starts with the same guards:
// logged in -> role porteur or institution -> the project is accessible to this account -> status allows it -> CSRF token (POST).
class ProjectController extends Controller
{
    // Fields read from the forms.
    private static $intentionFields = array('title', 'project_type_id', 'summary', 'programme_id');
    private static $projectFields   = array('title', 'project_type_id', 'scope', 'programme_id', 'call_id',
                                            'summary', 'estimated_budget', 'currency');
    private static $directFields    = array('title', 'project_type_id', 'scope', 'programme_id', 'call_id',
                                            'summary', 'estimated_budget', 'currency', 'submission_date',
                                            'external_reference');
    private static $holderFields    = array('holder_id', 'holder_name', 'holder_email');
    private static $resultFields    = array('final_status', 'decision_date', 'evaluator_comment');

    // Partner rows: form field => key of the row. Rows of the direct declaration form.
    private static $partnerFields = array(
        'partner_id' => 'partner_id', 'partner_name' => 'name', 'partner_country' => 'country_id',
        'partner_city' => 'city', 'partner_type' => 'partner_type', 'partner_parent' => 'parent_organisation',
        'partner_website' => 'website', 'partner_role' => 'role',
        'partner_contact_name' => 'contact_name', 'partner_contact_email' => 'contact_email',
    );
    const DECLARATION_PARTNER_ROWS = 3;

    // Statuses that the "Update the status" forms may ask for, with the message shown after success.
    // The transition table in Project decides whether the change is allowed from the current status.
    private static $statusMessages = array(
        'preparation' => 'The project is now in preparation.',
        'submitted'   => 'The submission is declared. The content of the project is now locked.',
        'evaluation'  => 'Status updated: under evaluation.',
        'accepted'    => 'Result recorded: accepted (funder\'s decision).',
        'refused'     => 'Result recorded: refused (funder\'s decision).',
        'abandoned'   => 'The project is recorded as abandoned.',
    );

    // ------------------------------------------------------------------ list and detail

    // "My projects" of the holder. The institution has its own list (institution/index).
    public function index()
    {
        $this->requireLogin();
        if (Auth::hasRole('institution')) {
            $this->redirect('institution', 'index');
        }
        $this->requireRole('porteur');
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
        $project = $this->accessibleProject();
        $projects = new Project();
        $history = new ProjectStatusHistory();
        $needs = new ProjectSupportNeed();
        $partners = new ProjectPartner();
        $failures = new ProjectFailure();
        $evaluations = new ProjectEvaluation();
        $reasons = new FailureReason();
        $programmes = new Programme();
        $documents = new ProjectDocument();

        $view = new ProjectShowView();
        $view->render(array(
            'title'          => $project['reference'] . ' - ' . $project['title'],
            'project'        => $project,
            'isInstitution'  => Auth::hasRole('institution'),
            'history'        => $history->findByProject($project['id']),
            'needs'          => $needs->findByProject($project['id']),
            'partners'       => $partners->findByProject($project['id']),
            'failures'       => $failures->findByProject($project['id']),
            'evaluations'    => $evaluations->findByProject($project['id']),
            'failureReasons' => $reasons->allActive(),
            'readiness'      => $this->readiness($projects, $project),
            'submitMissing'  => $this->submitMissing($projects, $project),
            'programmes'     => $programmes->activeOrCurrent(),
            'documents'      => $documents->findByProject($project['id']),
            'docTypes'       => ProjectDocument::typesAllowedFor($project['status']),
            'countries'      => $this->countries(),
            'backUrl'        => $this->homeUrl(),
        ));
    }

    // ------------------------------------------------------------------ create

    public function createIntention()
    {
        $this->requireWorkspaceRole();
        $options = $this->formOptions(null);
        $raw = $this->emptyInput(self::$intentionFields);
        $holder = $this->emptyInput(self::$holderFields);
        $selectedNeeds = array();
        $errors = array();

        if ($this->request->isPost()) {
            $this->requireCsrf('project', 'index');
            $raw = $this->readFields(self::$intentionFields);
            $selectedNeeds = $this->readNeeds($options['needTypes']);
            $context = $this->newRecordContext();
            $holder = $this->readFields(self::$holderFields);
            $holderErrors = $this->applyHolder($holder, $context);
            $result = $this->prepare($raw, 'intention', $context, $options);
            $errors = array_merge($result['errors'], $holderErrors);

            if (empty($errors)) {
                $data = array_merge($result['data'], $context, $this->originData('intention'));
                $projects = new Project();
                $id = $projects->createProject($data, $this->creationComment(), $selectedNeeds);
                $this->flash('success', 'Intention saved.');
                $this->redirect('project', 'show', array('id' => $id));
            }
        }

        $view = new IntentionFormView();
        $view->render($this->intentionViewData('New intention', 'createIntention', $raw, $holder, $errors, $options, $selectedNeeds, null));
    }

    public function createDraft()
    {
        $this->requireWorkspaceRole();
        $options = $this->formOptions(null);
        $raw = $this->emptyInput(self::$projectFields);
        $raw['currency'] = 'DZD';
        $holder = $this->emptyInput(self::$holderFields);
        $selectedNeeds = array();
        $errors = array();

        if ($this->request->isPost()) {
            $this->requireCsrf('project', 'index');
            $raw = $this->readFields(self::$projectFields);
            $selectedNeeds = $this->readNeeds($options['needTypes']);
            $context = $this->newRecordContext();
            $holder = $this->readFields(self::$holderFields);
            $holderErrors = $this->applyHolder($holder, $context);
            $result = $this->prepare($raw, 'draft', $context, $options);
            $errors = array_merge($result['errors'], $holderErrors);

            if (empty($errors)) {
                $data = array_merge($result['data'], $context, $this->originData('draft'));
                $projects = new Project();
                $id = $projects->createProject($data, $this->creationComment(), $selectedNeeds);
                $this->flash('success', 'Draft saved. You can complete it later.');
                $this->redirect('project', 'show', array('id' => $id));
            }
        }

        $view = new ProjectFormView();
        $data = $this->projectViewData('New project', 'createDraft', 'draft', $raw, $holder, $errors, $options, array());
        $data['selectedNeeds'] = $selectedNeeds;
        $view->render($data);
    }

    // Direct declaration: a project already submitted outside the platform, possibly long ago
    // (already under evaluation, accepted or refused). Locked right after creation.
    public function declareDirect()
    {
        $this->requireWorkspaceRole();
        $options = $this->formOptions(null);
        $raw = $this->emptyInput(self::$directFields);
        $raw['currency'] = 'DZD';
        $holder = $this->emptyInput(self::$holderFields);
        $resultInput = $this->emptyInput(self::$resultFields);
        $resultInput['final_status'] = 'submitted';
        $selectedReasons = array();
        $partnerRows = array_fill(0, self::DECLARATION_PARTNER_ROWS, array());
        $errors = array();

        if ($this->request->isPost()) {
            $this->requireCsrf('project', 'index');
            $raw = $this->readFields(self::$directFields);
            $resultInput = $this->readFields(self::$resultFields);
            $selectedReasons = $this->readReasonIds();
            $partners = $this->readPartnerRows(self::DECLARATION_PARTNER_ROWS);
            $partnerRows = $partners['input'];
            $context = $this->newRecordContext();
            $context['partner_count'] = count($partners['rows']);
            $holder = $this->readFields(self::$holderFields);
            $holderErrors = $this->applyHolder($holder, $context);
            $result = $this->prepare($raw, 'submitted', $context, $options);
            $errors = array_merge($result['errors'], $holderErrors, $partners['errors']);

            if (empty($errors)) {
                $data = array_merge($result['data'], $context, $this->originData('submitted'));
                $final = $resultInput['final_status'];
                $hasResult = ($final === 'accepted' || $final === 'refused');
                $comment = (Auth::hasRole('institution') ? 'Direct declaration by the institution' : 'Direct declaration')
                         . ' (submitted on ' . formatDate($data['submission_date']) . ')';

                $projects = new Project();
                $outcome = $projects->declareProject($data, $final, array(
                    'fields'            => $hasResult ? array('decision_date' => $resultInput['decision_date']) : array(),
                    'failure_reasons'   => $selectedReasons,
                    'evaluator_comment' => $hasResult ? $resultInput['evaluator_comment'] : '',
                ), $comment, $partners['rows']);

                if ($outcome['success']) {
                    $this->flash('success', 'Project declared (' . statusLabel($final) . '). It is now locked.');
                    $this->redirect('project', 'show', array('id' => $outcome['id']));
                }
                $errors = $outcome['errors'];
            }
        }

        $reasons = new FailureReason();
        $view = new DirectDeclarationView();
        $data = $this->projectViewData('Declare an already submitted project', 'declareDirect', 'submitted', $raw, $holder, $errors, $options, array());
        $data['result'] = $resultInput;
        $data['failureReasons'] = $reasons->allActive();
        $data['selectedReasons'] = $selectedReasons;
        $data['partnerRows'] = $partnerRows;
        $data['countries'] = $this->countries();
        $view->render($data);
    }

    // ------------------------------------------------------------------ edit

    public function edit()
    {
        $project = $this->accessibleProject();

        // Enforced on the server: from "submitted" on, the content cannot be edited, whatever the browser sends.
        if (!Project::isEditable($project['status'])) {
            $this->flash('error', 'This project is locked and can no longer be edited. Only its status can be updated.');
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
        $selectedNeeds = $this->storedNeeds($project['id']);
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
        $view->render($this->intentionViewData('Edit the intention', 'edit', $raw, array(), $errors, $options, $selectedNeeds, $project));
    }

    private function editProject(array $project)
    {
        $options = $this->formOptions($project);
        $selectedNeeds = $this->storedNeeds($project['id']);
        $raw = $this->inputFromProject($project, self::$projectFields);
        $errors = array();

        if ($this->request->isPost()) {
            $this->requireCsrf('project', 'show', $project['id']);
            $raw = $this->readFields(self::$projectFields);
            $selectedNeeds = $this->readNeeds($options['needTypes']);
            // The record must keep every field its CURRENT status requires (e.g. a preparation keeps its call).
            $result = $this->prepare($raw, $project['status'], $project, $options);
            $errors = $result['errors'];

            if (empty($errors)) {
                $projects = new Project();
                $projects->updateEditable($project['id'], $result['data'], $selectedNeeds);
                $this->flash('success', 'Project saved.');
                $this->redirect('project', 'show', array('id' => $project['id']));
            }
        }

        $readiness = $this->readiness(new Project(), $project);
        $view = new ProjectFormView();
        $data = $this->projectViewData('Edit the project', 'edit', $project['status'], $raw, array(), $errors, $options, $readiness, $project);
        $data['selectedNeeds'] = $selectedNeeds;
        $view->render($data);
    }

    // ------------------------------------------------------------------ status changes

    // intention -> draft: same row, new status, one new history row. The scope is asked at this moment.
    public function convert()
    {
        $project = $this->accessibleProject();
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
        $outcome = $projects->changeStatus($project['id'], 'draft', Auth::id(), array('fields' => $result['data']));
        $this->flashOutcome($outcome, 'The intention is now a draft.');
        $this->redirect('project', 'show', array('id' => $project['id']));
    }

    // Every other status change: preparation, declaration of the submission, under evaluation,
    // communicated result (accepted / refused), abandonment. Field "to_status" says which one.
    // Project::changeStatus() checks the transition, the permission and the required data.
    public function updateStatus()
    {
        $project = $this->accessibleProject();
        $this->requirePost($project['id']);
        $this->requireCsrf('project', 'show', $project['id']);

        $to = $this->request->post('to_status', '');
        if (!isset(self::$statusMessages[$to])) {
            $this->flash('error', 'Invalid request.');
            $this->redirect('project', 'show', array('id' => $project['id']));
        }

        // Only the fields that belong to this change are read.
        $fields = array();
        if ($to === 'submitted') {
            $fields = $this->readFields(array('submission_date', 'external_reference'));
        } elseif ($to === 'accepted' || $to === 'refused') {
            $fields = $this->readFields(array('decision_date'));
        }

        $projects = new Project();
        $outcome = $projects->changeStatus($project['id'], $to, Auth::id(), array(
            'fields'            => $fields,
            'comment'           => trim($this->request->post('comment', '')),
            'failure_reasons'   => $this->readReasonIds(),
            'evaluator_comment' => trim($this->request->post('evaluator_comment', '')),
        ));
        $this->flashOutcome($outcome, self::$statusMessages[$to]);
        $this->redirect('project', 'show', array('id' => $project['id']));
    }

    // Comment or recommendation of the evaluators, as communicated by the funder (from "submitted" on).
    public function addEvaluation()
    {
        $project = $this->accessibleProject();
        $this->requirePost($project['id']);
        $this->requireCsrf('project', 'show', $project['id']);

        if (!Project::isDeclared($project['status'])) {
            $this->flash('error', 'Evaluators\' feedback can be recorded once the submission is declared.');
            $this->redirect('project', 'show', array('id' => $project['id']));
        }

        $raw = $this->readFields(array('kind', 'content', 'source', 'received_date', 'score'));
        $errors = array();
        if (!in_array($raw['kind'], array('comment', 'recommendation'), true)) {
            $errors[] = 'Choose comment or recommendation.';
        }
        if ($raw['content'] === '' || mb_strlen($raw['content']) > 5000) {
            $errors[] = 'The text is required (5000 characters maximum).';
        }
        if (mb_strlen($raw['source']) > 100) {
            $errors[] = 'The source must not exceed 100 characters.';
        }
        if ($raw['received_date'] !== '' && (!$this->isValidDate($raw['received_date']) || $raw['received_date'] > date('Y-m-d'))) {
            $errors[] = 'Invalid date of reception (YYYY-MM-DD, not in the future).';
        }
        $score = str_replace(',', '.', $raw['score']);
        if ($score !== '' && (!is_numeric($score) || (float) $score < 0 || (float) $score > 100)) {
            $errors[] = 'The score must be a number between 0 and 100.';
        }
        if (!empty($errors)) {
            $this->flash('error', implode(' ', $errors));
            $this->redirect('project', 'show', array('id' => $project['id']));
        }

        $evaluations = new ProjectEvaluation();
        $evaluations->add($project['id'], array(
            'kind'          => $raw['kind'],
            'content'       => $raw['content'],
            'source'        => $raw['source'] === '' ? null : $raw['source'],
            'received_date' => $raw['received_date'] === '' ? null : $raw['received_date'],
            'score'         => $score === '' ? null : number_format((float) $score, 2, '.', ''),
        ), Auth::id());
        $this->flash('success', 'Evaluators\' feedback recorded.');
        $this->redirect('project', 'show', array('id' => $project['id']));
    }

    // ------------------------------------------------------------------ partners

    // Links a partner (picked in the suggestions, or found / created from the typed name and country).
    // Partners are part of the content: only while the project can be edited.
    public function addPartner()
    {
        $project = $this->accessibleProject();
        $this->requirePost($project['id']);
        $this->requireCsrf('project', 'show', $project['id']);
        $this->requireEditable($project);

        $partners = $this->readPartnerRows(1);
        if (empty($partners['rows'])) {
            $message = empty($partners['errors']) ? 'Enter the partner\'s name and country.' : implode(' ', $partners['errors']);
            $this->flash('error', $message);
            $this->redirect('project', 'show', array('id' => $project['id']));
        }
        $row = $partners['rows'][0];
        $partnerModel = new Partner();
        $links = new ProjectPartner();
        $linked = $links->link($project['id'], $partnerModel->idForRow($row, Auth::id()), $row['role'],
            $row['contact_name'], $row['contact_email']);
        $this->flash($linked ? 'success' : 'error', $linked ? 'Partner added to the project.' : 'This partner is already in the project.');
        $this->redirect('project', 'show', array('id' => $project['id']));
    }

    // Removes the link only; the partner stays in the directory.
    public function removePartner()
    {
        $project = $this->accessibleProject();
        $this->requirePost($project['id']);
        $this->requireCsrf('project', 'show', $project['id']);
        $this->requireEditable($project);

        $linkId = $this->request->post('link_id', '');
        $links = new ProjectPartner();
        $removed = ctype_digit($linkId) && $links->unlink((int) $linkId, $project['id']);
        $this->flash($removed ? 'success' : 'error', $removed ? 'Partner removed from the project.' : 'This partner is not in the project.');
        $this->redirect('project', 'show', array('id' => $project['id']));
    }

    // Reads up to $count partner rows. Empty rows are skipped.
    // Returns array('rows' => checked rows, 'input' => what was typed (to show the form again), 'errors' => array).
    private function readPartnerRows($count)
    {
        $columns = array();
        foreach (self::$partnerFields as $field => $key) {
            $columns[$key] = $this->request->postArray($field);
        }
        $countryIds = array_map('intval', array_column($this->countries(), 'id'));
        $partnerModel = new Partner();

        $result = array('rows' => array(), 'input' => array(), 'errors' => array());
        for ($i = 0; $i < $count; $i++) {
            $row = array();
            foreach ($columns as $key => $values) {
                $row[$key] = isset($values[$i]) ? trim($values[$i]) : '';
            }
            $result['input'][$i] = $row;
            if ($row['partner_id'] === '' && $row['name'] === '') {
                continue; // empty row
            }
            $rowErrors = array_merge($partnerModel->checkInput($row, $countryIds), ProjectPartner::checkContact($row));
            if (empty($rowErrors)) {
                $result['rows'][] = $row;
            } else {
                $result['errors']['partners'] = 'Partner ' . ($i + 1) . ': ' . implode(' ', $rowErrors);
            }
        }
        return $result;
    }

    private function countries()
    {
        $countries = new Country();
        return $countries->activeOrCurrent();
    }

    private function requireEditable(array $project)
    {
        if (!Project::isEditable($project['status'])) {
            $this->flash('error', 'This project is locked: its partners can no longer be changed.');
            $this->redirect('project', 'show', array('id' => $project['id']));
        }
    }

    private function flashOutcome(array $outcome, $successMessage)
    {
        if ($outcome['success']) {
            $this->flash('success', $successMessage);
        } else {
            $this->flash('error', 'Not possible: ' . implode(' ', $outcome['errors']));
        }
    }

    // ------------------------------------------------------------------ guards

    // Researchers and institution accounts use these screens; any other role gets 403.
    private function requireWorkspaceRole()
    {
        $this->requireLogin();
        if (!Auth::hasRole('porteur') && !Auth::hasRole('institution')) {
            $this->deny();
        }
    }

    // The project of the URL (?id=), only if this account may work on it. Otherwise 403.
    private function accessibleProject()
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

    // The institution always comes from the session, never from the form.
    // A researcher is the holder of what they create; an institution names the holder (applyHolder()).
    private function newRecordContext()
    {
        $user = Auth::user();
        if ($user['institution_id'] === null) {
            $this->flash('error', 'Your account is not linked to any institution.');
            $this->redirect('home', 'index');
        }
        return array(
            'institution_id' => $user['institution_id'],
            'holder_id'      => $user['role'] === 'porteur' ? $user['id'] : null,
            'holder_name'    => null,
            'holder_email'   => null,
        );
    }

    // Institution only: the holder is one of its active researchers (list), or, for a researcher
    // without an account, a name and an email. Returns the errors (field => message).
    private function applyHolder(array $holder, array &$context)
    {
        if (!Auth::hasRole('institution')) {
            return array(); // a researcher is always the holder of their own records
        }
        if ($holder['holder_id'] !== '') {
            foreach ($this->holderOptions() as $researcher) {
                if ((string) $researcher['id'] === $holder['holder_id']) {
                    $context['holder_id'] = (int) $researcher['id'];
                    return array();
                }
            }
            return array('holder' => 'Choose a researcher of your institution.');
        }
        if ($holder['holder_name'] === '' || $holder['holder_email'] === '') {
            return array('holder' => 'Choose a researcher, or enter the name and the email of the holder.');
        }
        $errors = array();
        if (mb_strlen($holder['holder_name']) > 160) {
            $errors['holder'] = 'The name must not exceed 160 characters.';
        }
        if (!filter_var($holder['holder_email'], FILTER_VALIDATE_EMAIL) || mb_strlen($holder['holder_email']) > 150) {
            $errors['holder'] = 'Invalid email address of the holder.';
        }
        $context['holder_name'] = $holder['holder_name'];
        $context['holder_email'] = $holder['holder_email'];
        return $errors;
    }

    // Who records the project: origin, author, and whether the institution has already seen it.
    private function originData($status)
    {
        $data = array('status' => $status, 'created_by' => Auth::id());
        if (Auth::hasRole('institution')) {
            $data['origin'] = 'institution';
            $data['institution_acknowledged_at'] = date('Y-m-d H:i:s'); // it created it, so it knows it
        } else {
            $data['origin'] = 'porteur';
        }
        return $data;
    }

    private function creationComment()
    {
        return Auth::hasRole('institution') ? 'Created by the institution' : null;
    }

    private function holderOptions()
    {
        $users = new User();
        return $users->findActivePorteurs(Auth::user()['institution_id']);
    }

    // Where "back" goes: the holder's list or the institution's page.
    private function homeUrl()
    {
        return Auth::hasRole('institution') ? 'index.php?page=institution' : 'index.php?page=project';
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

    // The needs already saved, in the same shape as readNeeds().
    private function storedNeeds($projectId)
    {
        $needs = new ProjectSupportNeed();
        $selected = array();
        foreach ($needs->findByProject($projectId) as $need) {
            $selected[$need['support_need_type_id']] = (string) $need['comment'];
        }
        return $selected;
    }

    // Ids of the ticked failure reasons (checked against the database by the model).
    private function readReasonIds()
    {
        $ids = array();
        foreach ($this->request->postArray('failure_reasons') as $value) {
            if (ctype_digit($value)) {
                $ids[] = (int) $value;
            }
        }
        return $ids;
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
    // $context = institution_id / holder (new record) or the stored project (edit).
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

    // What is still missing to declare the submission (draft and preparation only).
    private function submitMissing(Project $projects, array $project)
    {
        if (!Project::canMove($project['status'], 'submitted')) {
            return array();
        }
        $missing = $projects->missingFieldsFor($project, 'submitted');
        unset($missing['submission_date']); // asked in the declaration form itself
        return $missing;
    }

    // ------------------------------------------------------------------ view data

    private function intentionViewData($title, $action, array $raw, array $holder, array $errors, array $options, array $selectedNeeds, $project)
    {
        $institutions = new Institution();
        $institution = $institutions->find(Auth::user()['institution_id']);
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
            'holder'        => $this->holderViewData($holder, $project),
            'cancelUrl'     => $project ? 'index.php?page=project&action=show&id=' . $project['id'] : $this->homeUrl(),
        );
    }

    private function projectViewData($title, $action, $status, array $raw, array $holder, array $errors, array $options, array $readiness, $project = null)
    {
        $institutions = new Institution();
        $institution = $institutions->find(Auth::user()['institution_id']);
        return array(
            'title'         => $title,
            'formUrl'       => 'index.php?page=project&action=' . $action . ($project ? '&id=' . $project['id'] : ''),
            'status'        => $status,
            'input'         => $raw,
            'errors'        => $errors,
            'types'         => $options['types'],
            'programmes'    => $options['programmes'],
            'calls'         => $options['calls'],
            'needTypes'     => $options['needTypes'],
            'selectedNeeds' => array(),
            'institution'   => $institution['name'],
            'holder'        => $this->holderViewData($holder, $project),
            'readiness'     => $readiness,
            'cancelUrl'     => $project ? 'index.php?page=project&action=show&id=' . $project['id'] : $this->homeUrl(),
        );
    }

    // What the form shows about the holder:
    //   researcher -> nothing to choose (they are the holder);
    //   institution creating -> the list of its researchers + name/email fields;
    //   institution editing  -> the holder, read-only (the holder is not changed after creation).
    private function holderViewData(array $holder, $project)
    {
        if (!Auth::hasRole('institution')) {
            return null;
        }
        if ($project !== null) {
            return array('label' => $project['holder_label']);
        }
        return array('options' => $this->holderOptions(), 'input' => $holder);
    }
}
