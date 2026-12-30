<?php
require_once ROOT . '/core/Helpers.php';
require_once ROOT . '/app/models/Partner.php';
require_once ROOT . '/app/models/ProjectPartner.php';

// One partner row: name with autocomplete (public/js/partners.js), country, role, and the details
// used only when the partner is new. Picking a suggestion fills the hidden partner_id[i].
// The fields are flat arrays (partner_name[0], partner_country[0]...) read by ProjectController::readPartnerRows().
class PartnerFields
{
    public static function render($index, array $input, array $countries)
    {
        $i = (int) $index;
        $v = function ($field) use ($input) {
            return isset($input[$field]) ? e($input[$field]) : '';
        };
        ?>
        <div class="partner-row" data-index="<?php echo $i; ?>">
            <input type="hidden" class="partner-id" name="partner_id[<?php echo $i; ?>]" value="<?php echo $v('partner_id'); ?>">
            <div class="form-row partner-name-row">
                <label for="partner_name_<?php echo $i; ?>">Partner name</label>
                <input type="text" id="partner_name_<?php echo $i; ?>" class="partner-name" name="partner_name[<?php echo $i; ?>]"
                       maxlength="190" autocomplete="off" value="<?php echo $v('name'); ?>" placeholder="Start typing, e.g. Lund">
                <ul class="partner-suggestions" hidden></ul>
                <span class="hint partner-picked" <?php echo $v('partner_id') === '' ? 'hidden' : ''; ?>>Existing partner selected.</span>
            </div>
            <div class="form-row">
                <label for="partner_country_<?php echo $i; ?>">Country</label>
                <select id="partner_country_<?php echo $i; ?>" class="partner-country" name="partner_country[<?php echo $i; ?>]">
                    <option value="">-- Select --</option>
                    <?php foreach ($countries as $country) { ?>
                        <option value="<?php echo e($country['id']); ?>" <?php echo $v('country_id') === (string) $country['id'] ? 'selected' : ''; ?>><?php echo e($country['name_en']); ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="form-row">
                <label for="partner_role_<?php echo $i; ?>">Role in the project</label>
                <select id="partner_role_<?php echo $i; ?>" name="partner_role[<?php echo $i; ?>]">
                    <?php foreach (ProjectPartner::$roles as $value => $label) { ?>
                        <option value="<?php echo e($value); ?>" <?php echo $v('role') === $value || ($v('role') === '' && $value === 'partner') ? 'selected' : ''; ?>><?php echo e($label); ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="partner-new">
                <div class="form-row">
                    <label for="partner_city_<?php echo $i; ?>">City (new partner)</label>
                    <input type="text" id="partner_city_<?php echo $i; ?>" name="partner_city[<?php echo $i; ?>]" maxlength="100" value="<?php echo $v('city'); ?>">
                </div>
                <div class="form-row">
                    <label for="partner_type_<?php echo $i; ?>">Type (new partner)</label>
                    <select id="partner_type_<?php echo $i; ?>" name="partner_type[<?php echo $i; ?>]">
                        <?php foreach (Partner::$types as $value => $label) { ?>
                            <option value="<?php echo e($value); ?>" <?php echo $v('partner_type') === $value ? 'selected' : ''; ?>><?php echo e($label); ?></option>
                        <?php } ?>
                    </select>
                </div>
                <div class="form-row">
                    <label for="partner_parent_<?php echo $i; ?>">Parent organisation (optional)</label>
                    <input type="text" id="partner_parent_<?php echo $i; ?>" name="partner_parent[<?php echo $i; ?>]" maxlength="190" value="<?php echo $v('parent_organisation'); ?>">
                </div>
                <div class="form-row">
                    <label for="partner_website_<?php echo $i; ?>">Website (optional)</label>
                    <input type="url" id="partner_website_<?php echo $i; ?>" name="partner_website[<?php echo $i; ?>]" maxlength="255" value="<?php echo $v('website'); ?>" placeholder="https://">
                </div>
            </div>
        </div>
        <?php
    }
}
