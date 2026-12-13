<?php
require_once ROOT . '/core/View.php';
require_once ROOT . '/app/views/layouts/AuthLayout.php';

class VerifyNoticeView extends View
{
    protected $layout = 'AuthLayout';

    public function render(array $data)
    {
        $this->header($data['title']);
        ?>
        <h1>Verify Your Email</h1>
        <p class="auth-lead">Your account has been created but it is not active yet.</p>

        <div class="auth-note">
            <?php if (MAIL_MODE === 'log') { ?>
                <p><strong>Email delivery is not configured on this server.</strong> No email was sent.
                   In demonstration mode, the verification link was written to the file <strong>storage/mail.log</strong>.</p>
            <?php } else { ?>
                <p>A verification link was sent to your email address.</p>
            <?php } ?>
            <p>Open the link within <strong>24 hours</strong>. An account that is not verified in time is deleted automatically.</p>
        </div>

        <a class="btn" href="index.php?page=auth&amp;action=login">Go to Login</a>
        <?php
        $this->footer();
    }
}
