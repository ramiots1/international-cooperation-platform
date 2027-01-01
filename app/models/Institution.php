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
        return $this->select('SELECT id, name, acronym FROM institutions
                               WHERE verification_status = \'verified\' AND is_active = 1 ORDER BY name');
    }

    public function findVerifiedActive($id)
    {
        return $this->selectOne('SELECT * FROM institutions WHERE id = ? AND verification_status = \'verified\' AND is_active = 1',
            array($id));
    }

    public function acronymExists($acronym)
    {
        return (int) $this->selectValue('SELECT COUNT(*) FROM institutions WHERE acronym = ?', array($acronym)) > 0;
    }

    // Self-registration of a university: the institution ('pending') and its contact account
    // ('pending', role institution) are created together, or not at all (one transaction).
    // Returns the new institution id.
    public function registerWithContact(array $institution, array $contact)
    {
        $pdo = $this->connect();          // one connection for the whole transaction
        $pdo->beginTransaction();
        try {
            $institutionId = $this->insertRow(
                'INSERT INTO institutions (name, acronym, type, wilaya, region_id, verification_status)
                 VALUES (?, ?, ?, ?, ?, \'pending\')',
                array($institution['name'], $institution['acronym'], $institution['type'],
                      $institution['wilaya'], $institution['region_id']), $pdo);

            $contact['institution_id'] = $institutionId;
            $users = new User();
            $users->createAccount($contact, 'pending', null, $pdo);

            $pdo->commit();
            $this->disconnect($pdo);
            return $institutionId;
        } catch (Exception $e) {
            $pdo->rollBack();
            $this->disconnect($pdo);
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
        return $this->select($sql);
    }

    // Gestionnaire decision on a pending institution: 'verified' or 'rejected'.
    // The institution and its pending contact account change together (one transaction).
    // Returns false when the institution does not exist or was already decided.
    public function decideVerification($institutionId, $newStatus, $deciderId)
    {
        $accountStatus = $newStatus === 'verified' ? 'active' : 'rejected';
        $pdo = $this->connect();          // one connection for the whole transaction
        $pdo->beginTransaction();
        try {
            $changed = $this->run(
                'UPDATE institutions SET verification_status = ?, verified_by = ?, verified_at = NOW()
                 WHERE id = ? AND verification_status = \'pending\'',
                array($newStatus, $deciderId, $institutionId), $pdo);
            if ($changed !== 1) {
                $pdo->rollBack();
                $this->disconnect($pdo);
                return false;
            }
            $this->run(
                'UPDATE users SET account_status = ?, approved_by = ?, approved_at = NOW()
                 WHERE institution_id = ? AND account_status = \'pending\'
                   AND role_id = (SELECT id FROM roles WHERE code = \'institution\')',
                array($accountStatus, $deciderId, $institutionId), $pdo);
            $pdo->commit();
            $this->disconnect($pdo);
            return true;
        } catch (Exception $e) {
            $pdo->rollBack();
            $this->disconnect($pdo);
            throw $e;
        }
    }
}
