<?php
require_once ROOT . '/core/Model.php';

class ProjectPartner extends Model
{
    protected $table = 'project_partners';

    public function findByProject($projectId)
    {
        $sql = 'SELECT pp.role, pa.name, pa.city, c.name_en AS country
                FROM project_partners pp
                JOIN partners pa ON pa.id = pp.partner_id
                JOIN countries c ON c.id = pa.country_id
                WHERE pp.project_id = ?
                ORDER BY pp.id';
        $stmt = $this->db()->prepare($sql);
        $stmt->execute(array($projectId));
        return $stmt->fetchAll();
    }
}
