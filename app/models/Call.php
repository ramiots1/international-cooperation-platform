<?php
require_once ROOT . '/core/Model.php';

// A call for proposals of a programme. The table is named `calls` (CALL is a reserved SQL word, calls is not).
class Call extends Model
{
    protected $table = 'calls';
    protected $fillable = array('programme_id', 'title', 'year', 'open_date', 'close_date', 'result_date', 'is_active');
}
