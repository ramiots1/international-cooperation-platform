<?php
require_once ROOT . '/core/View.php';
require_once ROOT . '/ministry/layouts/MinistryLayout.php';

// Temporary page: the real screen is built in a later phase.
class MinistryHomeView extends View
{
    protected $layout = 'MinistryLayout';

    public function render(array $data)
    {
        $this->header($data['title']);
        ?>
        <div class="placeholder-panel">
            <h1><?php echo $this->e($data['title']); ?></h1>
            <p>Signed in as <strong><?php echo $this->e($data['userName']); ?></strong>.</p>
            <p class="muted">National consultation and analytics (read-only) will be available in a later phase.</p>
        </div>
        <?php
        $this->footer();
    }
}
