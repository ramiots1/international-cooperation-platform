<?php
require_once ROOT . '/core/Model.php';

class Programme extends Model
{
    protected $table = 'programmes';
    protected $fillable = array('acronym', 'name', 'funder', 'scope', 'website', 'is_active');
}
