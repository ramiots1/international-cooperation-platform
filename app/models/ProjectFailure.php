<?php
require_once ROOT . '/core/Model.php';

// Why a project was abandoned or refused: one row per reason.
class ProjectFailure extends Model
{
    protected $table = 'project_failures';

    // Called by Project inside its transaction. $stage = the status the project had when it failed.
    public function add($projectId, $reasonId, $stage, $comment, $userId, $pdo = null)
    {
        $this->run('INSERT INTO project_failures (project_id, failure_reason_id, stage_at_failure, comment, recorded_by)
                    VALUES (?, ?, ?, ?, ?)', array($projectId, $reasonId, $stage, $comment, $userId), $pdo);
    }

    public function findByProject($projectId)
    {
        return $this->select('SELECT f.stage_at_failure, f.comment, f.recorded_at, r.label
                               FROM project_failures f
                               JOIN failure_reasons r ON r.id = f.failure_reason_id
                               WHERE f.project_id = ?
                               ORDER BY f.id', array($projectId));
    }
}
