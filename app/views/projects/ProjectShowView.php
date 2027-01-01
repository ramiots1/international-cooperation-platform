<?php
require_once ROOT . '/core/View.php';
require_once ROOT . '/app/views/layouts/WorkspaceLayout.php';
require_once ROOT . '/core/Csrf.php';
require_once ROOT . '/app/views/components/StatusBadge.php';
require_once ROOT . '/app/models/ProjectWorkflow.php';
require_once ROOT . '/app/views/projects/ProjectModals.php';
require_once ROOT . '/app/views/projects/ProjectSections.php';

// Detail of a project, for its holder or for its institution (forms), or read-only for the
// gestionnaire and the admin ($data['readOnly']: archive / restore / delete only). The forms shown depend on the status,
// following the transition table of ProjectWorkflow; the server checks everything again on every request.
// Wording: ARCO never decides anything about a project. It records what the funder communicated.
//
// Layout (approved mockup): head (context line, title, status, buttons), then two columns:
// the project's sections on the left, the status history on the right (under them on a phone).
// This class draws the head, its buttons and the "next step" panels. The sections are in ProjectSections,
// the windows opened by the buttons (update, abandon, feedback, archive, delete) in ProjectModals.
class ProjectShowView extends View
{
    protected $layout = 'WorkspaceLayout';

    public function render(array $data)
    {
        $p = $data['project'];
        $readOnly = !empty($data['readOnly']);
        $this->header($data['title']);
        ?>
        <p class="page-context"><a href="<?= $this->e($data['backUrl']) ?>">&larr; Back</a></p>

        <div class="page-head project-head">
            <div>
                <p class="page-context"><?php $this->contextLine($p); ?></p>
                <h1><?= $this->e($p['title']) ?></h1>
                <div class="head-status">
                    <?php StatusBadge::render($p['status']); ?>
                    <?php $this->statusNote($p); ?>
                </div>
            </div>
            <div class="actions">
                <?php if ($readOnly) {
                    $this->consultationButtons($data);
                } else {
                    $this->holderButtons($data);
                } ?>
            </div>
        </div>

        <div class="project-layout">
            <div class="project-main">
                <?php if (!$readOnly) {
                    $this->nextStepPanels($data);
                } elseif ($p['is_archived']) { ?>
                    <div class="banner">This project was archived on <?= $this->e(formatDateTime($p['archived_at'])) ?>.
                        It no longer appears in the working lists but still counts in the statistics.</div>
                <?php } ?>

                <?php ProjectSections::renderDetails($p); ?>
                <?php ProjectSections::renderSummary($p); ?>
                <?php ProjectSections::renderPartners($data); ?>
                <?php ProjectSections::renderDocuments($data); ?>
                <?php ProjectSections::renderNeeds($data['needs']); ?>
                <?php ProjectSections::renderFailures($p, $data['failures']); ?>
                <?php ProjectSections::renderEvaluations($data['evaluations']); ?>

                <?php if (ProjectWorkflow::isDeclared($p['status'])) { ?>
                    <p class="form-help">The content of this project is locked since its submission was declared.
                        Only its status, the evaluators' feedback and evaluation reports can be added.</p>
                <?php } ?>
            </div>

            <aside class="project-aside">
                <?php ProjectSections::renderHistory($data['history']); ?>
            </aside>
        </div>

        <?php if ($readOnly) {
            ProjectModals::consultationModals($data);
        } else {
            ProjectModals::holderModals($data);
        } ?>
        <?php
        $this->footer(array('partners'));
    }

    // "P-2026-005 · Research · International · Created by the institution"
    private function contextLine(array $p)
    {
        $scope = array('national' => 'National', 'international' => 'International');
        ?><?= $this->e($p['reference']) ?> &middot; <?= $this->e($p['type_name']) ?>
        <?php if ($p['scope'] !== null) { ?> &middot; <?= $this->e($scope[$p['scope']]) ?><?php } ?>
        <?php if ($p['origin'] === 'institution') { ?> &middot; Created by the institution<?php } ?><?php
    }

    // accepted / refused are the funder's decisions, never ARCO's.
    private function statusNote(array $p)
    {
        $status = $p['status'];
        if ($status === 'accepted' || $status === 'refused') {
            ?><span>Funder's decision</span><?php
        } elseif ($status === 'submitted' || $status === 'evaluation') {
            ?><span>Result expected from the funder</span><?php
        } elseif ($status === 'abandoned') {
            ?><span>The record is kept; it cannot be reopened</span><?php
        }
        if ($p['is_archived']) {
            ?><span>Archived</span><?php
        }
    }

    // ------------------------------------------------------------------ buttons of the head

    // A button that opens one of the windows of ProjectModals.
    private function modalButton($target, $label, $class)
    {
        ?><button type="button" class="<?= $this->e($class) ?>" data-bs-toggle="modal" data-bs-target="#<?= $this->e($target) ?>"><?= $this->e($label) ?></button><?php
    }

    private function holderButtons(array $data)
    {
        $p = $data['project'];
        $status = $p['status'];
        $id = $this->e($p['id']);

        if ($status === 'abandoned') {
            return;
        }
        if (ProjectWorkflow::isDeclared($status)) {
            $this->modalButton('feedback-modal', 'Add evaluators\' feedback', 'btn btn-outline');
            if (ProjectWorkflow::canMove($status, 'accepted')) {
                $this->modalButton('status-modal', 'Update the status', 'btn');
            }
            return;
        }

        // intention, draft, preparation: the content can still be edited.
        $this->modalButton('abandon-modal', 'Record the abandonment', 'btn btn-outline');
        if (ProjectWorkflow::canMove($status, 'preparation')) { ?>
            <form method="post" data-confirm="Move the project to preparation? It cannot go back to draft." data-confirm-button="Move to preparation" action="index.php?page=project&amp;action=updateStatus&amp;id=<?= $id ?>">
                <?= Csrf::field() ?>
                <input type="hidden" name="to_status" value="preparation">
                <button type="submit" class="btn btn-outline" <?= empty($data['readiness']['missing']) ? '' : 'disabled' ?>>Move to preparation</button>
            </form>
        <?php } ?>
        <a class="btn" href="index.php?page=project&amp;action=edit&amp;id=<?= $id ?>">Edit</a>
        <?php
    }

    // Archiving = logical deletion (gestionnaire, admin). Real deletion = admin only, archived projects only,
    // after typing the reference again. The server checks all of this again.
    private function consultationButtons(array $data)
    {
        $p = $data['project'];
        if (!$p['is_archived']) {
            $this->modalButton('archive-modal', 'Archive this project', 'btn btn-outline');
            return;
        }
        if (!empty($data['canDelete'])) {
            $this->modalButton('delete-modal', 'Delete permanently', 'btn btn-danger');
        }
        ?>
        <form method="post" action="index.php?page=consult&amp;action=restore&amp;id=<?= $this->e($p['id']) ?>">
            <?= Csrf::field() ?>
            <button type="submit" class="btn">Restore</button>
        </form>
        <?php
    }

    // ------------------------------------------------------------------ next step (top of the left column)

    private function nextStepPanels(array $data)
    {
        $p = $data['project'];
        $status = $p['status'];
        if (!ProjectWorkflow::isEditable($status)) {
            return;
        }
        if ($status === 'intention') {
            $this->renderConvert($data);
        } else {
            $this->renderReadiness($data['readiness']);
        }
        if (ProjectWorkflow::canMove($status, 'submitted')) {
            $this->renderDeclareSubmission($p, $data['submitMissing']);
        }
    }

    private function renderConvert(array $data)
    {
        $p = $data['project'];
        ?>
        <div class="panel">
            <h2>Turn this intention into a draft</h2>
            <p class="muted">The same record becomes a draft: nothing is copied. Tell us the scope of the project.</p>
            <form method="post" data-confirm="Turn this intention into a draft? It cannot become an intention again." data-confirm-button="Turn into a draft" action="index.php?page=project&amp;action=convert&amp;id=<?= $this->e($p['id']) ?>">
                <?= Csrf::field() ?>
                <div class="form-grid">
                    <div class="form-row">
                        <label for="scope">Scope *</label>
                        <select id="scope" name="scope" required>
                            <option value="">-- Select --</option>
                            <option value="national">National</option>
                            <option value="international">International</option>
                        </select>
                    </div>
                    <div class="form-row">
                        <label for="programme_id">Programme (optional)</label>
                        <select id="programme_id" name="programme_id">
                            <option value="">-- None --</option>
                            <?php foreach ($data['programmes'] as $programme) { ?>
                                <option value="<?= $this->e($programme['id']) ?>" <?= (string) $p['programme_id'] === (string) $programme['id'] ? 'selected' : '' ?>>
                                    <?= $this->e($programme['acronym']) ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>
                </div>
                <button type="submit" class="btn">Convert to a draft</button>
            </form>
        </div>
        <?php
    }

    private function renderReadiness(array $readiness)
    {
        if ($readiness['next'] === null || $readiness['next'] === 'submitted') {
            return; // the submission has its own checklist (renderDeclareSubmission)
        }
        ?>
        <div class="panel">
            <h2>To move to the &ldquo;<?= $this->e(statusLabel($readiness['next'])) ?>&rdquo; stage</h2>
            <?php $this->renderChecklist($readiness['missing']); ?>
        </div>
        <?php
    }

    private function renderChecklist(array $missing)
    {
        if (empty($missing)) {
            ?>
            <p class="ready-ok">All required fields are filled in.</p>
            <?php
            return;
        }
        ?>
        <p class="muted">Still missing:</p>
        <ul class="readiness">
            <?php foreach ($missing as $label) { ?>
                <li><?= $this->e($label) ?></li>
            <?php } ?>
        </ul>
        <?php
    }

    // draft / preparation -> submitted. ARCO does not submit: the holder declares a submission made on the funder's portal.
    private function renderDeclareSubmission(array $p, array $missing)
    {
        ?>
        <div class="panel">
            <h2>Declare the submission</h2>
            <p class="muted">Once the application is submitted on the funder's portal, declare it here.
               The content of the project is then locked.</p>
            <?php $this->renderChecklist($missing); ?>
            <form method="post" data-confirm="Declare the submission? The content of the project is then locked and can no longer be edited." data-confirm-button="Declare the submission" action="index.php?page=project&amp;action=updateStatus&amp;id=<?= $this->e($p['id']) ?>" class="mt-3">
                <?= Csrf::field() ?>
                <input type="hidden" name="to_status" value="submitted">
                <div class="form-grid">
                    <div class="form-row">
                        <label for="submission_date">Submission date *</label>
                        <input type="date" id="submission_date" name="submission_date" max="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="form-row">
                        <label for="external_reference">External reference (optional)</label>
                        <input type="text" id="external_reference" name="external_reference" maxlength="120">
                    </div>
                </div>
                <button type="submit" class="btn" <?= empty($missing) ? '' : 'disabled' ?>>Declare the submission</button>
            </form>
        </div>
        <?php
    }
}
