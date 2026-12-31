<?php
require_once ROOT . '/core/View.php';
require_once ROOT . '/gestionnaire/layouts/GestionnaireLayout.php';

// Home of the gestionnaire (the ministry): what is waiting, then one card per tool.
class GestionnaireHomeView extends View
{
    protected $layout = 'GestionnaireLayout';

    // The tools of the gestionnaire: title => array(text, link, link label).
    private static $tools = array(
        'National table of projects'  => array('Search and filter every project of every institution, open a project, archive or restore it.', 'index.php?page=consult', 'Open the national table'),
        'Dashboard and analysis'      => array('KPIs, pipeline, distributions, partners, failure causes, support needs and evaluator recommendations, with filters.', 'index.php?page=stats', 'Open the dashboard'),
        'Map of international partners' => array('Partner countries by continent, their partners, the Algerian institutions involved and the shared projects.', 'index.php?page=map', 'Open the map'),
        'Partner directory'           => array('Every foreign partner with its country, type and the projects it shares with Algerian institutions.', 'index.php?page=partner', 'Open the directory'),
    );

    public function render(array $data)
    {
        $this->header($data['title']);
        ?>
        <div class="page-head">
            <div>
                <p class="page-context">Ministry &middot; signed in as <?= $this->e($data['userName']) ?></p>
                <h1><?= $this->e($data['title']) ?></h1>
            </div>
        </div>

        <?php if ($data['pendingCount'] === 0) { ?>
            <div class="banner"><span>No institution is waiting for verification.</span></div>
        <?php } else { ?>
            <div class="banner">
                <span><strong><?= (int) $data['pendingCount'] ?></strong> institution(s) registered and wait for your verification.</span>
                <a href="index.php?page=gestionnaire&amp;action=institutions">Review pending institutions</a>
            </div>
        <?php } ?>

        <ul class="link-cards">
            <?php foreach (self::$tools as $title => $tool) { ?>
                <li class="panel">
                    <h2><?= $this->e($title) ?></h2>
                    <p class="muted"><?= $this->e($tool[0]) ?></p>
                    <a class="link-more" href="<?= $this->e($tool[1]) ?>"><?= $this->e($tool[2]) ?></a>
                </li>
            <?php } ?>
        </ul>
        <?php
        $this->footer();
    }
}
