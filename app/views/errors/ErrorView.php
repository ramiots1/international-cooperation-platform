<?php
require_once ROOT . '/core/View.php';
require_once ROOT . '/core/Auth.php';
require_once ROOT . '/app/views/layouts/WorkspaceLayout.php';

class ErrorView extends View
{
    public function render(array $data)
    {
        // Logged-in users keep their workspace frame; guests get the public site frame.
        $this->layout = Auth::check() ? 'WorkspaceLayout' : 'Layout';
        $this->header($data['title']);
        ?>
        <section class="error-page">
            <p class="error-code"><?php echo $this->e($data['code']); ?></p>
            <h1><?php echo $this->e($data['title']); ?></h1>
            <p><?php echo $this->e($data['message']); ?></p>
            <a class="btn" href="index.php?page=home">Back to the home page</a>
        </section>
        <?php
        $this->footer();
    }
}
