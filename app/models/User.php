<?php
require_once ROOT . '/core/Model.php';

class User extends Model
{
    protected $table = 'users';
    protected $fillable = array(
        'username', 'email', 'password_hash', 'first_name', 'last_name', 'role_id', 'institution_id', 'account_status',
    );

    // User + role code, for login. $login is a username or an email, already lower-cased by the caller
    // (usernames and emails are stored in lower case because utf8mb4_bin is case-sensitive).
    public function findByLogin($login)
    {
        return $this->selectOne('SELECT u.*, r.code AS role_code FROM users u JOIN roles r ON r.id = u.role_id
                                  WHERE u.username = ? OR u.email = ?', array($login, $login));
    }

    public function usernameExists($username)
    {
        return $this->exists('username', $username);
    }

    public function emailExists($email)
    {
        return $this->exists('email', $email);
    }

    // Inserts an account with the given status. Used by:
    //  - porteur registration: 'pending' or 'active' (decided by the institution's setting);
    //  - Institution::registerWithContact(): the contact account, 'pending' until the gestionnaire verifies;
    //  - the admin: 'active' at once, with $approverId = the admin.
    // Returns the new id. $pdo = the connection of the institution registration's transaction, if any.
    public function createAccount(array $data, $status, $approverId = null, $pdo = null)
    {
        $sql = 'INSERT INTO users (username, email, password_hash, first_name, last_name, role_id, institution_id,
                                   account_status, approved_by, approved_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ' . ($approverId === null ? 'NULL' : 'NOW()') . ')';
        return $this->insertRow($sql, array(
            $data['username'], $data['email'], $data['password_hash'], $data['first_name'],
            $data['last_name'], $data['role_id'], $data['institution_id'], $status, $approverId,
        ), $pdo);
    }

    // Porteur registrations waiting for ONE institution (the institution's own id, taken from the session).
    public function findPendingPorteurs($institutionId)
    {
        return $this->select('SELECT u.id, u.username, u.email, u.first_name, u.last_name, u.created_at
                               FROM users u
                               JOIN roles r ON r.id = u.role_id
                               WHERE u.institution_id = ? AND u.account_status = \'pending\' AND r.code = \'porteur\'
                               ORDER BY u.created_at', array($institutionId));
    }

    // Active researchers of one institution: the holders an institution may assign a project to.
    public function findActivePorteurs($institutionId)
    {
        return $this->select('SELECT u.id, u.first_name, u.last_name, u.email
                               FROM users u
                               JOIN roles r ON r.id = u.role_id
                               WHERE u.institution_id = ? AND u.account_status = \'active\' AND r.code = \'porteur\'
                               ORDER BY u.last_name, u.first_name', array($institutionId));
    }

    // Approve ('active') or reject ('rejected') a pending PORTEUR registration.
    // The WHERE clause is the security check: the account must be a pending porteur and,
    // when $institutionId is given, belong to that institution. Otherwise nothing changes.
    // $institutionId = null means "any institution" (administrator).
    // Returns true when exactly one account was changed.
    public function decideRegistration($userId, $newStatus, $approverId, $institutionId = null)
    {
        $sql = 'UPDATE users SET account_status = ?, approved_by = ?, approved_at = NOW()
                WHERE id = ? AND account_status = \'pending\'
                  AND role_id = (SELECT id FROM roles WHERE code = \'porteur\')';
        $params = array($newStatus, $approverId, $userId);
        if ($institutionId !== null) {
            $sql .= ' AND institution_id = ?';
            $params[] = $institutionId;
        }
        return $this->run($sql, $params) === 1;
    }

    // All accounts with role and institution, for the admin list (pending accounts first).
    public function listWithDetails()
    {
        $sql = 'SELECT u.id, u.username, u.email, u.first_name, u.last_name, u.account_status,
                       r.code AS role_code, r.label AS role_label, i.acronym AS institution_acronym
                FROM users u
                JOIN roles r ON r.id = u.role_id
                LEFT JOIN institutions i ON i.id = u.institution_id
                ORDER BY FIELD(u.account_status, \'pending\', \'active\', \'disabled\', \'rejected\'), r.id, u.username';
        return $this->select($sql);
    }

    // Admin switch: 'active' <-> 'disabled'. Pending and rejected accounts are decided elsewhere,
    // so the WHERE clause only touches accounts that are already active or disabled.
    public function setEnabled($userId, $enabled)
    {
        return $this->run('UPDATE users SET account_status = ? WHERE id = ? AND account_status IN (\'active\', \'disabled\')',
            array($enabled ? 'active' : 'disabled', $userId)) === 1;
    }

    private function exists($column, $value)
    {
        // $column comes from our own code (two fixed calls above), never from the request.
        return (int) $this->selectValue('SELECT COUNT(*) FROM users WHERE ' . $column . ' = ?', array($value)) > 0;
    }
}
