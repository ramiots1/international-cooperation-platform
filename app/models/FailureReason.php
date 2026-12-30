<?php
require_once ROOT . '/core/Model.php';

class FailureReason extends Model
{
    protected $table = 'failure_reasons';
    protected $fillable = array('code', 'label', 'category', 'is_active');

    public function allActive()
    {
        return $this->db()->query('SELECT * FROM failure_reasons WHERE is_active = 1 ORDER BY id')->fetchAll();
    }

    // Ids of the reasons that may be chosen (used to check the ids sent by the form).
    public function activeIds()
    {
        $ids = $this->db()->query('SELECT id FROM failure_reasons WHERE is_active = 1')->fetchAll(PDO::FETCH_COLUMN);
        return array_map('intval', $ids);
    }
}
