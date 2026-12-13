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
