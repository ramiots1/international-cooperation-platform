<?php
require_once ROOT . '/core/View.php';
require_once ROOT . '/app/views/layouts/AuthLayout.php';

// Shown right after registration. No email is involved: the institution manager approves the account in ICP.
class PendingApprovalView extends View
{
    protected $layout = 'AuthLayout';

    public function render(array $data)
    {
        $this->header($data['title']);
        ?>
        <h1>Registration Received</h1>
        <p class="auth-lead">Your account has been created but it is not active yet.</p>

        <div class="auth-note">
            <p>The <strong>manager of your institution</strong> must approve your registration before you can log in.</p>
            <p>Try logging in later: the login page tells you whether your account is still waiting, approved or refused.</p>
        </div>

        <a class="btn" href="index.php?page=auth&amp;action=login">Go to Login</a>
        <?php
        $this->footer();
    }
}
