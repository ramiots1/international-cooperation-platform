<?php
require_once ROOT . '/core/Model.php';

class SupportNeedType extends Model
{
    protected $table = 'support_need_types';
    protected $fillable = array('code', 'label', 'is_active');

    public function allActive()
    {
        return $this->db()->query('SELECT * FROM support_need_types WHERE is_active = 1 ORDER BY id')->fetchAll();
    }
}
