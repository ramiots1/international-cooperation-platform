<?php
require_once ROOT . '/core/View.php';
require_once ROOT . '/admin/layouts/AdminLayout.php';

// Temporary page: the real screen is built in a later phase.
class AdminDashboardView extends View
{
    protected $layout = 'AdminLayout';

    public function render(array $data)
    {
        $this->header($data['title']);
        ?>
        <div class="placeholder-panel">
            <h1><?php echo $this->e($data['title']); ?></h1>
            <p>Signed in as <strong><?php echo $this->e($data['userName']); ?></strong>.</p>
            <p class="muted">Platform administration (users, institutions, reference data) will be available in a later phase.</p>
        </div>
        <?php
        $this->footer();
    }
}
