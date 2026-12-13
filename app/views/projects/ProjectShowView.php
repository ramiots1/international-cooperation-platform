<?php
require_once ROOT . '/core/View.php';
require_once ROOT . '/app/views/layouts/WorkspaceLayout.php';
require_once ROOT . '/core/Csrf.php';
require_once ROOT . '/app/views/components/StatusBadge.php';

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
            <?php StatusBadge::render($p['status']); ?>
        </div>
        <p class="muted"><?php echo $this->e($p['reference']); ?></p>

        <?php $this->renderActions($data); ?>
        <?php $this->renderDetails($p); ?>

        <div class="panel">
            <h2>Support requested</h2>
            <?php if (empty($data['needs'])) { ?>
                <p class="muted">No support requested.</p>
            <?php } else { ?>
                <ul>
                    <?php foreach ($data['needs'] as $need) { ?>
                        <li><?php echo $this->e($need['label']); ?>
                            <?php if ($need['comment'] !== null && $need['comment'] !== '') { ?>
                                <span class="muted">- <?php echo $this->e($need['comment']); ?></span>
                            <?php } ?>
                        </li>
                    <?php } ?>
                </ul>
            <?php } ?>
        </div>

        <?php if (!empty($data['partners'])) { ?>
            <div class="panel">
                <h2>Partners</h2>
                <ul>
                    <?php foreach ($data['partners'] as $partner) { ?>
                        <li><?php echo $this->e($partner['name'] . ' (' . $partner['city'] . ', ' . $partner['country'] . ')'); ?></li>
                    <?php } ?>
                </ul>
            </div>
        <?php } ?>

        <div class="panel">
            <h2>Status history</h2>
            <ul class="timeline">
                <?php foreach ($data['history'] as $row) { ?>
                    <li>
                        <?php if ($row['from_status'] !== null) {
                            StatusBadge::render($row['from_status']);
                            echo ' &rarr; ';
                        } ?>
                        <?php StatusBadge::render($row['to_status']); ?>
                        <div class="when">
                            <?php echo $this->e(formatDateTime($row['changed_at'])); ?>
                            - <?php echo $this->e($row['first_name'] . ' ' . $row['last_name']); ?>
                            <?php echo $row['on_behalf'] ? '(recorded on behalf of the holder)' : ''; ?>
                        </div>
                        <?php if ($row['comment'] !== null && $row['comment'] !== '') { ?>
                            <div><?php echo $this->e($row['comment']); ?></div>
                        <?php } ?>
                    </li>
                <?php } ?>
            </ul>
        </div>

        <p><a href="index.php?page=project">&larr; Back to my projects</a></p>
        <?php
        $this->footer();
    }

    // Buttons are shown only when the action is allowed (the server checks again on every request).
    private function renderActions(array $data)
    {
        $p = $data['project'];
        $id = $this->e($p['id']);

        if (!Project::isEditable($p['status'])) {
            echo '<div class="panel">This project is <strong>locked</strong>: it was declared as submitted and can no longer be edited.</div>';
            return;
        }
        ?>
        <div class="actions">
            <a class="btn" href="index.php?page=project&amp;action=edit&amp;id=<?php echo $id; ?>">Edit</a>
            <?php if ($p['status'] === 'draft') { ?>
                <form method="post" action="index.php?page=project&amp;action=toPreparation&amp;id=<?php echo $id; ?>">
                    <?php echo Csrf::field(); ?>
                    <button type="submit" class="btn btn-secondary" <?php echo empty($data['readiness']['missing']) ? '' : 'disabled'; ?>>Move to preparation</button>
                </form>
            <?php } ?>
        </div>

        <?php if ($p['status'] === 'intention') { ?>
            <div class="panel">
                <h2>Turn this intention into a draft</h2>
                <p class="muted">The same record becomes a draft: nothing is copied. Tell us the scope of the project.</p>
                <form method="post" action="index.php?page=project&amp;action=convert&amp;id=<?php echo $id; ?>" class="inline-form">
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
        <?php } else { ?>
            <?php $this->renderReadiness($data['readiness']); ?>
        <?php }
    }

    private function renderReadiness(array $readiness)
    {
        if ($readiness['next'] === null) {
            return;
        }
        ?>
        <div class="panel">
            <h2>To move to the &ldquo;<?php echo $this->e(statusLabel($readiness['next'])); ?>&rdquo; stage</h2>
            <?php if (empty($readiness['missing'])) { ?>
                <p class="ready-ok">All required fields are filled in.</p>
            <?php } else { ?>
                <p class="muted">Still missing:</p>
                <ul class="readiness">
                    <?php foreach ($readiness['missing'] as $label) { ?>
                        <li><?php echo $this->e($label); ?></li>
                    <?php } ?>
                </ul>
            <?php } ?>
        </div>
        <?php
    }

    private function renderDetails(array $p)
    {
        $validation = array('not_required' => 'Not required', 'pending' => 'Awaiting the manager',
                            'validated' => 'Validated', 'rejected' => 'Rejected');
        $scope = array('national' => 'National', 'international' => 'International');
        ?>
        <table class="detail-table">
            <tr><th>Type</th><td><?php echo $this->e($p['type_name']); ?></td></tr>
            <tr><th>Institution</th><td><?php echo $this->e($p['institution_name']); ?></td></tr>
            <tr><th>Scope</th><td><?php echo $this->e($p['scope'] === null ? '-' : $scope[$p['scope']]); ?></td></tr>
            <tr><th>Programme</th><td><?php echo $this->e($p['programme_name'] === null ? '-' : $p['programme_acronym'] . ' - ' . $p['programme_name']); ?></td></tr>
            <tr><th>Call</th><td><?php echo $this->e($p['call_title'] === null ? '-' : $p['call_title'] . ' (closes: ' . formatDate($p['call_close_date']) . ')'); ?></td></tr>
            <tr><th>Summary / idea</th><td><?php echo nl2br($this->e($p['summary'] === null ? '-' : $p['summary'])); ?></td></tr>
            <?php if ($p['budget_rule'] !== 'none') { ?>
                <tr><th>Estimated budget</th><td><?php echo $this->e(formatMoney($p['estimated_budget'], $p['currency'])); ?></td></tr>
            <?php } ?>
            <?php if (!in_array($p['status'], array('intention', 'draft', 'preparation'), true)) { ?>
                <tr><th>Submission date</th><td><?php echo $this->e(formatDate($p['submission_date'])); ?></td></tr>
                <tr><th>External reference</th><td><?php echo $this->e($p['external_reference'] === null ? '-' : $p['external_reference']); ?></td></tr>
                <tr><th>Institution validation</th><td><?php echo $this->e($validation[$p['validation_status']]); ?></td></tr>
            <?php } ?>
            <tr><th>Created on</th><td><?php echo $this->e(formatDateTime($p['created_at'])); ?></td></tr>
            <tr><th>Last update</th><td><?php echo $this->e(formatDateTime($p['updated_at'])); ?></td></tr>
        </table>
        <?php
    }
}
