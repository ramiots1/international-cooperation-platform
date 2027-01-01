<?php
require_once ROOT . '/core/Model.php';
require_once ROOT . '/core/Helpers.php'; // formatDate() for the history comments
require_once ROOT . '/app/models/Project.php';
require_once ROOT . '/app/models/ProjectStatusHistory.php';
require_once ROOT . '/app/models/ProjectFailure.php';
require_once ROOT . '/app/models/ProjectEvaluation.php';
require_once ROOT . '/app/models/FailureReason.php';
require_once ROOT . '/app/models/ProjectPartner.php';
require_once ROOT . '/app/models/Partner.php';

// The life cycle of a project: intention -> draft -> preparation -> submitted -> evaluation -> accepted | refused,
// and abandoned from the first three. This class holds the rules (which status may follow which, what each
// stage requires) and the only code that changes a status (changeStatus(), declareProject()).
// Its queries work on the projects table, hence $table.
class ProjectWorkflow extends Model
{
    protected $table = 'projects';

    // Extra fields that may be saved together with a status change (see changeStatus()).
    private static $statusChangeFields = array(
        'scope', 'programme_id', 'call_id', 'summary', 'estimated_budget', 'currency',
        'submission_date', 'external_reference', 'decision_date',
    );

    // THE transition table: current status => statuses it may move to.
    // The same table applies to the holder and to the institution (the institution then acts on behalf of the holder).
    // No backward move; accepted, refused and abandoned are final (an abandoned project is never reopened).
    private static $transitions = array(
        'intention'   => array('draft', 'abandoned'),
        'draft'       => array('preparation', 'submitted', 'abandoned'),
        'preparation' => array('submitted', 'abandoned'),
        'submitted'   => array('evaluation', 'accepted', 'refused'),
        'evaluation'  => array('accepted', 'refused'),
    );

    // Statuses that record failure reasons (rows in project_failures).
    private static $failureStatuses = array('abandoned', 'refused');

    // Stages from which a project counts as "declared submitted".
    private static $lateStatuses = array('submitted', 'evaluation', 'accepted', 'refused');

    // ------------------------------------------------------------------ rules

    // The record (title, summary, call...) can be edited only in these statuses. Checked on the server before every edit.
    public static function isEditable($status)
    {
        return in_array($status, array('intention', 'draft', 'preparation'), true);
    }

    // True when the transition table allows $from -> $to.
    public static function canMove($from, $to)
    {
        return isset(self::$transitions[$from]) && in_array($to, self::$transitions[$from], true);
    }

    // From "submitted" on, evaluator comments and recommendations can be recorded.
    public static function isDeclared($status)
    {
        return in_array($status, self::$lateStatuses, true);
    }

    // The next stage shown in the readiness list (null when there is none).
    public static function nextStage($status)
    {
        $next = array('intention' => 'draft', 'draft' => 'preparation', 'preparation' => 'submitted');
        return isset($next[$status]) ? $next[$status] : null;
    }

    // "Paths are free, gates are data": returns the fields still missing to reach $targetStatus,
    // as array(field => label). Works on an array so it can also check a form not yet saved.
    // $project must contain 'budget_rule' (from the project type) when the budget matters.
    // Partners: 'partner_count' if given (a form not saved yet), otherwise counted for the stored project.
    // $pdo = the transaction's connection when called during a status change (it sees the partners just linked).
    public function missingFieldsFor(array $project, $targetStatus, $pdo = null)
    {
        $missing = array();

        // Required at every stage
        $always = array('title' => 'Title', 'project_type_id' => 'Project type', 'institution_id' => 'Institution');
        foreach ($always as $field => $label) {
            if (self::isBlank($project, $field)) {
                $missing[$field] = $label;
            }
        }
        if (self::isBlank($project, 'holder_id') && self::isBlank($project, 'holder_name')) {
            $missing['holder'] = 'Project holder';
        }

        $isLate = in_array($targetStatus, self::$lateStatuses, true);

        if ($targetStatus === 'draft' || $targetStatus === 'preparation' || $isLate) {
            if (self::isBlank($project, 'scope')) {
                $missing['scope'] = 'Scope (national / international)';
            }
        }
        if ($targetStatus === 'preparation' || $isLate) {
            if (self::isBlank($project, 'programme_id')) {
                $missing['programme_id'] = 'Programme';
            }
            if (self::isBlank($project, 'call_id')) {
                $missing['call_id'] = 'Call';
            }
            if (self::isBlank($project, 'summary')) {
                $missing['summary'] = 'Summary';
            }
        }
        if ($isLate) {
            if (self::isBlank($project, 'submission_date')) {
                $missing['submission_date'] = 'Submission date';
            }
            // Budget is required only for types whose rule is 'required', and only to declare a submission.
            $rule = isset($project['budget_rule']) ? $project['budget_rule'] : 'optional';
            if ($rule === 'required' && self::isBlank($project, 'estimated_budget')) {
                $missing['estimated_budget'] = 'Estimated budget';
            }
            // An international project needs at least one partner to declare its submission.
            if (isset($project['scope']) && $project['scope'] === 'international' && $this->partnerCount($project, $pdo) === 0) {
                $missing['partners'] = 'At least one partner (international project)';
            }
        }
        if ($targetStatus === 'accepted' || $targetStatus === 'refused') {
            if (self::isBlank($project, 'decision_date')) {
                $missing['decision_date'] = 'Date of the funder\'s decision';
            }
        }
        return $missing;
    }

    private function partnerCount(array $project, $pdo = null)
    {
        if (isset($project['partner_count'])) {
            return (int) $project['partner_count'];
        }
        if (empty($project['id'])) {
            return 0;
        }
        $links = new ProjectPartner();
        return $links->countFor($project['id'], $pdo);
    }

    private static function isBlank(array $data, $field)
    {
        return !isset($data[$field]) || trim((string) $data[$field]) === '';
    }

    private static function isDate($text)
    {
        $date = DateTime::createFromFormat('Y-m-d', (string) $text);
        return $date !== false && $date->format('Y-m-d') === $text;
    }

    // ------------------------------------------------------------------ status changes

    // THE only way to change the status of an existing project, in one transaction (see applyChange()).
    // $data keys (all optional):
    //   'fields'            => values saved with the change (submission_date, decision_date, scope...)
    //   'comment'           => history comment (required to abandon)
    //   'failure_reasons'   => ids of failure reasons (required to abandon and for a refusal)
    //   'evaluator_comment' => comment of the evaluators, recorded with an accepted / refused result
    // Returns array('success' => bool, 'errors' => array(field => message)).
    public function changeStatus($projectId, $toStatus, $userId, array $data = array())
    {
        $pdo = $this->connect();          // one connection for the whole transaction
        $pdo->beginTransaction();
        try {
            $result = $this->applyChange($projectId, $toStatus, $userId, $data, $pdo);
            if ($result['success']) {
                $pdo->commit();
            } else {
                $pdo->rollBack();
            }
            $this->disconnect($pdo);
            return $result;
        } catch (Exception $e) {
            $pdo->rollBack();
            $this->disconnect($pdo);
            throw $e;
        }
    }

    // Direct declaration of a project already submitted outside the platform, possibly after the fact
    // (already under evaluation, accepted or refused). One transaction, one history row per step:
    //   NULL -> submitted, then submitted -> evaluation | accepted | refused (through applyChange()).
    // $resultData = what applyChange() needs for the last step (decision date, failure reasons...).
    // $partners = checked partner rows (see Partner::checkInput()): linked before the steps, so the
    // "international project needs a partner" rule sees them.
    // Returns array('success' => bool, 'errors' => array, 'id' => new id or null).
    public function declareProject(array $data, $finalStatus, array $resultData, $comment, array $partners = array())
    {
        $steps = array(
            'submitted'  => array(),
            'evaluation' => array('evaluation'),
            'accepted'   => array('accepted'),
            'refused'    => array('refused'),
        );
        if (!isset($steps[$finalStatus])) {
            return array('success' => false, 'errors' => array('final_status' => 'Invalid status.'), 'id' => null);
        }

        $projects = new Project();
        $pdo = $this->connect();          // one connection for the whole transaction
        $pdo->beginTransaction();
        try {
            $data['status'] = 'submitted';
            $id = $projects->insertWithReference($data, $pdo);
            $history = new ProjectStatusHistory();
            $history->add($id, null, 'submitted', $data['created_by'], Project::isOnBehalf($data, $data['created_by']), $comment, $pdo);

            $partnerModel = new Partner();
            $links = new ProjectPartner();
            foreach ($partners as $row) {
                $links->link($id, $partnerModel->idForRow($row, $data['created_by'], $pdo), $row['role'],
                    $row['contact_name'], $row['contact_email'], $pdo);
            }

            foreach ($steps[$finalStatus] as $step) {
                $result = $this->applyChange($id, $step, $data['created_by'], $resultData, $pdo);
                if (!$result['success']) {
                    $pdo->rollBack();
                    $this->disconnect($pdo);
                    return array('success' => false, 'errors' => $result['errors'], 'id' => null);
                }
            }
            $pdo->commit();
            $this->disconnect($pdo);
            return array('success' => true, 'errors' => array(), 'id' => $id);
        } catch (Exception $e) {
            $pdo->rollBack();
            $this->disconnect($pdo);
            throw $e;
        }
    }

    // The steps of a status change. Must run inside a transaction (changeStatus() or declareProject()),
    // whose connection is $pdo; every query below goes through it:
    //   lock the row -> transition allowed? -> user allowed? -> required data -> update -> history -> failures / evaluation.
    private function applyChange($projectId, $toStatus, $userId, array $data, $pdo)
    {
        // FOR UPDATE: two simultaneous clicks cannot both change the same project.
        $project = $this->selectOne('SELECT * FROM projects WHERE id = ? FOR UPDATE', array($projectId), $pdo);
        if ($project === null) {
            return self::refusal('project', 'Project not found.');
        }

        $from = $project['status'];
        if (!self::canMove($from, $toStatus)) {
            return self::refusal('status', 'This status change is not allowed.');
        }
        if (!$this->canManage($project, $userId, $pdo)) {
            return self::refusal('permission', 'You cannot change the status of this project.');
        }

        // Only the whitelisted columns are kept; empty strings become NULL.
        $fields = isset($data['fields']) ? array_intersect_key($data['fields'], array_flip(self::$statusChangeFields)) : array();
        foreach ($fields as $column => $value) {
            $fields[$column] = ($value === null || trim((string) $value) === '') ? null : trim((string) $value);
        }
        $candidate = array_merge($project, $fields);
        $candidate['budget_rule'] = $this->budgetRuleOf($candidate['project_type_id'], $pdo);

        $errors = $this->dateErrors($candidate, $fields);
        foreach ($this->missingFieldsFor($candidate, $toStatus, $pdo) as $field => $label) {
            if (!isset($errors[$field])) {
                $errors[$field] = $label . ' is required.';
            }
        }

        $comment = isset($data['comment']) ? trim((string) $data['comment']) : '';
        if ($toStatus === 'abandoned' && $comment === '') {
            $errors['comment'] = 'Please explain why the project is abandoned.';
        } elseif (mb_strlen($comment) > 255) {
            $errors['comment'] = 'The comment must not exceed 255 characters.';
        }

        $reasons = array();
        if (in_array($toStatus, self::$failureStatuses, true)) {
            $given = isset($data['failure_reasons']) ? $data['failure_reasons'] : array();
            $reasonModel = new FailureReason();
            $reasons = array_values(array_intersect($reasonModel->activeIds($pdo), array_map('intval', $given)));
            if (empty($reasons)) {
                $errors['failure_reasons'] = 'Choose at least one reason.';
            }
        }

        $evaluatorComment = isset($data['evaluator_comment']) ? trim((string) $data['evaluator_comment']) : '';
        if (mb_strlen($evaluatorComment) > 5000) {
            $errors['evaluator_comment'] = 'The evaluators\' comment must not exceed 5000 characters.';
        }

        if (!empty($errors)) {
            return array('success' => false, 'errors' => $errors);
        }

        // Column names come from $statusChangeFields (our code); values are bound.
        $sets = array('status = ?');
        $values = array($toStatus);
        foreach ($fields as $column => $value) {
            $sets[] = $column . ' = ?';
            $values[] = $value;
        }
        $values[] = $projectId;
        $this->run('UPDATE projects SET ' . implode(', ', $sets) . ' WHERE id = ?', $values, $pdo);

        // The history row also tells the date that matters for this step.
        $note = $comment;
        if ($toStatus === 'submitted') {
            $note = trim('Submitted on ' . formatDate($candidate['submission_date']) . '. ' . $comment);
        } elseif ($toStatus === 'accepted' || $toStatus === 'refused') {
            $note = trim('Funder\'s decision of ' . formatDate($candidate['decision_date']) . '. ' . $comment);
        }
        $history = new ProjectStatusHistory();
        $history->add($projectId, $from, $toStatus, $userId, Project::isOnBehalf($project, $userId), $note === '' ? null : mb_substr($note, 0, 255), $pdo);

        // stage_at_failure = the status the project had when it failed.
        $failures = new ProjectFailure();
        foreach ($reasons as $reasonId) {
            $failures->add($projectId, $reasonId, $from, $comment === '' ? null : $comment, $userId, $pdo);
        }

        if ($evaluatorComment !== '' && ($toStatus === 'accepted' || $toStatus === 'refused')) {
            $evaluations = new ProjectEvaluation();
            $evaluations->add($projectId, array(
                'kind'          => 'comment',
                'content'       => $evaluatorComment,
                'source'        => 'Funder',
                'received_date' => $candidate['decision_date'],
            ), $userId, $pdo);
        }
        return array('success' => true, 'errors' => array());
    }

    private static function refusal($field, $message)
    {
        return array('success' => false, 'errors' => array($field => $message));
    }

    // Who may change a project: its holder (a researcher), or the account of the project's institution.
    // Read from the database, so it does not depend on what the browser sends.
    public function canManage(array $project, $userId, $pdo = null)
    {
        $user = $this->selectOne('SELECT u.institution_id, r.code FROM users u JOIN roles r ON r.id = u.role_id
                                  WHERE u.id = ? AND u.account_status = \'active\'', array($userId), $pdo);
        if ($user === null) {
            return false;
        }
        if ($user['code'] === 'porteur') {
            return $project['holder_id'] !== null && (int) $project['holder_id'] === (int) $userId;
        }
        if ($user['code'] === 'institution') {
            return (int) $user['institution_id'] === (int) $project['institution_id'];
        }
        return false;
    }

    // Values given with a status change: real dates, not in the future, decision not before submission,
    // external reference not too long.
    private function dateErrors(array $candidate, array $fields)
    {
        $errors = array();
        $labels = array('submission_date' => 'submission date', 'decision_date' => 'decision date');
        foreach ($labels as $field => $label) {
            if (!isset($fields[$field])) {
                continue;
            }
            if (!self::isDate($fields[$field])) {
                $errors[$field] = 'Invalid ' . $label . ' (use YYYY-MM-DD).';
            } elseif ($fields[$field] > date('Y-m-d')) {
                $errors[$field] = 'The ' . $label . ' cannot be in the future.';
            }
        }
        if (!isset($errors['decision_date']) && isset($fields['decision_date']) && !self::isBlank($candidate, 'submission_date')
            && $fields['decision_date'] < $candidate['submission_date']) {
            $errors['decision_date'] = 'The decision date cannot be before the submission date.';
        }
        if (isset($fields['external_reference']) && mb_strlen($fields['external_reference']) > 120) {
            $errors['external_reference'] = 'The external reference must not exceed 120 characters.';
        }
        return $errors;
    }

    private function budgetRuleOf($projectTypeId, $pdo = null)
    {
        $rule = $this->selectValue('SELECT budget_rule FROM project_types WHERE id = ?', array((int) $projectTypeId), $pdo);
        return $rule === null ? 'optional' : $rule;
    }
}
