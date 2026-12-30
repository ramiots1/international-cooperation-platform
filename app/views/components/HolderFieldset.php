<?php
require_once ROOT . '/core/Helpers.php';

// Institution accounts only: who holds the project.
// $holder = array('options' => researchers, 'input' => holder_id / holder_name / holder_email) when creating,
//           array('label' => name) when editing (the holder is not changed after creation),
//           null for a researcher (they are the holder).
class HolderFieldset
{
    public static function render($holder, array $errors)
    {
        if ($holder === null) {
            return;
        }
        if (isset($holder['label'])) {
            ?>
            <div class="form-row">
                <label>Project holder</label>
                <div class="readonly"><?php echo e($holder['label']); ?></div>
            </div>
            <?php
            return;
        }
        $input = $holder['input'];
        ?>
        <div class="form-row <?php echo isset($errors['holder']) ? 'has-error' : ''; ?>">
            <label for="holder_id">Project holder *</label>
            <select id="holder_id" name="holder_id">
                <option value="">-- Researcher without an account (enter below) --</option>
                <?php foreach ($holder['options'] as $researcher) { ?>
                    <option value="<?php echo e($researcher['id']); ?>" <?php echo (string) $input['holder_id'] === (string) $researcher['id'] ? 'selected' : ''; ?>>
                        <?php echo e($researcher['last_name'] . ' ' . $researcher['first_name'] . ' (' . $researcher['email'] . ')'); ?>
                    </option>
                <?php } ?>
            </select>
            <span class="hint">The project is recorded in the name of your institution and assigned to this researcher.</span>
            <?php if (isset($errors['holder'])) { ?>
                <span class="field-error"><?php echo e($errors['holder']); ?></span>
            <?php } ?>
        </div>
        <div class="form-row holder-free">
            <label for="holder_name">Holder's full name (if not in the list)</label>
            <input type="text" id="holder_name" name="holder_name" maxlength="160" value="<?php echo e($input['holder_name']); ?>">
        </div>
        <div class="form-row holder-free">
            <label for="holder_email">Holder's email (if not in the list)</label>
            <input type="email" id="holder_email" name="holder_email" maxlength="150" value="<?php echo e($input['holder_email']); ?>">
        </div>
        <?php
    }
}
