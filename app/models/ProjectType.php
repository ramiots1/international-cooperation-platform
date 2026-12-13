<?php
require_once ROOT . '/core/Model.php';

class ProjectType extends Model
{
    protected $table = 'project_types';
    protected $fillable = array('code', 'name', 'budget_rule', 'is_active');
}
