<?php
require_once ROOT . '/core/Model.php';

// Landing-page texts and carousel slides stored in the database (the PDF wants every text and image dynamic).
class SiteContent extends Model
{
    protected $table = 'site_contents';
    protected $fillable = array('title', 'body', 'image_path', 'position', 'is_active', 'updated_by');

    const IMAGE_MAX_BYTES = 2097152; // 2 MB
    const IMAGE_FOLDER = 'public/img/carousel/uploads/';

    // Images only, checked by extension AND by the content (finfo). SVG is refused on purpose:
    // an SVG file can contain JavaScript.
    private static $imageTypes = array(
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png'  => 'image/png',
        'webp' => 'image/webp',
    );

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

    // Admin screen: every block (slides first, in order), with the name of the last editor.
    public function allForAdmin()
    {
        $sql = "SELECT s.*, CONCAT(u.first_name, ' ', u.last_name) AS editor
                FROM site_contents s LEFT JOIN users u ON u.id = s.updated_by
                ORDER BY s.content_key LIKE 'slide\_%' DESC, s.position, s.content_key";
        return $this->db()->query($sql)->fetchAll();
    }

    public static function isSlide(array $row)
    {
        return strpos($row['content_key'], 'slide_') === 0;
    }

    // array('errors' => list, 'extension' => ...) for an uploaded image.
    public static function checkImage(array $file)
    {
        if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
            return array('errors' => array('The image is larger than 2 MB.'));
        }
        if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            return array('errors' => array('The image could not be uploaded.'));
        }
        if ($file['size'] <= 0 || $file['size'] > self::IMAGE_MAX_BYTES) {
            return array('errors' => array('The image must not be empty nor larger than 2 MB.'));
        }
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!isset(self::$imageTypes[$extension])) {
            return array('errors' => array('Only JPG, PNG and WEBP images are accepted.'));
        }
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        if ($finfo->file($file['tmp_name']) !== self::$imageTypes[$extension] || @getimagesize($file['tmp_name']) === false) {
            return array('errors' => array('The content of the file is not a valid image of that type.'));
        }
        return array('errors' => array(), 'extension' => $extension);
    }

    // Moves the checked image into public/img/carousel/uploads/ under a random name; returns its path or null.
    public static function storeImage(array $file, $extension)
    {
        $path = self::IMAGE_FOLDER . bin2hex(random_bytes(16)) . '.' . $extension;
        return move_uploaded_file($file['tmp_name'], ROOT . '/' . $path) ? $path : null;
    }

    // Removes a replaced image, but only one that was uploaded here (never the seed's placeholders).
    public static function removeUploadedImage($path)
    {
        if ($path !== null && preg_match('#^public/img/carousel/uploads/[0-9a-f]{32}\.(jpg|jpeg|png|webp)$#', $path)
            && is_file(ROOT . '/' . $path)) {
            unlink(ROOT . '/' . $path);
        }
    }
}
