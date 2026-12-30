<?php
require_once ROOT . '/core/Model.php';

// Link between a project and a partner, with the partner's role in the project.
class ProjectPartner extends Model
{
    protected $table = 'project_partners';

    // role => label
    public static $roles = array(
        'coordinator' => 'Coordinator',
        'partner'     => 'Partner',
        'associate'   => 'Associate partner',
    );

    public function findByProject($projectId)
    {
        $sql = 'SELECT pp.id, pp.role, pa.id AS partner_id, pa.name, pa.city, c.name_en AS country
                FROM project_partners pp
                JOIN partners pa ON pa.id = pp.partner_id
                JOIN countries c ON c.id = pa.country_id
                WHERE pp.project_id = ?
                ORDER BY pp.id';
        $stmt = $this->db()->prepare($sql);
        $stmt->execute(array($projectId));
        return $stmt->fetchAll();
    }

    public function countFor($projectId)
    {
        $stmt = $this->db()->prepare('SELECT COUNT(*) FROM project_partners WHERE project_id = ?');
        $stmt->execute(array($projectId));
        return (int) $stmt->fetchColumn();
    }

    // Returns false when the partner is already linked to the project (UNIQUE (project_id, partner_id)).
    public function link($projectId, $partnerId, $role)
    {
        $stmt = $this->db()->prepare('SELECT COUNT(*) FROM project_partners WHERE project_id = ? AND partner_id = ?');
        $stmt->execute(array($projectId, $partnerId));
        if ((int) $stmt->fetchColumn() > 0) {
            return false;
        }
        $stmt = $this->db()->prepare('INSERT INTO project_partners (project_id, partner_id, role) VALUES (?, ?, ?)');
        $stmt->execute(array($projectId, $partnerId, $role));
        return true;
    }

    // Removes a link (the partner itself stays in the directory). Scoped by project:
    // returns false if this link does not belong to $projectId.
    public function unlink($linkId, $projectId)
    {
        $stmt = $this->db()->prepare('DELETE FROM project_partners WHERE id = ? AND project_id = ?');
        $stmt->execute(array($linkId, $projectId));
        return $stmt->rowCount() === 1;
    }
}
