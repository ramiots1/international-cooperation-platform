<?php
require_once ROOT . '/core/Model.php';
require_once ROOT . '/app/models/AuditLog.php';

class ProjectStatusHistory extends Model
{
    protected $table = 'project_status_history';

    // One row per status change. Called by Project inside its transaction.
    public function add($projectId, $fromStatus, $toStatus, $userId, $onBehalf, $comment)
    {
        $sql = 'INSERT INTO project_status_history (project_id, from_status, to_status, changed_by, on_behalf, comment)
                VALUES (?, ?, ?, ?, ?, ?)';
        $stmt = $this->db()->prepare($sql);
        $stmt->execute(array($projectId, $fromStatus, $toStatus, $userId, $onBehalf ? 1 : 0, $comment));

        // An action done for someone else (the institution for its researcher) also goes to the audit log,
        // in the same transaction, so the administrator sees it on the audit screen.
        if ($onBehalf) {
            $audit = new AuditLog();
            $audit->record($userId, 'status_on_behalf', 'projects', $projectId,
                $fromStatus === null ? null : array('status' => $fromStatus), array('status' => $toStatus));
        }
    }

    // Timeline of a project, oldest first.
    public function findByProject($projectId)
    {
        $sql = 'SELECT h.*, u.first_name, u.last_name
                FROM project_status_history h
                JOIN users u ON u.id = h.changed_by
                WHERE h.project_id = ?
                ORDER BY h.changed_at, h.id';
        $stmt = $this->db()->prepare($sql);
        $stmt->execute(array($projectId));
        return $stmt->fetchAll();
    }
}
