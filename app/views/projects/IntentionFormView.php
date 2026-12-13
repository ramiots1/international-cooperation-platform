<?php
require_once ROOT . '/core/View.php';
require_once ROOT . '/app/views/layouts/WorkspaceLayout.php';
require_once ROOT . '/core/Csrf.php';

// Create or edit an intention: an idea, plus the help the holder would like.
class IntentionFormView extends View
{
    protected $layout = 'WorkspaceLayout';

    public function render(array $data)
    {
        $input = $data['input'];
        $errors = $data['errors'];
        $this->header($data['title'], array('forms', 'dashboard'));
        ?>
        <h1><?php echo $this->e($data['title']); ?></h1>
        <p class="muted">An intention is an idea. Only the title and the type are required.
           Your institution may contact you, outside the platform, if you ask for help.</p>

        <form method="post" action="<?php echo $this->e($data['formUrl']); ?>" class="form-wide" novalidate>
            <?php echo Csrf::field(); ?>
            <?php $this->renderErrorSummary($errors); ?>

            <fieldset>
                <legend>Your idea</legend>
                <div class="form-row">
                    <label>Institution</label>
                    <div class="readonly"><?php echo $this->e($data['institution']); ?></div>
                </div>
                <div class="form-row <?php echo isset($errors['title']) ? 'has-error' : ''; ?>">
                    <label for="title">Title *</label>
                    <input type="text" id="title" name="title" maxlength="255" value="<?php echo $this->e($input['title']); ?>">
                    <?php $this->fieldError('title', $errors); ?>
                </div>
                <div class="form-row <?php echo isset($errors['project_type_id']) ? 'has-error' : ''; ?>">
                    <label for="project_type_id">Project type *</label>
                    <select id="project_type_id" name="project_type_id">
                        <option value="">-- Select --</option>
                        <?php foreach ($data['types'] as $type) { ?>
                            <option value="<?php echo $this->e($type['id']); ?>" <?php echo (string) $input['project_type_id'] === (string) $type['id'] ? 'selected' : ''; ?>>
                                <?php echo $this->e($type['name']); ?>
                            </option>
                        <?php } ?>
                    </select>
                    <?php $this->fieldError('project_type_id', $errors); ?>
                </div>
                <div class="form-row <?php echo isset($errors['programme_id']) ? 'has-error' : ''; ?>">
                    <label for="programme_id">Target programme (optional)</label>
                    <select id="programme_id" name="programme_id">
                        <option value="">-- None / not sure yet --</option>
                        <?php foreach ($data['programmes'] as $programme) { ?>
                            <option value="<?php echo $this->e($programme['id']); ?>" <?php echo (string) $input['programme_id'] === (string) $programme['id'] ? 'selected' : ''; ?>>
                                <?php echo $this->e($programme['acronym'] . ' - ' . $programme['name']); ?>
                            </option>
                        <?php } ?>
                    </select>
                    <?php $this->fieldError('programme_id', $errors); ?>
                </div>
                <div class="form-row">
                    <label for="summary">Describe your idea</label>
                    <textarea id="summary" name="summary" rows="5"><?php echo $this->e($input['summary']); ?></textarea>
                </div>
            </fieldset>

            <fieldset>
                <legend>Do you need help? (optional)</legend>
                <?php foreach ($data['needTypes'] as $need) {
                    $id = $need['id'];
                    $ticked = isset($data['selectedNeeds'][$id]);
                    ?>
                    <div class="check-row">
                        <input type="checkbox" id="need_<?php echo $this->e($id); ?>" name="need[<?php echo $this->e($id); ?>]" value="1" <?php echo $ticked ? 'checked' : ''; ?>>
                        <label for="need_<?php echo $this->e($id); ?>"><?php echo $this->e($need['label']); ?></label>
                        <input type="text" class="need-comment" name="need_comment[<?php echo $this->e($id); ?>]" maxlength="255"
                               placeholder="Details (optional)" value="<?php echo $ticked ? $this->e($data['selectedNeeds'][$id]) : ''; ?>">
                    </div>
                <?php } ?>
            </fieldset>

            <div class="actions">
                <button type="submit" class="btn">Save</button>
                <a class="btn btn-outline" href="<?php echo $this->e($data['cancelUrl']); ?>">Cancel</a>
            </div>
        </form>
        <?php
        $this->footer();
    }

    // Errors on fields that have no input in this form (holder, institution...).
    protected function renderErrorSummary(array $errors)
    {
        if (!empty($errors)) {
            echo '<div class="flash flash-error" role="alert">The form contains errors. Please correct the highlighted fields.</div>';
        }
    }
}
