<?php
require_once ROOT . '/core/Model.php';
require_once ROOT . '/app/models/User.php';

class Institution extends Model
{
    protected $table = 'institutions';
    protected $fillable = array(
        'name', 'acronym', 'type', 'wilaya', 'region_id', 'verification_status', 'verified_by', 'verified_at',
        'requires_account_validation', 'is_active',
    );

    // Institutions a researcher can register with: verified by the gestionnaire AND active.
    public function allVerifiedActive()
    {
        $sql = 'SELECT id, name, acronym FROM institutions
                WHERE verification_status = \'verified\' AND is_active = 1 ORDER BY name';
        return $this->db()->query($sql)->fetchAll();
    }

    public function findVerifiedActive($id)
    {
        $stmt = $this->db()->prepare(
            'SELECT * FROM institutions WHERE id = ? AND verification_status = \'verified\' AND is_active = 1'
        );
        $stmt->execute(array($id));
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function acronymExists($acronym)
    {
        $stmt = $this->db()->prepare('SELECT COUNT(*) FROM institutions WHERE acronym = ?');
        $stmt->execute(array($acronym));
        return (int) $stmt->fetchColumn() > 0;
    }

    // Self-registration of a university: the institution ('pending') and its contact account
    // ('pending', role institution) are created together, or not at all (one transaction).
    // Returns the new institution id.
    public function registerWithContact(array $institution, array $contact)
    {
        $db = $this->db();
        $db->beginTransaction();
        try {
            $stmt = $db->prepare(
                'INSERT INTO institutions (name, acronym, type, wilaya, region_id, verification_status)
                 VALUES (?, ?, ?, ?, ?, \'pending\')'
            );
            $stmt->execute(array(
                $institution['name'], $institution['acronym'], $institution['type'],
                $institution['wilaya'], $institution['region_id'],
            ));
            $institutionId = (int) $db->lastInsertId();

            $contact['institution_id'] = $institutionId;
            $users = new User();
            $users->createAccount($contact, 'pending');

            $db->commit();
            return $institutionId;
        } catch (Exception $e) {
            $db->rollBack();
            throw $e;
        }
    }

    // Institutions waiting for the gestionnaire, with their contact account.
    public function findPendingWithContact()
    {
        $sql = 'SELECT i.id, i.name, i.acronym, i.type, i.wilaya, rg.name AS region_name,
                       u.username, u.email, u.first_name, u.last_name, u.created_at
                FROM institutions i
                JOIN regions rg ON rg.id = i.region_id
                LEFT JOIN users u ON u.institution_id = i.id
                     AND u.role_id = (SELECT id FROM roles WHERE code = \'institution\')
                WHERE i.verification_status = \'pending\'
                ORDER BY u.created_at';
        return $this->db()->query($sql)->fetchAll();
    }

    // Gestionnaire decision on a pending institution: 'verified' or 'rejected'.
    // The institution and its pending contact account change together (one transaction).
    // Returns false when the institution does not exist or was already decided.
    public function decideVerification($institutionId, $newStatus, $deciderId)
    {
        $accountStatus = $newStatus === 'verified' ? 'active' : 'rejected';
        $db = $this->db();
        $db->beginTransaction();
        try {
            $stmt = $db->prepare(
                'UPDATE institutions SET verification_status = ?, verified_by = ?, verified_at = NOW()
                 WHERE id = ? AND verification_status = \'pending\''
            );
            $stmt->execute(array($newStatus, $deciderId, $institutionId));
            if ($stmt->rowCount() !== 1) {
                $db->rollBack();
                return false;
            }
            $stmt = $db->prepare(
                'UPDATE users SET account_status = ?, approved_by = ?, approved_at = NOW()
                 WHERE institution_id = ? AND account_status = \'pending\'
                   AND role_id = (SELECT id FROM roles WHERE code = \'institution\')'
            );
            $stmt->execute(array($accountStatus, $deciderId, $institutionId));
            $db->commit();
            return true;
        } catch (Exception $e) {
            $db->rollBack();
            throw $e;
        }
    }
}
