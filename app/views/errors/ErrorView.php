<?php
require_once ROOT . '/core/View.php';

class ErrorView extends View
{
    public function render(array $data)
    {
        $this->header($data['title']);
        ?>
        <section class="error-page">
            <p class="error-code"><?php echo $this->e($data['code']); ?></p>
            <h1><?php echo $this->e($data['title']); ?></h1>
            <p><?php echo $this->e($data['message']); ?></p>
            <a class="btn" href="index.php?page=home">Retour à l'accueil</a>
        </section>
        <?php
        $this->footer();
    }
}
