<?php
require_once ROOT . '/core/Model.php';

// Who changed what. Written for account changes, reference-data changes, institution settings,
// verifications, on-behalf actions, archiving and real deletions. Never updated, never deleted.
class AuditLog extends Model
{
    protected $table = 'audit_log';

    const PAGE_SIZE = 50;

    // $old / $new are arrays (or null); they are stored as JSON. Never pass passwords here.
    public function record($userId, $action, $entity, $entityId, $old, $new)
    {
        $sql = 'INSERT INTO audit_log (user_id, action, entity, entity_id, old_values, new_values, ip)
                VALUES (?, ?, ?, ?, ?, ?, ?)';
        $stmt = $this->db()->prepare($sql);
        $stmt->execute(array(
            $userId,
            $action,
            $entity,
            $entityId,
            $old === null ? null : json_encode($old),
            $new === null ? null : json_encode($new),
            isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : null,
        ));
    }

    // Values for the filter lists of the audit screen (only those that appear in the log).
    public function distinctActions()
    {
        return $this->db()->query('SELECT DISTINCT action FROM audit_log ORDER BY action')->fetchAll(PDO::FETCH_COLUMN);
    }

    public function distinctEntities()
    {
        return $this->db()->query('SELECT DISTINCT entity FROM audit_log ORDER BY entity')->fetchAll(PDO::FETCH_COLUMN);
    }

    public function authors()
    {
        $sql = 'SELECT DISTINCT u.id, u.username FROM audit_log a JOIN users u ON u.id = a.user_id ORDER BY u.username';
        return $this->db()->query($sql)->fetchAll();
    }

    // Newest first, 50 per page. $filters: action, entity, user_id (already checked against the lists above).
    // Returns array('rows' => ..., 'total' => ...).
    public function search(array $filters, $page)
    {
        $where = '1 = 1';
        $params = array();
        if ($filters['action'] !== null) {
            $where .= ' AND a.action = ?';
            $params[] = $filters['action'];
        }
        if ($filters['entity'] !== null) {
            $where .= ' AND a.entity = ?';
            $params[] = $filters['entity'];
        }
        if ($filters['user_id'] !== null) {
            $where .= ' AND a.user_id = ?';
            $params[] = $filters['user_id'];
        }

        $count = $this->db()->prepare('SELECT COUNT(*) FROM audit_log a WHERE ' . $where);
        $count->execute($params);

        // LIMIT / OFFSET are integers computed here (prepared statements cannot bind them without emulation).
        $offset = (max(1, (int) $page) - 1) * self::PAGE_SIZE;
        $stmt = $this->db()->prepare('SELECT a.*, u.username FROM audit_log a JOIN users u ON u.id = a.user_id
                                      WHERE ' . $where . ' ORDER BY a.created_at DESC, a.id DESC
                                      LIMIT ' . self::PAGE_SIZE . ' OFFSET ' . $offset);
        $stmt->execute($params);
        return array('rows' => $stmt->fetchAll(), 'total' => (int) $count->fetchColumn());
    }
}
