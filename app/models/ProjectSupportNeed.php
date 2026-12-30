<?php
require_once ROOT . '/core/Model.php';

// Help a holder asks from the institution (partner search, proposal writing...), on an intention or a project.
// The institution handles it outside the platform, then marks it as handled.
class ProjectSupportNeed extends Model
{
    protected $table = 'project_support_needs';

    // Active needs of a project, with the label of each type and who handled them.
    public function findByProject($projectId)
    {
        $sql = 'SELECT n.id, n.support_need_type_id, n.comment, n.requested_at, n.handled_at, t.label,
                       u.first_name AS handler_first_name, u.last_name AS handler_last_name
                FROM project_support_needs n
                JOIN support_need_types t ON t.id = n.support_need_type_id
                LEFT JOIN users u ON u.id = n.handled_by
                WHERE n.project_id = ? AND n.is_active = 1
                ORDER BY t.id';
        $stmt = $this->db()->prepare($sql);
        $stmt->execute(array($projectId));
        return $stmt->fetchAll();
    }

    // Needs of the institution's projects not handled yet, oldest request first.
    // Abandoned projects are left out: nobody needs help on them any more (their rows are kept).
    public function findOpenByInstitution($institutionId)
    {
        $sql = 'SELECT n.id, n.comment, n.requested_at, t.label, p.id AS project_id, p.reference, p.title, p.status,
                       COALESCE(CONCAT(h.first_name, \' \', h.last_name), p.holder_name) AS holder_label
                FROM project_support_needs n
                JOIN support_need_types t ON t.id = n.support_need_type_id
                JOIN projects p ON p.id = n.project_id
                LEFT JOIN users h ON h.id = p.holder_id
                WHERE p.institution_id = ? AND p.is_archived = 0 AND p.status <> \'abandoned\'
                  AND n.is_active = 1 AND n.handled_at IS NULL
                ORDER BY n.requested_at, n.id';
        $stmt = $this->db()->prepare($sql);
        $stmt->execute(array($institutionId));
        return $stmt->fetchAll();
    }

    // The institution marks a need as handled. Scoped by the institution of the session:
    // returns false if the need is not of this institution, inactive, or already handled.
    public function markHandled($needId, $userId, $institutionId)
    {
        $sql = 'UPDATE project_support_needs n
                JOIN projects p ON p.id = n.project_id
                SET n.handled_by = ?, n.handled_at = NOW()
                WHERE n.id = ? AND p.institution_id = ? AND n.is_active = 1 AND n.handled_at IS NULL';
        $stmt = $this->db()->prepare($sql);
        $stmt->execute(array($userId, $needId, $institutionId));
        return $stmt->rowCount() === 1;
    }

    // $needs = array(typeId => comment): the needs ticked in the form.
    // Unticked needs are deactivated (no DELETE: the rows stay in the database).
    // A need ticked again after being unticked counts as a new request, so its "handled" mark is cleared.
    public function saveFor($projectId, array $needs)
    {
        $typeIds = array_map('intval', array_keys($needs));
        $sql = 'UPDATE project_support_needs SET is_active = 0 WHERE project_id = ?';
        if (!empty($typeIds)) {
            // One "?" per ticked type; the values are bound.
            $sql .= ' AND support_need_type_id NOT IN (' . implode(', ', array_fill(0, count($typeIds), '?')) . ')';
        }
        $stmt = $this->db()->prepare($sql);
        $stmt->execute(array_merge(array($projectId), $typeIds));

        // MySQL applies the SET list from left to right: handled_* are tested before is_active becomes 1.
        $sql = 'INSERT INTO project_support_needs (project_id, support_need_type_id, comment, is_active)
                VALUES (?, ?, ?, 1)
                ON DUPLICATE KEY UPDATE
                    handled_by   = IF(is_active = 1, handled_by, NULL),
                    handled_at   = IF(is_active = 1, handled_at, NULL),
                    requested_at = IF(is_active = 1, requested_at, NOW()),
                    comment      = VALUES(comment),
                    is_active    = 1';
        $stmt = $this->db()->prepare($sql);
        foreach ($needs as $typeId => $comment) {
            $stmt->execute(array($projectId, $typeId, $comment === '' ? null : $comment));
        }
    }
}
