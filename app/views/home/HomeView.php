<?php
require_once ROOT . '/core/View.php';

class HomeView extends View
{
    public function render(array $data)
    {
        $this->header($data['title']);
        ?>
        <section>
            <h1><?php echo $this->e(APP_NAME); ?></h1>
            <p>Plateforme nationale de suivi des projets de coopération internationale et de recherche.</p>
            <p class="muted">Page temporaire (Phase 1) : le routage et la mise en page fonctionnent.</p>
        </section>
        <?php
        $this->footer();
    }
}
