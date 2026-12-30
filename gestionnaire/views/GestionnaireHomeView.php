<?php
require_once ROOT . '/core/View.php';
require_once ROOT . '/gestionnaire/layouts/GestionnaireLayout.php';

// Home of the gestionnaire. The national dashboard (KPIs, charts) is built in Phase F.
class GestionnaireHomeView extends View
{
    protected $layout = 'GestionnaireLayout';

    public function render(array $data)
    {
        $this->header($data['title'], array('dashboard'));
        ?>
        <div class="page-head">
            <h1><?php echo $this->e($data['title']); ?></h1>
        </div>
        <p class="muted">Signed in as <strong><?php echo $this->e($data['userName']); ?></strong>.</p>

        <div class="panel">
            <h2>Institutions waiting for verification</h2>
            <?php if ($data['pendingCount'] === 0) { ?>
                <p class="muted">No institution is waiting for verification.</p>
            <?php } else { ?>
                <p><strong><?php echo (int) $data['pendingCount']; ?></strong> institution(s) registered and wait for your verification.</p>
                <a class="btn btn-secondary" href="index.php?page=gestionnaire&amp;action=institutions">Review pending institutions</a>
            <?php } ?>
        </div>

        <div class="panel">
            <h2>National table of projects</h2>
            <p class="muted">Search and filter every project of every institution, open a project, archive or restore it.</p>
            <a class="btn btn-secondary" href="index.php?page=consult">Open the national table</a>
        </div>

        <div class="panel">
            <h2>Dashboard and analysis</h2>
            <p class="muted">KPIs, pipeline, distributions, partners, failure causes, support needs and evaluator recommendations, with filters.</p>
            <a class="btn btn-secondary" href="index.php?page=stats">Open the dashboard</a>
        </div>

        <div class="panel">
            <h2>Map of international partners</h2>
            <p class="muted">Partner countries by continent, their partners, the Algerian institutions involved and the shared projects.</p>
            <a class="btn btn-secondary" href="index.php?page=map">Open the map</a>
        </div>
        <?php
        $this->footer();
    }
}
