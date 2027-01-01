<?php
require_once ROOT . '/core/Helpers.php';
require_once ROOT . '/core/Csrf.php';
require_once ROOT . '/app/models/ProjectWorkflow.php';
require_once ROOT . '/app/views/components/PartnerFields.php';
require_once ROOT . '/app/models/ProjectDocument.php';
require_once ROOT . '/app/models/ProjectPartner.php';

// The sections of the project page (ProjectShowView): information, summary, partners, documents,
// support requested, failure reasons, evaluators' feedback (left column) and the status history (right column).
class ProjectSections
{
    public static function renderDetails(array $p)
    {
        ?>
        <section class="project-section">
            <h2 class="section-label">Information</h2>
            <table class="detail-table">
                <tr><th>Institution</th><td><?= e($p['institution_name']) ?></td></tr>
                <tr><th>Project holder</th><td><?= e($p['holder_label'] . ($p['holder_id'] === null ? ' (no ARCO account)' : '')) ?></td></tr>
                <tr><th>Programme</th><td><?= e($p['programme_name'] === null ? '-' : $p['programme_acronym'] . ' - ' . $p['programme_name']) ?></td></tr>
                <tr><th>Call</th><td><?= e($p['call_title'] === null ? '-' : $p['call_title'] . ' (closes: ' . formatDate($p['call_close_date']) . ')') ?></td></tr>
                <?php if ($p['budget_rule'] !== 'none') { ?>
                    <tr><th>Estimated budget</th><td><?= e(formatMoney($p['estimated_budget'], $p['currency'])) ?></td></tr>
                <?php } ?>
                <?php if (ProjectWorkflow::isDeclared($p['status'])) { ?>
                    <tr><th>Submission declared</th><td><?= e(formatDate($p['submission_date'])) ?></td></tr>
                    <tr><th>External reference</th><td><?= e($p['external_reference'] === null ? '-' : $p['external_reference']) ?></td></tr>
                <?php } ?>
                <?php if ($p['decision_date'] !== null) { ?>
                    <tr><th>Date of the funder's decision</th><td><?= e(formatDate($p['decision_date'])) ?></td></tr>
                <?php } ?>
                <tr><th>Created on</th><td><?= e(formatDateTime($p['created_at'])) ?></td></tr>
                <tr><th>Last update</th><td><?= e(formatDateTime($p['updated_at'])) ?></td></tr>
            </table>
        </section>
        <?php
    }

    public static function renderSummary(array $p)
    {
        ?>
        <section class="project-section">
            <h2 class="section-label">Summary</h2>
            <div class="panel"><?= nl2br(e($p['summary'] === null ? 'No summary yet.' : $p['summary'])) ?></div>
        </section>
        <?php
    }

    // Partners can be added and removed while the content can be edited.
    public static function renderPartners(array $data)
    {
        $p = $data['project'];
        $editable = ProjectWorkflow::isEditable($p['status']) && empty($data['readOnly']);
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
                            <a class="cell-title" href="index.php?page=partner&amp;action=show&amp;id=<?= e($partner['partner_id']) ?>"><?= e($partner['name']) ?></a>
                            <span class="cell-meta"><?= e(($partner['city'] === null ? '' : $partner['city'] . ', ') . $partner['country']) ?>
                                <?php if ($partner['contact_name'] !== null || $partner['contact_email'] !== null) { ?>
                                    &middot; Contact: <?= e($partner['contact_name']) ?>
                                    <?php if ($partner['contact_email'] !== null) { ?>(<?= e($partner['contact_email']) ?>)<?php } ?>
                                <?php } ?>
                            </span>
                        </div>
                        <div class="list-end">
                            <span><?= e(ProjectPartner::$roles[$partner['role']]) ?></span>
                            <?php if ($editable) { ?>
                                <form method="post" data-confirm="Remove this partner from the project?" data-confirm-button="Remove" data-confirm-danger action="index.php?page=project&amp;action=removePartner&amp;id=<?= e($p['id']) ?>">
                                    <?= Csrf::field() ?>
                                    <input type="hidden" name="link_id" value="<?= e($partner['id']) ?>">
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
                    <form method="post" action="index.php?page=project&amp;action=addPartner&amp;id=<?= e($p['id']) ?>">
                        <?= Csrf::field() ?>
                        <?php PartnerFields::render(0, array(), $data['countries']); ?>
                        <button type="submit" class="btn">Add the partner</button>
                    </form>
                </details>
            <?php } ?>
        </section>
        <?php
    }

    public static function renderDocuments(array $data)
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
            <?php self::documentList($active, $p, $data['docTypes'], true); ?>
            <?php if (!empty($archived)) { ?>
                <details class="panel section-more">
                    <summary>Archived documents (<?= count($archived) ?>)</summary>
                    <?php self::documentList($archived, $p, array(), false); ?>
                </details>
            <?php } ?>

            <?php if (!empty($data['docTypes'])) { ?>
                <details class="panel section-more">
                    <summary><strong>Add a document</strong></summary>
                    <p class="muted">PDF, DOCX, XLSX or ODT, 10 MB maximum.
                        <?= ProjectWorkflow::isEditable($p['status']) ? '' : 'Since the submission was declared, only evaluation reports can be added.' ?></p>
                    <form method="post" enctype="multipart/form-data"
                          action="index.php?page=document&amp;action=upload&amp;id=<?= e($p['id']) ?>">
                        <?= Csrf::field() ?>
                        <input type="hidden" name="MAX_FILE_SIZE" value="<?= ProjectDocument::MAX_BYTES ?>">
                        <div class="form-grid">
                            <div class="form-row">
                                <label for="doc_type">Kind</label>
                                <select id="doc_type" name="doc_type">
                                    <?php foreach ($data['docTypes'] as $type) { ?>
                                        <option value="<?= e($type) ?>"><?= e(ProjectDocument::$types[$type]) ?></option>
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
    private static function documentList(array $documents, array $p, array $archivableTypes, $showArchive)
    {
        ?>
        <div class="list-card">
            <?php if (empty($documents)) { ?>
                <p class="list-empty">No document.</p>
            <?php } ?>
            <?php foreach ($documents as $document) { ?>
                <div class="list-row">
                    <div>
                        <a class="cell-title" href="index.php?page=document&amp;action=download&amp;id=<?= e($document['id']) ?>"><?= e($document['original_name']) ?></a>
                        <span class="cell-meta">
                            <?= e(ProjectDocument::$types[$document['doc_type']]) ?> &middot;
                            <?= e(number_format($document['size_bytes'] / 1024, 0) . ' KB') ?> &middot;
                            <?= e(formatDate($document['uploaded_at']) . ', ' . $document['first_name'] . ' ' . $document['last_name']) ?>
                        </span>
                    </div>
                    <?php if ($showArchive && in_array($document['doc_type'], $archivableTypes, true)) { ?>
                        <div class="list-end">
                            <form method="post" data-confirm="Archive this document? It cannot be made current again." data-confirm-button="Archive" action="index.php?page=document&amp;action=archive&amp;id=<?= e($p['id']) ?>">
                                <?= Csrf::field() ?>
                                <input type="hidden" name="document_id" value="<?= e($document['id']) ?>">
                                <button type="submit" class="btn btn-small btn-outline">Archive</button>
                            </form>
                        </div>
                    <?php } ?>
                </div>
            <?php } ?>
        </div>
        <?php
    }

    public static function renderNeeds(array $needs)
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
                            <span class="cell-title"><?= e($need['label']) ?></span>
                            <?php if ($need['comment'] !== null && $need['comment'] !== '') { ?>
                                <span class="cell-meta"><?= e($need['comment']) ?></span>
                            <?php } ?>
                        </div>
                        <div class="list-end">
                            <?php if ($need['handled_at'] !== null) { ?>
                                <span class="ready-ok">Handled on <?= e(formatDate($need['handled_at'])) ?></span>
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

    public static function renderFailures(array $p, array $failures)
    {
        if (empty($failures)) {
            return;
        }
        $title = $p['status'] === 'refused' ? 'Reasons given for the refusal' : 'Reasons for the abandonment';
        ?>
        <section class="project-section">
            <h2 class="section-label"><?= e($title) ?></h2>
            <div class="list-card">
                <?php foreach ($failures as $failure) { ?>
                    <div class="list-row">
                        <div>
                            <span class="cell-title"><?= e($failure['label']) ?></span>
                            <?php if ($failure['comment'] !== null) { ?>
                                <span class="cell-meta"><?= e($failure['comment']) ?></span>
                            <?php } ?>
                        </div>
                        <div class="list-end">At the <?= e(strtolower(statusLabel($failure['stage_at_failure']))) ?> stage</div>
                    </div>
                <?php } ?>
            </div>
        </section>
        <?php
    }

    public static function renderEvaluations(array $evaluations)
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
                            <span class="cell-title"><?= e($kinds[$evaluation['kind']]) ?>
                                <?php if ($evaluation['score'] !== null) { ?> &middot; score <?= e($evaluation['score']) ?><?php } ?></span>
                            <p class="mb-1"><?= nl2br(e($evaluation['content'])) ?></p>
                            <span class="cell-meta">
                                <?= e($evaluation['source'] === null ? 'Source not given' : $evaluation['source']) ?>
                                <?php if ($evaluation['received_date'] !== null) { ?> &middot; received <?= e(formatDate($evaluation['received_date'])) ?><?php } ?>
                                &middot; recorded by <?= e($evaluation['first_name'] . ' ' . $evaluation['last_name']) ?>
                            </span>
                        </div>
                    </div>
                <?php } ?>
            </div>
        </section>
        <?php
    }

    // Newest step first, as in the mockup. Each dot takes the colour of its status (--status-X-dot in theme.css).
    public static function renderHistory(array $history)
    {
        ?>
        <h2 class="section-label">History</h2>
        <div class="panel">
            <ol class="timeline">
                <?php foreach (array_reverse($history) as $row) { ?>
                    <li style="--dot: var(--status-<?= e($row['to_status']) ?>-dot)">
                        <span class="what"><?= e(statusLabel($row['to_status'])) ?></span>
                        <?php if ($row['to_status'] === 'accepted' || $row['to_status'] === 'refused') { ?>
                            <span class="muted">(funder's decision)</span>
                        <?php } ?>
                        <div class="when">
                            <?= e(formatDateTime($row['changed_at'])) ?>
                            &middot; <?= e($row['first_name'] . ' ' . $row['last_name']) ?>
                            <?= $row['on_behalf'] ? '(by the institution, on behalf of the holder)' : '' ?>
                        </div>
                        <?php if ($row['comment'] !== null && $row['comment'] !== '') { ?>
                            <div class="when"><?= e($row['comment']) ?></div>
                        <?php } ?>
                    </li>
                <?php } ?>
            </ol>
        </div>
        <?php
    }
}
