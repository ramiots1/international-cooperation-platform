<?php
require_once ROOT . '/app/views/projects/ProjectFormView.php';
require_once ROOT . '/app/views/components/PartnerFields.php';

// A project already submitted outside the platform, possibly long ago. Same sections as the project form,
// plus the submission and, when already known, the stage reached since (under evaluation, result communicated).
class DirectDeclarationView extends ProjectFormView
{
    // Value of final_status => label shown in the form.
    private static $finalStatuses = array(
        'submitted'  => 'Submitted, no news yet',
        'evaluation' => 'Under evaluation',
        'accepted'   => 'Accepted (funder\'s decision)',
        'refused'    => 'Refused (funder\'s decision)',
    );

    public function render(array $data)
    {
        $input = $data['input'];
        $result = $data['result'];
        $errors = $data['errors'];
        $this->header($data['title'], array('forms', 'dashboard'));
        ?>
        <h1><?php echo $this->e($data['title']); ?></h1>
        <p class="muted">ICP does not submit applications: here you <strong>declare</strong> a project that was already submitted
           on the funder's portal. All fields marked * are required, and the content of the project is
           <strong>locked</strong> as soon as it is saved.</p>

        <form method="post" action="<?php echo $this->e($data['formUrl']); ?>" class="form-wide" novalidate>
            <?php echo Csrf::field(); ?>
            <?php if (!empty($errors)) { ?>
                <div class="flash flash-error" role="alert">The form contains errors. Please correct the highlighted fields.</div>
            <?php } ?>
            <?php $this->renderSections($data); ?>

            <fieldset>
                <legend>6. Submission</legend>
                <div class="form-row <?php echo isset($errors['submission_date']) ? 'has-error' : ''; ?>">
                    <label for="submission_date">Submission date *</label>
                    <input type="date" id="submission_date" name="submission_date" max="<?php echo date('Y-m-d'); ?>"
                           value="<?php echo $this->e($input['submission_date']); ?>">
                    <?php $this->fieldError('submission_date', $errors); ?>
                </div>
                <div class="form-row <?php echo isset($errors['external_reference']) ? 'has-error' : ''; ?>">
                    <label for="external_reference">External reference (optional)</label>
                    <input type="text" id="external_reference" name="external_reference" maxlength="120"
                           value="<?php echo $this->e($input['external_reference']); ?>">
                    <span class="hint">Reference number given by the funder's portal.</span>
                    <?php $this->fieldError('external_reference', $errors); ?>
                </div>
            </fieldset>

            <fieldset class="<?php echo isset($errors['partners']) ? 'has-error' : ''; ?>">
                <legend>7. Partners</legend>
                <p class="muted">Required for an international project. Type a name: existing partners are suggested,
                   so the same partner is never recorded twice. The partners cannot be changed after the declaration.</p>
                <?php $this->fieldError('partners', $errors); ?>
                <?php foreach ($data['partnerRows'] as $index => $row) {
                    PartnerFields::render($index, $row, $data['countries']);
                } ?>
            </fieldset>

            <fieldset>
                <legend>8. Where is the project now?</legend>
                <div class="form-row <?php echo isset($errors['final_status']) || isset($errors['status']) ? 'has-error' : ''; ?>">
                    <label for="final_status">Current status *</label>
                    <select id="final_status" name="final_status">
                        <?php foreach (self::$finalStatuses as $value => $label) { ?>
                            <option value="<?php echo $this->e($value); ?>" <?php echo $result['final_status'] === $value ? 'selected' : ''; ?>><?php echo $this->e($label); ?></option>
                        <?php } ?>
                    </select>
                    <span class="hint">If the funder has already communicated its result, record it here. Every step is kept in the history.</span>
                    <?php $this->fieldError('final_status', $errors); ?>
                    <?php $this->fieldError('status', $errors); ?>
                </div>
                <div class="result-only">
                    <div class="form-row <?php echo isset($errors['decision_date']) ? 'has-error' : ''; ?>">
                        <label for="decision_date">Date of the funder's decision *</label>
                        <input type="date" id="decision_date" name="decision_date" max="<?php echo date('Y-m-d'); ?>"
                               value="<?php echo $this->e($result['decision_date']); ?>">
                        <?php $this->fieldError('decision_date', $errors); ?>
                    </div>
                    <div class="form-row refusal-only <?php echo isset($errors['failure_reasons']) ? 'has-error' : ''; ?>">
                        <label>Reasons given for the refusal *</label>
                        <?php $this->renderReasonChecks($data['failureReasons'], $data['selectedReasons']); ?>
                        <?php $this->fieldError('failure_reasons', $errors); ?>
                    </div>
                    <div class="form-row <?php echo isset($errors['evaluator_comment']) ? 'has-error' : ''; ?>">
                        <label for="evaluator_comment">Evaluators' comment (optional)</label>
                        <textarea id="evaluator_comment" name="evaluator_comment" rows="4"><?php echo $this->e($result['evaluator_comment']); ?></textarea>
                        <?php $this->fieldError('evaluator_comment', $errors); ?>
                    </div>
                </div>
            </fieldset>

            <div class="actions">
                <button type="submit" class="btn">Declare the project</button>
                <a class="btn btn-outline" href="<?php echo $this->e($data['cancelUrl']); ?>">Cancel</a>
            </div>
        </form>
        <?php
        $this->footer(array('project-form', 'partners'));
    }

    private function renderReasonChecks(array $reasons, array $selected)
    {
        foreach ($reasons as $reason) {
            $id = $this->e($reason['id']);
            ?>
            <div class="check-row">
                <input type="checkbox" id="reason_<?php echo $id; ?>" name="failure_reasons[]" value="<?php echo $id; ?>"
                    <?php echo in_array((int) $reason['id'], $selected, true) ? 'checked' : ''; ?>>
                <label for="reason_<?php echo $id; ?>"><?php echo $this->e($reason['label']); ?></label>
            </div>
            <?php
        }
    }
}
