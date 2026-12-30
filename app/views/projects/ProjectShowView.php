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
// Wording: ICP never decides anything about a project. It records what the funder communicated.
class ProjectShowView extends View
{
    protected $layout = 'WorkspaceLayout';

    public function render(array $data)
    {
        $p = $data['project'];
        $this->header($data['title'], array('dashboard', 'tables', 'forms'));
        ?>
        <div class="page-head">
            <h1><?php echo $this->e($p['title']); ?></h1>
            <div>
                <?php StatusBadge::render($p['status']); ?>
                <?php echo $this->funderNote($p['status']); ?>
            </div>
        </div>
        <p class="muted">
            <?php echo $this->e($p['reference']); ?>
            <?php if ($p['origin'] === 'institution') { ?> &middot; Created by the institution<?php } ?>
        </p>

        <?php if (empty($data['readOnly'])) {
            $this->renderActions($data);
        } else {
            $this->renderConsultationActions($data);
        } ?>
        <?php $this->renderDetails($p); ?>
        <?php $this->renderNeeds($data['needs']); ?>

        <?php $this->renderPartners($data); ?>
        <?php $this->renderDocuments($data); ?>

        <?php $this->renderFailures($p, $data['failures']); ?>
        <?php $this->renderEvaluations($data['evaluations']); ?>
        <?php $this->renderHistory($data['history']); ?>

        <p><a href="<?php echo $this->e($data['backUrl']); ?>">&larr; Back</a></p>
        <?php
        $this->footer(array('partners'));
    }

    // accepted / refused are the funder's decisions, never ICP's.
    private function funderNote($status)
    {
        return ($status === 'accepted' || $status === 'refused') ? '<span class="muted">(funder\'s decision)</span>' : '';
    }

    // ------------------------------------------------------------------ actions by status

    private function renderActions(array $data)
    {
        $p = $data['project'];
        $status = $p['status'];

        if ($status === 'abandoned') {
            echo '<div class="panel">This project was <strong>abandoned</strong>. Its record is kept and it cannot be reopened.</div>';
            return;
        }
        if (Project::isDeclared($status)) {
            echo '<div class="panel">The content of this project is <strong>locked</strong> since its submission was declared. '
               . 'Only its status and the evaluators\' feedback can be recorded.</div>';
            if (Project::canMove($status, 'accepted')) {
                $this->renderStatusUpdate($data);
            }
            $this->renderEvaluationForm($p);
            return;
        }

        // intention, draft, preparation: the content can still be edited.
        $id = $this->e($p['id']);
        ?>
        <div class="actions">
            <a class="btn" href="index.php?page=project&amp;action=edit&amp;id=<?php echo $id; ?>">Edit</a>
            <?php if (Project::canMove($status, 'preparation')) { ?>
                <form method="post" action="index.php?page=project&amp;action=updateStatus&amp;id=<?php echo $id; ?>">
                    <?php echo Csrf::field(); ?>
                    <input type="hidden" name="to_status" value="preparation">
                    <button type="submit" class="btn btn-secondary" <?php echo empty($data['readiness']['missing']) ? '' : 'disabled'; ?>>Move to preparation</button>
                </form>
            <?php } ?>
        </div>
        <?php
        if ($status === 'intention') {
            $this->renderConvert($data);
        } else {
            $this->renderReadiness($data['readiness']);
        }
        if (Project::canMove($status, 'submitted')) {
            $this->renderDeclareSubmission($p, $data['submitMissing']);
        }
        $this->renderAbandon($p, $data['failureReasons']);
    }

    private function renderConvert(array $data)
    {
        $p = $data['project'];
        ?>
        <div class="panel">
            <h2>Turn this intention into a draft</h2>
            <p class="muted">The same record becomes a draft: nothing is copied. Tell us the scope of the project.</p>
            <form method="post" action="index.php?page=project&amp;action=convert&amp;id=<?php echo $this->e($p['id']); ?>" class="inline-form">
                <?php echo Csrf::field(); ?>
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
                            <option value="<?php echo $this->e($programme['id']); ?>" <?php echo (string) $p['programme_id'] === (string) $programme['id'] ? 'selected' : ''; ?>>
                                <?php echo $this->e($programme['acronym']); ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-secondary">Convert to a draft</button>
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
            <h2>To move to the &ldquo;<?php echo $this->e(statusLabel($readiness['next'])); ?>&rdquo; stage</h2>
            <?php $this->renderChecklist($readiness['missing']); ?>
        </div>
        <?php
    }

    private function renderChecklist(array $missing)
    {
        if (empty($missing)) {
            echo '<p class="ready-ok">All required fields are filled in.</p>';
            return;
        }
        echo '<p class="muted">Still missing:</p><ul class="readiness">';
        foreach ($missing as $label) {
            echo '<li>' . $this->e($label) . '</li>';
        }
        echo '</ul>';
    }

    // draft / preparation -> submitted. ICP does not submit: the holder declares a submission made on the funder's portal.
    private function renderDeclareSubmission(array $p, array $missing)
    {
        ?>
        <div class="panel">
            <h2>Declare the submission</h2>
            <p class="muted">Once the application is submitted on the funder's portal, declare it here.
               The content of the project is then locked.</p>
            <?php $this->renderChecklist($missing); ?>
            <form method="post" action="index.php?page=project&amp;action=updateStatus&amp;id=<?php echo $this->e($p['id']); ?>" class="inline-form">
                <?php echo Csrf::field(); ?>
                <input type="hidden" name="to_status" value="submitted">
                <div class="form-row">
                    <label for="submission_date">Submission date *</label>
                    <input type="date" id="submission_date" name="submission_date" max="<?php echo date('Y-m-d'); ?>" required>
                </div>
                <div class="form-row">
                    <label for="external_reference">External reference (optional)</label>
                    <input type="text" id="external_reference" name="external_reference" maxlength="120">
                </div>
                <button type="submit" class="btn btn-secondary" <?php echo empty($missing) ? '' : 'disabled'; ?>>Declare the submission</button>
            </form>
        </div>
        <?php
    }

    // intention / draft / preparation -> abandoned: at least one reason and a comment.
    private function renderAbandon(array $p, array $reasons)
    {
        ?>
        <details class="panel">
            <summary><strong>Record that the project is abandoned</strong></summary>
            <p class="muted">The record is kept with its reasons; an abandoned project cannot be reopened.</p>
            <form method="post" action="index.php?page=project&amp;action=updateStatus&amp;id=<?php echo $this->e($p['id']); ?>" class="form-wide">
                <?php echo Csrf::field(); ?>
                <input type="hidden" name="to_status" value="abandoned">
                <div class="form-row">
                    <label>Reasons *</label>
                    <?php $this->renderReasonChecks($reasons, 'abandon'); ?>
                </div>
                <div class="form-row">
                    <label for="abandon_comment">Comment *</label>
                    <input type="text" id="abandon_comment" name="comment" maxlength="255" required>
                </div>
                <button type="submit" class="btn btn-outline">Record the abandonment</button>
            </form>
        </details>
        <?php
    }

    // submitted -> evaluation, submitted / evaluation -> accepted | refused.
    private function renderStatusUpdate(array $data)
    {
        $p = $data['project'];
        $id = $this->e($p['id']);
        ?>
        <div class="panel">
            <h2>Update the status</h2>
            <?php if (Project::canMove($p['status'], 'evaluation')) { ?>
                <form method="post" action="index.php?page=project&amp;action=updateStatus&amp;id=<?php echo $id; ?>">
                    <?php echo Csrf::field(); ?>
                    <input type="hidden" name="to_status" value="evaluation">
                    <button type="submit" class="btn btn-secondary">The project is under evaluation</button>
                </form>
            <?php } ?>

            <h3>Record the communicated result</h3>
            <p class="muted">Enter the result exactly as the funder communicated it.</p>
            <form method="post" action="index.php?page=project&amp;action=updateStatus&amp;id=<?php echo $id; ?>" class="form-wide">
                <?php echo Csrf::field(); ?>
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
                    <input type="date" id="decision_date" name="decision_date" max="<?php echo date('Y-m-d'); ?>"
                           min="<?php echo $this->e($p['submission_date']); ?>" required>
                </div>
                <div class="form-row">
                    <label>Reasons given for a refusal (required if refused)</label>
                    <?php $this->renderReasonChecks($data['failureReasons'], 'refusal'); ?>
                </div>
                <div class="form-row">
                    <label for="evaluator_comment">Evaluators' comment (optional)</label>
                    <textarea id="evaluator_comment" name="evaluator_comment" rows="3"></textarea>
                </div>
                <button type="submit" class="btn">Record the result</button>
            </form>
        </div>
        <?php
    }

    private function renderReasonChecks(array $reasons, $prefix)
    {
        foreach ($reasons as $reason) {
            $id = $this->e($prefix . '_' . $reason['id']);
            ?>
            <div class="check-row">
                <input type="checkbox" id="<?php echo $id; ?>" name="failure_reasons[]" value="<?php echo $this->e($reason['id']); ?>">
                <label for="<?php echo $id; ?>"><?php echo $this->e($reason['label']); ?></label>
            </div>
            <?php
        }
    }

    // From "submitted" on: comments and recommendations received from the funder.
    private function renderEvaluationForm(array $p)
    {
        ?>
        <details class="panel">
            <summary><strong>Record evaluators' feedback</strong></summary>
            <form method="post" action="index.php?page=project&amp;action=addEvaluation&amp;id=<?php echo $this->e($p['id']); ?>" class="form-wide">
                <?php echo Csrf::field(); ?>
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
                <div class="form-row">
                    <label for="source">Source (optional)</label>
                    <input type="text" id="source" name="source" maxlength="100" placeholder="e.g. PRIMA panel">
                </div>
                <div class="form-row">
                    <label for="received_date">Received on (optional)</label>
                    <input type="date" id="received_date" name="received_date" max="<?php echo date('Y-m-d'); ?>">
                </div>
                <div class="form-row">
                    <label for="score">Score out of 100, if given (optional)</label>
                    <input type="text" id="score" name="score" inputmode="decimal">
                </div>
                <button type="submit" class="btn btn-secondary">Save the feedback</button>
            </form>
        </details>
        <?php
    }

    // ------------------------------------------------------------------ consultation (gestionnaire, admin)

    // Archiving = logical deletion (gestionnaire, admin). Real deletion = admin only, archived projects only,
    // after typing the reference again. The server checks all of this again.
    private function renderConsultationActions(array $data)
    {
        $p = $data['project'];
        $id = $this->e($p['id']);
        if (!$p['is_archived']) {
            ?>
            <div class="actions">
                <form method="post" action="index.php?page=consult&amp;action=archive&amp;id=<?php echo $id; ?>">
                    <?php echo Csrf::field(); ?>
                    <button type="submit" class="btn btn-outline">Archive this project</button>
                </form>
            </div>
            <p class="muted">Archiving removes the project from every list; it still counts in the statistics and can be restored.</p>
            <?php
            return;
        }
        ?>
        <div class="panel">
            <p>This project was <strong>archived</strong> on <?php echo $this->e(formatDateTime($p['archived_at'])); ?>.
               It no longer appears in the working lists but still counts in the statistics.</p>
            <form method="post" action="index.php?page=consult&amp;action=restore&amp;id=<?php echo $id; ?>">
                <?php echo Csrf::field(); ?>
                <button type="submit" class="btn btn-secondary">Restore</button>
            </form>
        </div>
        <?php if (!empty($data['canDelete'])) { ?>
            <details class="panel danger-zone">
                <summary><strong>Delete permanently (administrator)</strong></summary>
                <p>The project, its history, failure reasons, support requests, partner links, evaluators' feedback and
                   documents (with their files) are deleted for good. A copy of the data is kept in the audit log.</p>
                <form method="post" action="index.php?page=admin&amp;action=deleteProject&amp;id=<?php echo $id; ?>" class="inline-form">
                    <?php echo Csrf::field(); ?>
                    <div class="form-row">
                        <label for="confirm_reference">Type the reference <strong><?php echo $this->e($p['reference']); ?></strong> to confirm</label>
                        <input type="text" id="confirm_reference" name="confirm_reference" autocomplete="off" required>
                    </div>
                    <button type="submit" class="btn btn-danger">Delete permanently</button>
                </form>
            </details>
        <?php }
    }

    // ------------------------------------------------------------------ partners and documents

    // Partners can be added and removed while the content can be edited.
    private function renderPartners(array $data)
    {
        $p = $data['project'];
        $editable = Project::isEditable($p['status']) && empty($data['readOnly']);
        ?>
        <div class="panel">
            <h2>Partners</h2>
            <?php if (empty($data['partners'])) { ?>
                <p class="muted">No partner yet.<?php echo $p['scope'] === 'international' ? ' An international project needs at least one partner to declare its submission.' : ''; ?></p>
            <?php } else { ?>
                <ul>
                    <?php foreach ($data['partners'] as $partner) { ?>
                        <li>
                            <a href="index.php?page=partner&amp;action=show&amp;id=<?php echo $this->e($partner['partner_id']); ?>"><?php echo $this->e($partner['name']); ?></a>
                            <span class="muted">(<?php echo $this->e(($partner['city'] === null ? '' : $partner['city'] . ', ') . $partner['country']); ?>)
                                - <?php echo $this->e(ProjectPartner::$roles[$partner['role']]); ?></span>
                            <?php if ($editable) { ?>
                                <form method="post" class="inline" action="index.php?page=project&amp;action=removePartner&amp;id=<?php echo $this->e($p['id']); ?>">
                                    <?php echo Csrf::field(); ?>
                                    <input type="hidden" name="link_id" value="<?php echo $this->e($partner['id']); ?>">
                                    <button type="submit" class="btn btn-small btn-outline">Remove</button>
                                </form>
                            <?php } ?>
                        </li>
                    <?php } ?>
                </ul>
            <?php } ?>
            <?php if ($editable) { ?>
                <details>
                    <summary><strong>Add a partner</strong></summary>
                    <form method="post" action="index.php?page=project&amp;action=addPartner&amp;id=<?php echo $this->e($p['id']); ?>" class="form-wide">
                        <?php echo Csrf::field(); ?>
                        <?php PartnerFields::render(0, array(), $data['countries']); ?>
                        <button type="submit" class="btn btn-secondary">Add the partner</button>
                    </form>
                </details>
            <?php } ?>
        </div>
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
        <div class="panel">
            <h2>Documents</h2>
            <?php if (empty($active)) { ?>
                <p class="muted">No document.</p>
            <?php } else { ?>
                <?php $this->documentTable($active, $p, $data['docTypes'], true); ?>
            <?php } ?>
            <?php if (!empty($archived)) { ?>
                <details>
                    <summary>Archived documents (<?php echo count($archived); ?>)</summary>
                    <?php $this->documentTable($archived, $p, array(), false); ?>
                </details>
            <?php } ?>

            <?php if (!empty($data['docTypes'])) { ?>
                <h3>Add a document</h3>
                <p class="muted">PDF, DOCX, XLSX or ODT, 10 MB maximum.
                    <?php echo Project::isEditable($p['status']) ? '' : 'Since the submission was declared, only evaluation reports can be added.'; ?></p>
                <form method="post" enctype="multipart/form-data" class="inline-form"
                      action="index.php?page=document&amp;action=upload&amp;id=<?php echo $this->e($p['id']); ?>">
                    <?php echo Csrf::field(); ?>
                    <input type="hidden" name="MAX_FILE_SIZE" value="<?php echo ProjectDocument::MAX_BYTES; ?>">
                    <div class="form-row">
                        <label for="doc_type">Kind</label>
                        <select id="doc_type" name="doc_type">
                            <?php foreach ($data['docTypes'] as $type) { ?>
                                <option value="<?php echo $this->e($type); ?>"><?php echo $this->e(ProjectDocument::$types[$type]); ?></option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="form-row">
                        <label for="document">File</label>
                        <input type="file" id="document" name="document" accept=".pdf,.docx,.xlsx,.odt" required>
                    </div>
                    <button type="submit" class="btn btn-secondary">Upload</button>
                </form>
            <?php } ?>
        </div>
        <?php
    }

    // $archivableTypes = kinds of document that may be archived now (empty = no button).
    private function documentTable(array $documents, array $p, array $archivableTypes, $showArchive)
    {
        ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>File</th><th>Kind</th><th>Size</th><th>Added</th><?php echo $showArchive ? '<th></th>' : ''; ?></tr></thead>
                <tbody>
                <?php foreach ($documents as $document) { ?>
                    <tr>
                        <td><a href="index.php?page=document&amp;action=download&amp;id=<?php echo $this->e($document['id']); ?>"><?php echo $this->e($document['original_name']); ?></a></td>
                        <td><?php echo $this->e(ProjectDocument::$types[$document['doc_type']]); ?></td>
                        <td><?php echo $this->e(number_format($document['size_bytes'] / 1024, 0) . ' KB'); ?></td>
                        <td><?php echo $this->e(formatDate($document['uploaded_at']) . ' - ' . $document['first_name'] . ' ' . $document['last_name']); ?></td>
                        <?php if ($showArchive) { ?>
                            <td>
                                <?php if (in_array($document['doc_type'], $archivableTypes, true)) { ?>
                                    <form method="post" action="index.php?page=document&amp;action=archive&amp;id=<?php echo $this->e($p['id']); ?>">
                                        <?php echo Csrf::field(); ?>
                                        <input type="hidden" name="document_id" value="<?php echo $this->e($document['id']); ?>">
                                        <button type="submit" class="btn btn-small btn-outline">Archive</button>
                                    </form>
                                <?php } ?>
                            </td>
                        <?php } ?>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
        <?php
    }

    // ------------------------------------------------------------------ read-only sections

    private function renderDetails(array $p)
    {
        $scope = array('national' => 'National', 'international' => 'International');
        ?>
        <table class="detail-table">
            <tr><th>Type</th><td><?php echo $this->e($p['type_name']); ?></td></tr>
            <tr><th>Institution</th><td><?php echo $this->e($p['institution_name']); ?></td></tr>
            <tr><th>Project holder</th><td><?php echo $this->e($p['holder_label'] . ($p['holder_id'] === null ? ' (no ICP account)' : '')); ?></td></tr>
            <tr><th>Scope</th><td><?php echo $this->e($p['scope'] === null ? '-' : $scope[$p['scope']]); ?></td></tr>
            <tr><th>Programme</th><td><?php echo $this->e($p['programme_name'] === null ? '-' : $p['programme_acronym'] . ' - ' . $p['programme_name']); ?></td></tr>
            <tr><th>Call</th><td><?php echo $this->e($p['call_title'] === null ? '-' : $p['call_title'] . ' (closes: ' . formatDate($p['call_close_date']) . ')'); ?></td></tr>
            <tr><th>Summary / idea</th><td><?php echo nl2br($this->e($p['summary'] === null ? '-' : $p['summary'])); ?></td></tr>
            <?php if ($p['budget_rule'] !== 'none') { ?>
                <tr><th>Estimated budget</th><td><?php echo $this->e(formatMoney($p['estimated_budget'], $p['currency'])); ?></td></tr>
            <?php } ?>
            <?php if (Project::isDeclared($p['status'])) { ?>
                <tr><th>Submission date</th><td><?php echo $this->e(formatDate($p['submission_date'])); ?></td></tr>
                <tr><th>External reference</th><td><?php echo $this->e($p['external_reference'] === null ? '-' : $p['external_reference']); ?></td></tr>
            <?php } ?>
            <?php if ($p['decision_date'] !== null) { ?>
                <tr><th>Date of the funder's decision</th><td><?php echo $this->e(formatDate($p['decision_date'])); ?></td></tr>
            <?php } ?>
            <tr><th>Created on</th><td><?php echo $this->e(formatDateTime($p['created_at'])); ?></td></tr>
            <tr><th>Last update</th><td><?php echo $this->e(formatDateTime($p['updated_at'])); ?></td></tr>
        </table>
        <?php
    }

    private function renderNeeds(array $needs)
    {
        ?>
        <div class="panel">
            <h2>Support requested from the institution</h2>
            <?php if (empty($needs)) { ?>
                <p class="muted">No support requested.</p>
            <?php } else { ?>
                <ul>
                    <?php foreach ($needs as $need) { ?>
                        <li><?php echo $this->e($need['label']); ?>
                            <?php if ($need['comment'] !== null && $need['comment'] !== '') { ?>
                                <span class="muted">- <?php echo $this->e($need['comment']); ?></span>
                            <?php } ?>
                            <?php if ($need['handled_at'] !== null) { ?>
                                <span class="ready-ok">(handled on <?php echo $this->e(formatDate($need['handled_at'])); ?>)</span>
                            <?php } else { ?>
                                <span class="muted">(waiting for the institution)</span>
                            <?php } ?>
                        </li>
                    <?php } ?>
                </ul>
            <?php } ?>
        </div>
        <?php
    }

    private function renderFailures(array $p, array $failures)
    {
        if (empty($failures)) {
            return;
        }
        $title = $p['status'] === 'refused' ? 'Reasons given for the refusal' : 'Reasons for the abandonment';
        ?>
        <div class="panel">
            <h2><?php echo $this->e($title); ?></h2>
            <ul>
                <?php foreach ($failures as $failure) { ?>
                    <li><?php echo $this->e($failure['label']); ?>
                        <span class="muted">(at the <?php echo $this->e(strtolower(statusLabel($failure['stage_at_failure']))); ?> stage)</span>
                        <?php if ($failure['comment'] !== null) { ?> - <?php echo $this->e($failure['comment']); ?><?php } ?>
                    </li>
                <?php } ?>
            </ul>
        </div>
        <?php
    }

    private function renderEvaluations(array $evaluations)
    {
        if (empty($evaluations)) {
            return;
        }
        $kinds = array('comment' => 'Comment', 'recommendation' => 'Recommendation');
        ?>
        <div class="panel">
            <h2>Evaluators' feedback</h2>
            <ul class="timeline">
                <?php foreach ($evaluations as $evaluation) { ?>
                    <li>
                        <strong><?php echo $this->e($kinds[$evaluation['kind']]); ?></strong>
                        <?php if ($evaluation['score'] !== null) { ?> &middot; score <?php echo $this->e($evaluation['score']); ?><?php } ?>
                        <div><?php echo nl2br($this->e($evaluation['content'])); ?></div>
                        <div class="when">
                            <?php echo $this->e($evaluation['source'] === null ? 'Source not given' : $evaluation['source']); ?>
                            <?php if ($evaluation['received_date'] !== null) { ?> &middot; received <?php echo $this->e(formatDate($evaluation['received_date'])); ?><?php } ?>
                            &middot; recorded by <?php echo $this->e($evaluation['first_name'] . ' ' . $evaluation['last_name']); ?>
                        </div>
                    </li>
                <?php } ?>
            </ul>
        </div>
        <?php
    }

    private function renderHistory(array $history)
    {
        ?>
        <div class="panel">
            <h2>Status history</h2>
            <ul class="timeline">
                <?php foreach ($history as $row) { ?>
                    <li>
                        <?php if ($row['from_status'] !== null) {
                            StatusBadge::render($row['from_status']);
                            echo ' &rarr; ';
                        } ?>
                        <?php StatusBadge::render($row['to_status']); ?>
                        <?php echo $this->funderNote($row['to_status']); ?>
                        <div class="when">
                            <?php echo $this->e(formatDateTime($row['changed_at'])); ?>
                            - <?php echo $this->e($row['first_name'] . ' ' . $row['last_name']); ?>
                            <?php echo $row['on_behalf'] ? '(by the institution, on behalf of the holder)' : ''; ?>
                        </div>
                        <?php if ($row['comment'] !== null && $row['comment'] !== '') { ?>
                            <div><?php echo $this->e($row['comment']); ?></div>
                        <?php } ?>
                    </li>
                <?php } ?>
            </ul>
        </div>
        <?php
    }
}
