<?php
require_once ROOT . '/core/View.php';
require_once ROOT . '/app/views/layouts/WorkspaceLayout.php';
require_once ROOT . '/core/Csrf.php';
require_once ROOT . '/app/views/components/StatusBadge.php';
require_once ROOT . '/app/views/components/PartnerFields.php';
require_once ROOT . '/app/models/ProjectDocument.php';

// Detail of a project, for its holder or for its institution (forms), or read-only for the
// gestionnaire and the admin ($data['readOnly']: archive / restore / delete only). The forms shown depend on the status,
// following the transition table of Project; the server checks everything again on every request.
// Wording: ARCO never decides anything about a project. It records what the funder communicated.
//
// Layout (approved mockup): head (context line, title, status, buttons), then two columns:
// the project's sections on the left, the status history on the right (under them on a phone).
// The forms that change the status (update, abandon, feedback, archive, delete) open in a Bootstrap modal
// from the buttons of the head; they are the same forms as before, posted to the same actions.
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

                <?php $this->renderDetails($p); ?>
                <?php $this->renderSummary($p); ?>
                <?php $this->renderPartners($data); ?>
                <?php $this->renderDocuments($data); ?>
                <?php $this->renderNeeds($data['needs']); ?>
                <?php $this->renderFailures($p, $data['failures']); ?>
                <?php $this->renderEvaluations($data['evaluations']); ?>

                <?php if (Project::isDeclared($p['status'])) { ?>
                    <p class="form-help">The content of this project is locked since its submission was declared.
                        Only its status, the evaluators' feedback and evaluation reports can be added.</p>
                <?php } ?>
            </div>

            <aside class="project-aside">
                <?php $this->renderHistory($data['history']); ?>
            </aside>
        </div>

        <?php if ($readOnly) {
            $this->consultationModals($data);
        } else {
            $this->holderModals($data);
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

    // A button that opens one of the modals below.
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
        if (Project::isDeclared($status)) {
            $this->modalButton('feedback-modal', 'Add evaluators\' feedback', 'btn btn-outline');
            if (Project::canMove($status, 'accepted')) {
                $this->modalButton('status-modal', 'Update the status', 'btn');
            }
            return;
        }

        // intention, draft, preparation: the content can still be edited.
        $this->modalButton('abandon-modal', 'Record the abandonment', 'btn btn-outline');
        if (Project::canMove($status, 'preparation')) { ?>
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
        if (!Project::isEditable($status)) {
            return;
        }
        if ($status === 'intention') {
            $this->renderConvert($data);
        } else {
            $this->renderReadiness($data['readiness']);
        }
        if (Project::canMove($status, 'submitted')) {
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

    // ------------------------------------------------------------------ modals (Bootstrap)

    private function openModal($id, $title)
    {
        ?>
        <div class="modal fade" id="<?= $this->e($id) ?>" tabindex="-1" aria-labelledby="<?= $this->e($id) ?>-title" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2 class="modal-title" id="<?= $this->e($id) ?>-title"><?= $this->e($title) ?></h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
        <?php
    }

    // Cancel + the form's submit button, then the end of the modal.
    private function closeModal($submitLabel, $submitClass)
    {
        ?>
                            <div class="modal-actions">
                                <button type="button" class="btn btn-outline" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="<?= $this->e($submitClass) ?>"><?= $this->e($submitLabel) ?></button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    private function holderModals(array $data)
    {
        $p = $data['project'];
        $status = $p['status'];
        if ($status === 'abandoned') {
            return;
        }
        if (Project::isDeclared($status)) {
            if (Project::canMove($status, 'accepted')) {
                $this->statusModal($data);
            }
            $this->feedbackModal($p);
            return;
        }
        $this->abandonModal($p, $data['failureReasons']);
    }

    // intention / draft / preparation -> abandoned: at least one reason and a comment.
    private function abandonModal(array $p, array $reasons)
    {
        $this->openModal('abandon-modal', 'Record that the project is abandoned');
        ?>
        <p class="muted">The record is kept with its reasons; an abandoned project cannot be reopened.</p>
        <form method="post" data-confirm="Record the abandonment? An abandoned project cannot be reopened." data-confirm-button="Record the abandonment" data-confirm-danger action="index.php?page=project&amp;action=updateStatus&amp;id=<?= $this->e($p['id']) ?>">
            <?= Csrf::field() ?>
            <input type="hidden" name="to_status" value="abandoned">
            <div class="form-row">
                <label>Reasons *</label>
                <?php $this->renderReasonChecks($reasons, 'abandon'); ?>
            </div>
            <div class="form-row">
                <label for="abandon_comment">Comment *</label>
                <input type="text" id="abandon_comment" name="comment" maxlength="255" required>
            </div>
        <?php
        $this->closeModal('Record the abandonment', 'btn btn-danger');
    }

    // submitted -> evaluation, submitted / evaluation -> accepted | refused.
    private function statusModal(array $data)
    {
        $p = $data['project'];
        $id = $this->e($p['id']);
        $this->openModal('status-modal', 'Update the status');
        if (Project::canMove($p['status'], 'evaluation')) { ?>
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
                       min="<?= $this->e($p['submission_date']) ?>" required>
            </div>
            <div class="form-row">
                <label>Reasons given for a refusal (required if refused)</label>
                <?php $this->renderReasonChecks($data['failureReasons'], 'refusal'); ?>
            </div>
            <div class="form-row">
                <label for="evaluator_comment">Evaluators' comment (optional)</label>
                <textarea id="evaluator_comment" name="evaluator_comment" rows="3"></textarea>
            </div>
        <?php
        $this->closeModal('Record the result', 'btn');
    }

    private function renderReasonChecks(array $reasons, $prefix)
    {
        foreach ($reasons as $reason) {
            $id = $this->e($prefix . '_' . $reason['id']);
            ?>
            <div class="check-row">
                <input type="checkbox" id="<?= $id ?>" name="failure_reasons[]" value="<?= $this->e($reason['id']) ?>">
                <label for="<?= $id ?>"><?= $this->e($reason['label']) ?></label>
            </div>
            <?php
        }
    }

    // From "submitted" on: comments and recommendations received from the funder.
    private function feedbackModal(array $p)
    {
        $this->openModal('feedback-modal', 'Record evaluators\' feedback');
        ?>
        <form method="post" action="index.php?page=project&amp;action=addEvaluation&amp;id=<?= $this->e($p['id']) ?>">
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
        $this->closeModal('Save the feedback', 'btn');
    }

    private function consultationModals(array $data)
    {
        $p = $data['project'];
        $id = $this->e($p['id']);
        if (!$p['is_archived']) {
            $this->openModal('archive-modal', 'Archive this project');
            ?>
            <p>Archiving removes the project from every list; it still counts in the statistics and can be restored.</p>
            <form method="post" action="index.php?page=consult&amp;action=archive&amp;id=<?= $id ?>">
                <?= Csrf::field() ?>
            <?php
            $this->closeModal('Archive', 'btn');
            return;
        }
        if (empty($data['canDelete'])) {
            return;
        }
        $this->openModal('delete-modal', 'Delete permanently');
        ?>
        <p>The project, its history, failure reasons, support requests, partner links, evaluators' feedback and
           documents (with their files) are deleted for good. A copy of the data is kept in the audit log.</p>
        <form method="post" action="index.php?page=admin&amp;action=deleteProject&amp;id=<?= $id ?>">
            <?= Csrf::field() ?>
            <div class="form-row">
                <label for="confirm_reference">Type the reference <strong><?= $this->e($p['reference']) ?></strong> to confirm</label>
                <input type="text" id="confirm_reference" name="confirm_reference" autocomplete="off" required>
            </div>
        <?php
        $this->closeModal('Delete permanently', 'btn btn-danger');
    }

    // ------------------------------------------------------------------ sections of the left column

    private function renderDetails(array $p)
    {
        ?>
        <section class="project-section">
            <h2 class="section-label">Information</h2>
            <table class="detail-table">
                <tr><th>Institution</th><td><?= $this->e($p['institution_name']) ?></td></tr>
                <tr><th>Project holder</th><td><?= $this->e($p['holder_label'] . ($p['holder_id'] === null ? ' (no ARCO account)' : '')) ?></td></tr>
                <tr><th>Programme</th><td><?= $this->e($p['programme_name'] === null ? '-' : $p['programme_acronym'] . ' - ' . $p['programme_name']) ?></td></tr>
                <tr><th>Call</th><td><?= $this->e($p['call_title'] === null ? '-' : $p['call_title'] . ' (closes: ' . formatDate($p['call_close_date']) . ')') ?></td></tr>
                <?php if ($p['budget_rule'] !== 'none') { ?>
                    <tr><th>Estimated budget</th><td><?= $this->e(formatMoney($p['estimated_budget'], $p['currency'])) ?></td></tr>
                <?php } ?>
                <?php if (Project::isDeclared($p['status'])) { ?>
                    <tr><th>Submission declared</th><td><?= $this->e(formatDate($p['submission_date'])) ?></td></tr>
                    <tr><th>External reference</th><td><?= $this->e($p['external_reference'] === null ? '-' : $p['external_reference']) ?></td></tr>
                <?php } ?>
                <?php if ($p['decision_date'] !== null) { ?>
                    <tr><th>Date of the funder's decision</th><td><?= $this->e(formatDate($p['decision_date'])) ?></td></tr>
                <?php } ?>
                <tr><th>Created on</th><td><?= $this->e(formatDateTime($p['created_at'])) ?></td></tr>
                <tr><th>Last update</th><td><?= $this->e(formatDateTime($p['updated_at'])) ?></td></tr>
            </table>
        </section>
        <?php
    }

    private function renderSummary(array $p)
    {
        ?>
        <section class="project-section">
            <h2 class="section-label">Summary</h2>
            <div class="panel"><?= nl2br($this->e($p['summary'] === null ? 'No summary yet.' : $p['summary'])) ?></div>
        </section>
        <?php
    }

    // Partners can be added and removed while the content can be edited.
    private function renderPartners(array $data)
    {
        $p = $data['project'];
        $editable = Project::isEditable($p['status']) && empty($data['readOnly']);
        ?>
        <section class="project-section">
            <h2 class="section-label">Partners</h2>
            <div class="list-card">
                <?php if (empty($data['partners'])) { ?>
                    <p class="list-empty">No partner yet.<?= $p['scope'] === 'international' ? ' An international project needs at least one partner to declare its submission.' : '' ?></p>
                <?php } ?>
                <?php foreach ($data['partners'] as $partner) { ?>
                    <div class="list-row">
                        <div>
                            <a class="cell-title" href="index.php?page=partner&amp;action=show&amp;id=<?= $this->e($partner['partner_id']) ?>"><?= $this->e($partner['name']) ?></a>
                            <span class="cell-meta"><?= $this->e(($partner['city'] === null ? '' : $partner['city'] . ', ') . $partner['country']) ?>
                                <?php if ($partner['contact_name'] !== null || $partner['contact_email'] !== null) { ?>
                                    &middot; Contact: <?= $this->e($partner['contact_name']) ?>
                                    <?php if ($partner['contact_email'] !== null) { ?>(<?= $this->e($partner['contact_email']) ?>)<?php } ?>
                                <?php } ?>
                            </span>
                        </div>
                        <div class="list-end">
                            <span><?= $this->e(ProjectPartner::$roles[$partner['role']]) ?></span>
                            <?php if ($editable) { ?>
                                <form method="post" data-confirm="Remove this partner from the project?" data-confirm-button="Remove" data-confirm-danger action="index.php?page=project&amp;action=removePartner&amp;id=<?= $this->e($p['id']) ?>">
                                    <?= Csrf::field() ?>
                                    <input type="hidden" name="link_id" value="<?= $this->e($partner['id']) ?>">
                                    <button type="submit" class="btn btn-small btn-outline">Remove</button>
                                </form>
                            <?php } ?>
                        </div>
                    </div>
                <?php } ?>
            </div>
            <?php if ($editable) { ?>
                <details class="panel section-more">
                    <summary><strong>Add a partner</strong></summary>
                    <form method="post" action="index.php?page=project&amp;action=addPartner&amp;id=<?= $this->e($p['id']) ?>">
                        <?= Csrf::field() ?>
                        <?php PartnerFields::render(0, array(), $data['countries']); ?>
                        <button type="submit" class="btn">Add the partner</button>
                    </form>
                </details>
            <?php } ?>
        </section>
        <?php
    }

    private function renderDocuments(array $data)
    {
        $p = $data['project'];
        $active = array();
        $archived = array();
        foreach ($data['documents'] as $document) {
            if ($document['is_archived']) {
                $archived[] = $document;
            } else {
                $active[] = $document;
            }
        }
        ?>
        <section class="project-section">
            <h2 class="section-label">Documents</h2>
            <?php $this->documentList($active, $p, $data['docTypes'], true); ?>
            <?php if (!empty($archived)) { ?>
                <details class="panel section-more">
                    <summary>Archived documents (<?= count($archived) ?>)</summary>
                    <?php $this->documentList($archived, $p, array(), false); ?>
                </details>
            <?php } ?>

            <?php if (!empty($data['docTypes'])) { ?>
                <details class="panel section-more">
                    <summary><strong>Add a document</strong></summary>
                    <p class="muted">PDF, DOCX, XLSX or ODT, 10 MB maximum.
                        <?= Project::isEditable($p['status']) ? '' : 'Since the submission was declared, only evaluation reports can be added.' ?></p>
                    <form method="post" enctype="multipart/form-data"
                          action="index.php?page=document&amp;action=upload&amp;id=<?= $this->e($p['id']) ?>">
                        <?= Csrf::field() ?>
                        <input type="hidden" name="MAX_FILE_SIZE" value="<?= ProjectDocument::MAX_BYTES ?>">
                        <div class="form-grid">
                            <div class="form-row">
                                <label for="doc_type">Kind</label>
                                <select id="doc_type" name="doc_type">
                                    <?php foreach ($data['docTypes'] as $type) { ?>
                                        <option value="<?= $this->e($type) ?>"><?= $this->e(ProjectDocument::$types[$type]) ?></option>
                                    <?php } ?>
                                </select>
                            </div>
                            <div class="form-row">
                                <label for="document">File</label>
                                <input type="file" id="document" name="document" accept=".pdf,.docx,.xlsx,.odt" required>
                            </div>
                        </div>
                        <button type="submit" class="btn">Upload</button>
                    </form>
                </details>
            <?php } ?>
        </section>
        <?php
    }

    // One row per document: name (download link), kind, size, who added it; Archive when allowed.
    // $archivableTypes = kinds of document that may be archived now (empty = no button).
    private function documentList(array $documents, array $p, array $archivableTypes, $showArchive)
    {
        ?>
        <div class="list-card">
            <?php if (empty($documents)) { ?>
                <p class="list-empty">No document.</p>
            <?php } ?>
            <?php foreach ($documents as $document) { ?>
                <div class="list-row">
                    <div>
                        <a class="cell-title" href="index.php?page=document&amp;action=download&amp;id=<?= $this->e($document['id']) ?>"><?= $this->e($document['original_name']) ?></a>
                        <span class="cell-meta">
                            <?= $this->e(ProjectDocument::$types[$document['doc_type']]) ?> &middot;
                            <?= $this->e(number_format($document['size_bytes'] / 1024, 0) . ' KB') ?> &middot;
                            <?= $this->e(formatDate($document['uploaded_at']) . ', ' . $document['first_name'] . ' ' . $document['last_name']) ?>
                        </span>
                    </div>
                    <?php if ($showArchive && in_array($document['doc_type'], $archivableTypes, true)) { ?>
                        <div class="list-end">
                            <form method="post" data-confirm="Archive this document? It cannot be made current again." data-confirm-button="Archive" action="index.php?page=document&amp;action=archive&amp;id=<?= $this->e($p['id']) ?>">
                                <?= Csrf::field() ?>
                                <input type="hidden" name="document_id" value="<?= $this->e($document['id']) ?>">
                                <button type="submit" class="btn btn-small btn-outline">Archive</button>
                            </form>
                        </div>
                    <?php } ?>
                </div>
            <?php } ?>
        </div>
        <?php
    }

    private function renderNeeds(array $needs)
    {
        ?>
        <section class="project-section">
            <h2 class="section-label">Support requested from the institution</h2>
            <div class="list-card">
                <?php if (empty($needs)) { ?>
                    <p class="list-empty">No support requested.</p>
                <?php } ?>
                <?php foreach ($needs as $need) { ?>
                    <div class="list-row">
                        <div>
                            <span class="cell-title"><?= $this->e($need['label']) ?></span>
                            <?php if ($need['comment'] !== null && $need['comment'] !== '') { ?>
                                <span class="cell-meta"><?= $this->e($need['comment']) ?></span>
                            <?php } ?>
                        </div>
                        <div class="list-end">
                            <?php if ($need['handled_at'] !== null) { ?>
                                <span class="ready-ok">Handled on <?= $this->e(formatDate($need['handled_at'])) ?></span>
                            <?php } else { ?>
                                <span>Waiting for the institution</span>
                            <?php } ?>
                        </div>
                    </div>
                <?php } ?>
            </div>
        </section>
        <?php
    }

    private function renderFailures(array $p, array $failures)
    {
        if (empty($failures)) {
            return;
        }
        $title = $p['status'] === 'refused' ? 'Reasons given for the refusal' : 'Reasons for the abandonment';
        ?>
        <section class="project-section">
            <h2 class="section-label"><?= $this->e($title) ?></h2>
            <div class="list-card">
                <?php foreach ($failures as $failure) { ?>
                    <div class="list-row">
                        <div>
                            <span class="cell-title"><?= $this->e($failure['label']) ?></span>
                            <?php if ($failure['comment'] !== null) { ?>
                                <span class="cell-meta"><?= $this->e($failure['comment']) ?></span>
                            <?php } ?>
                        </div>
                        <div class="list-end">At the <?= $this->e(strtolower(statusLabel($failure['stage_at_failure']))) ?> stage</div>
                    </div>
                <?php } ?>
            </div>
        </section>
        <?php
    }

    private function renderEvaluations(array $evaluations)
    {
        if (empty($evaluations)) {
            return;
        }
        $kinds = array('comment' => 'Comment', 'recommendation' => 'Recommendation');
        ?>
        <section class="project-section">
            <h2 class="section-label">Evaluators' feedback</h2>
            <div class="list-card">
                <?php foreach ($evaluations as $evaluation) { ?>
                    <div class="list-row list-row-text">
                        <div>
                            <span class="cell-title"><?= $this->e($kinds[$evaluation['kind']]) ?>
                                <?php if ($evaluation['score'] !== null) { ?> &middot; score <?= $this->e($evaluation['score']) ?><?php } ?></span>
                            <p class="mb-1"><?= nl2br($this->e($evaluation['content'])) ?></p>
                            <span class="cell-meta">
                                <?= $this->e($evaluation['source'] === null ? 'Source not given' : $evaluation['source']) ?>
                                <?php if ($evaluation['received_date'] !== null) { ?> &middot; received <?= $this->e(formatDate($evaluation['received_date'])) ?><?php } ?>
                                &middot; recorded by <?= $this->e($evaluation['first_name'] . ' ' . $evaluation['last_name']) ?>
                            </span>
                        </div>
                    </div>
                <?php } ?>
            </div>
        </section>
        <?php
    }

    // ------------------------------------------------------------------ right column: status history

    // Newest step first, as in the mockup. Each dot takes the colour of its status (--status-X-dot in theme.css).
    private function renderHistory(array $history)
    {
        ?>
        <h2 class="section-label">History</h2>
        <div class="panel">
            <ol class="timeline">
                <?php foreach (array_reverse($history) as $row) { ?>
                    <li style="--dot: var(--status-<?= $this->e($row['to_status']) ?>-dot)">
                        <span class="what"><?= $this->e(statusLabel($row['to_status'])) ?></span>
                        <?php if ($row['to_status'] === 'accepted' || $row['to_status'] === 'refused') { ?>
                            <span class="muted">(funder's decision)</span>
                        <?php } ?>
                        <div class="when">
                            <?= $this->e(formatDateTime($row['changed_at'])) ?>
                            &middot; <?= $this->e($row['first_name'] . ' ' . $row['last_name']) ?>
                            <?= $row['on_behalf'] ? '(by the institution, on behalf of the holder)' : '' ?>
                        </div>
                        <?php if ($row['comment'] !== null && $row['comment'] !== '') { ?>
                            <div class="when"><?= $this->e($row['comment']) ?></div>
                        <?php } ?>
                    </li>
                <?php } ?>
            </ol>
        </div>
        <?php
    }
}
