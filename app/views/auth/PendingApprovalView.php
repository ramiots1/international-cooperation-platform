<?php
require_once ROOT . '/core/View.php';
require_once ROOT . '/app/views/layouts/AuthLayout.php';

// Shown right after a registration that needs a decision. No email is involved:
// a researcher is approved by their institution, an institution is verified by the ministry, inside ARCO.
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
            <?php if ($data['forInstitution']) { ?>
                <p>The <strong>ministry</strong> must verify your institution before its account can be used.</p>
            <?php } else { ?>
                <p><strong>Your institution</strong> must approve your registration before you can log in.</p>
            <?php } ?>
            <p>Try logging in later: the login page tells you whether your account is still waiting, active or refused.</p>
        </div>

        <a class="btn" href="index.php?page=auth&amp;action=login">Go to Login</a>
        <?php
        $this->footer();
    }
}
