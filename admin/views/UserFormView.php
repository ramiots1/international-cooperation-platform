<?php
require_once ROOT . '/core/View.php';
require_once ROOT . '/core/Csrf.php';
require_once ROOT . '/admin/layouts/AdminLayout.php';

class UserFormView extends View
{
    protected $layout = 'AdminLayout';

    public function render(array $data)
    {
        $old = $data['old'];
        $errors = $data['errors'];
        $this->header($data['title']);
        ?>
        <div class="page-head">
            <div>
                <p class="page-context"><a href="index.php?page=admin&amp;action=users">&larr; Users</a></p>
                <h1>Create an institution or gestionnaire account</h1>
                <p class="page-lead">The account is active immediately. Holders create their own accounts from the registration page.</p>
            </div>
        </div>

        <?php if (isset($errors['general'])) { ?>
            <div class="flash flash-error" role="alert"><?= $this->e($errors['general']) ?></div>
        <?php } ?>

        <form method="post" action="index.php?page=admin&amp;action=createUser" class="form-wide" novalidate>
            <?= Csrf::field() ?>
            <fieldset>
                <legend>Account</legend>
                <?php $this->textRow('full_name', 'Full name', 'text', $old, $errors); ?>
                <?php $this->textRow('email', 'Email', 'email', $old, $errors); ?>
                <?php $this->textRow('username', 'Username', 'text', $old, $errors); ?>
                <?php $this->textRow('password', 'Initial password (8 characters minimum)', 'password', array(), $errors); ?>
            </fieldset>
            <fieldset>
                <legend>Role</legend>
                <div class="form-row <?= isset($errors['role']) ? 'has-error' : '' ?>">
                    <label for="role">Role</label>
                    <select id="role" name="role">
                        <option value="institution" <?= $old['role'] === 'institution' ? 'selected' : '' ?>>Institution account</option>
                        <option value="gestionnaire" <?= $old['role'] === 'gestionnaire' ? 'selected' : '' ?>>Gestionnaire (Ministry)</option>
                    </select>
                    <?php $this->fieldError('role', $errors); ?>
                </div>
                <div class="form-row <?= isset($errors['institution_id']) ? 'has-error' : '' ?>" id="institution-row">
                    <label for="institution_id">Institution (institution accounts only)</label>
                    <select id="institution_id" name="institution_id">
                        <option value="">-- Select --</option>
                        <?php foreach ($data['institutions'] as $institution) { ?>
                            <option value="<?= $this->e($institution['id']) ?>" <?= (string) $old['institution_id'] === (string) $institution['id'] ? 'selected' : '' ?>>
                                <?= $this->e($institution['acronym'] . ' - ' . $institution['name']) ?>
                            </option>
                        <?php } ?>
                    </select>
                    <?php $this->fieldError('institution_id', $errors); ?>
                </div>
            </fieldset>
            <div class="actions">
                <button type="submit" class="btn">Create account</button>
                <a class="btn btn-outline" href="index.php?page=admin&amp;action=users">Cancel</a>
            </div>
        </form>
        <?php
        $this->footer(array('admin'));
    }

    private function textRow($name, $label, $type, array $old, array $errors)
    {
        $value = ($type !== 'password' && isset($old[$name])) ? $old[$name] : '';
        ?>
        <div class="form-row <?= isset($errors[$name]) ? 'has-error' : '' ?>">
            <label for="<?= $this->e($name) ?>"><?= $this->e($label) ?></label>
            <input type="<?= $this->e($type) ?>" id="<?= $this->e($name) ?>" name="<?= $this->e($name) ?>"
                   value="<?= $this->e($value) ?>" autocomplete="off">
            <?php $this->fieldError($name, $errors); ?>
        </div>
        <?php
    }
}
