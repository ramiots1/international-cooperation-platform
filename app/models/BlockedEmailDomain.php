<?php
require_once ROOT . '/core/Model.php';

// Public email providers (gmail.com, yahoo.fr...) refused at registration:
// only institutional emails are accepted (professor's note).
class BlockedEmailDomain extends Model
{
    protected $table = 'blocked_email_domains';
    protected $fillable = array('domain', 'is_active');

    // True when the part after '@' is an active blocked domain. $email is already validated and lower-cased.
    public function isBlocked($email)
    {
        $domain = substr($email, strrpos($email, '@') + 1);
        $stmt = $this->db()->prepare('SELECT COUNT(*) FROM blocked_email_domains WHERE domain = ? AND is_active = 1');
        $stmt->execute(array($domain));
        return (int) $stmt->fetchColumn() > 0;
    }
}
