<?php
require_once ROOT . '/core/Model.php';
require_once ROOT . '/app/models/ProjectStatusHistory.php';
require_once ROOT . '/app/models/ProjectSupportNeed.php';

class Project extends Model
{
    protected $table = 'projects';

    // Columns that insert() may write. holder_name/validation columns not used yet are left out.
    protected $fillable = array(
        'title', 'summary', 'project_type_id', 'scope', 'institution_id', 'holder_id', 'programme_id',
        'call_id', 'status', 'estimated_budget', 'currency', 'submission_date', 'external_reference',
        'validation_status', 'created_by',
    );

    // Fields the holder may edit (the form fields). Used by updateEditable().
    private static $editableFields = array(
        'title', 'summary', 'project_type_id', 'scope', 'programme_id', 'call_id',
        'estimated_budget', 'currency',
    );

    // Extra fields that may be saved together with a status change (see changeStatus()).
    private static $statusChangeFields = array(
        'scope', 'programme_id', 'call_id', 'summary', 'estimated_budget', 'currency',
        'submission_date', 'external_reference',
    );

    // Allowed transitions implemented so far. Later phases add: ->submitted, ->evaluation,
    // ->accepted, ->refused, ->abandoned (the last two also need failure reasons).
    private static $transitions = array(
        'intention' => array('draft'),
        'draft'     => array('preparation'),
    );

    // Stages from which a project counts as "declared submitted".
    private static $lateStatuses = array('submitted', 'evaluation', 'accepted', 'refused');

    // ------------------------------------------------------------------ business rules (no SQL)

    // BR2: the record can be edited only in these statuses. Checked on the server before every edit.
    public static function isEditable($status)
    {
        return in_array($status, array('intention', 'draft', 'preparation'), true);
    }

    // The next stage shown in the readiness list (null when there is none).
    public static function nextStage($status)
    {
        $next = array('intention' => 'draft', 'draft' => 'preparation', 'preparation' => 'submitted');
        return isset($next[$status]) ? $next[$status] : null;
    }

    // "Paths are free, gates are data": returns the fields still missing to reach $targetStatus,
    // as array(field => French label). Works on an array so it can also check a form not yet saved.
    // $project must contain 'budget_rule' (from the project type) when the budget matters.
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
        }
        return $missing;
    }

    private static function isBlank(array $data, $field)
    {
        return !isset($data[$field]) || trim((string) $data[$field]) === '';
    }

    // ------------------------------------------------------------------ reading

    private function selectDetails()
    {
        return 'SELECT p.*, t.name AS type_name, t.budget_rule,
                       i.name AS institution_name, i.acronym AS institution_acronym, i.validation_mode,
                       pr.acronym AS programme_acronym, pr.name AS programme_name,
                       c.title AS call_title, c.close_date AS call_close_date
                FROM projects p
                JOIN project_types t ON t.id = p.project_type_id
                JOIN institutions i ON i.id = p.institution_id
                LEFT JOIN programmes pr ON pr.id = p.programme_id
                LEFT JOIN calls c ON c.id = p.call_id';
    }

    // A project, only if it belongs to this holder (ownership check inside the query).
    public function findOwned($projectId, $holderId)
    {
        $stmt = $this->db()->prepare($this->selectDetails() . ' WHERE p.id = ? AND p.holder_id = ?');
        $stmt->execute(array($projectId, $holderId));
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    // The holder's records, most recently updated first.
    public function findByHolder($holderId)
    {
        $stmt = $this->db()->prepare($this->selectDetails() . ' WHERE p.holder_id = ? AND p.is_archived = 0 ORDER BY p.updated_at DESC, p.id DESC');
        $stmt->execute(array($holderId));
        return $stmt->fetchAll();
    }

    // Records of ONE institution (read-only list for its manager). $institutionId always comes from the session.
    public function findByInstitution($institutionId)
    {
        $sql = 'SELECT p.id, p.reference, p.title, p.status, p.validation_status, p.updated_at,
                       t.name AS type_name,
                       COALESCE(CONCAT(u.first_name, " ", u.last_name), p.holder_name) AS holder_label
                FROM projects p
                JOIN project_types t ON t.id = p.project_type_id
                LEFT JOIN users u ON u.id = p.holder_id
                WHERE p.institution_id = ? AND p.is_archived = 0
                ORDER BY p.updated_at DESC, p.id DESC';
        $stmt = $this->db()->prepare($sql);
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

    // Creates a record in $data['status'] with its history row (from_status = NULL) and support needs,
    // all in one transaction. Returns the new id.
    public function createProject(array $data, $comment = null, array $supportNeeds = array())
    {
        $pdo = $this->db();
        $pdo->beginTransaction();
        try {
            $id = $this->insert($data);

            // The reference needs the id, so it is written right after the INSERT.
            $reference = sprintf('P-%s-%03d', date('Y'), $id);
            $stmt = $pdo->prepare('UPDATE projects SET reference = ? WHERE id = ?');
            $stmt->execute(array($reference, $id));

            $history = new ProjectStatusHistory();
            $history->add($id, null, $data['status'], $data['created_by'], false, $comment);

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

    // THE only way to change a status. In one transaction:
    //   lock the row -> check the transition -> check the missing fields -> update -> write history.
    // $fields = extra values saved in the same transaction (e.g. the scope asked when converting).
    // Returns array('success' => bool, 'errors' => array(field => message)).
    public function changeStatus($projectId, $toStatus, $userId, $onBehalf = false, $comment = null, array $fields = array())
    {
        $pdo = $this->db();
        $pdo->beginTransaction();
        try {
            // FOR UPDATE: two simultaneous clicks cannot both change the same project.
            $stmt = $pdo->prepare('SELECT * FROM projects WHERE id = ? FOR UPDATE');
            $stmt->execute(array($projectId));
            $project = $stmt->fetch();
            if ($project === false) {
                $pdo->rollBack();
                return array('success' => false, 'errors' => array('project' => 'Project not found.'));
            }

            $from = $project['status'];
            if (!isset(self::$transitions[$from]) || !in_array($toStatus, self::$transitions[$from], true)) {
                $pdo->rollBack();
                return array('success' => false, 'errors' => array('status' => 'This status change is not allowed.'));
            }

            $fields = array_intersect_key($fields, array_flip(self::$statusChangeFields));
            $candidate = array_merge($project, $fields);
            $candidate['budget_rule'] = $this->budgetRuleOf($candidate['project_type_id']);

            $missing = $this->missingFieldsFor($candidate, $toStatus);
            if (!empty($missing)) {
                $pdo->rollBack();
                return array('success' => false, 'errors' => $missing);
            }

            $sets = array('status = ?');
            $values = array($toStatus);
            foreach ($fields as $column => $value) {
                $sets[] = $column . ' = ?';
                $values[] = $value;
            }
            $values[] = $projectId;
            $pdo->prepare('UPDATE projects SET ' . implode(', ', $sets) . ' WHERE id = ?')->execute($values);

            $history = new ProjectStatusHistory();
            $history->add($projectId, $from, $toStatus, $userId, $onBehalf, $comment);

            $pdo->commit();
            return array('success' => true, 'errors' => array());
        } catch (Exception $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    private function budgetRuleOf($projectTypeId)
    {
        $stmt = $this->db()->prepare('SELECT budget_rule FROM project_types WHERE id = ?');
        $stmt->execute(array($projectTypeId));
        $rule = $stmt->fetchColumn();
        return $rule === false ? 'optional' : $rule;
    }
}
