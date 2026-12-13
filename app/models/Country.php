<?php
require_once ROOT . '/core/Model.php';

class Country extends Model
{
    protected $table = 'countries';
    protected $fillable = array('iso2', 'name_fr', 'name_en', 'continent', 'lat', 'lng', 'is_active');
}
