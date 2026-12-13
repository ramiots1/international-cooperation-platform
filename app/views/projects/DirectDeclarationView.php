<?php
require_once ROOT . '/app/views/projects/ProjectFormView.php';

// A project already submitted outside the platform. Same sections as the project form, plus the submission.
class DirectDeclarationView extends ProjectFormView
{
    public function render(array $data)
    {
        $input = $data['input'];
        $errors = $data['errors'];
        $this->header($data['title'], array('forms', 'dashboard'));
        ?>
        <h1><?php echo $this->e($data['title']); ?></h1>
        <p class="muted">ICP does not submit applications: here you <strong>declare</strong> a project that you have already submitted
           on the funder's portal. All fields marked * are required, and the project is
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

            <div class="actions">
                <button type="submit" class="btn">Declare the project as submitted</button>
                <a class="btn btn-outline" href="<?php echo $this->e($data['cancelUrl']); ?>">Cancel</a>
            </div>
        </form>
        <?php
        $this->footer(array('project-form'));
    }
}
