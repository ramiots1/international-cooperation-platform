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
        return $this->select($sql, array($projectId));
    }

    public function countFor($projectId, $pdo = null)
    {
        return (int) $this->selectValue('SELECT COUNT(*) FROM project_partners WHERE project_id = ?', array($projectId), $pdo);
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
    // $pdo = the connection of the project's transaction, when called from Project.
    public function link($projectId, $partnerId, $role, $contactName = '', $contactEmail = '', $pdo = null)
    {
        $already = (int) $this->selectValue('SELECT COUNT(*) FROM project_partners WHERE project_id = ? AND partner_id = ?',
            array($projectId, $partnerId), $pdo);
        if ($already > 0) {
            return false;
        }
        $this->run('INSERT INTO project_partners (project_id, partner_id, role, contact_name, contact_email)
                    VALUES (?, ?, ?, ?, ?)',
            array($projectId, $partnerId, $role,
                  $contactName === '' ? null : $contactName, $contactEmail === '' ? null : $contactEmail), $pdo);
        return true;
    }

    // Removes a link (the partner itself stays in the directory). Scoped by project:
    // returns false if this link does not belong to $projectId.
    public function unlink($linkId, $projectId)
    {
        return $this->run('DELETE FROM project_partners WHERE id = ? AND project_id = ?', array($linkId, $projectId)) === 1;
    }
}
