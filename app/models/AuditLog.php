<?php
require_once ROOT . '/core/Model.php';

// Who changed what. Written for account changes, reference-data changes and institution settings.
class AuditLog extends Model
{
    protected $table = 'audit_log';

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
}
