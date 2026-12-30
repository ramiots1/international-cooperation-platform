<?php
require_once ROOT . '/core/Helpers.php';

// "Do you need help?" checkboxes, used by the intention form and the project form.
// $selected = array(typeId => comment) of the ticked needs.
class SupportNeedsFieldset
{
    public static function render(array $needTypes, array $selected)
    {
        ?>
        <fieldset>
            <legend>Do you need help from your institution? (optional)</legend>
            <?php foreach ($needTypes as $need) {
                $id = $need['id'];
                $ticked = isset($selected[$id]);
                ?>
                <div class="check-row">
                    <input type="checkbox" id="need_<?php echo e($id); ?>" name="need[<?php echo e($id); ?>]" value="1" <?php echo $ticked ? 'checked' : ''; ?>>
                    <label for="need_<?php echo e($id); ?>"><?php echo e($need['label']); ?></label>
                    <input type="text" class="need-comment" name="need_comment[<?php echo e($id); ?>]" maxlength="255"
                           placeholder="Details (optional)" value="<?php echo $ticked ? e($selected[$id]) : ''; ?>">
                </div>
            <?php } ?>
        </fieldset>
        <?php
    }
}
