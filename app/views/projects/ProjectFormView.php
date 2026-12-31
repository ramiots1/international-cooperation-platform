<?php
require_once ROOT . '/core/View.php';
require_once ROOT . '/app/views/layouts/WorkspaceLayout.php';
require_once ROOT . '/core/Csrf.php';
require_once ROOT . '/app/views/components/SupportNeedsFieldset.php';
require_once ROOT . '/app/views/components/HolderFieldset.php';

// Create or edit a draft / preparation. Also the base of DirectDeclarationView (same sections).
class ProjectFormView extends View
{
    protected $layout = 'WorkspaceLayout';

    public function render(array $data)
    {
        $this->header($data['title']);
        $this->renderHead($data, 'You can save this form incomplete and finish it later. Fields marked * are required.');
        ?>
        <div class="form-layout">
        <?php $this->renderReadiness($data['readiness']); ?>

        <form method="post" action="<?= $this->e($data['formUrl']) ?>" class="form-wide" novalidate>
            <?= Csrf::field() ?>
            <?php if (!empty($data['errors'])) { ?>
                <div class="flash flash-error" role="alert">The form contains errors. Please correct the highlighted fields.</div>
            <?php } ?>
            <?php $this->renderSections($data); ?>
            <?php SupportNeedsFieldset::render($data['needTypes'], $data['selectedNeeds']); ?>
            <div class="actions">
                <button type="submit" class="btn">Save</button>
                <a class="btn btn-outline" href="<?= $this->e($data['cancelUrl']) ?>">Cancel</a>
            </div>
        </form>
        </div>
        <?php
        $this->footer(array('project-form'));
    }

    // Title, a link back to where the user came from, and one sentence about the form.
    // $lead is a fixed sentence written in the views (it may contain <strong>), never user input, so it is printed as is.
    protected function renderHead(array $data, $lead)
    {
        ?>
        <div class="page-head">
            <div>
                <p class="page-context"><a href="<?= $this->e($data['cancelUrl']) ?>">&larr; Back</a></p>
                <h1><?= $this->e($data['title']) ?></h1>
                <p class="page-lead"><?= $lead ?></p>
            </div>
        </div>
        <?php
    }

    // What is still missing for the next stage (empty on creation).
    protected function renderReadiness(array $readiness)
    {
        if (empty($readiness) || $readiness['next'] === null) {
            return;
        }
        ?>
        <aside class="panel form-aside">
            <h2>To move to the &ldquo;<?= $this->e(statusLabel($readiness['next'])) ?>&rdquo; stage</h2>
            <?php if (empty($readiness['missing'])) { ?>
                <p class="ready-ok">All required fields are filled in.</p>
            <?php } else { ?>
                <ul class="readiness">
                    <?php foreach ($readiness['missing'] as $label) { ?>
                        <li><?= $this->e($label) ?></li>
                    <?php } ?>
                </ul>
            <?php } ?>
        </aside>
        <?php
    }

    // The five sections of the project form: identity, classification, programme & call, summary, budget.
    protected function renderSections(array $data)
    {
        $input = $data['input'];
        $errors = $data['errors'];
        ?>
        <fieldset>
            <legend>1. Identity</legend>
            <div class="form-row">
                <label>Institution</label>
                <div class="readonly"><?= $this->e($data['institution']) ?></div>
            </div>
            <?php HolderFieldset::render($data['holder'], $errors); ?>
            <div class="form-row <?= isset($errors['title']) ? 'has-error' : '' ?>">
                <label for="title">Title *</label>
                <input type="text" id="title" name="title" maxlength="255" value="<?= $this->e($input['title']) ?>">
                <?php $this->fieldError('title', $errors); ?>
            </div>
        </fieldset>

        <fieldset class="form-grid">
            <legend class="span-2">2. Classification</legend>
            <div class="form-row <?= isset($errors['project_type_id']) ? 'has-error' : '' ?>">
                <label for="project_type_id">Project type *</label>
                <select id="project_type_id" name="project_type_id">
                    <option value="">-- Select --</option>
                    <?php foreach ($data['types'] as $type) { ?>
                        <option value="<?= $this->e($type['id']) ?>" data-budget-rule="<?= $this->e($type['budget_rule']) ?>"
                            <?= (string) $input['project_type_id'] === (string) $type['id'] ? 'selected' : '' ?>>
                            <?= $this->e($type['name']) ?>
                        </option>
                    <?php } ?>
                </select>
                <?php $this->fieldError('project_type_id', $errors); ?>
            </div>
            <div class="form-row <?= isset($errors['scope']) ? 'has-error' : '' ?>">
                <label for="scope">Scope *</label>
                <select id="scope" name="scope">
                    <option value="">-- Select --</option>
                    <option value="national" <?= $input['scope'] === 'national' ? 'selected' : '' ?>>National</option>
                    <option value="international" <?= $input['scope'] === 'international' ? 'selected' : '' ?>>International</option>
                </select>
                <?php $this->fieldError('scope', $errors); ?>
            </div>
        </fieldset>

        <fieldset class="form-grid">
            <legend class="span-2">3. Programme and call</legend>
            <div class="form-row <?= isset($errors['programme_id']) ? 'has-error' : '' ?>">
                <label for="programme_id">Programme <?= $this->requiredMark($data, 'preparation') ?></label>
                <select id="programme_id" name="programme_id">
                    <option value="">-- Select --</option>
                    <?php foreach ($data['programmes'] as $programme) { ?>
                        <option value="<?= $this->e($programme['id']) ?>" <?= (string) $input['programme_id'] === (string) $programme['id'] ? 'selected' : '' ?>>
                            <?= $this->e($programme['acronym'] . ' - ' . $programme['name']) ?>
                        </option>
                    <?php } ?>
                </select>
                <?php $this->fieldError('programme_id', $errors); ?>
            </div>
            <div class="form-row <?= isset($errors['call_id']) ? 'has-error' : '' ?>">
                <label for="call_id">Call <?= $this->requiredMark($data, 'preparation') ?></label>
                <select id="call_id" name="call_id">
                    <option value="">-- Select --</option>
                    <?php foreach ($data['calls'] as $call) { ?>
                        <option value="<?= $this->e($call['id']) ?>" data-programme="<?= $this->e($call['programme_id']) ?>"
                            <?= (string) $input['call_id'] === (string) $call['id'] ? 'selected' : '' ?>>
                            <?= $this->e($call['title']) ?>
                        </option>
                    <?php } ?>
                </select>
                <?php $this->fieldError('call_id', $errors); ?>
            </div>
        </fieldset>

        <fieldset>
            <legend>4. Summary</legend>
            <div class="form-row <?= isset($errors['summary']) ? 'has-error' : '' ?>">
                <label for="summary">Project summary <?= $this->requiredMark($data, 'preparation') ?></label>
                <textarea id="summary" name="summary" rows="6"><?= $this->e($input['summary']) ?></textarea>
                <?php $this->fieldError('summary', $errors); ?>
            </div>
        </fieldset>

        <fieldset>
            <legend>5. Estimated budget</legend>
            <div class="form-row <?= isset($errors['estimated_budget']) || isset($errors['currency']) ? 'has-error' : '' ?>" id="budget-row">
                <label for="estimated_budget">Amount <span class="budget-note"></span></label>
                <div class="field-pair">
                    <input type="text" id="estimated_budget" name="estimated_budget" inputmode="decimal"
                           value="<?= $this->e($input['estimated_budget']) ?>">
                    <select name="currency" aria-label="Currency">
                        <option value="DZD" <?= $input['currency'] === 'EUR' ? '' : 'selected' ?>>DZD</option>
                        <option value="EUR" <?= $input['currency'] === 'EUR' ? 'selected' : '' ?>>EUR</option>
                    </select>
                </div>
                <span class="hint">Estimate only: the platform does not track funding negotiations or spending.</span>
                <?php $this->fieldError('estimated_budget', $errors); ?>
                <?php $this->fieldError('currency', $errors); ?>
            </div>
            <p class="muted" id="budget-hidden-note" style="display:none">This project type does not need a budget.</p>
        </fieldset>
        <?php
    }

    // A star when the field is required by the form's target status (preparation and later).
    protected function requiredMark(array $data, $fromStatus)
    {
        $order = array('draft' => 1, 'preparation' => 2, 'submitted' => 3);
        $current = isset($order[$data['status']]) ? $order[$data['status']] : 0;
        return $current >= $order[$fromStatus] ? '*' : '(optional)';
    }
}
