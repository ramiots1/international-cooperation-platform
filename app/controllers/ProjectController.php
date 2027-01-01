<?php
require_once ROOT . '/app/controllers/ProjectBaseController.php';
require_once ROOT . '/app/models/Programme.php';
require_once ROOT . '/app/models/ProjectSupportNeed.php';
require_once ROOT . '/app/models/ProjectStatusHistory.php';
require_once ROOT . '/app/models/ProjectPartner.php';
require_once ROOT . '/app/models/ProjectFailure.php';
require_once ROOT . '/app/models/ProjectEvaluation.php';
require_once ROOT . '/app/models/FailureReason.php';
require_once ROOT . '/app/models/ProjectDocument.php';
require_once ROOT . '/app/models/Institution.php';
require_once ROOT . '/app/models/User.php';
require_once ROOT . '/app/views/projects/MyProjectsView.php';
require_once ROOT . '/app/views/projects/ProjectShowView.php';
require_once ROOT . '/app/views/projects/IntentionFormView.php';
require_once ROOT . '/app/views/projects/ProjectFormView.php';
require_once ROOT . '/app/views/projects/DirectDeclarationView.php';

// Project screens of the holder and of the institution: the list, the project page, creating
// (intention, draft, direct declaration) and editing. The guards are in ProjectBaseController, the reading
// and checking of the forms in ProjectForm. Status changes: ProjectStatusController; partners: ProjectPartnerController.
class ProjectController extends ProjectBaseController
{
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
        $workflow = new ProjectWorkflow();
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
            'readiness'      => $this->readiness($workflow, $project),
            'submitMissing'  => $this->submitMissing($workflow, $project),
            'programmes'     => $programmes->activeOrCurrent(),
            'documents'      => $documents->findByProject($project['id']),
            'docTypes'       => ProjectDocument::typesAllowedFor($project['status']),
            'countries'      => $this->form->countries(),
            'backUrl'        => $this->homeUrl(),
        ));
    }

    // ------------------------------------------------------------------ create

    public function createIntention()
    {
        $this->requireWorkspaceRole();
        $options = $this->form->options(null);
        $raw = $this->form->emptyInput(ProjectForm::$intentionFields);
        $holder = $this->form->emptyInput(ProjectForm::$holderFields);
        $selectedNeeds = array();
        $errors = array();

        if ($this->request->isPost()) {
            $this->requireCsrf('project', 'index');
            $raw = $this->form->readFields(ProjectForm::$intentionFields);
            $selectedNeeds = $this->form->readNeeds($options['needTypes']);
            $context = $this->newRecordContext();
            $holder = $this->form->readFields(ProjectForm::$holderFields);
            $holderErrors = $this->applyHolder($holder, $context);
            $result = $this->form->validate($raw, 'intention', $context, $options);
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
        $options = $this->form->options(null);
        $raw = $this->form->emptyInput(ProjectForm::$projectFields);
        $raw['currency'] = 'DZD';
        $holder = $this->form->emptyInput(ProjectForm::$holderFields);
        $selectedNeeds = array();
        $errors = array();

        if ($this->request->isPost()) {
            $this->requireCsrf('project', 'index');
            $raw = $this->form->readFields(ProjectForm::$projectFields);
            $selectedNeeds = $this->form->readNeeds($options['needTypes']);
            $context = $this->newRecordContext();
            $holder = $this->form->readFields(ProjectForm::$holderFields);
            $holderErrors = $this->applyHolder($holder, $context);
            $result = $this->form->validate($raw, 'draft', $context, $options);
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
        $options = $this->form->options(null);
        $raw = $this->form->emptyInput(ProjectForm::$directFields);
        $raw['currency'] = 'DZD';
        $holder = $this->form->emptyInput(ProjectForm::$holderFields);
        $resultInput = $this->form->emptyInput(ProjectForm::$resultFields);
        $resultInput['final_status'] = 'submitted';
        $selectedReasons = array();
        $partnerRows = array_fill(0, ProjectForm::DECLARATION_PARTNER_ROWS, array());
        $errors = array();

        if ($this->request->isPost()) {
            $this->requireCsrf('project', 'index');
            $raw = $this->form->readFields(ProjectForm::$directFields);
            $resultInput = $this->form->readFields(ProjectForm::$resultFields);
            $selectedReasons = $this->form->readReasonIds();
            $partners = $this->form->readPartnerRows(ProjectForm::DECLARATION_PARTNER_ROWS);
            $partnerRows = $partners['input'];
            $context = $this->newRecordContext();
            $context['partner_count'] = count($partners['rows']);
            $holder = $this->form->readFields(ProjectForm::$holderFields);
            $holderErrors = $this->applyHolder($holder, $context);
            $result = $this->form->validate($raw, 'submitted', $context, $options);
            $errors = array_merge($result['errors'], $holderErrors, $partners['errors']);

            if (empty($errors)) {
                $data = array_merge($result['data'], $context, $this->originData('submitted'));
                $final = $resultInput['final_status'];
                $hasResult = ($final === 'accepted' || $final === 'refused');
                $comment = (Auth::hasRole('institution') ? 'Direct declaration by the institution' : 'Direct declaration')
                         . ' (submitted on ' . formatDate($data['submission_date']) . ')';

                $workflow = new ProjectWorkflow();
                $outcome = $workflow->declareProject($data, $final, array(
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
        $data['countries'] = $this->form->countries();
        $view->render($data);
    }

    // ------------------------------------------------------------------ edit

    public function edit()
    {
        $project = $this->accessibleProject();

        // Enforced on the server: from "submitted" on, the content cannot be edited, whatever the browser sends.
        if (!ProjectWorkflow::isEditable($project['status'])) {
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
        $options = $this->form->options($project);
        $selectedNeeds = $this->form->storedNeeds($project['id']);
        $raw = $this->form->inputFromProject($project, ProjectForm::$intentionFields);
        $errors = array();

        if ($this->request->isPost()) {
            $this->requireCsrf('project', 'show', $project['id']);
            $raw = $this->form->readFields(ProjectForm::$intentionFields);
            $selectedNeeds = $this->form->readNeeds($options['needTypes']);
            $result = $this->form->validate($raw, 'intention', $project, $options);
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
        $options = $this->form->options($project);
        $selectedNeeds = $this->form->storedNeeds($project['id']);
        $raw = $this->form->inputFromProject($project, ProjectForm::$projectFields);
        $errors = array();

        if ($this->request->isPost()) {
            $this->requireCsrf('project', 'show', $project['id']);
            $raw = $this->form->readFields(ProjectForm::$projectFields);
            $selectedNeeds = $this->form->readNeeds($options['needTypes']);
            // The record must keep every field its CURRENT status requires (e.g. a preparation keeps its call).
            $result = $this->form->validate($raw, $project['status'], $project, $options);
            $errors = $result['errors'];

            if (empty($errors)) {
                $projects = new Project();
                $projects->updateEditable($project['id'], $result['data'], $selectedNeeds);
                $this->flash('success', 'Project saved.');
                $this->redirect('project', 'show', array('id' => $project['id']));
            }
        }

        $readiness = $this->readiness(new ProjectWorkflow(), $project);
        $view = new ProjectFormView();
        $data = $this->projectViewData('Edit the project', 'edit', $project['status'], $raw, array(), $errors, $options, $readiness, $project);
        $data['selectedNeeds'] = $selectedNeeds;
        $view->render($data);
    }

    // ------------------------------------------------------------------ new record: institution and holder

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

    // ------------------------------------------------------------------ what is still missing

    // What is still missing for the next stage (empty list = ready).
    private function readiness(ProjectWorkflow $workflow, array $project)
    {
        $next = ProjectWorkflow::nextStage($project['status']);
        if ($next === null) {
            return array('next' => null, 'missing' => array());
        }
        $missing = $workflow->missingFieldsFor($project, $next);
        // The submission date is entered when declaring, so it is not a "missing" item before that.
        unset($missing['submission_date']);
        return array('next' => $next, 'missing' => $missing);
    }

    // What is still missing to declare the submission (draft and preparation only).
    private function submitMissing(ProjectWorkflow $workflow, array $project)
    {
        if (!ProjectWorkflow::canMove($project['status'], 'submitted')) {
            return array();
        }
        $missing = $workflow->missingFieldsFor($project, 'submitted');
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
