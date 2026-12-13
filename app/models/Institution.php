<?php
require_once ROOT . '/core/Model.php';

class Institution extends Model
{
    protected $table = 'institutions';
    protected $fillable = array('name', 'acronym', 'type', 'wilaya', 'region_id', 'validation_mode', 'is_active');

    // Active institutions only: used in form dropdowns.
    public function allActive()
    {
        return $this->db()->query('SELECT id, name, acronym FROM institutions WHERE is_active = 1 ORDER BY name')->fetchAll();
    }

    public function existsActive($id)
    {
        $stmt = $this->db()->prepare('SELECT COUNT(*) FROM institutions WHERE id = ? AND is_active = 1');
        $stmt->execute(array($id));
        return (int) $stmt->fetchColumn() === 1;
    }
}
