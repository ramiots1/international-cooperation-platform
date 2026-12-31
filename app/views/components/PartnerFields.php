<?php
require_once ROOT . '/core/Helpers.php';
require_once ROOT . '/app/models/Partner.php';
require_once ROOT . '/app/models/ProjectPartner.php';

// One partner row: name with autocomplete (public/js/partners.js), country, role, the contact person
// for this project (optional, also for an existing partner), and the details used only when the partner is new. Picking a suggestion fills the hidden partner_id[i].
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
        <div class="partner-row" data-index="<?= $i ?>">
            <input type="hidden" class="partner-id" name="partner_id[<?= $i ?>]" value="<?= $v('partner_id') ?>">
            <div class="form-row partner-name-row">
                <label for="partner_name_<?= $i ?>">Partner name</label>
                <input type="text" id="partner_name_<?= $i ?>" class="partner-name" name="partner_name[<?= $i ?>]"
                       maxlength="190" autocomplete="off" value="<?= $v('name') ?>" placeholder="Start typing, e.g. Lund">
                <ul class="partner-suggestions" hidden></ul>
                <span class="hint partner-picked" <?= $v('partner_id') === '' ? 'hidden' : '' ?>>Existing partner selected.</span>
            </div>
            <div class="form-row">
                <label for="partner_country_<?= $i ?>">Country</label>
                <select id="partner_country_<?= $i ?>" class="partner-country" name="partner_country[<?= $i ?>]">
                    <option value="">-- Select --</option>
                    <?php foreach ($countries as $country) { ?>
                        <option value="<?= e($country['id']) ?>" <?= $v('country_id') === (string) $country['id'] ? 'selected' : '' ?>><?= e($country['name_en']) ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="form-row">
                <label for="partner_role_<?= $i ?>">Role in the project</label>
                <select id="partner_role_<?= $i ?>" name="partner_role[<?= $i ?>]">
                    <?php foreach (ProjectPartner::$roles as $value => $label) { ?>
                        <option value="<?= e($value) ?>" <?= $v('role') === $value || ($v('role') === '' && $value === 'partner') ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="form-row">
                <label for="partner_contact_name_<?= $i ?>">Contact person (optional)</label>
                <input type="text" id="partner_contact_name_<?= $i ?>" name="partner_contact_name[<?= $i ?>]" maxlength="150" value="<?= $v('contact_name') ?>" placeholder="Full name">
            </div>
            <div class="form-row">
                <label for="partner_contact_email_<?= $i ?>">Contact email (optional)</label>
                <input type="email" id="partner_contact_email_<?= $i ?>" name="partner_contact_email[<?= $i ?>]" maxlength="190" value="<?= $v('contact_email') ?>">
            </div>
            <div class="partner-new">
                <div class="form-row">
                    <label for="partner_city_<?= $i ?>">City (new partner)</label>
                    <input type="text" id="partner_city_<?= $i ?>" name="partner_city[<?= $i ?>]" maxlength="100" value="<?= $v('city') ?>">
                </div>
                <div class="form-row">
                    <label for="partner_type_<?= $i ?>">Type (new partner)</label>
                    <select id="partner_type_<?= $i ?>" name="partner_type[<?= $i ?>]">
                        <?php foreach (Partner::$types as $value => $label) { ?>
                            <option value="<?= e($value) ?>" <?= $v('partner_type') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php } ?>
                    </select>
                </div>
                <div class="form-row">
                    <label for="partner_parent_<?= $i ?>">Parent organisation (optional)</label>
                    <input type="text" id="partner_parent_<?= $i ?>" name="partner_parent[<?= $i ?>]" maxlength="190" value="<?= $v('parent_organisation') ?>">
                </div>
                <div class="form-row">
                    <label for="partner_website_<?= $i ?>">Website (optional)</label>
                    <input type="url" id="partner_website_<?= $i ?>" name="partner_website[<?= $i ?>]" maxlength="255" value="<?= $v('website') ?>" placeholder="https://">
                </div>
            </div>
        </div>
        <?php
    }
}
