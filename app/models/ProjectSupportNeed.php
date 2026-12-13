<?php
require_once ROOT . '/core/Model.php';

class ProjectSupportNeed extends Model
{
    protected $table = 'project_support_needs';

    // Active needs of a project, with the label of each type.
    public function findByProject($projectId)
    {
        $sql = 'SELECT n.support_need_type_id, n.comment, t.label
                FROM project_support_needs n
                JOIN support_need_types t ON t.id = n.support_need_type_id
                WHERE n.project_id = ? AND n.is_active = 1
                ORDER BY t.id';
        $stmt = $this->db()->prepare($sql);
        $stmt->execute(array($projectId));
        return $stmt->fetchAll();
    }

    // $needs = array(typeId => comment). Deactivates every need, then (re)activates the ticked ones.
    // No DELETE: the rows stay in the database.
    public function saveFor($projectId, array $needs)
    {
        $stmt = $this->db()->prepare('UPDATE project_support_needs SET is_active = 0 WHERE project_id = ?');
        $stmt->execute(array($projectId));

        $sql = 'INSERT INTO project_support_needs (project_id, support_need_type_id, comment, is_active)
                VALUES (?, ?, ?, 1)
                ON DUPLICATE KEY UPDATE comment = VALUES(comment), is_active = 1';
        $stmt = $this->db()->prepare($sql);
        foreach ($needs as $typeId => $comment) {
            $stmt->execute(array($projectId, $typeId, $comment === '' ? null : $comment));
        }
    }
}
