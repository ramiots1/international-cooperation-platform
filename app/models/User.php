<?php
require_once ROOT . '/core/Model.php';

class User extends Model
{
    protected $table = 'users';
    protected $fillable = array(
        'username', 'email', 'password_hash', 'first_name', 'last_name', 'role_id', 'institution_id', 'is_active',
    );

    // User + role code, for login. $login is a username or an email, already lower-cased by the caller
    // (usernames and emails are stored in lower case because utf8mb4_bin is case-sensitive).
    public function findByLogin($login)
    {
        $sql = 'SELECT u.*, r.code AS role_code FROM users u JOIN roles r ON r.id = u.role_id
                WHERE u.username = ? OR u.email = ?';
        $stmt = $this->db()->prepare($sql);
        $stmt->execute(array($login, $login));
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function usernameExists($username)
    {
        return $this->exists('username', $username);
    }

    public function emailExists($email)
    {
        return $this->exists('email', $email);
    }

    // Self-registration: the account is created 'pending' (the column default) and cannot log in
    // until the manager of its institution approves it.
    public function createPending(array $data)
    {
        $sql = 'INSERT INTO users (username, email, password_hash, first_name, last_name, role_id, institution_id, approval_status)
                VALUES (?, ?, ?, ?, ?, ?, ?, \'pending\')';
        $stmt = $this->db()->prepare($sql);
        $stmt->execute(array(
            $data['username'], $data['email'], $data['password_hash'], $data['first_name'],
            $data['last_name'], $data['role_id'], $data['institution_id'],
        ));
        return (int) $this->db()->lastInsertId();
    }

    // Account created by the administrator (manager / ministry): approved at once, by the administrator.
    public function createApproved(array $data, $approverId)
    {
        $sql = 'INSERT INTO users (username, email, password_hash, first_name, last_name, role_id, institution_id,
                                   approval_status, approved_by, approved_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, \'approved\', ?, NOW())';
        $stmt = $this->db()->prepare($sql);
        $stmt->execute(array(
            $data['username'], $data['email'], $data['password_hash'], $data['first_name'],
            $data['last_name'], $data['role_id'], $data['institution_id'], $approverId,
        ));
        return (int) $this->db()->lastInsertId();
    }

    // Registrations waiting for the manager of ONE institution (the manager's own, taken from the session).
    public function findPendingByInstitution($institutionId)
    {
        $sql = 'SELECT id, username, email, first_name, last_name, created_at
                FROM users
                WHERE institution_id = ? AND approval_status = \'pending\'
                ORDER BY created_at';
        $stmt = $this->db()->prepare($sql);
        $stmt->execute(array($institutionId));
        return $stmt->fetchAll();
    }

    // Approve or reject a pending registration. The WHERE clause is the security check:
    // the account must belong to $institutionId and still be pending, otherwise nothing changes.
    // $institutionId = null means "any institution" (administrator, for institutions without a manager).
    // Returns true when exactly one account was changed.
    public function decideRegistration($userId, $decision, $approverId, $institutionId = null)
    {
        $sql = 'UPDATE users SET approval_status = ?, approved_by = ?, approved_at = NOW()
                WHERE id = ? AND approval_status = \'pending\'';
        $params = array($decision, $approverId, $userId);
        if ($institutionId !== null) {
            $sql .= ' AND institution_id = ?';
            $params[] = $institutionId;
        }
        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount() === 1;
    }

    // All accounts with role and institution, for the admin list.
    public function listWithDetails()
    {
        $sql = 'SELECT u.id, u.username, u.email, u.first_name, u.last_name, u.is_active, u.approval_status,
                       r.code AS role_code, r.label AS role_label, i.acronym AS institution_acronym
                FROM users u
                JOIN roles r ON r.id = u.role_id
                LEFT JOIN institutions i ON i.id = u.institution_id
                ORDER BY FIELD(u.approval_status, \'pending\', \'approved\', \'rejected\'), r.id, u.username';
        return $this->db()->query($sql)->fetchAll();
    }

    // Activate / deactivate an account (accounts are never deleted).
    public function setActive($userId, $active)
    {
        $stmt = $this->db()->prepare('UPDATE users SET is_active = ? WHERE id = ?');
        $stmt->execute(array($active ? 1 : 0, $userId));
    }

    private function exists($column, $value)
    {
        // $column comes from our own code (two fixed calls above), never from the request.
        $stmt = $this->db()->prepare('SELECT COUNT(*) FROM users WHERE ' . $column . ' = ?');
        $stmt->execute(array($value));
        return (int) $stmt->fetchColumn() > 0;
    }
}
