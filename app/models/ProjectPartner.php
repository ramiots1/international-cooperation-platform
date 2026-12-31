<?php
require_once ROOT . '/core/Model.php';

// Link between a project and a partner, with the partner's role in the project and, optionally,
// the contact person at the partner for this project (another project can have another contact).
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
        $sql = 'SELECT pp.id, pp.role, pp.contact_name, pp.contact_email, pa.id AS partner_id, pa.name, pa.city, c.name_en AS country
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

    // Checks the optional contact of a partner row (keys contact_name, contact_email).
    // Returns the error messages (empty array = valid).
    public static function checkContact(array $row)
    {
        $errors = array();
        if (mb_strlen($row['contact_name']) > 150) {
            $errors[] = 'The contact name is too long (150 characters maximum).';
        }
        if ($row['contact_email'] !== '' && (mb_strlen($row['contact_email']) > 190
                || !filter_var($row['contact_email'], FILTER_VALIDATE_EMAIL))) {
            $errors[] = 'The contact email is not a valid address.';
        }
        return $errors;
    }

    // Returns false when the partner is already linked to the project (UNIQUE (project_id, partner_id)).
    // $contactName / $contactEmail: '' = not given, stored as NULL.
    public function link($projectId, $partnerId, $role, $contactName = '', $contactEmail = '')
    {
        $stmt = $this->db()->prepare('SELECT COUNT(*) FROM project_partners WHERE project_id = ? AND partner_id = ?');
        $stmt->execute(array($projectId, $partnerId));
        if ((int) $stmt->fetchColumn() > 0) {
            return false;
        }
        $stmt = $this->db()->prepare('INSERT INTO project_partners (project_id, partner_id, role, contact_name, contact_email)
                                      VALUES (?, ?, ?, ?, ?)');
        $stmt->execute(array($projectId, $partnerId, $role,
            $contactName === '' ? null : $contactName, $contactEmail === '' ? null : $contactEmail));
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
