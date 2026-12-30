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
                    <input type="checkbox" id="need_<?= e($id) ?>" name="need[<?= e($id) ?>]" value="1" <?= $ticked ? 'checked' : '' ?>>
                    <label for="need_<?= e($id) ?>"><?= e($need['label']) ?></label>
                    <input type="text" class="need-comment" name="need_comment[<?= e($id) ?>]" maxlength="255"
                           placeholder="Details (optional)" value="<?= $ticked ? e($selected[$id]) : '' ?>">
                </div>
            <?php } ?>
        </fieldset>
        <?php
    }
}
