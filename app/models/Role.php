<?php
require_once ROOT . '/core/Model.php';

class Role extends Model
{
    protected $table = 'roles';

    public function findByCode($code)
    {
        return $this->selectOne('SELECT * FROM roles WHERE code = ?', array($code));
    }
}
