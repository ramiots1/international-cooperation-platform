<?php
require_once ROOT . '/core/Model.php';
require_once ROOT . '/core/Helpers.php'; // formatDate() for the history comments
require_once ROOT . '/app/models/ProjectStatusHistory.php';
require_once ROOT . '/app/models/ProjectSupportNeed.php';
require_once ROOT . '/app/models/ProjectFailure.php';
require_once ROOT . '/app/models/ProjectEvaluation.php';
require_once ROOT . '/app/models/FailureReason.php';
require_once ROOT . '/app/models/ProjectPartner.php';
require_once ROOT . '/app/models/Partner.php';
require_once ROOT . '/app/models/ProjectDocument.php';
require_once ROOT . '/app/models/AuditLog.php';

class Project extends Model
{
    protected $table = 'projects';

    // Columns that insert() may write.
    protected $fillable = array(
        'title', 'summary', 'project_type_id', 'scope', 'institution_id', 'holder_id', 'holder_name', 'holder_email',
        'programme_id', 'call_id', 'status', 'estimated_budget', 'currency', 'submission_date', 'external_reference',
        'decision_date', 'origin', 'institution_acknowledged_at', 'created_by',
    );

    // Fields that may be edited (the form fields). Used by updateEditable().
    private static $editableFields = array(
        'title', 'summary', 'project_type_id', 'scope', 'programme_id', 'call_id',
        'estimated_budget', 'currency',
    );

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

    // ------------------------------------------------------------------ business rules (no SQL)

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
    public function missingFieldsFor(array $project, $targetStatus)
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
            if (isset($project['scope']) && $project['scope'] === 'international' && $this->partnerCount($project) === 0) {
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

    private function partnerCount(array $project)
    {
        if (isset($project['partner_count'])) {
            return (int) $project['partner_count'];
        }
        if (empty($project['id'])) {
            return 0;
        }
        $links = new ProjectPartner();
        return $links->countFor($project['id']);
    }

    // SQL condition that limits projects (alias p) to what $user may READ, as array(sql, params):
    // researcher -> the projects they hold; institution -> its institution's projects;
    // gestionnaire and admin -> all projects, archived included (national consultation). Any other case -> nothing.
    // For researchers and institutions an archived project counts as deleted.
    // Used to read documents and the projects of a partner.
    public static function readScope(array $user)
    {
        if ($user['role'] === 'porteur') {
            return array(' AND p.holder_id = ? AND p.is_archived = 0', array($user['id']));
        }
        if ($user['role'] === 'institution' && $user['institution_id'] !== null) {
            return array(' AND p.institution_id = ? AND p.is_archived = 0', array($user['institution_id']));
        }
        if ($user['role'] === 'gestionnaire' || $user['role'] === 'admin') {
            return array('', array());
        }
        return array(' AND 1 = 0', array());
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

    // ------------------------------------------------------------------ reading

    private function selectDetails()
    {
        return 'SELECT p.*, t.name AS type_name, t.budget_rule,
                       i.name AS institution_name, i.acronym AS institution_acronym,
                       pr.acronym AS programme_acronym, pr.name AS programme_name,
                       c.title AS call_title, c.close_date AS call_close_date, c.result_date AS call_result_date,
                       COALESCE(CONCAT(h.first_name, \' \', h.last_name), p.holder_name) AS holder_label,
                       COALESCE(h.email, p.holder_email) AS holder_contact
                FROM projects p
                JOIN project_types t ON t.id = p.project_type_id
                JOIN institutions i ON i.id = p.institution_id
                LEFT JOIN users h ON h.id = p.holder_id
                LEFT JOIN programmes pr ON pr.id = p.programme_id
                LEFT JOIN calls c ON c.id = p.call_id';
    }

    // A project, only if the logged-in user may work on it (the check is inside the query).
    // Archived projects are logically deleted: nobody works on them any more.
    // a researcher -> only the projects they hold; an institution -> only the projects of its institution.
    // $user is the session user (Auth::user()). Any other role gets null.
    public function findAccessible($projectId, array $user)
    {
        if ($user['role'] === 'porteur') {
            $where = ' WHERE p.id = ? AND p.holder_id = ? AND p.is_archived = 0';
            $owner = $user['id'];
        } elseif ($user['role'] === 'institution' && $user['institution_id'] !== null) {
            $where = ' WHERE p.id = ? AND p.institution_id = ? AND p.is_archived = 0';
            $owner = $user['institution_id'];
        } else {
            return null;
        }
        $stmt = $this->db()->prepare($this->selectDetails() . $where);
        $stmt->execute(array($projectId, $owner));
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    // ------------------------------------------------------------------ national consultation

    const PAGE_SIZE = 20;

    // One project for the consultation pages (archived ones included), optionally limited to one institution.
    public function findForConsultation($projectId, $institutionId = null)
    {
        $sql = $this->selectDetails() . ' WHERE p.id = ?';
        $params = array($projectId);
        if ($institutionId !== null) {
            $sql .= ' AND p.institution_id = ? AND p.is_archived = 0';
            $params[] = $institutionId;
        }
        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    // National table. $filters is already checked by the controller (whitelists, integers):
    //   q, type_id, status, region_id, institution_id, programme_id, year_from, year_to, result,
    //   show_closed (bool), archived (bool).
    // Every filter adds one "AND ..." with a "?" placeholder. Returns array('rows' => one page, 'total' => all matches).
    public function searchNational(array $filters, $page)
    {
        $where = array('p.is_archived = ?');
        $params = array($filters['archived'] ? 1 : 0);

        if ($filters['q'] !== '') {
            // utf8mb4_bin compares case-sensitively, hence LOWER() on both sides.
            $like = '%' . str_replace(array('\\', '%', '_'), array('\\\\', '\\%', '\\_'), $filters['q']) . '%';
            $columns = array('p.title', 'i.name', 'i.acronym', 'CONCAT(h.first_name, \' \', h.last_name)', 'p.holder_name', 'pr.acronym', 'pr.name');
            $parts = array();
            foreach ($columns as $column) {
                $parts[] = 'LOWER(' . $column . ') LIKE LOWER(?)';
                $params[] = $like;
            }
            $where[] = '(' . implode(' OR ', $parts) . ')';
        }
        $exact = array('type_id' => 'p.project_type_id', 'status' => 'p.status', 'region_id' => 'i.region_id',
                       'institution_id' => 'p.institution_id', 'programme_id' => 'p.programme_id');
        foreach ($exact as $key => $column) {
            if ($filters[$key] !== null) {
                $where[] = $column . ' = ?';
                $params[] = $filters[$key];
            }
        }
        // Period = the year of the call, or the year the record was created when there is no call.
        if ($filters['year_from'] !== null) {
            $where[] = 'COALESCE(c.year, YEAR(p.created_at)) >= ?';
            $params[] = $filters['year_from'];
        }
        if ($filters['year_to'] !== null) {
            $where[] = 'COALESCE(c.year, YEAR(p.created_at)) <= ?';
            $params[] = $filters['year_to'];
        }
        $results = array('accepted' => "p.status = 'accepted'", 'refused' => "p.status = 'refused'",
                         'pending' => "p.status IN ('submitted', 'evaluation')");
        if ($filters['result'] !== null) {
            $where[] = $results[$filters['result']];
        }
        // Closed calls of earlier years are hidden unless asked for. Projects without a call are always shown.
        if (!$filters['show_closed']) {
            $where[] = '(c.id IS NULL OR c.close_date IS NULL OR c.close_date >= CURDATE() OR c.year >= YEAR(CURDATE()))';
        }

        $from = ' FROM projects p
                  JOIN project_types t ON t.id = p.project_type_id
                  JOIN institutions i ON i.id = p.institution_id
                  LEFT JOIN users h ON h.id = p.holder_id
                  LEFT JOIN programmes pr ON pr.id = p.programme_id
                  LEFT JOIN calls c ON c.id = p.call_id
                  WHERE ' . implode(' AND ', $where);

        $stmt = $this->db()->prepare('SELECT COUNT(*)' . $from);
        $stmt->execute($params);
        $total = (int) $stmt->fetchColumn();

        // Open calls first (soonest deadline first), then projects without a call, then closed calls.
        // LIMIT / OFFSET are integers computed here, so they are written into the SQL directly.
        $offset = (max(1, (int) $page) - 1) * self::PAGE_SIZE;
        $sql = 'SELECT p.id, p.reference, p.title, p.status, p.is_archived, p.updated_at,
                       t.name AS type_name, i.acronym AS institution_acronym,
                       COALESCE(CONCAT(h.first_name, \' \', h.last_name), p.holder_name) AS holder_label,
                       pr.acronym AS programme_acronym, c.title AS call_title, c.close_date AS call_close_date,
                       COALESCE(c.year, YEAR(p.created_at)) AS period_year'
             . $from . '
                ORDER BY CASE WHEN c.close_date >= CURDATE() THEN 0 WHEN c.id IS NULL THEN 1 ELSE 2 END,
                         c.close_date, p.updated_at DESC, p.id DESC
                LIMIT ' . self::PAGE_SIZE . ' OFFSET ' . (int) $offset;
        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);
        return array('rows' => $stmt->fetchAll(), 'total' => $total);
    }

    // Logical deletion (gestionnaire, admin). Returns false if the project does not exist or is already archived.
    public function archive($projectId, $userId)
    {
        $stmt = $this->db()->prepare('UPDATE projects SET is_archived = 1, archived_at = NOW(), archived_by = ?
                                      WHERE id = ? AND is_archived = 0');
        $stmt->execute(array($userId, $projectId));
        return $stmt->rowCount() === 1;
    }

    public function restore($projectId)
    {
        $stmt = $this->db()->prepare('UPDATE projects SET is_archived = 0, archived_at = NULL, archived_by = NULL
                                      WHERE id = ? AND is_archived = 1');
        $stmt->execute(array($projectId));
        return $stmt->rowCount() === 1;
    }

    // Tables that depend on a project, in the order they are emptied by deleteArchived().
    // Fixed list written here: no table name ever comes from the request.
    private static $dependentTables = array(
        'project_status_history', 'project_failures', 'project_support_needs',
        'project_partners', 'project_evaluations', 'project_documents',
    );

    // REAL deletion, admin only, and only for an archived project whose reference was typed again.
    // One transaction: lock the project -> JSON snapshot of the project and of every dependent row
    // into audit_log -> DELETE the dependent rows -> DELETE the project. The files are removed after the commit.
    // Returns array('success' => bool, 'error' => message, 'files_left' => files that could not be removed).
    public function deleteArchived($projectId, $typedReference, $adminId)
    {
        $pdo = $this->db();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT * FROM projects WHERE id = ? FOR UPDATE');
            $stmt->execute(array($projectId));
            $project = $stmt->fetch();
            if ($project === false || (int) $project['is_archived'] !== 1) {
                $pdo->rollBack();
                return array('success' => false, 'error' => 'Only an archived project can be deleted.');
            }
            if (!hash_equals((string) $project['reference'], trim((string) $typedReference))) {
                $pdo->rollBack();
                return array('success' => false, 'error' => 'The reference you typed does not match. Nothing was deleted.');
            }

            $snapshot = array('project' => $project);
            foreach (self::$dependentTables as $table) {
                $stmt = $pdo->prepare('SELECT * FROM ' . $table . ' WHERE project_id = ?');
                $stmt->execute(array($projectId));
                $snapshot[$table] = $stmt->fetchAll();
            }
            $audit = new AuditLog();
            $audit->record($adminId, 'delete_project', 'projects', $projectId, $snapshot, null);

            foreach (self::$dependentTables as $table) {
                $pdo->prepare('DELETE FROM ' . $table . ' WHERE project_id = ?')->execute(array($projectId));
            }
            $pdo->prepare('DELETE FROM projects WHERE id = ?')->execute(array($projectId));
            $pdo->commit();
        } catch (Exception $e) {
            $pdo->rollBack();
            throw $e;
        }

        // The rows are gone; now the files. A file that cannot be removed is reported, the deletion stands.
        $left = array();
        foreach ($snapshot['project_documents'] as $document) {
            $path = ProjectDocument::directory() . $document['stored_name'];
            if (preg_match('/^[a-f0-9]{32}\.(pdf|docx|xlsx|odt)$/', $document['stored_name']) && is_file($path) && !unlink($path)) {
                $left[] = $document['stored_name'];
            }
        }
        return array('success' => true, 'error' => '', 'files_left' => $left);
    }

    // ------------------------------------------------------------------ working lists

    // The holder's records, most recently updated first.
    public function findByHolder($holderId)
    {
        $stmt = $this->db()->prepare($this->selectDetails() . ' WHERE p.holder_id = ? AND p.is_archived = 0 ORDER BY p.updated_at DESC, p.id DESC');
        $stmt->execute(array($holderId));
        return $stmt->fetchAll();
    }

    // Records of ONE institution. $institutionId always comes from the session.
    public function findByInstitution($institutionId)
    {
        $stmt = $this->db()->prepare($this->selectDetails() . ' WHERE p.institution_id = ? AND p.is_archived = 0 ORDER BY p.updated_at DESC, p.id DESC');
        $stmt->execute(array($institutionId));
        return $stmt->fetchAll();
    }

    // Projects recorded by researchers that the institution has not acknowledged yet.
    public function findUnacknowledged($institutionId)
    {
        $stmt = $this->db()->prepare($this->selectDetails() . ' WHERE p.institution_id = ? AND p.is_archived = 0
                                      AND p.institution_acknowledged_at IS NULL ORDER BY p.created_at, p.id');
        $stmt->execute(array($institutionId));
        return $stmt->fetchAll();
    }

    // Stalled: not yet submitted although the deadline of the chosen call has passed (computed, nothing stored).
    public function findStalled($institutionId)
    {
        $stmt = $this->db()->prepare($this->selectDetails() . ' WHERE p.institution_id = ? AND p.is_archived = 0
                                      AND p.status IN (\'intention\', \'draft\', \'preparation\')
                                      AND c.close_date < CURDATE() ORDER BY c.close_date, p.id');
        $stmt->execute(array($institutionId));
        return $stmt->fetchAll();
    }

    // Result not entered yet: still submitted / under evaluation although the call's result date has passed.
    public function findAwaitingResult($institutionId)
    {
        $stmt = $this->db()->prepare($this->selectDetails() . ' WHERE p.institution_id = ? AND p.is_archived = 0
                                      AND p.status IN (\'submitted\', \'evaluation\')
                                      AND c.result_date < CURDATE() ORDER BY c.result_date, p.id');
        $stmt->execute(array($institutionId));
        return $stmt->fetchAll();
    }

    // array(status => number of records) for the tiles.
    public function countByStatus($holderId)
    {
        $stmt = $this->db()->prepare('SELECT status, COUNT(*) AS total FROM projects WHERE holder_id = ? AND is_archived = 0 GROUP BY status');
        $stmt->execute(array($holderId));
        $counts = array();
        foreach ($stmt->fetchAll() as $row) {
            $counts[$row['status']] = (int) $row['total'];
        }
        return $counts;
    }

    // ------------------------------------------------------------------ writing

    // Creates a record in $data['status'] (intention or draft) with its history row (from_status = NULL)
    // and its support needs, all in one transaction. Returns the new id.
    public function createProject(array $data, $comment = null, array $supportNeeds = array())
    {
        $pdo = $this->db();
        $pdo->beginTransaction();
        try {
            $id = $this->insertWithReference($data);
            $history = new ProjectStatusHistory();
            $history->add($id, null, $data['status'], $data['created_by'], self::isOnBehalf($data, $data['created_by']), $comment);

            if (!empty($supportNeeds)) {
                $needs = new ProjectSupportNeed();
                $needs->saveFor($id, $supportNeeds);
            }
            $pdo->commit();
            return $id;
        } catch (Exception $e) {
            $pdo->rollBack();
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

        $pdo = $this->db();
        $pdo->beginTransaction();
        try {
            $data['status'] = 'submitted';
            $id = $this->insertWithReference($data);
            $history = new ProjectStatusHistory();
            $history->add($id, null, 'submitted', $data['created_by'], self::isOnBehalf($data, $data['created_by']), $comment);

            $partnerModel = new Partner();
            $links = new ProjectPartner();
            foreach ($partners as $row) {
                $links->link($id, $partnerModel->idForRow($row, $data['created_by']), $row['role'],
                    $row['contact_name'], $row['contact_email']);
            }

            foreach ($steps[$finalStatus] as $step) {
                $result = $this->applyChange($id, $step, $data['created_by'], $resultData);
                if (!$result['success']) {
                    $pdo->rollBack();
                    return array('success' => false, 'errors' => $result['errors'], 'id' => null);
                }
            }
            $pdo->commit();
            return array('success' => true, 'errors' => array(), 'id' => $id);
        } catch (Exception $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    // INSERT, then the reference P-<year>-<id> (it needs the id). Called inside a transaction.
    private function insertWithReference(array $data)
    {
        $id = $this->insert($data);
        $reference = sprintf('P-%s-%03d', date('Y'), $id);
        $stmt = $this->db()->prepare('UPDATE projects SET reference = ? WHERE id = ?');
        $stmt->execute(array($reference, $id));
        return $id;
    }

    // "On behalf" = the person who records it is not the holder (the institution acting for its researcher).
    private static function isOnBehalf(array $project, $userId)
    {
        return $project['holder_id'] === null || (int) $project['holder_id'] !== (int) $userId;
    }

    // Edits a record. The SQL itself refuses locked statuses (second guard after the controller's check).
    public function updateEditable($projectId, array $data, ?array $supportNeeds = null)
    {
        $data = array_intersect_key($data, array_flip(self::$editableFields));
        $sets = array();
        foreach (array_keys($data) as $column) {
            $sets[] = $column . ' = ?';
        }
        $sql = "UPDATE projects SET " . implode(', ', $sets) . " WHERE id = ? AND status IN ('intention', 'draft', 'preparation')";
        $values = array_values($data);
        $values[] = $projectId;

        $pdo = $this->db();
        $pdo->beginTransaction();
        try {
            $pdo->prepare($sql)->execute($values);
            if ($supportNeeds !== null) {
                $needs = new ProjectSupportNeed();
                $needs->saveFor($projectId, $supportNeeds);
            }
            $pdo->commit();
        } catch (Exception $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    // The institution has seen a project declared in its name. Scoped by the institution of the session:
    // returns false if the project is not of this institution or was already acknowledged.
    public function acknowledge($projectId, $institutionId)
    {
        $stmt = $this->db()->prepare('UPDATE projects SET institution_acknowledged_at = NOW()
                                      WHERE id = ? AND institution_id = ? AND institution_acknowledged_at IS NULL');
        $stmt->execute(array($projectId, $institutionId));
        return $stmt->rowCount() === 1;
    }

    // THE only way to change the status of an existing project, in one transaction (see applyChange()).
    // $data keys (all optional):
    //   'fields'            => values saved with the change (submission_date, decision_date, scope...)
    //   'comment'           => history comment (required to abandon)
    //   'failure_reasons'   => ids of failure reasons (required to abandon and for a refusal)
    //   'evaluator_comment' => comment of the evaluators, recorded with an accepted / refused result
    // Returns array('success' => bool, 'errors' => array(field => message)).
    public function changeStatus($projectId, $toStatus, $userId, array $data = array())
    {
        $pdo = $this->db();
        $pdo->beginTransaction();
        try {
            $result = $this->applyChange($projectId, $toStatus, $userId, $data);
            if ($result['success']) {
                $pdo->commit();
            } else {
                $pdo->rollBack();
            }
            return $result;
        } catch (Exception $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    // The steps of a status change. Must run inside a transaction (changeStatus() or declareProject()):
    //   lock the row -> transition allowed? -> user allowed? -> required data -> update -> history -> failures / evaluation.
    private function applyChange($projectId, $toStatus, $userId, array $data)
    {
        // FOR UPDATE: two simultaneous clicks cannot both change the same project.
        $stmt = $this->db()->prepare('SELECT * FROM projects WHERE id = ? FOR UPDATE');
        $stmt->execute(array($projectId));
        $project = $stmt->fetch();
        if ($project === false) {
            return self::refusal('project', 'Project not found.');
        }

        $from = $project['status'];
        if (!self::canMove($from, $toStatus)) {
            return self::refusal('status', 'This status change is not allowed.');
        }
        if (!$this->canManage($project, $userId)) {
            return self::refusal('permission', 'You cannot change the status of this project.');
        }

        // Only the whitelisted columns are kept; empty strings become NULL.
        $fields = isset($data['fields']) ? array_intersect_key($data['fields'], array_flip(self::$statusChangeFields)) : array();
        foreach ($fields as $column => $value) {
            $fields[$column] = ($value === null || trim((string) $value) === '') ? null : trim((string) $value);
        }
        $candidate = array_merge($project, $fields);
        $candidate['budget_rule'] = $this->budgetRuleOf($candidate['project_type_id']);

        $errors = $this->dateErrors($candidate, $fields);
        foreach ($this->missingFieldsFor($candidate, $toStatus) as $field => $label) {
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
            $reasons = array_values(array_intersect($reasonModel->activeIds(), array_map('intval', $given)));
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
        $this->db()->prepare('UPDATE projects SET ' . implode(', ', $sets) . ' WHERE id = ?')->execute($values);

        // The history row also tells the date that matters for this step.
        $note = $comment;
        if ($toStatus === 'submitted') {
            $note = trim('Submitted on ' . formatDate($candidate['submission_date']) . '. ' . $comment);
        } elseif ($toStatus === 'accepted' || $toStatus === 'refused') {
            $note = trim('Funder\'s decision of ' . formatDate($candidate['decision_date']) . '. ' . $comment);
        }
        $history = new ProjectStatusHistory();
        $history->add($projectId, $from, $toStatus, $userId, self::isOnBehalf($project, $userId), $note === '' ? null : mb_substr($note, 0, 255));

        // stage_at_failure = the status the project had when it failed.
        $failures = new ProjectFailure();
        foreach ($reasons as $reasonId) {
            $failures->add($projectId, $reasonId, $from, $comment === '' ? null : $comment, $userId);
        }

        if ($evaluatorComment !== '' && ($toStatus === 'accepted' || $toStatus === 'refused')) {
            $evaluations = new ProjectEvaluation();
            $evaluations->add($projectId, array(
                'kind'          => 'comment',
                'content'       => $evaluatorComment,
                'source'        => 'Funder',
                'received_date' => $candidate['decision_date'],
            ), $userId);
        }
        return array('success' => true, 'errors' => array());
    }

    private static function refusal($field, $message)
    {
        return array('success' => false, 'errors' => array($field => $message));
    }

    // Who may change a project: its holder (a researcher), or the account of the project's institution.
    // Read from the database, so it does not depend on what the browser sends.
    public function canManage(array $project, $userId)
    {
        $stmt = $this->db()->prepare('SELECT u.institution_id, r.code FROM users u JOIN roles r ON r.id = u.role_id
                                      WHERE u.id = ? AND u.account_status = \'active\'');
        $stmt->execute(array($userId));
        $user = $stmt->fetch();
        if ($user === false) {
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

    private function budgetRuleOf($projectTypeId)
    {
        $stmt = $this->db()->prepare('SELECT budget_rule FROM project_types WHERE id = ?');
        $stmt->execute(array($projectTypeId));
        $rule = $stmt->fetchColumn();
        return $rule === false ? 'optional' : $rule;
    }
}
