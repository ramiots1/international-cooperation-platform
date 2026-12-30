<?php
require_once ROOT . '/core/Model.php';
require_once ROOT . '/app/models/Project.php';

// Files attached to a project. The file is stored in uploads/ under a random name;
// it is downloaded only through DocumentController::download(), which checks the permission.
// Documents are archived, never deleted.
class ProjectDocument extends Model
{
    protected $table = 'project_documents';
    protected $fillable = array('project_id', 'doc_type', 'original_name', 'stored_name', 'mime_type', 'size_bytes', 'uploaded_by');

    const MAX_BYTES = 10485760; // 10 MB

    // doc_type => label
    public static $types = array(
        'proposal'          => 'Proposal',
        'budget_sheet'      => 'Budget sheet',
        'agreement_letter'  => 'Agreement letter',
        'evaluation_report' => 'Evaluation report',
        'other'             => 'Other',
    );

    // Whitelist: extension => MIME types accepted for it (read from the file content with finfo,
    // never from the browser). DOCX, XLSX and ODT files are ZIP archives, so some systems report application/zip.
    private static $allowed = array(
        'pdf'  => array('application/pdf'),
        'docx' => array('application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'),
        'xlsx' => array('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip'),
        'odt'  => array('application/vnd.oasis.opendocument.text', 'application/zip'),
    );

    // Which document types may be added (or archived) in this status:
    // content stages -> every type; from "submitted" on -> evaluation reports only; abandoned -> none.
    public static function typesAllowedFor($status)
    {
        if (Project::isEditable($status)) {
            return array_keys(self::$types);
        }
        if (Project::isDeclared($status)) {
            return array('evaluation_report');
        }
        return array();
    }

    public static function directory()
    {
        return ROOT . '/uploads/';
    }

    // Documents of a project (archived ones included, the view separates them), oldest first.
    public function findByProject($projectId)
    {
        $sql = 'SELECT d.*, u.first_name, u.last_name
                FROM project_documents d
                JOIN users u ON u.id = d.uploaded_by
                WHERE d.project_id = ?
                ORDER BY d.uploaded_at, d.id';
        $stmt = $this->db()->prepare($sql);
        $stmt->execute(array($projectId));
        return $stmt->fetchAll();
    }

    // A document, only if $user may read its project (Project::readScope(), inside the query).
    public function findReadable($documentId, array $user)
    {
        list($scope, $scopeParams) = Project::readScope($user);
        $stmt = $this->db()->prepare('SELECT d.* FROM project_documents d JOIN projects p ON p.id = d.project_id
                                      WHERE d.id = ?' . $scope);
        $stmt->execute(array_merge(array($documentId), $scopeParams));
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    // Checks an uploaded file ($file = one entry of $_FILES). Returns array('errors' => list, 'extension', 'mime').
    public static function checkFile(array $file)
    {
        if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
            return array('errors' => array('The file is larger than 10 MB.'));
        }
        if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            return array('errors' => array('Choose a file to upload.'));
        }
        if ($file['size'] <= 0 || $file['size'] > self::MAX_BYTES) {
            return array('errors' => array('The file must not be empty nor larger than 10 MB.'));
        }
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!isset(self::$allowed[$extension])) {
            return array('errors' => array('Only PDF, DOCX, XLSX and ODT files are accepted.'));
        }
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        if (!in_array($mime, self::$allowed[$extension], true)) {
            return array('errors' => array('The content of the file does not match its extension.'));
        }
        return array('errors' => array(), 'extension' => $extension, 'mime' => $mime);
    }

    // Moves the checked file into uploads/ under a random name, then records it.
    // If the INSERT fails, the file is removed again so that no orphan file stays on disk.
    public function store($projectId, $docType, array $file, $extension, $mime, $userId)
    {
        $storedName = bin2hex(random_bytes(16)) . '.' . $extension;
        $target = self::directory() . $storedName;
        if (!move_uploaded_file($file['tmp_name'], $target)) {
            return false;
        }
        // Keep only the base name, without control characters, 255 characters at most.
        $original = mb_substr(preg_replace('/[\x00-\x1F\x7F]/u', '', basename($file['name'])), 0, 255);
        try {
            $this->insert(array(
                'project_id'    => $projectId,
                'doc_type'      => $docType,
                'original_name' => $original,
                'stored_name'   => $storedName,
                'mime_type'     => $mime,
                'size_bytes'    => (int) $file['size'],
                'uploaded_by'   => $userId,
            ));
        } catch (Exception $e) {
            unlink($target);
            throw $e;
        }
        return true;
    }

    // Logical deletion. Scoped by project and limited to the types allowed in the project's status.
    public function archive($documentId, $projectId, array $allowedTypes)
    {
        if (empty($allowedTypes)) {
            return false;
        }
        $marks = implode(', ', array_fill(0, count($allowedTypes), '?'));
        $stmt = $this->db()->prepare('UPDATE project_documents SET is_archived = 1
                                      WHERE id = ? AND project_id = ? AND is_archived = 0 AND doc_type IN (' . $marks . ')');
        $stmt->execute(array_merge(array($documentId, $projectId), $allowedTypes));
        return $stmt->rowCount() === 1;
    }
}
