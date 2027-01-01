<?php
require_once ROOT . '/core/Model.php';

// Who changed what. Written for account changes, reference-data changes, institution settings,
// verifications, on-behalf actions, archiving and real deletions. Never updated, never deleted.
class AuditLog extends Model
{
    protected $table = 'audit_log';

    const PAGE_SIZE = 50;

    // $old / $new are arrays (or null); they are stored as JSON. Never pass passwords here.
    // $pdo = the connection of the transaction the action belongs to, if any.
    public function record($userId, $action, $entity, $entityId, $old, $new, $pdo = null)
    {
        $this->run('INSERT INTO audit_log (user_id, action, entity, entity_id, old_values, new_values, ip)
                    VALUES (?, ?, ?, ?, ?, ?, ?)', array(
            $userId,
            $action,
            $entity,
            $entityId,
            $old === null ? null : json_encode($old),
            $new === null ? null : json_encode($new),
            isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : null,
        ), $pdo);
    }

    // Values for the filter lists of the audit screen (only those that appear in the log).
    public function distinctActions()
    {
        return array_column($this->select('SELECT DISTINCT action FROM audit_log ORDER BY action'), 'action');
    }

    public function distinctEntities()
    {
        return array_column($this->select('SELECT DISTINCT entity FROM audit_log ORDER BY entity'), 'entity');
    }

    public function authors()
    {
        return $this->select('SELECT DISTINCT u.id, u.username FROM audit_log a JOIN users u ON u.id = a.user_id ORDER BY u.username');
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

        $total = (int) $this->selectValue('SELECT COUNT(*) FROM audit_log a WHERE ' . $where, $params);

        // LIMIT / OFFSET are integers computed here (prepared statements cannot bind them without emulation).
        $offset = (max(1, (int) $page) - 1) * self::PAGE_SIZE;
        $rows = $this->select('SELECT a.*, u.username FROM audit_log a JOIN users u ON u.id = a.user_id
                               WHERE ' . $where . ' ORDER BY a.created_at DESC, a.id DESC
                               LIMIT ' . self::PAGE_SIZE . ' OFFSET ' . $offset, $params);
        return array('rows' => $rows, 'total' => $total);
    }
}
