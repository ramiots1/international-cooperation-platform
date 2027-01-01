<?php
require_once ROOT . '/core/Helpers.php';
require_once ROOT . '/core/Csrf.php';
require_once ROOT . '/app/models/ProjectWorkflow.php';

// The windows (Bootstrap modals) of the project page, opened by the buttons of its head (ProjectShowView).
// Holder / institution: abandon, update the status, evaluators' feedback. Gestionnaire / admin: archive, delete.
// Each window holds an ordinary form posted to the same actions as before; the server checks everything again.
class ProjectModals
{
    public static function holderModals(array $data)
    {
        $p = $data['project'];
        $status = $p['status'];
        if ($status === 'abandoned') {
            return;
        }
        if (ProjectWorkflow::isDeclared($status)) {
            if (ProjectWorkflow::canMove($status, 'accepted')) {
                self::statusModal($data);
            }
            self::feedbackModal($p);
            return;
        }
        self::abandonModal($p, $data['failureReasons']);
    }

    public static function consultationModals(array $data)
    {
        $p = $data['project'];
        $id = e($p['id']);
        if (!$p['is_archived']) {
            self::openModal('archive-modal', 'Archive this project');
            ?>
            <p>Archiving removes the project from every list; it still counts in the statistics and can be restored.</p>
            <form method="post" action="index.php?page=consult&amp;action=archive&amp;id=<?= $id ?>">
                <?= Csrf::field() ?>
            <?php
            self::closeModal('Archive', 'btn');
            return;
        }
        if (empty($data['canDelete'])) {
            return;
        }
        self::openModal('delete-modal', 'Delete permanently');
        ?>
        <p>The project, its history, failure reasons, support requests, partner links, evaluators' feedback and
           documents (with their files) are deleted for good. A copy of the data is kept in the audit log.</p>
        <form method="post" action="index.php?page=admin&amp;action=deleteProject&amp;id=<?= $id ?>">
            <?= Csrf::field() ?>
            <div class="form-row">
                <label for="confirm_reference">Type the reference <strong><?= e($p['reference']) ?></strong> to confirm</label>
                <input type="text" id="confirm_reference" name="confirm_reference" autocomplete="off" required>
            </div>
        <?php
        self::closeModal('Delete permanently', 'btn btn-danger');
    }

    private static function openModal($id, $title)
    {
        ?>
        <div class="modal fade" id="<?= e($id) ?>" tabindex="-1" aria-labelledby="<?= e($id) ?>-title" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2 class="modal-title" id="<?= e($id) ?>-title"><?= e($title) ?></h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
        <?php
    }

    // Cancel + the form's submit button, then the end of the modal.
    private static function closeModal($submitLabel, $submitClass)
    {
        ?>
                            <div class="modal-actions">
                                <button type="button" class="btn btn-outline" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="<?= e($submitClass) ?>"><?= e($submitLabel) ?></button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    // intention / draft / preparation -> abandoned: at least one reason and a comment.
    private static function abandonModal(array $p, array $reasons)
    {
        self::openModal('abandon-modal', 'Record that the project is abandoned');
        ?>
        <p class="muted">The record is kept with its reasons; an abandoned project cannot be reopened.</p>
        <form method="post" data-confirm="Record the abandonment? An abandoned project cannot be reopened." data-confirm-button="Record the abandonment" data-confirm-danger action="index.php?page=project&amp;action=updateStatus&amp;id=<?= e($p['id']) ?>">
            <?= Csrf::field() ?>
            <input type="hidden" name="to_status" value="abandoned">
            <div class="form-row">
                <label>Reasons *</label>
                <?php self::renderReasonChecks($reasons, 'abandon'); ?>
            </div>
            <div class="form-row">
                <label for="abandon_comment">Comment *</label>
                <input type="text" id="abandon_comment" name="comment" maxlength="255" required>
            </div>
        <?php
        self::closeModal('Record the abandonment', 'btn btn-danger');
    }

    // submitted -> evaluation, submitted / evaluation -> accepted | refused.
    private static function statusModal(array $data)
    {
        $p = $data['project'];
        $id = e($p['id']);
        self::openModal('status-modal', 'Update the status');
        if (ProjectWorkflow::canMove($p['status'], 'evaluation')) { ?>
            <form method="post" data-confirm="Record that the project is under evaluation? This cannot be undone." data-confirm-button="Confirm" action="index.php?page=project&amp;action=updateStatus&amp;id=<?= $id ?>" class="modal-step">
                <?= Csrf::field() ?>
                <input type="hidden" name="to_status" value="evaluation">
                <p class="muted">The funder has confirmed that the application is being evaluated:</p>
                <button type="submit" class="btn btn-outline">The project is under evaluation</button>
            </form>
        <?php } ?>
        <h3>Record the communicated result</h3>
        <p class="muted">Enter the result exactly as the funder communicated it.</p>
        <form method="post" data-confirm="Record this result? The result cannot be changed afterwards." data-confirm-button="Record the result" action="index.php?page=project&amp;action=updateStatus&amp;id=<?= $id ?>">
            <?= Csrf::field() ?>
            <div class="form-row">
                <label>Result communicated by the funder *</label>
                <div class="check-row">
                    <input type="radio" id="result_accepted" name="to_status" value="accepted" required>
                    <label for="result_accepted">Accepted (funder's decision)</label>
                </div>
                <div class="check-row">
                    <input type="radio" id="result_refused" name="to_status" value="refused">
                    <label for="result_refused">Refused (funder's decision)</label>
                </div>
            </div>
            <div class="form-row">
                <label for="decision_date">Date of the funder's decision *</label>
                <input type="date" id="decision_date" name="decision_date" max="<?= date('Y-m-d') ?>"
                       min="<?= e($p['submission_date']) ?>" required>
            </div>
            <div class="form-row">
                <label>Reasons given for a refusal (required if refused)</label>
                <?php self::renderReasonChecks($data['failureReasons'], 'refusal'); ?>
            </div>
            <div class="form-row">
                <label for="evaluator_comment">Evaluators' comment (optional)</label>
                <textarea id="evaluator_comment" name="evaluator_comment" rows="3"></textarea>
            </div>
        <?php
        self::closeModal('Record the result', 'btn');
    }

    private static function renderReasonChecks(array $reasons, $prefix)
    {
        foreach ($reasons as $reason) {
            $id = e($prefix . '_' . $reason['id']);
            ?>
            <div class="check-row">
                <input type="checkbox" id="<?= $id ?>" name="failure_reasons[]" value="<?= e($reason['id']) ?>">
                <label for="<?= $id ?>"><?= e($reason['label']) ?></label>
            </div>
            <?php
        }
    }

    // From "submitted" on: comments and recommendations received from the funder.
    private static function feedbackModal(array $p)
    {
        self::openModal('feedback-modal', 'Record evaluators\' feedback');
        ?>
        <form method="post" action="index.php?page=project&amp;action=addEvaluation&amp;id=<?= e($p['id']) ?>">
            <?= Csrf::field() ?>
            <div class="form-row">
                <label for="kind">Kind *</label>
                <select id="kind" name="kind">
                    <option value="comment">Comment</option>
                    <option value="recommendation">Recommendation</option>
                </select>
            </div>
            <div class="form-row">
                <label for="content">Text *</label>
                <textarea id="content" name="content" rows="4" required></textarea>
            </div>
            <div class="form-grid">
                <div class="form-row">
                    <label for="source">Source (optional)</label>
                    <input type="text" id="source" name="source" maxlength="100" placeholder="e.g. PRIMA panel">
                </div>
                <div class="form-row">
                    <label for="received_date">Received on (optional)</label>
                    <input type="date" id="received_date" name="received_date" max="<?= date('Y-m-d') ?>">
                </div>
            </div>
            <div class="form-row">
                <label for="score">Score out of 100, if given (optional)</label>
                <input type="text" id="score" name="score" inputmode="decimal">
            </div>
        <?php
        self::closeModal('Save the feedback', 'btn');
    }
}
