<?php
require_once ROOT . '/core/View.php';
require_once ROOT . '/core/Csrf.php';
require_once ROOT . '/app/views/layouts/AuthLayout.php';

class LoginView extends View
{
    protected $layout = 'AuthLayout';

    public function render(array $data)
    {
        $this->header($data['title']);
        ?>
        <h1>Welcome Back</h1>
        <p class="auth-lead">Sign in to access your ICP workspace and continue following your projects.</p>

        <?php if ($data['error'] !== '') { ?>
            <div class="flash flash-error" role="alert"><?php echo $this->e($data['error']); ?></div>
        <?php } ?>

        <form method="post" action="index.php?page=auth&amp;action=login" class="auth-form" novalidate>
            <?php echo Csrf::field(); ?>
            <div class="form-row">
                <label for="login">Username or Email</label>
                <input type="text" id="login" name="login" placeholder="Enter your username or email"
                       value="<?php echo $this->e($data['login']); ?>" autocomplete="username" autofocus>
            </div>
            <div class="form-row">
                <label for="password">Password</label>
                <div class="password-field">
                    <input type="password" id="password" name="password" placeholder="Enter your password" autocomplete="current-password">
                    <button type="button" class="toggle-password" data-target="password" aria-pressed="false">Show</button>
                </div>
            </div>
            <button type="submit" class="btn">Login</button>
        </form>

        <p class="auth-switch">New to ICP? <a href="index.php?page=auth&amp;action=register">Create a researcher account</a>
            or <a href="index.php?page=auth&amp;action=registerInstitution">register your institution</a></p>
        <p class="auth-switch"><a class="auth-back" href="index.php?page=home">&larr; Back to the home page</a></p>
        <?php
        $this->footer();
    }
}
