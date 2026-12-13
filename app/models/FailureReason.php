<?php
require_once ROOT . '/core/Model.php';

class FailureReason extends Model
{
    protected $table = 'failure_reasons';
    protected $fillable = array('code', 'label', 'category', 'is_active');
}
