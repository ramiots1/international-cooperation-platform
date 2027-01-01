<?php
require_once ROOT . '/core/Model.php';

// Read-only counters for the administration dashboard.
class AdminStats extends Model
{
    protected $table = 'projects';

    public function overview()
    {
        $users = $this->selectOne('SELECT COUNT(*) AS total, COALESCE(SUM(account_status = \'active\'), 0) AS active FROM users');
        $institutions = $this->selectOne('SELECT COUNT(*) AS total, COALESCE(SUM(is_active), 0) AS active FROM institutions');

        $byStatus = array();
        foreach ($this->select('SELECT status, COUNT(*) AS total FROM projects GROUP BY status') as $row) {
            $byStatus[$row['status']] = (int) $row['total'];
        }

        return array(
            'users'        => array('total' => (int) $users['total'], 'active' => (int) $users['active']),
            'institutions' => array('total' => (int) $institutions['total'], 'active' => (int) $institutions['active']),
            'byStatus'     => $byStatus,
        );
    }
}
