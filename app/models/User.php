<?php
require_once ROOT . '/core/Model.php';

class User extends Model
{
    protected $table = 'users';
    protected $fillable = array(
        'username', 'email', 'password_hash', 'first_name', 'last_name', 'role_id', 'institution_id',
        'verification_token_hash', 'is_active',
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

    // Creates an unverified holder account. The expiry (now + 24 h) is computed by MySQL
    // so that it is compared with NOW() in the same clock later.
    public function createUnverified(array $data)
    {
        $sql = 'INSERT INTO users (username, email, password_hash, first_name, last_name, role_id, institution_id,
                                   verification_token_hash, verification_expires_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL 24 HOUR))';
        $stmt = $this->db()->prepare($sql);
        $stmt->execute(array(
            $data['username'], $data['email'], $data['password_hash'], $data['first_name'],
            $data['last_name'], $data['role_id'], $data['institution_id'], $data['verification_token_hash'],
        ));
        return (int) $this->db()->lastInsertId();
    }

    // Marks the account verified if the token hash matches and has not expired. Returns true on success.
    public function verifyByTokenHash($tokenHash)
    {
        $sql = 'UPDATE users
                SET email_verified_at = NOW(), verification_token_hash = NULL, verification_expires_at = NULL
                WHERE verification_token_hash = ? AND email_verified_at IS NULL AND verification_expires_at > NOW()';
        $stmt = $this->db()->prepare($sql);
        $stmt->execute(array($tokenHash));
        return $stmt->rowCount() === 1;
    }

    // All accounts with role and institution, for the admin list.
    public function listWithDetails()
    {
        $sql = 'SELECT u.id, u.username, u.email, u.first_name, u.last_name, u.is_active, u.email_verified_at,
                       r.code AS role_code, r.label AS role_label, i.acronym AS institution_acronym
                FROM users u
                JOIN roles r ON r.id = u.role_id
                LEFT JOIN institutions i ON i.id = u.institution_id
                ORDER BY r.id, u.username';
        return $this->db()->query($sql)->fetchAll();
    }

    // Account created by the administrator (manager / ministry): already verified, no token.
    public function createVerified(array $data)
    {
        $sql = 'INSERT INTO users (username, email, password_hash, first_name, last_name, role_id, institution_id, email_verified_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW())';
        $stmt = $this->db()->prepare($sql);
        $stmt->execute(array(
            $data['username'], $data['email'], $data['password_hash'], $data['first_name'],
            $data['last_name'], $data['role_id'], $data['institution_id'],
        ));
        return (int) $this->db()->lastInsertId();
    }

    // Activate / deactivate an account (accounts are never deleted).
    public function setActive($userId, $active)
    {
        $stmt = $this->db()->prepare('UPDATE users SET is_active = ? WHERE id = ?');
        $stmt->execute(array($active ? 1 : 0, $userId));
    }

    // The ONLY DELETE allowed in the application (rule of the assignment).
    // Run lazily at login/registration because XAMPP has no reliable scheduler.
    // These accounts never owned any row, so the foreign keys are not affected.
    public function deleteExpiredUnverified()
    {
        $this->db()->exec('DELETE FROM users WHERE email_verified_at IS NULL AND verification_expires_at < NOW()');
    }

    private function exists($column, $value)
    {
        // $column comes from our own code (two fixed calls above), never from the request.
        $stmt = $this->db()->prepare('SELECT COUNT(*) FROM users WHERE ' . $column . ' = ?');
        $stmt->execute(array($value));
        return (int) $stmt->fetchColumn() > 0;
    }
}
