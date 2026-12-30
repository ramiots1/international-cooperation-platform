<?php
require_once ROOT . '/app/views/auth/RegisterView.php';

// Self-registration of a university: the institution + its contact account.
// Extends RegisterView only to reuse its form rows (textRow, passwordRow).
class RegisterInstitutionView extends RegisterView
{
    public function render(array $data)
    {
        $errors = $data['errors'];
        $old = $data['old'];
        $this->header($data['title']);
        ?>
        <h1>Register Your Institution</h1>
        <p class="auth-lead">The ministry verifies every new institution before its account can be used.</p>

        <?php if (isset($errors['general'])) { ?>
            <div class="flash flash-error" role="alert"><?php echo $this->e($errors['general']); ?></div>
        <?php } ?>

        <form method="post" action="index.php?page=auth&amp;action=registerInstitution" class="auth-form" novalidate>
            <?php echo Csrf::field(); ?>

            <h2 class="form-section">Institution</h2>
            <?php $this->textRow('institution_name', 'Name', 'text', 'e.g. University of Bejaia', $old, $errors, 'organization'); ?>
            <?php $this->textRow('acronym', 'Acronym', 'text', 'e.g. UAMB', $old, $errors, 'off'); ?>
            <?php $this->selectRow('type', 'Type', $data['types'], $old, $errors); ?>
            <?php $this->textRow('wilaya', 'Wilaya', 'text', 'e.g. Bejaia', $old, $errors, 'address-level1'); ?>
            <?php
            $regions = array();
            foreach ($data['regions'] as $region) {
                $regions[$region['id']] = $region['name'];
            }
            $this->selectRow('region_id', 'Region', $regions, $old, $errors);
            ?>

            <h2 class="form-section">Contact account</h2>
            <?php $this->textRow('full_name', 'Full Name', 'text', 'First and last name of the contact person', $old, $errors, 'name'); ?>
            <?php $this->textRow('email', 'Institutional Email', 'email', 'name@institution.dz (no gmail, yahoo...)', $old, $errors, 'email'); ?>
            <?php $this->textRow('username', 'Username', 'text', 'Lowercase letters, digits, . _ -', $old, $errors, 'username'); ?>
            <?php $this->passwordRow('password', 'Password', 'At least 8 characters', $errors); ?>
            <?php $this->passwordRow('password_confirm', 'Confirm Password', 'Repeat your password', $errors); ?>

            <button type="submit" class="btn">Register the Institution</button>
        </form>

        <p class="auth-switch">A researcher? <a href="index.php?page=auth&amp;action=register">Create a researcher account</a></p>
        <p class="auth-switch"><a class="auth-back" href="index.php?page=home">&larr; Back to the home page</a></p>
        <?php
        $this->footer();
    }

    // $options: value => label.
    private function selectRow($name, $label, array $options, array $old, array $errors)
    {
        ?>
        <div class="form-row <?php echo isset($errors[$name]) ? 'has-error' : ''; ?>">
            <label for="<?php echo $this->e($name); ?>"><?php echo $this->e($label); ?></label>
            <select id="<?php echo $this->e($name); ?>" name="<?php echo $this->e($name); ?>">
                <option value="">Select</option>
                <?php foreach ($options as $value => $text) { ?>
                    <option value="<?php echo $this->e($value); ?>" <?php echo (string) $old[$name] === (string) $value ? 'selected' : ''; ?>>
                        <?php echo $this->e($text); ?>
                    </option>
                <?php } ?>
            </select>
            <?php $this->fieldError($name, $errors); ?>
        </div>
        <?php
    }
}
