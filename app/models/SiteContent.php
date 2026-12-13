<?php
require_once ROOT . '/core/Model.php';

// Landing-page texts and carousel slides stored in the database.
class SiteContent extends Model
{
    protected $table = 'site_contents';
    protected $fillable = array('title', 'body', 'image_path', 'position', 'is_active', 'updated_by');

    public function findByKey($key)
    {
        $stmt = $this->db()->prepare('SELECT * FROM site_contents WHERE content_key = ? AND is_active = 1');
        $stmt->execute(array($key));
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    // The 4 carousel slides, in display order.
    public function slides()
    {
        $sql = "SELECT title, body, image_path FROM site_contents
                WHERE content_key LIKE 'slide\_%' AND is_active = 1
                ORDER BY position LIMIT 4";
        return $this->db()->query($sql)->fetchAll();
    }
}
