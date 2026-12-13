<?php
require_once ROOT . '/core/Model.php';

class Role extends Model
{
    protected $table = 'roles';

    public function findByCode($code)
    {
        $stmt = $this->db()->prepare('SELECT * FROM roles WHERE code = ?');
        $stmt->execute(array($code));
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }
}
