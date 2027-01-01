<?php
require_once ROOT . '/core/Model.php';

class FailureReason extends Model
{
    protected $table = 'failure_reasons';
    protected $fillable = array('code', 'label', 'category', 'is_active');

    public function allActive()
    {
        return $this->select('SELECT * FROM failure_reasons WHERE is_active = 1 ORDER BY id');
    }

    // Ids of the reasons that may be chosen (used to check the ids sent by the form).
    public function activeIds($pdo = null)
    {
        $rows = $this->select('SELECT id FROM failure_reasons WHERE is_active = 1', array(), $pdo);
        return array_map('intval', array_column($rows, 'id'));
    }
}
