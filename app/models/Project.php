<?php
require_once ROOT . '/core/Model.php';
require_once ROOT . '/app/models/ProjectStatusHistory.php';
require_once ROOT . '/app/models/ProjectSupportNeed.php';
require_once ROOT . '/app/models/ProjectDocument.php';
require_once ROOT . '/app/models/AuditLog.php';

// The projects table: reading (with the access rules inside the queries), creating, editing,
// archiving and the real deletion. The life cycle (which status may follow which, what each stage
// requires, the status changes themselves) is in ProjectWorkflow.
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
        return $this->selectOne($this->selectDetails() . $where, array($projectId, $owner));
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
        return $this->selectOne($sql, $params);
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

        $total = (int) $this->selectValue('SELECT COUNT(*)' . $from, $params);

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
        return array('rows' => $this->select($sql, $params), 'total' => $total);
    }

    // Logical deletion (gestionnaire, admin). Returns false if the project does not exist or is already archived.
    public function archive($projectId, $userId)
    {
        return $this->run('UPDATE projects SET is_archived = 1, archived_at = NOW(), archived_by = ?
                           WHERE id = ? AND is_archived = 0', array($userId, $projectId)) === 1;
    }

    public function restore($projectId)
    {
        return $this->run('UPDATE projects SET is_archived = 0, archived_at = NULL, archived_by = NULL
                           WHERE id = ? AND is_archived = 1', array($projectId)) === 1;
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
        $pdo = $this->connect();          // one connection for the whole transaction
        $pdo->beginTransaction();
        try {
            $project = $this->selectOne('SELECT * FROM projects WHERE id = ? FOR UPDATE', array($projectId), $pdo);
            $refusal = null;
            if ($project === null || (int) $project['is_archived'] !== 1) {
                $refusal = 'Only an archived project can be deleted.';
            } elseif (!hash_equals((string) $project['reference'], trim((string) $typedReference))) {
                $refusal = 'The reference you typed does not match. Nothing was deleted.';
            }
            if ($refusal !== null) {
                $pdo->rollBack();
                $this->disconnect($pdo);
                return array('success' => false, 'error' => $refusal);
            }

            $snapshot = array('project' => $project);
            foreach (self::$dependentTables as $table) {
                $snapshot[$table] = $this->select('SELECT * FROM ' . $table . ' WHERE project_id = ?', array($projectId), $pdo);
            }
            $audit = new AuditLog();
            $audit->record($adminId, 'delete_project', 'projects', $projectId, $snapshot, null, $pdo);

            foreach (self::$dependentTables as $table) {
                $this->run('DELETE FROM ' . $table . ' WHERE project_id = ?', array($projectId), $pdo);
            }
            $this->run('DELETE FROM projects WHERE id = ?', array($projectId), $pdo);
            $pdo->commit();
            $this->disconnect($pdo);
        } catch (Exception $e) {
            $pdo->rollBack();
            $this->disconnect($pdo);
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
        return $this->select($this->selectDetails() . ' WHERE p.holder_id = ? AND p.is_archived = 0 ORDER BY p.updated_at DESC, p.id DESC',
            array($holderId));
    }

    // Records of ONE institution. $institutionId always comes from the session.
    public function findByInstitution($institutionId)
    {
        return $this->select($this->selectDetails() . ' WHERE p.institution_id = ? AND p.is_archived = 0 ORDER BY p.updated_at DESC, p.id DESC',
            array($institutionId));
    }

    // Projects recorded by researchers that the institution has not acknowledged yet.
    public function findUnacknowledged($institutionId)
    {
        return $this->select($this->selectDetails() . ' WHERE p.institution_id = ? AND p.is_archived = 0
                               AND p.institution_acknowledged_at IS NULL ORDER BY p.created_at, p.id', array($institutionId));
    }

    // Stalled: not yet submitted although the deadline of the chosen call has passed (computed, nothing stored).
    public function findStalled($institutionId)
    {
        return $this->select($this->selectDetails() . ' WHERE p.institution_id = ? AND p.is_archived = 0
                               AND p.status IN (\'intention\', \'draft\', \'preparation\')
                               AND c.close_date < CURDATE() ORDER BY c.close_date, p.id', array($institutionId));
    }

    // Result not entered yet: still submitted / under evaluation although the call's result date has passed.
    public function findAwaitingResult($institutionId)
    {
        return $this->select($this->selectDetails() . ' WHERE p.institution_id = ? AND p.is_archived = 0
                               AND p.status IN (\'submitted\', \'evaluation\')
                               AND c.result_date < CURDATE() ORDER BY c.result_date, p.id', array($institutionId));
    }

    // array(status => number of records) for the tiles.
    public function countByStatus($holderId)
    {
        $rows = $this->select('SELECT status, COUNT(*) AS total FROM projects WHERE holder_id = ? AND is_archived = 0 GROUP BY status',
            array($holderId));
        $counts = array();
        foreach ($rows as $row) {
            $counts[$row['status']] = (int) $row['total'];
        }
        return $counts;
    }

    // ------------------------------------------------------------------ writing

    // Creates a record in $data['status'] (intention or draft) with its history row (from_status = NULL)
    // and its support needs, all in one transaction. Returns the new id.
    public function createProject(array $data, $comment = null, array $supportNeeds = array())
    {
        $pdo = $this->connect();          // one connection for the whole transaction
        $pdo->beginTransaction();
        try {
            $id = $this->insertWithReference($data, $pdo);
            $history = new ProjectStatusHistory();
            $history->add($id, null, $data['status'], $data['created_by'], self::isOnBehalf($data, $data['created_by']), $comment, $pdo);

            if (!empty($supportNeeds)) {
                $needs = new ProjectSupportNeed();
                $needs->saveFor($id, $supportNeeds, $pdo);
            }
            $pdo->commit();
            $this->disconnect($pdo);
            return $id;
        } catch (Exception $e) {
            $pdo->rollBack();
            $this->disconnect($pdo);
            throw $e;
        }
    }

    // INSERT, then the reference P-<year>-<id> (it needs the id). Called inside a transaction
    // (createProject() here, ProjectWorkflow::declareProject()), whose connection is $pdo.
    public function insertWithReference(array $data, $pdo)
    {
        $id = $this->insert($data, $pdo);
        $reference = sprintf('P-%s-%03d', date('Y'), $id);
        $this->run('UPDATE projects SET reference = ? WHERE id = ?', array($reference, $id), $pdo);
        return $id;
    }

    // "On behalf" = the person who records it is not the holder (the institution acting for its researcher).
    public static function isOnBehalf(array $project, $userId)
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

        $pdo = $this->connect();          // one connection for the whole transaction
        $pdo->beginTransaction();
        try {
            $this->run($sql, $values, $pdo);
            if ($supportNeeds !== null) {
                $needs = new ProjectSupportNeed();
                $needs->saveFor($projectId, $supportNeeds, $pdo);
            }
            $pdo->commit();
            $this->disconnect($pdo);
        } catch (Exception $e) {
            $pdo->rollBack();
            $this->disconnect($pdo);
            throw $e;
        }
    }

    // The institution has seen a project declared in its name. Scoped by the institution of the session:
    // returns false if the project is not of this institution or was already acknowledged.
    public function acknowledge($projectId, $institutionId)
    {
        return $this->run('UPDATE projects SET institution_acknowledged_at = NOW()
                           WHERE id = ? AND institution_id = ? AND institution_acknowledged_at IS NULL',
            array($projectId, $institutionId)) === 1;
    }

}
