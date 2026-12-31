<?php
require_once ROOT . '/core/Model.php';

// Comments and recommendations of the evaluators, as communicated by the funder.
// ARCO does not evaluate projects: these rows only record what the funder sent.
class ProjectEvaluation extends Model
{
    protected $table = 'project_evaluations';
    protected $fillable = array('project_id', 'kind', 'content', 'score', 'source', 'received_date', 'recorded_by');

    // $data = kind, content and optionally score, source, received_date (already validated).
    public function add($projectId, array $data, $userId)
    {
        $data['project_id'] = $projectId;
        $data['recorded_by'] = $userId;
        return $this->insert($data);
    }

    public function findByProject($projectId)
    {
        $sql = 'SELECT e.*, u.first_name, u.last_name
                FROM project_evaluations e
                JOIN users u ON u.id = e.recorded_by
                WHERE e.project_id = ?
                ORDER BY e.recorded_at, e.id';
        $stmt = $this->db()->prepare($sql);
        $stmt->execute(array($projectId));
        return $stmt->fetchAll();
    }
}
