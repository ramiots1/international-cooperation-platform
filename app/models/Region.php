<?php
require_once ROOT . '/core/Model.php';

class Region extends Model
{
    protected $table = 'regions';
    protected $fillable = array('name', 'is_active');
}
