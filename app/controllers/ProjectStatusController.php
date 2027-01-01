<?php
require_once ROOT . '/app/controllers/ProjectBaseController.php';
require_once ROOT . '/app/models/ProjectEvaluation.php';

// Status changes of a project (intention -> draft, then every later step) and the evaluators' feedback.
// URLs: index.php?page=project&action=convert | updateStatus | addEvaluation&id=<project id> (see Router).
class ProjectStatusController extends ProjectBaseController
{
    // Statuses that the "Update the status" forms may ask for, with the message shown after success.
    // The transition table in ProjectWorkflow decides whether the change is allowed from the current status.
    private static $statusMessages = array(
        'preparation' => 'The project is now in preparation.',
        'submitted'   => 'The submission is declared. The content of the project is now locked.',
        'evaluation'  => 'Status updated: under evaluation.',
        'accepted'    => 'Result recorded: accepted (funder\'s decision).',
        'refused'     => 'Result recorded: refused (funder\'s decision).',
        'abandoned'   => 'The project is recorded as abandoned.',
    );

    // intention -> draft: same row, new status, one new history row. The scope is asked at this moment.
    public function convert()
    {
        $project = $this->accessibleProject();
        $this->requirePost($project['id']);
        $this->requireCsrf('project', 'show', $project['id']);

        $options = $this->form->options($project);
        $raw = $this->form->readFields(array('scope', 'programme_id'));
        $result = $this->form->validate($raw, 'draft', $project, $options);

        if (!empty($result['errors'])) {
            $this->flash('error', implode(' ', $result['errors']));
            $this->redirect('project', 'show', array('id' => $project['id']));
        }

        $workflow = new ProjectWorkflow();
        $outcome = $workflow->changeStatus($project['id'], 'draft', Auth::id(), array('fields' => $result['data']));
        $this->flashOutcome($outcome, 'The intention is now a draft.');
        $this->redirect('project', 'show', array('id' => $project['id']));
    }

    // Every other status change: preparation, declaration of the submission, under evaluation,
    // communicated result (accepted / refused), abandonment. Field "to_status" says which one.
    // ProjectWorkflow::changeStatus() checks the transition, the permission and the required data.
    public function updateStatus()
    {
        $project = $this->accessibleProject();
        $this->requirePost($project['id']);
        $this->requireCsrf('project', 'show', $project['id']);

        $to = $this->request->post('to_status', '');
        if (!isset(self::$statusMessages[$to])) {
            $this->flash('error', 'Invalid request.');
            $this->redirect('project', 'show', array('id' => $project['id']));
        }

        // Only the fields that belong to this change are read.
        $fields = array();
        if ($to === 'submitted') {
            $fields = $this->form->readFields(array('submission_date', 'external_reference'));
        } elseif ($to === 'accepted' || $to === 'refused') {
            $fields = $this->form->readFields(array('decision_date'));
        }

        $workflow = new ProjectWorkflow();
        $outcome = $workflow->changeStatus($project['id'], $to, Auth::id(), array(
            'fields'            => $fields,
            'comment'           => trim($this->request->post('comment', '')),
            'failure_reasons'   => $this->form->readReasonIds(),
            'evaluator_comment' => trim($this->request->post('evaluator_comment', '')),
        ));
        $this->flashOutcome($outcome, self::$statusMessages[$to]);
        $this->redirect('project', 'show', array('id' => $project['id']));
    }

    // Comment or recommendation of the evaluators, as communicated by the funder (from "submitted" on).
    public function addEvaluation()
    {
        $project = $this->accessibleProject();
        $this->requirePost($project['id']);
        $this->requireCsrf('project', 'show', $project['id']);

        if (!ProjectWorkflow::isDeclared($project['status'])) {
            $this->flash('error', 'Evaluators\' feedback can be recorded once the submission is declared.');
            $this->redirect('project', 'show', array('id' => $project['id']));
        }

        $raw = $this->form->readFields(array('kind', 'content', 'source', 'received_date', 'score'));
        $errors = array();
        if (!in_array($raw['kind'], array('comment', 'recommendation'), true)) {
            $errors[] = 'Choose comment or recommendation.';
        }
        if ($raw['content'] === '' || mb_strlen($raw['content']) > 5000) {
            $errors[] = 'The text is required (5000 characters maximum).';
        }
        if (mb_strlen($raw['source']) > 100) {
            $errors[] = 'The source must not exceed 100 characters.';
        }
        if ($raw['received_date'] !== '' && (!$this->form->isValidDate($raw['received_date']) || $raw['received_date'] > date('Y-m-d'))) {
            $errors[] = 'Invalid date of reception (YYYY-MM-DD, not in the future).';
        }
        $score = str_replace(',', '.', $raw['score']);
        if ($score !== '' && (!is_numeric($score) || (float) $score < 0 || (float) $score > 100)) {
            $errors[] = 'The score must be a number between 0 and 100.';
        }
        if (!empty($errors)) {
            $this->flash('error', implode(' ', $errors));
            $this->redirect('project', 'show', array('id' => $project['id']));
        }

        $evaluations = new ProjectEvaluation();
        $evaluations->add($project['id'], array(
            'kind'          => $raw['kind'],
            'content'       => $raw['content'],
            'source'        => $raw['source'] === '' ? null : $raw['source'],
            'received_date' => $raw['received_date'] === '' ? null : $raw['received_date'],
            'score'         => $score === '' ? null : number_format((float) $score, 2, '.', ''),
        ), Auth::id());
        $this->flash('success', 'Evaluators\' feedback recorded.');
        $this->redirect('project', 'show', array('id' => $project['id']));
    }
}
