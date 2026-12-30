<?php
require_once ROOT . '/core/View.php';
require_once ROOT . '/core/Csrf.php';
require_once ROOT . '/app/views/layouts/AuthLayout.php';

class RegisterView extends View
{
    protected $layout = 'AuthLayout';

    public function render(array $data)
    {
        $errors = $data['errors'];
        $old = $data['old'];
        $this->header($data['title']);
        ?>
        <h1>Create Your Account</h1>
        <p class="auth-lead">Join the national platform for international research and cooperation.</p>

        <?php if (isset($errors['general'])) { ?>
            <div class="flash flash-error" role="alert"><?php echo $this->e($errors['general']); ?></div>
        <?php } ?>

        <form method="post" action="index.php?page=auth&amp;action=register" class="auth-form" novalidate>
            <?php echo Csrf::field(); ?>
            <?php $this->textRow('full_name', 'Full Name', 'text', 'Your first and last name', $old, $errors, 'name'); ?>
            <?php $this->textRow('email', 'Institutional Email', 'email', 'name@institution.dz (no gmail, yahoo...)', $old, $errors, 'email'); ?>
            <?php $this->textRow('username', 'Username', 'text', 'Lowercase letters, digits, . _ -', $old, $errors, 'username'); ?>
            <div class="form-row <?php echo isset($errors['institution_id']) ? 'has-error' : ''; ?>">
                <label for="institution_id">Institution</label>
                <select id="institution_id" name="institution_id">
                    <option value="">Select your institution</option>
                    <?php foreach ($data['institutions'] as $institution) { ?>
                        <option value="<?php echo $this->e($institution['id']); ?>"
                            <?php echo (string) $old['institution_id'] === (string) $institution['id'] ? 'selected' : ''; ?>>
                            <?php echo $this->e($institution['acronym'] . ' - ' . $institution['name']); ?>
                        </option>
                    <?php } ?>
                </select>
                <?php $this->fieldError('institution_id', $errors); ?>
                <span class="hint">Only verified institutions are listed. Your institution may have to approve your account before you can log in.</span>
            </div>
            <?php $this->passwordRow('password', 'Password', 'At least 8 characters', $errors); ?>
            <?php $this->passwordRow('password_confirm', 'Confirm Password', 'Repeat your password', $errors); ?>
            <button type="submit" class="btn">Create Account</button>
        </form>

        <p class="auth-switch">Representing a university? <a href="index.php?page=auth&amp;action=registerInstitution">Register your institution</a></p>
        <p class="auth-switch">Already registered? <a href="index.php?page=auth&amp;action=login">Login</a></p>
        <p class="auth-switch"><a class="auth-back" href="index.php?page=home">&larr; Back to the home page</a></p>
        <?php
        $this->footer();
    }

    // protected: RegisterInstitutionView reuses these rows.
    protected function textRow($name, $label, $type, $placeholder, array $old, array $errors, $autocomplete)
    {
        ?>
        <div class="form-row <?php echo isset($errors[$name]) ? 'has-error' : ''; ?>">
            <label for="<?php echo $this->e($name); ?>"><?php echo $this->e($label); ?></label>
            <input type="<?php echo $this->e($type); ?>" id="<?php echo $this->e($name); ?>" name="<?php echo $this->e($name); ?>"
                   placeholder="<?php echo $this->e($placeholder); ?>" autocomplete="<?php echo $this->e($autocomplete); ?>"
                   value="<?php echo $this->e(isset($old[$name]) ? $old[$name] : ''); ?>">
            <?php $this->fieldError($name, $errors); ?>
        </div>
        <?php
    }

    // Passwords are never sent back to the browser.
    protected function passwordRow($name, $label, $placeholder, array $errors)
    {
        ?>
        <div class="form-row <?php echo isset($errors[$name]) ? 'has-error' : ''; ?>">
            <label for="<?php echo $this->e($name); ?>"><?php echo $this->e($label); ?></label>
            <div class="password-field">
                <input type="password" id="<?php echo $this->e($name); ?>" name="<?php echo $this->e($name); ?>"
                       placeholder="<?php echo $this->e($placeholder); ?>" autocomplete="new-password">
                <button type="button" class="toggle-password" data-target="<?php echo $this->e($name); ?>" aria-pressed="false">Show</button>
            </div>
            <?php $this->fieldError($name, $errors); ?>
        </div>
        <?php
    }
}
